# Existing User Profile And UUID IDs

## Published Provider Changes

The standard SDK now reads the existing `_user` for support contacts, while
`supportContext` remains only the local account/store namespace. New embeds must
not create `supportUser`. Reading that old field is retained only for the rolling
upgrade of already deployed embeds; `api.setSupportContext(context, user)` removes
it and atomically updates `_user`, ordinary auth and API defaults. The capability
is `supportContextUser: true`.

For cached old clients, keep initial `_user` fields null and apply the account in
the script load callback only when that capability exists. Do not send private
profile data before checking the client. The existing scoped random chat visitor
stays separate from the external account ID; account ID alone does not open a chat.

SDK SHA256 d51140479ee77fcb401f66e7de63ddb88e39b995ea5e8ffb76202b315fbe4163.
CSS remains b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7.
The one-asset backup was downloaded and verified before application:
`/srv/backups/sitewidget/standard-user-20261208/before.tar.gz`, SHA256
82bcc3def602f61d1ba03be112c019f250ee60f371440bc5b61d3b78eab5f9f8.
No provider backend runtime, CSS, routes, CSP or secrets changed.

## Existing UUID Setting

Project14 uses the ordinary existing `is_uuid` checkbox, now0 ->1 by exact
single-field CAS. The existing UUID mapping protocol and unique index are unchanged. The
preflight found zero registered user progress rows, zero numeric user rows and
zero UUID mappings;50anonymous progress rows were preserved without conversion,
deletion or reset. Only two project14 query-cache keys were invalidated; there was
no global cache flush or settings change in another project.

Private full-row before receipt SHA256
b820cdf874c761fdf4827ccef70b0127263edf0858e6f64fea54c21abe3af775
was downloaded/verified before CAS. After receipt SHA256
9795e5d29eee60bfd291e84902811f8bac24640f787f09437f4402f8a0874a09
is also downloaded/verified. Both live cached flag readers report1. The operation
did not create user mappings or write history. Real account requests can create
their ordinary project-scoped UUID mapping later; no QA UUID is inserted in prod.

## Checks And Remaining Cutover

Six browser cases at320/390/1440 cover standard `_user` with UUID plus legacy
bootstrap compatibility: A/B/A, two stores, logout, delayed response isolation,
known contacts without prompts, removal of the deprecated property and avatar
fallback. Repeated with actual HTTPS SDK and browser-response SHA verification;
all provider APIs mocked, no chats/SMS/FCM sent. Twenty-one voluntary-contact
regressions pass. Existing UUID behavior unit1test/9assertions passes in isolated
SQLite. TypeScript diagnostics59 versus previous60; full typecheck is not green.

The first asset-hash test failure was fixture encoding: the mock HTML lacked a
UTF-8 declaration, so Chromium re-encoded the response body. The fixture now
declares UTF-8; it was not a production SDK mismatch. The initial8c candidate was
superseded by the finald511 build before publication.

ShopsBox cutover was subsequently completed and published in Git and production
as b7a954f. Its new bootstrap does not create `supportUser`: after compatible script
load it applies the persisted database UUID and contacts through the ordinary
`_user`, then refreshes catalogs once using the existing API. Old cached clients
do not receive the profile or automatically send the ready question.
Host596tests and the Chrome/Firefox submission-ACK-close-invitation flow passed
without duplicate sends. Account/store isolation is retained. Actual HTTPS host
bootstrap matches the reviewed local source, SHA256
87a4547dc77304e138304164302e419a7c963938f1c8cd2e4b20122427596d0a.

The separate storefront card reset was also published in the host UI package:
reset only the successfully added card to quantity0/variant placeholder; on
failure retain the selection, and retrying a lost response does not double-add.
Actual HTTPS storefront-purchase.js matches local SHA256
7bf6960f3d58fcd8bd3a9f2c0519caa8c0544739170db04290da91dea8e87f1f.
No SiteWidget runtime change implements that commerce behavior.

## First UUID Resolution Fix

A direct first-new-user test exposed cached negative UUID lookups. The old inner
query cache could preserve a missing row; racing first requests could also lose
the create step. The two existing source files now use an uncached UUID lookup
and the framework's atomic upsert with updates disabled, then read the existing
ID. This uses the existing UNIQUE(uuid,public_key), confirmed read-only on prod.
It does not change registered IDs, tables, the numeric-ID mode or project scope.

The first test originally covered an already registered row; the final regression
starts with no mapping and immediately repeats resolution, and passes1/9. An
isolated PostgreSQL database also processed300competing transactions from6clients
with zero failures and exactly one mapping, then was dropped. No test mapping was
inserted into production. Production still reported0project14mappings and the
same50anonymous progress rows before the fix was applied.

Published source hashes:
- UserUuid.php:647e098b9665725e59ec4085cde9237830c3ccfbccc5f20b27409e72edb0bec2
- Assistant.php:f1d21135da197a09b61fde9b1e66d5b259594d28322af06f50c6dbd0b50f7e9a

Both PHP syntax checks passed. Backup downloaded/verified before apply:
`/srv/backups/sitewidget/uuid-first-resolution-20261208/before.tar.gz`, SHA256
5b7d870b4032efee4fc34e2558aff89e6ddce5680700650160807e073b56c860.
The first SCP attempt disconnected; its successful retry was verified before
source application. SDKd511/CSS/config/env were protected and unchanged by this
two-file backend fix. No migration, history reset or business-message test ran.
