# Connection Tour Follow-Up

## Completed

- [x] Reproduce the supplied cleaned URL: only onboardingPath remains.
- [x] Confirm production previously could not restore any of the six offers from that cleaned URL.
- [x] Show an explicit project-choice notice and retain its unique configured admin tour on reload.
- [x] Refuse ambiguous, foreign, inactive or invalid explicit tour IDs.
- [x] Fix generic SDK launch consumption: an empty intermediate-page result cannot consume a pending manual launch.
- [x] Prove generic behavior on an unrelated customer fixture, not a ShopsBox special case.
- [x] Point connection step 106 at `[data-connection-copy]`, not a heading.
- [x] Shorten domain step 105 and the inline domain hint without changing domain rules.
- [x] Remove both disclosure wrappers; retain visible settings and visitor-data explanation.
- [x] Publish guarded SDK, three backend files and two step-record content changes.
- [x] Push source and final receipts to Git.

## Scope

The SDK has no site/project-specific exception. Existing tour sections specify
the URL, existing steps specify selectors. The admin's own native project picker
still enforces its own allowlisted admin routes. It is not a requirement imposed
on customer sites. No new customer-facing API, tour type, tour ID or widget was
introduced. Native admin recovery by path is accepted only for a unique active
tour; multiple configured tours are never guessed between.

The user confirmed that entering a project started the tour before this follow-up.
Thus the original complaint included unclear project selection, not evidence that
all launch paths were failing. The reload failure was independently reproduced.

## Checks

23 SDK unit tests passed. TypeScript remains at the prior 59 diagnostics with
zero added buckets; the entire historical project is not reported error-free.
Panel PHPUnit: 11 tests, 103 assertions. Connection view checks confirm visible
fields/explanation and a copy-action selector. Chrome 320/1440 passed all six tours
from list through project selection and reload. Firefox 390 passed all six with
the new copy-button selector. Provider APIs, logs and websocket calls were mocked.

Generic customer fixture: same-origin redirect drops query parameters, intermediate
page reloads, the visitor chooses a workspace, then an auto_start=false tour opens
once on its configured page. Chrome 320/1440 passed locally and with actual HTTPS
SDK assets. No real progress or business messages were sent.

Production PostgreSQL READ ONLY verification now restores all six cleaned URLs
and verifies continuation links for three existing projects. FPM timestamp
validation is enabled; no restart was used or required.

## Receipts

SDK before: `4d5ae52c7824b3ef3186166a48641af813332440a0487827293acd72b3621d4b`.
SDK after: `3bf579a5bc5ed9f771ed1197e32b0a05ac5dd9e8fa00954ddf084aa5d75952f0`.
SDK backup: `d93958202d67cc08d240b87485fe565c4f705b1474ad4ac5b2c1c02b019a7fb4`.
Backend backup: `9d429b40827491bb2938b0d8f4c618e758fe42d855500a00d86cfd6a3c3aed30`.
Two-step backup: `46575178058eec7f818eb331781bc72a44e7c2a0e9fd0cbd2369ea596bc334dd`.
All three backups were downloaded and SHA-verified before application.
The step update used full-row CAS. Only text on 105 and selector/text on 106 changed;
other steps, tour/section metadata and progress were unchanged in the transaction.
No reset, new tour, schema migration or permission/domain change occurred.
Final Firefox 390 connection-tour run passed with actual HTTPS SDK assets and
the new copy-button target; provider APIs and logs remained mocked.
