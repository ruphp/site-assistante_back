# ShopsBox Help Source Release

Prepared only. No production source, migrations, data, flags or credentials have
been changed. One existing ShopsBox key14. No new account/project/quota.

## Verified Base

Production source matches Git d51db15 by normalized content for all 892 present
tracked files: 608 byte-identical, 284 CRLF-only differences, no content changes.
One obsolete tracked partial _projectTabs.php is absent and is NOT restored.
Raw SHA256 manifests and a source-only archive are stored in the protected local
/tmp/sitewidget-source-base-20261204 directory; no environment or database dumps
were collected. This is not a server database backup.

config/web.php is copied from the verified actual production bytes, then only
three help routes are inserted. Removing that insertion reproduces the original
byte-for-byte. Other existing files and their line endings are not deployed.
The exact 12-file payload and before/after hashes are in
tools/release/shopsbox-help-manifest.json. All 11 new runtime paths were checked
absent on production. The source release does not copy the rest of this tree.

## Source Procedure

Run tools/release/help-source-release.py check from the staged release to verify
both production before-hashes and stage after-hashes without writing anything.
Only after joint QA/approval, prepare an owner-only database backup and invoke
apply-source with --backup-dir under /srv/backups/sitewidget/ and
--database-backup pointing to that protected backup. The script will create a new
source backup/receipt, retain existing ownership/modes, copy verified new source
first and publish routes last, then check all hashes. It neither runs migrations
nor seeds content nor enables help. Five isolated temporary-file tests pass.

rollback-source uses the same --backup-dir. It refuses any post-release edits,
restores routes first, restores only backed-up release files and removes only
new payload files still matching the recorded hash. It never restores a broad
database snapshot or deletes shared progress. Entry points must be disabled and
new credential revoked first if a later activation phase has happened.

## Next Gates

Provider history code is from f4ae147; PHP lint and 23 tests/130 assertions passed
in isolated SQLite. Only config route insertion differs from that tested source.
SDK a24ac6 (source2194e43) passed actual ShopsBox account QA at 390/1440, including
fresh-browser resume, seven-step informational overview, completion ACK/retry,
completed-intro no-reset, article receipt failure, stale context and abort races.

Public ShopsBox baseline was captured at https://shopsbox.ru/: configuration200,
run1, effectivePro, modules exactly support. Desktop screenshot confirms only
the support launcher, no instruction/tour menu. Write/telemetry endpoints and
websockets were blocked in the baseline browser; no forms or chat were submitted.
Full local artifacts are in the Smguide outputs/shopsbox-help-20261204/
public-baseline directory. Raw response hash may vary with dynamic settings;
compare parsed module/settings composition as well as screenshots after seed.

Activation remains separate: actual protected database backup, one explicit
history migration, transaction-scoped seed with inserted-only row receipt,
validated private profile and scoped credential pair. Check landing/chat/SMS
before-after and keep ShopsBox disabled if anything public changes unexpectedly.
No general migration runner, plan/is_uuid/settings changes or standard SDK update.
