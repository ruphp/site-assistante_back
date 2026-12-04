# ShopsBox Help Source Release

Provider and ShopsBox applied on 2026-12-04 after the owner's explicit "применяй".
One existing ShopsBox key14. No new account/project/quota. Provider source and API
checks below have completed; host cutover receipt follows.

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

## Provider Apply Receipt

Runtime source8b31f64 applied with the exact 12-file manifest, routes last. Only
m261204_000002_help_account_history ran and was registered. Explicit key14 seed
created the reviewed set: five categories, nine articles/hints, ten tours, intro5.
An inserted-row receipt with IDs and row hashes is private under
/srv/apps/sitewidget/runtime/help-release-8b31f64/seed-receipt.json.

Credential pair created by the tested no-clobber script, never printed. Private
profile enabled after protected-settings comparison. Original .env bytes remain
intact with only two nonsecret help-file path assignments appended by CAS; its
original owner/mode was retained. Operator procedures are recorded under
tools/release/provider-operator.php and wire-provider-env.py, not an instruction
for the owner to edit PHP.

Live HTTPS QA passed nine catalog schemas, strict parameters/paths, missing/wrong
bearer401, persistent progress, different-actor isolation, stale409 and article
receipt/idempotency. Only a synthetic actor namespace was written for QA; its
progress/receipt rows were removed afterwards. No chat messages or SMS were sent.
Protected params/support_settings/users/project-count hashes match before/after.
Public configuration JSON parsed exactly equal, modules still only support; the
after screenshot shows no added public help menu.

Protected server backup directory:
/srv/backups/sitewidget/shopsbox-help-20261204-live. PostgreSQL custom-format dump
was checked with pg_restore --list. Protected-before archive SHA256
b8e085e23411aa7428d17e798b737791e1c47805d78bf2571669356136ceeec2;
source/seed receipt archive SHA256
7f25fd2e4e570b2ed4638cb3f3a23ac48e812f3359b175c534496b4c301df587.
Both were downloaded to private /tmp/sitewidget-apply-20261204 with matching
hashes and mode0600. They contain private operational data and are not in Git.

ShopsBox confirmed production source fb950d3329c6fc8b67e5a8419408f0ac95bc633c,
intro5/key14/account history enabled. Production kernel checks passed guest401,
unassigned403, CSRF403, nine catalogs and account snapshots200 through the real
upstream, seven-step overview and absence of the standard private embed. ShopsBox
schema remains42, with no Shop migration. Its final byte audit matched589 files
to the release; landing/storefront/protected source remained unchanged. Neither
project's rollout tested delivery by sending real chat messages or SMS.

Final connectivity caveat: after the successful public browser checks, additional
external desktop/mobile requests from the workstation began timing out before
HTTP. Fresh server-local and server-DNS HTTPS requests to both ShopsBox hosts and
SiteWidget still returned200; nginx listens on IPv4/IPv6 port443, maintenance is
off, and no matching client ban was found in the initial read-only checks. DNS
resolves to95.81.114.115. The cause is not established; do not label it a VPN or
application defect without evidence. No firewall/restart/rollback was performed
to guess at a fix. A separate mobile-network check was requested from the owner.
