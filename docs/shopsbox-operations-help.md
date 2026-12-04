# ShopsBox Operations Help: Local Candidate

Provider content applied on2026-12-04 after final ShopsBox READY. Host operations
cutover is coordinated separately. Existing one-project key14 help-only
integration and immutable SDK a24ac6 are reused; no new SDK/account/credentials
or tariff changes. The guarded procedure below remains the deployment record.

## Exact Root Contract

| Path | Allowed data-help Names, In Tour Order |
| --- | --- |
| /owner/inventory | inventory.heading, inventory.availability, inventory.documents, inventory.warehouses, inventory.reservations |
| /owner/buyers | buyer-settings.heading, buyer-settings.account, buyer-settings.guest-orders, buyer-settings.email-login |
| /owner/notifications | notifications.heading, notifications.channels, notifications.recipients |
| /owner/exchange | import.heading, import.source, import.mapping, jobs.heading, jobs.status, integration.connection, integration.scope, integration.schedule, integration.status |

Each selector is exactly `[data-help="NAME"]`. Root targets were reported visible
on empty/populated screens at320/390/1440 by ShopsBox. No conditional targets:
notifications.events, jobs.report, receipt.*, adjustment.reason and
transfer.destination are deliberately excluded. All four tours have screen=null,
auto_start=false and no navigation/actions, 21 informational steps in total.

## Seed Contract

New data file: migrations/data/shopsbox-owner-operations-help-20261204.php. Reuse
ShopsboxOwnerHelpSeeder with that file, not a modified original data file:

```php
$seeder = new ShopsboxOwnerHelpSeeder($db, require $operationsDataFile);
$preview = $seeder->seed(14, false, 14); // No writes.
// Only after READY, backup, transaction and inserted-row receipt preparation:
$result = $seeder->seed(14, true, 14);
```

The added set is four categories/articles/hints/tours. Each article covers its
screen's detailed workflows; each hint links to that article. Category names are
Товарный учёт, Импорт и обмен, Уведомления продавца, Покупатели и оформление заказа.
The existing data file and existing ten tours/steps are unchanged.

Actual database IDs are assigned only during an approved seed. Do not hardcode
fixture IDs or infer them from current production sequences. After seeding,
merge only result.items.articles/hints/tours into the existing private key14
allowlist, with unique integer IDs, and add only these four canonical paths.
Keep all existing IDs/paths and their order. Do not replace the existing profile
or other project settings. Result items may include pre-existing rows; they are
NOT an inserted-only deletion receipt. Additive totals:13 articles,13 hints and
14 tours; within current schema/profile bounds. No schema migration is needed.

Both provider TARGETS and ShopsBox gateway path/selector maps must agree before
activation. The existing SDK accepts these canonical paths/selectors without a
rebuild; ShopsBox must pass the expanded explicit allowedPaths on these pages.
Account-history schemas, credential scopes and existing tour revisions stay
unchanged. Root article access still follows normal help-project tariff rules;
describing Free-accessible ShopsBox screens does not alter SiteWidget tariffs.

## Copy Boundaries

- Inventory is not accounting or procurement. Explain variants, physical stock,
  reserve, available quantity, receipts/write-offs/transfers and order lifecycle.
  Do not duplicate order-driven deductions or post operations in a tour.
- Recipient means one person profile with email. Free/Start one, Business two.
  Latest owner decision: all bot notifications and their setup are deferred.
  This release is email-only, with no bot-token controls or bot links in help.
  Existing SiteWidget/classifieds bots are not reused. SMS only
  confirms seller phone, never buyer login or seller event notifications.
- Buyer cabinet/guest policy are seller choices, email login without SMS. Tour
  does not create an account/order or change policy. No buyer-facing help scope.
- CSV/CommerceML2.x offers update existing SKU only; no new cards/photos,
  accounting/purchases or arbitrary 1C compatibility claims. Local mock protocol
  test is not a live customer database connection. No embedded static pricing.
