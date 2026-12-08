# Account Scope And Admin Tour Launch

## Checklist

- [x] Ordinary embeds use only `publicKey` and the existing `_user` profile.
- [x] Remove `supportContext: null` from both connection-code generators.
- [x] Remove the mandatory opaque-key instruction from the connection page and current user guide.
- [x] Automatically isolate browser-local support state by project and account ID; anonymous state stays separate.
- [x] Preserve deployed explicit legacy contexts without deleting or merging conversations.
- [x] Account changes use the existing `api.auth(user)`, not another customer-facing API.
- [x] Preserve native admin tour launch through project selection for all six section tours.
- [x] Restrict continuation to an active admin-widget tour and its configured allowlisted section.
- [x] Fix unreadable mobile admin links overridden by UIkit, including highlighted tour targets.
- [x] Publish guarded SDK and eight backend files after verified backups.
- [x] Verify actual HTTPS assets and push source commits.

## Verification

SDK unit tests: 21 passed, including automatic account scope, logout, project
separation, compatibility, matching-actor legacy migration and blocked storage.
Browser support checks: nine contexts at 320/390/1440, ordinary `_user` and both
legacy formats. Voluntary-contact regressions: 21 scenarios passed.
TypeScript diagnostics remain 59 versus baseline 59; no new diagnostic buckets.
The entire historical TypeScript project is not error-free.

Backend targeted suite: 16 tests, 116 assertions. Native redirect tests cover all
six routes, invalid/foreign/inactive tours and allowlisted destinations. No
project is silently selected, no arbitrary query parameters are forwarded.
Browser tests start from the real SDK list, follow a real local HTTP 302 using
native controller-generated redirect headers, select a project from actual
rendered project cards and complete every step. Provider APIs and progress writes
are mocked; no real messages, OTPs, notifications or history writes occur.

A broader old interactive-tour suite has eight errors from missing
`requires_before_step` in its SQLite fixture and one skipped test. It is not
reported green. No production schema is changed by this release.

## Release Guards

SDK before: `44150bdfbf9866f349ae5a8c2bffed794a448b732b629076079d551356d4c3aa`.
SDK candidate: `4d5ae52c7824b3ef3186166a48641af813332440a0487827293acd72b3621d4b`.
Widget CSS unchanged: `b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7`.
SDK backup downloaded and verified: `4e07fdc7665831298029ae9c7976c8ffb53a8a285802d829441692b7017a4367`.

Initial backend guard stopped before application because Params.php used mixed
line endings. Captured live source was compared to Git HEAD after newline
normalization and matched; its exact hash was added to the guarded baseline.
The initial six-file backup remains unused; the final package also includes the
mobile contrast correction and stylesheet cache version.
The v2 eight-file preparation was also not applied: after the independent SDK
publication, a fresh v3 protected-file snapshot was prepared, downloaded and
verified rather than weakening the guard for the changed SDK asset.
Final backend backup SHA256: `b40cb771322b6b6b33874555098d237be9d1d815ddf0aa32d9fa4bea146b3205`.
Eight files applied with exact manifest hashes, PHP lint and original permissions;
secrets/configuration/widget CSS and other protected files unchanged. No DB migration.
Production native controller/view verification in a PostgreSQL READ ONLY
transaction passed six redirects and continuation cards for three existing
projects. It did not impersonate a browser login or create a session.
Nine browser support cases also passed using the actual HTTPS SDK with response
SHA verification, while provider APIs remained mocked.
All six list-launched tours also passed in Firefox 390 with the actual HTTPS SDK,
local native-rendered pages, mocked provider APIs and no real progress writes.
The mobile contrast check asserts the actual highlighted menu text color.
Public production HTTPS returns 200 after publication.
Backend runtime commit: `21fb344`. SDK source commit: `b01e214`.

## Remaining CMS Audit

Published WordPress/Joomla/OpenCart 0.3.0 sources pass ID/name/email but do not
emit `_user.phone`. This is a separate module gap, not a reason to require
`supportContext`. Modules and published archives are not changed by this release.
No live CMS installation tests are claimed. Further audit items include inline
JSON escaping and the configured websocket endpoint.
