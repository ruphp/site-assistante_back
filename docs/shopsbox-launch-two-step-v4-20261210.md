# Two-Stage Launch Draft

- [x] Prepare an independent two-step interactive version without rewriting 26.
- [x] Download and SHA-verify the scoped before snapshot.
- [x] Create inactive tour 27, section 35, steps 114/115.
- [x] Assert all old catalog and progress unchanged.
- [x] Export actual API fixture with transaction rollback and inactivity check.
- [x] Apply latest owner decision: no launch guide, never activate 27.
- [x] Disable 26 separately, preserving all history and menu tour 25.

Plan: `resources/onboarding/shopsbox-launch-two-step-v4.json`.
Uses existing `tools/release/inactive-onboarding-draft.php`; no SDK/runtime changes.

The host requested exactly appearance (theme/style/demo) -> publication
(name/subdomain/Publish). Account registration is outside launch. Only the two
appearance/publication completion markers are required, with the same existing
opaque onboarding context. Their target selectors remain the established root
CTA or launch.*.target control. Details is not a step or marker in this version.

Flags: inactive, auto_start=false, interactive, requires_before_step=true,
invitation_enabled=false, is_blur=false. Section /owner includes children and
ignores query matching. Close/editing-pause/native authorization behavior remains
unchanged. No target_link or forced confirmation is introduced.

Persisted theme/demo selections are not reset. If appearance is already done,
the new guide starts at publication. The host must not manufacture pending just
to show step one. Versioned host offer eligibility must not silently reuse the
spent 26 offer or clear SDK private storage. No account, identity or history reset
is authorized or required by this release.

Draft insertion passed actual model validation and full catalog/history checks.
Before snapshot was downloaded and SHA-verified before insertion:
`18b88326b6630af3fe9bb8657102595adf94af80a0ba6f37e790420fe5b9eb19`.
Server private runtime file:
`inactive-onboarding-shopsbox-launch-two-step-v4-20261210-before.json`.
External backup/receipt: workspace outputs/shopsbox-launch-two-step-v4-*-20261210.json.
Plan digest: `3a90cffb9b03b29c473ce55a4c99176d1693bed6b6a73378d959b76a500b3335`.

Actual API fixture is workspace outputs/shopsbox-launch-two-step-v4-api-fixture.json,
1305 bytes, SHA256 `0376e9b813fb29a37160315f6eb0f2165bde2134ffbb8b16826896b3d2690180`.
Its wrapper's data field is the API array. Temporary visibility and synthetic
progress were rolled back, followed by verification that 27 remained inactive
and no progress persisted. No real visitor, host claim, message or SMS was created.

## Cancelled Launch Guide

Before any activation, the owner explicitly changed the decision: no launch guide
is needed for the two native stages. Tour 27 therefore remains an inactive draft,
not deleted or enabled. The native host workflow can continue independently.
No additional guide activation or guide QA is pending on the provider side.

The provider disabled only 26.is_active, with downloaded verified backup and a
full-row CAS. Tours 5, 6 and 25 and all history were preserved. Final actual
READ ONLY check confirmed flags 5=true, 6=false, 25=true, 26=false, 27=false,
and capable tooltip calls for 6/26/27 all return an empty array.

Retirement backup SHA256:
`abf5191782a81b502f9b53e141e3892386053e41824a20460ccbc639caffaa16`.
Private server runtime file:
`onboarding-activation-shopsbox-launch-v3-20261210-disable-before.json`.
External backup/receipt: outputs/shopsbox-launch-v3-disable-*-20261210.json.
No user, visitor, identity, progress or support reset accompanied this retirement.
