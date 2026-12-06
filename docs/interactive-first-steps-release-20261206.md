# Interactive first steps release - 2026-12-06

The ordinary public SiteWidget SDK now supports an optional interactive tour mode.
No separate ShopsBox runtime, project, launcher, support form or chat configuration
was introduced. Informational tours remain the default.

## Production

- Backend runtime source: cba6585 (includes 50a8b35 and 946aca3).
- Frontend runtime source: f69099eca451d19407317f7f914013622c243f33.
- Standard lib.js SHA256: 1d0c083f3dfb2264820b212861bd41457a03c32b74a3d92ce8c373684755f15f.
- Standard lib.css SHA256: b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7.
- Migration: only m261206_000001_interactive_onboarding; four additive columns.
- Exact release manifest: tools/release/interactive-manifest.json (11 runtime files).
- Existing project 14, tour 6, section 8, steps 24-27 activated by guarded CAS.
- Existing informational overview 5 and all other content/settings preserved.

Backup: /srv/backups/sitewidget/interactive-cba6585/before.tar.gz.
Downloaded and verified SHA256:
d9d64f880c50725ebf8659bcb303dc273d02ecf01eb93aad5e2e5717864fe3fd.
The backup contains a custom-format PostgreSQL dump verified by pg_restore --list,
the previous runtime files and protected environment snapshot. Keep it private.
Pilot before/after receipt: same backup directory, pilot-receipt.json; downloaded.

## Behaviour

Completion reads exactly one configured DOM state holder and a data-* enum after
reload or explicit SiteWidget.api.update(). It never reads form values. Missing,
duplicate or unknown state cannot complete a step. No action is clicked for users.
The first pending action blocks later steps. Action cards have no Next button.
Focusing a host editable field or the outer iframe hides the card and dim without
completing the action; it stays hidden on that step until a subsequent saved result,
reload or explicit replay. Missing visible targets suspend rather than navigate.

The initial release used session dismissal on X. The subsequent shared SDK fix
6cf1bd7 supersedes this: X hides only the current document; pending actions return
after back/reload. A separate explicit opt-out button suppresses future prompts
until manual restart, without completing the action. Existing viewed-instruction progress does not
substitute for current application readiness. This is not cross-device account
history. Old cached SDKs cannot receive interactive payloads without the explicit
interactive-v1 capability on onboardings, tooltip and allonboardings requests.

## Verification

- SQLite: 25 tests / 254 assertions, one PostgreSQL-only skip.
- Isolated PostgreSQL: 10 tests / 50 assertions including guarded rollback.
- Frontend readiness tests and all 13 launch regressions passed.
- Typecheck comparison: 62 baseline and current diagnostics, no increased buckets;
  existing unrelated errors remain, so this is not a clean repository typecheck.
- Live ordinary assets: interactive browser scenarios passed 320/390/1440.
- ShopsBox actual forms at 390: physical field clicks, input and real saves passed;
  pending review did not complete publication, published state completed once.
- Independent production SSR + live ordinary SDK/API, Firefox 390/1440: automatic
  first pending step, X/reload suppression and manual restart passed.
- Actual API and hashes passed; old SDK gate and public/auth URL scope passed.
- Final 109-row scoped audit: only tour 6 / section 8 / steps 24-27 changed after
  the separate copy review. One synthetic zero-progress API test row was removed;
  no owner progress, orders, stock, payments, messages or SMS were changed by QA.
- Environment, routing config, owner-help profile and custom14 CSS hashes unchanged.

The old /api/log_hover_hint 404 remains a separately reproduced baseline issue.
It predates this release; this report does not claim the entire site is error-free.

## Rollback

First run first-steps-pilot.php --rollback with the protected pilot receipt while
the interactive backend/schema are still installed. It refuses post-release edits.
Then interactive-source.py rollback-source with the source backup directory restores
the exact prior source and standard asset pair. Keep additive columns by default;
do not run the global migration queue or restore the whole database over live data.
Restore only the two affected table schema caches if schema changes are undone.

## Shared Lifecycle Follow-Up

Assets-only follow-up source 6cf1bd7 is deployed as standard lib.js SHA256
ad5bc5f9df25d26c5377cda2606515513dd878b1a3210885f5ed7ca0d1c16bc8;
CSS remains b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7.
No backend/schema/pilot rows or client settings changed in this follow-up.
See history-manifest.json and history-source.py for exact assets and
guarded rollback. Backup downloaded/verified:
2fe5e3fdba3773ab3991247f6e91e473cd5fd090a555b098bb1241e92b3e2ac7,
/srv/backups/sitewidget/interactive-history-6cf1bd7/before.tar.gz.

## Latest Footer And Client Configuration

The latest standard SDK runtime source is d849f5a (package 36feaaa), including
joint card/target placement, compact red-icon opt-out and the shared outline tab
icon in the resumption note. The opt-out label names the current configured tour.
Latest JS SHA256: 7a20c88f4d97cbe1baa7614daeea80d4883ceb39149357ab4a0fb548fdabaa98.
CSS SHA256 remains b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7.
See caption-manifest.json for the exact last two-asset delta. Its private backup,
/srv/backups/sitewidget/interactive-caption-d849f5a/before.tar.gz, was downloaded
and verified as d700cfda7062ec614f7da5236e5af1218880e92c8bc41a8c5e647aded86577ac.

A separately requested normal configuration correction scopes tour 6 to /owner
only: section 8 include_children=false and step selectors 24-27 are respectively
overview.details, overview.products, overview.appearance and overview.publication.
The generic SDK is unchanged for this client-specific configuration. Conditions,
mode, auto-start, text, IDs and progress were preserved. The CAS operator is
first-steps-overview-scope.php; full before/after receipt is private at
runtime/private/interactive-cba6585/overview-scope-receipt.json and downloaded.
Its rollback restores only those five fields and refuses post-change edits.