- Jobs use50-row chunks, one active job/store and serialized heavy work. Cancel
  does not undo applied data; retry only unprocessed data. Error report shows at
  most100 errors per screen; no invented pause, preview or rollback button.

## Verification And Future Rollout

Tests cover dry-run, explicit existing-key approval, additive/idempotent seeding,
original-row/catalog preservation, page-specific selectors, inert content,
manual-only tours and no extra landing modules. Generated fixtures are synthetic,
not production records. UI verification with the unchanged SDK is separate from
ShopsBox's actual root-screen browser QA.

Future apply remains conditional: confirm ShopsBox operations release READY;
capture source/profile/content/settings/public-module baselines and backups;
deploy only TARGETS change and new data file, run scoped seed with explicit14 in
a transaction/receipt, merge exact IDs/paths by CAS, verify all13 paths and account
progress plus unchanged landing support-only. No bot setup or real1C traffic is
part of this content release. Rollback removes only unchanged newly inserted
records by receipt and restores only changed profile/source, never shared history.

ShopsBox reconfirmed notifications.channels after removal of bot UI: it remains
static and describes email/recipient limits only. notifications.events is not a
tour target; the host uses data-help-notification-events instead.

Latest email-only candidate: PHP lint and27 isolated SQLite tests/313 assertions
passed (23existing+4new tests in the combined QA suite; no live PG
connection, environment file or production profile loaded). Fixtures are generated
from the four actual seeded catalogs in that test database. The SQLite QA ran in
an ephemeral /tmp scratch using the available PHP runtime; candidate source was
not installed in the application, and scratch files were removed afterwards.
Unchanged SDK a24ac6 browser QA also passed:12 article views,12 tours,63steps at
320/390/1440, including viewport fit, CSP and no external requests or JS errors.
These are fixture-rendering checks, not claims of a new production deployment.

## Prepared Guarded Rollout: Do Not Execute Before READY

Only two application files are in shopsbox-operations-help-manifest.json:
PublicHelpCatalog.php and the new operations data file. The existing catalog
before-hash is3cbae3dfd1e1e35992bd8d7310a96d39995209287789e26209aee7dda7324139;
the data file must be absent. operations-help-source.py configures the already
tested source-release helper for exactly that pair. Other configuration, routes,
SDK, credentials, environment, tariffs and schemas are outside this payload.
The seeder, private-profile loader and config/help-profiles.php are read-only
dependency hash guards, not payload files. A changed dependency also stops apply.

Prepared operator steps, only after joint READY:

1. Stage the Git-pinned candidate outside webroot. Run
   `python3 tools/release/operations-help-source.py check`. Any source/hash or
   unexpected existing-file difference stops the release.
2. Run `bash tools/release/operations-help-backup.sh`. It creates a new root-only
   /srv/backups/sitewidget/shopsbox-operations-help-5c857a6 directory, checks the
   PostgreSQL custom dump with pg_restore --list, backs up the exact private
   profile, records protected file hashes and captures support-only public JSON.
   Download protected-before.tar.gz and verify its hash before proceeding.
3. Run the source wrapper's apply-source with --backup-dir pointing to the new
   backup's source subdirectory and --database-backup pointing to database.dump.
   It installs the data file first and catalog last, verifies both hashes and
   retains a source rollback receipt. It does not seed or merge the profile.
4. Stage operations-help-seed.php and operations-help-profile.php under a
   root-only runtime scratch outside webroot. In the provider PHP CLI, pass the
   absolute staged profile-helper path as argv1 and `check` as argv2. No content
   or profile writes occur in that dry check. For the apply step, argv2 is
   `apply-after-ready` and argv3 is `backup-verified`.
5. Seed helper uses explicit key14 approval in a PostgreSQL transaction. A5s
   lock timeout and SHARE ROW EXCLUSIVE locks on the eight content tables make
   before/after ID differences an inserted-only receipt, not a guess affected by
   concurrent writes. Existing rows are preserved by the existing seeder. Actual
   plan/grants are checked; an unavailable module causes rollback, not an upgrade.
