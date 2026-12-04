# ShopsBox Operations Help: Local Candidate

Not published. No production key14/profile/content/tariff changes. This candidate
must wait for ShopsBox READY and final release review. Existing one-project
help-only integration and immutable SDK a24ac6 are reused; no new SDK or account.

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
