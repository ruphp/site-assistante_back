"""Read-only post-apply audit; prints no profile values or secrets."""
import hashlib
import json
import pathlib

root=pathlib.Path('/srv/apps/sitewidget')
backup=pathlib.Path('/srv/backups/sitewidget/shopsbox-operations-help-5c857a6')
receipt=json.loads((root/'runtime/help-operations-5c857a6/receipt.committed.json').read_text())
manifest=json.loads(pathlib.Path('/srv/staging/sitewidget-operations-b3ef5f6/tools/release/shopsbox-operations-help-manifest.json').read_text())
hash_file=lambda file:hashlib.sha256(file.read_bytes()).hexdigest()
for row in manifest['files']:
    assert hash_file(root/row['file'])==row['afterSha256'],'Post-apply source mismatch'
for row in manifest['dependencies']:
    assert hash_file(root/row['file'])==row['sha256'],'Dependency changed'
profile_file=root/'runtime/private/shopsbox-owner-help.json'
assert hash_file(profile_file)==receipt['profileAfterSha256'],'Profile changed after apply'
assert hash_file(backup/'profile.before.json')==receipt['profileBeforeSha256'],'Profile backup mismatch'
before=json.loads((backup/'profile.before.json').read_text());after=json.loads(profile_file.read_text())
for key in ['publicKey','enabled','accountHistory','modules']:assert before[key]==after[key],'Existing profile flags changed'
for key in ['articles','hints','tours']:
    assert after['items'][key][:len(before['items'][key])]==before['items'][key],'Old item IDs/order changed'
    assert after['items'][key][len(before['items'][key]):]==receipt['seed']['items'][key],'Unexpected added IDs'
assert after['paths'][:len(before['paths'])]==before['paths'],'Old path order changed'
assert after['paths'][len(before['paths']):]==['/owner/inventory','/owner/buyers','/owner/notifications','/owner/exchange'],'Unexpected added paths'
for line in (backup/'protected-files.before.sha256').read_text().splitlines():
    sha,name=line.split('  ',1)
    if name!=str(profile_file):assert hash_file(pathlib.Path(name))==sha,'Protected file changed'
for table,kind in [('sw_instruction_articles','articles'),('sw_onboarding_hints','hints'),('sw_onboardings','tours')]:
    assert not set(receipt['insertedOnly'][table]['ids']).intersection(before['items'][kind]),'Old IDs in insert receipt'
print('PASS2runtimefiles/dependencies;oldIDs/pathorder/flags retained;only4newsets;environment/credential/token unchanged.')
