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
- [ ] Production migration and guarded runtime publication.
- [ ] Final production verification.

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

Publication is pending because SSH to the shared VPS closes before the login
banner. No schema or runtime changes were applied. The source guard first stopped
on mixed line endings; a normalized byte comparison verified all nine existing
candidate files against HEAD before accepting the captured baseline checksums.

No changes to SDK assets, tours, progress, `.env`, authentication or SMS
configuration are included. Backups must be downloaded and SHA-verified before
schema or runtime changes.
