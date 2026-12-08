# Project Selection As A Real Tour Step

## Acceptance

- [x] A real required popup appears on the project page before any project is chosen.
- [x] Exact first-step copy: «Перейдите в нужный проект.»
- [x] No Next/close/opt-out shortcut on a valid required link step.
- [x] One project still requires a click; there is no automatic project choice.
- [x] Inside an already selected project, selection is not repeated.
- [x] Explicit replay works; moving steps did not reset existing history.
- [x] All six admin tours use normal section URLs, selectors and the editable step mode.
- [x] Ordinary Next steps and practical scenarios retain their behavior.
- [x] Schema, SDK, runtime and configuration published after verified backups.
- [x] Source and documentation pushed to Git.

## Correction

The earlier release preserved the launch through project selection but left the
first step bound to the project page. The blue native notice was not a tour
step. That did not satisfy the requested behavior and is now replaced by an
actual first section on the projects page.

The existing first-step IDs 85/89/93/96/101/104 were moved, not deleted or replaced.
Six root sections 27..32 were added to the same tour IDs 19..24; the total remains
23 steps. Project sections 21..26 keep only their working steps. First-step mode
is `target_link`, other steps remain `next`. No visitor progress row was rewritten.

The native project picker is the application's own UI. It emits ordinary links
and a selector; the SDK knows neither ShopsBox nor the admin's routes. Customers
can configure the same mode in their own section/step editors. The current mode
supports same-origin links with the next section's pathname and variable query
parameters, not arbitrary cross-origin routing or path-pattern inference.

## Verification

25 SDK unit tests passed. TypeScript: baseline/current 59 diagnostics, no added
buckets. Panel and onboarding PHPUnit: 29 tests, 186 assertions, one pre-existing
environment-specific skip. Old SQLite fixtures now apply existing migrations
before testing the new schema, removing their previous missing-column errors.

Headless Chrome 320/1440 passed all six tours: actual rendered project selection,
required first popup, reload, real link click, then remaining steps with no
duplicate selection. Firefox 390 passed the same six flows. A separate generic
customer fixture covers one/three choices, no auto-choice and explicit replay.
The required-link fixture initially lacked onboarding_id in section payloads;
its handoff failure was fixed in the fixture, and invalid IDs also fail safe.

Production API verification ran in a PostgreSQL READ ONLY transaction using
existing progress rows: six root payloads each contain one required step; six
project payloads contain no selection prompt. Missing navigation capability
excludes those six guides. The actual configured required step passes model
validation and can be saved through the normal editor.

Final Firefox 390 repeated all six flows using those production API payloads and
the actual HTTPS SDK, with response SHA verification. SSR pages and fresh catalog
counts are isolated fixtures; this was not control of the user's Firefox session.
All browser business/progress APIs and websockets were mocked, no real chats,
messages, notifications or OTPs were created.
Existing practical onboarding browser regressions also passed at 320/390/1440
for project 14. Invitation automatic/manual/decline/reload/accept/disabled
regressions passed at 390. Ordinary-step behavior remains opt-out from the new mode.
The editor offers the new navigation control only for informational tours; its
view test confirms practical tours retain their own completion controls. This
final view-only correction was deployed independently, with verified backup
`ef926e3a8a31157006668f2ba380f4d93b5383e60fe348b040f9f242d9400438`.

## Release

SDK SHA256: `41de90e5b43234ce3edcbabd23219b691406a679082b01e3b390bef9f64f4412`.
Widget CSS unchanged: `b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7`.
Own-site SDK loader cache version: `20261209-target-link`.

Full database/schema backup: `979c2da71bedfd178ca82d285b18875e16a46d4df9443512109f8d2f61273b34`.
SDK backup: `0972e950bf22c822050dc20e26f1154123c575b06cb1b994e1e30cc2ed927dbe`.
Eight-file runtime backup: `2c9bb585fab39e5685528ea291618e5360dbf17f4a906e7bb62c2af874d328b8`.
Six-tour configuration backup: `27cf2fae8af0f0bfd4e86fba9edfb2fdbdbf34fc66adfa0ab3be71a6e43f74a3`.
Every backup was downloaded and SHA-verified before application.

Migration 86 adds `sw_onboarding_steps.advance_on` with default `next`. Existing
step data (excluding the new default field) and progress hashes were unchanged.
Only that table's schema cache was refreshed. Runtime eight-file guard/lint and
protected-file checks passed. Configuration applied with full-row CAS; original
tour/section metadata and other steps were preserved, progress hash unchanged.
No global history reset, new guide ID, billing/domain/permission change, composer
autoload change, restart or firewall change was made.
