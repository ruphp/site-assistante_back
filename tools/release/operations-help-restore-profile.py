#!/usr/bin/env python3
"""Guarded profile-only rollback; does not delete content or user history."""
import argparse
import hashlib
import json
import os
import pathlib
import tempfile

PROFILE=pathlib.Path('/srv/apps/sitewidget/runtime/private/shopsbox-owner-help.json')
RECEIPT_ROOT=pathlib.Path('/srv/apps/sitewidget/runtime/help-operations-5c857a6')

def restore(apply=False):
    if PROFILE.resolve()!=PROFILE or RECEIPT_ROOT.resolve()!=RECEIPT_ROOT:raise RuntimeError('Symlinked rollback path')
    receipt=json.loads((RECEIPT_ROOT/'receipt.committed.json').read_text())
    before=(RECEIPT_ROOT/'profile.before.json').read_bytes();current=PROFILE.read_bytes()
    digest=lambda value:hashlib.sha256(value).hexdigest()
    if digest(before)!=receipt['profileBeforeSha256']:raise RuntimeError('Profile backup mismatch')
    if digest(current)==receipt['profileBeforeSha256']:return 'Already restored'
    if digest(current)!=receipt['profileAfterSha256']:raise RuntimeError('Later profile edit prevents rollback')
    if not apply:return 'Rollback preflight passed; no writes'
    stat=PROFILE.stat();fd,temp=tempfile.mkstemp(prefix='.ops-restore-',dir=PROFILE.parent)
    try:
        with os.fdopen(fd,'wb') as output:output.write(before);output.flush();os.fsync(output.fileno())
        os.chmod(temp,stat.st_mode&0o777);os.chown(temp,stat.st_uid,stat.st_gid)
        if PROFILE.read_bytes()!=current:raise RuntimeError('Concurrent profile edit')
        os.replace(temp,PROFILE)
    finally:
        if os.path.exists(temp):os.unlink(temp)
    return 'Original profile restored only; inserted content/history retained for separate review'

if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__);parser.add_argument('--apply',action='store_true');args=parser.parse_args()
    if args.apply and os.geteuid()!=0:raise RuntimeError('Root required')
    print(restore(args.apply))
