# New Client Activity

## Scope

- [x] Record allowlisted authenticated owner workspace page views.
- [x] Record form submissions and creation attempts without form contents.
- [x] Mark successful project/article/tour/hint/survey creation only after save.
- [x] Add summaries to the super-admin client list and a client timeline.
- [x] Exclude operators, super-admins, inactive users and foreign projects.
- [x] Collect only within 30 days of activation; retain events for 90 days.
- [x] Deduplicate repeated section views within 60 seconds; cap at 1,000 events per owner per rolling day.
- [x] Cascade delete events with the account; bounded cleanup in the existing expired-support cron.
- [x] Verify PostgreSQL migration up/down, grouping and FK cascade on an isolated database.
- [x] Verify Chrome 1440/390/320 and Firefox 390 report/empty state.
- [x] Production migration and guarded runtime publication.
- [x] Final production verification.

## Meaning Of Events

A view means the server returned the allowlisted page, not that the person read
it. No attention duration, replay, cursor movement, or form text is collected.
Redirected GETs, HEADs, AJAX polling, selector sessions and support messages are
not events. A page refresh can count again after 60 seconds.

The stored columns are user ID, authorized project ID (if available), fixed route,
event kind, fixed outcome, and server timestamp. No query string, URL fragment,
POST body, IP, email, password, OTP, chat text or content title is recorded.

An attempt is not automatically a successful creation. A creation outcome is
set explicitly by the existing controller after persistence. Other outcomes
describe only the response: the form displayed again or a redirect followed.
The first release tracks the core workspace sections and five creation flows;
it is not a general audit of all account/billing operations or API clients.

There is no historical reconstruction, registration replay or chat/notification
generation. Existing registration records within the 30-day window are eligible
for future events; their earlier activity is unknown.

## Verification

Targeted PHPUnit: 37 tests, 213 assertions, one existing conditional skip.
Full `tests/Unit` discovery remains blocked by the pre-existing
`SendFakeSupportConversationRepository` not implementing the current support
repository interface. This change does not modify that unrelated fixture.

Controller-hook tests confirm the page result is preserved even if event storage
is unavailable. Recording uses its own short transaction with PostgreSQL statement
and lock timeouts, skips unfinished business transactions, and rolls failures back.
There is no new public endpoint; reports inherit the existing
super-admin `admin/clients` access control. Account deletion uses a database FK.

## Release

Publication initially paused because SSH to the shared VPS closed before the login
banner. No schema or runtime changes occurred during that pause. The source guard first stopped
on mixed line endings; a normalized byte comparison verified all nine existing
candidate files against HEAD before accepting the captured baseline checksums.

No changes to SDK assets, tours, progress, `.env`, authentication or SMS
configuration are included.

After connectivity recovered, the guarded release applied the single migration
(86 to 87) and exactly 12 runtime files. The new table was initially empty;
existing client records, tour history, configuration and SDK files were not changed.
The runtime release verified PHP syntax, original permissions, public HTTPS
availability and protected-file checksums. No application or VPS restart was used.

Final production verification used a READ ONLY transaction: the activity report
and actual view rendered for every existing registration (one at check time),
the client-list aggregate query executed, and all seven affected controller
classes loaded successfully. No test business operation or activity was written.

Downloaded backups verified BEFORE any schema/runtime mutation:

- Runtime: `4b304c1c20e7d1af3e745083a796de5607c84079e3c6287571b38a9e3539df01`.
- PostgreSQL: `2613faedbcaac893187995856a065c5cf63ba93183f30bd6f9711153481102c6`.

Private server copies are under `/srv/backups/sitewidget/new-client-activity-20261209/`
and `/srv/backups/sitewidget/new-client-activity-db-20261209/`. They are not committed.