6. Existing private profile is validated and backed up byte-for-byte. Merge only
   the four new paths and returned IDs, keeping old flags/modules/IDs/order.
   Compare-and-swap rejects a concurrent profile edit. Publish atomically with
   the original owner/mode. Check all four seeded catalogs and protected
   params/settings/users/project-count hashes before commit. No credentials are
   read into output. New IDs are printed only after successful commit.
7. Private receipt directory is runtime/help-operations-5c857a6. It contains
   profile.before.json and receipt.committed.json with inserted-only IDs/row
   hashes and before/after profile hashes. A pending receipt after interruption
   requires review; do not rerun or remove records blindly.
8. Verify all13 HTTP catalogs and account progress through the real gateway,
   preserving old tour IDs/revisions and checking isolation with synthetic
   context only. Clean only that test namespace. Compare public JSON using
   `operations-help-public-check.py compare` and confirm unchanged public UI.
   Compare environment/credential/token hashes separately from the deliberately
   changed profile. No SMS, chats, bot connections or real1C traffic in QA.
9. Return actual seed IDs and provider READY to ShopsBox for its own rollout.
   Archive/download the source and content/profile receipts with verified hashes.

Rollback order: synchronize host help rollback, then run
operations-help-restore-profile.py (read-only preflight by default; --apply only
after review), then operations-help-source.py rollback-source with its source
backup. A later profile/source edit blocks rollback. Profile-only rollback never
deletes inserted content or shared history. Additional data cleanup requires
inserted-row hash/reference review; never delete by all result.items or restore
a broad database snapshot. Provider execution has now completed as recorded below.

Rollout-tool checks:31 PHP tests/324 assertions in isolated SQLite (including four
new profile-plan tests); seed operator PHP lint only, not a live PostgreSQL apply.
Python checks:five existing source-release tests, six two-file release tests,
two profile-rollback tests; backup shell syntax and public-check Python syntax
passed. Public HTTP capture/compare subsequently passed during the approved apply,
as recorded below.

## Applied Provider Receipt

Exact two-file source apply and transactional seed/profile merge passed. All old
profile IDs/order, paths, flags and modules were preserved. Read-only dependency
hashes and the two post-apply source hashes match the pinned manifest.
Environment, credential and ShopsBox token hashes remain unchanged.

| Canonical Path | Article | Hint | Tour |
| --- | --- | --- | --- |
| /owner/inventory | 50 | 38 | 15 |
| /owner/buyers | 51 | 39 | 16 |
| /owner/notifications | 52 | 40 | 17 |
| /owner/exchange | 53 | 41 | 18 |

Original overview tour5 and original tour revisions were not edited. The private
profile SHA after merge is5969ff495d92029901c03a2bf9c5eb15d48f1b210a4211a1195bc3a60515d03c.
The committed inserted-only/content/profile receipt is under
/srv/apps/sitewidget/runtime/help-operations-5c857a6/receipt.committed.json.

Actual HTTPS QA passed all13 catalogs and exact four new object mappings, all21
new step views, durable completion, idempotent completion ACK, stale-version409,
different-user isolation and four article read receipts. Only a synthetic actor
was used; its exact namespace was cleaned afterwards. Old customer history was
not modified. Public JSON compared exactly to the fresh pre-apply baseline,
modules only support, run1; canonical response SHA
976b36d717ba61d2f25114b99add7ab61f8f59b6c60b0a86f0fc7b83a10285f9.

Protected backup root /srv/backups/sitewidget/shopsbox-operations-help-5c857a6.
PG custom dump passed pg_restore --list; protected-before.tar.gz was downloaded
privately and verified SHA256
b94d366267e09bd0d9af20e8fc0ec4c48bc3ad0767d1867121f49855ce6d4af6.
Source/content/profile receipts archive SHA256
6e0013a4c8704339fec6bdcc3f72944123f3bb90e033aa848c9518d30bdf8184.
No schemas, bots, SMTP/SMS/chat messages, real1C connection, quotas or plans were
changed by this provider rollout. ShopsBox received provider READY and actual IDs
for its separate operations cutover.
