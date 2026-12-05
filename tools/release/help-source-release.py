#!/usr/bin/env python3
"""Source-only release. Never runs migrations, seed, credential provision or activation."""
import argparse
import fcntl
import hashlib
import json
import os
import pathlib
import re
import shutil
import tempfile

ROOT = pathlib.Path('/srv/apps/sitewidget')
STAGE = pathlib.Path(__file__).resolve().parents[2]
MANIFEST = 'shopsbox-help-manifest.json'
FILES = ['config/web.php', 'config/help-profiles.php'] + [
    'src/Application/Help/' + name + '.php' for name in
    ['PublicHelpCatalog', 'ShopsboxOwnerHelpSeeder', 'HelpActor', 'HelpGatewayCredential', 'HelpProfileFile', 'AccountHelpHistory']
] + ['src/Presentation/Http/Controller/api/HelpController.php',
     'src/Presentation/Http/Controller/api/HelpHistoryController.php',
     'migrations/data/shopsbox-owner-help-20261204.php',
     'migrations/m261204_000002_help_account_history.php']

def digest(file):
    return hashlib.sha256(file.read_bytes()).hexdigest() if file.is_file() else None

def safe(root, name):
    file = root / name
    if file.resolve() != file or not file.is_relative_to(root):
        raise RuntimeError('Noncanonical or symlinked release path')
    return file

def entries():
    data = json.loads((STAGE / 'tools/release' / MANIFEST).read_text())
    rows = data['files']
    if data['version'] != 1 or [row['file'] for row in rows] != FILES:
        raise RuntimeError('Unexpected release allowlist')
    for row in rows:
        if not re.fullmatch('[a-f0-9]{64}', row['afterSha256']):
            raise RuntimeError('Invalid release hash')
        if digest(safe(STAGE, row['file'])) != row['afterSha256']:
            raise RuntimeError('Stage differs from pinned source')
    return rows

def check():
    rows = entries()
    data = json.loads((STAGE / 'tools/release' / MANIFEST).read_text())
    for dependency in data.get('dependencies', []):
        if set(dependency) != {'file', 'sha256'} or not re.fullmatch('[a-f0-9]{64}', dependency['sha256']):
            raise RuntimeError('Invalid dependency manifest')
        if digest(safe(ROOT, dependency['file'])) != dependency['sha256']:
            raise RuntimeError('Production dependency differs: ' + dependency['file'])
    for row in rows:
        file = safe(ROOT, row['file'])
        if file.exists() and not file.is_file():
            raise RuntimeError('Unexpected destination type')
        if digest(file) != row['beforeSha256']:
            raise RuntimeError('Production baseline differs: ' + row['file'])
    return rows

def publish(source, destination, metadata):
    missing = []
    parent = destination.parent
    while not parent.exists():
        missing.append(parent)
        parent = parent.parent
    for parent in reversed(missing):
        parent.mkdir(mode=0o755)
        parent.chmod(0o755)
    if destination.resolve() != destination:
        raise RuntimeError('Destination changed to a symlink')
    handle, temporary = tempfile.mkstemp(prefix='.help-release-', dir=destination.parent)
    try:
        with os.fdopen(handle, 'wb') as output:
            output.write(source.read_bytes())
            output.flush()
            os.fsync(output.fileno())
        os.chmod(temporary, metadata['mode'])
        os.chown(temporary, metadata['uid'], metadata['gid'])
        os.replace(temporary, destination)
    finally:
        if os.path.exists(temporary):
            os.unlink(temporary)

def rollback(backup):
    record = json.loads((backup / 'source-receipt.json').read_text())
    if [row['file'] for row in record] != FILES:
        raise RuntimeError('Unexpected rollback allowlist')
    # Validate all paths/hashes before restoring any file.
    for row in record:
        file = safe(ROOT, row['file'])
        if digest(file) not in (row['beforeSha256'], row['afterSha256']):
            raise RuntimeError('Post-release edit prevents rollback: ' + row['file'])
        if row['beforeSha256'] is not None and digest(safe(backup / 'source', row['file'])) != row['beforeSha256']:
            raise RuntimeError('Backup hash mismatch')
    for row in [record[0]] + list(reversed(record[1:])):
        file = safe(ROOT, row['file'])
        if digest(file) == row['beforeSha256']:
            continue
        if row['beforeSha256'] is None:
            file.unlink()
        else:
            publish(backup / 'source' / row['file'], file, row)

def apply(backup, database_backup):
    requires_database=json.loads((STAGE/'tools/release'/MANIFEST).read_text()).get('requiresDatabaseBackup',True) is not False
    if requires_database and database_backup is None:
        raise RuntimeError('Protected database backup required before source apply')
    if database_backup is not None:
        if not database_backup.is_file() or database_backup.stat().st_size == 0:
            raise RuntimeError('Protected database backup required before source apply')
        if database_backup.stat().st_mode & 0o077:
            raise RuntimeError('Database backup must be owner-only')
    rows = check()
    backup.mkdir(mode=0o700, parents=False, exist_ok=False)
    record = []
    for row in rows:
        file = safe(ROOT, row['file'])
        metadata = {'mode': 0o644, 'uid': 0, 'gid': 0}
        if file.exists():
            stat = file.stat()
            metadata = {'mode': stat.st_mode & 0o777, 'uid': stat.st_uid, 'gid': stat.st_gid}
            target = backup / 'source' / row['file']
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(file, target)
            target.chmod(0o600)
        record.append({**row, **metadata})
    receipt = backup / 'source-receipt.json'
    receipt.write_text(json.dumps(record, indent=2) + '\n')
    receipt.chmod(0o600)
    check()
    try:
        for row in record[1:] + [record[0]]:
            publish(STAGE / row['file'], ROOT / row['file'], row)
        if any(digest(ROOT / row['file']) != row['afterSha256'] for row in record):
            raise RuntimeError('Post-copy source verification failed')
    except BaseException:
        rollback(backup)
        raise

def main():
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('operation', choices=['check', 'apply-source', 'rollback-source'])
    parser.add_argument('--backup-dir', type=pathlib.Path)
    parser.add_argument('--database-backup', type=pathlib.Path)
    args = parser.parse_args()
    if args.operation == 'check':
        check()
        print('PASS: exact source baseline and '+str(len(FILES))+'-file stage; no writes.')
        return
    if os.geteuid() != 0 or not args.backup_dir or args.backup_dir.resolve() != args.backup_dir or not str(args.backup_dir).startswith('/srv/backups/sitewidget/'):
        raise RuntimeError('Root and canonical protected backup directory required')
    with open('/run/lock/sitewidget-help-source-release.lock', 'w') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        if args.operation == 'apply-source':
            requires_database=json.loads((STAGE/'tools/release'/MANIFEST).read_text()).get('requiresDatabaseBackup',True) is not False
            if requires_database and not args.database_backup:
                raise RuntimeError('Database backup required')
            apply(args.backup_dir, args.database_backup)
        else:
            rollback(args.backup_dir)
    print('Source operation verified; no migration, seed, credentials or activation performed.')

if __name__ == '__main__':
    main()
