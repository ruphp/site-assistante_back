# ShopsBox Short Intro Draft

- [x] Confirm existing SDK contract and native menu targets.
- [x] Prepare an independent informational tour, without reusing old progress.
- [x] Download and SHA-verify the scoped catalog backup before insertion.
- [x] Create inactive tour 25, section 33 and steps 108/109/110.
- [x] Assert all pre-existing project 14 catalog rows and history unchanged.
- [x] Verify flags/targets and that the actual tooltip API hides the inactive draft.
- [ ] ShopsBox native three-stage workflow and demo controls ready.
- [ ] Joint browser QA at desktop/mobile sizes.
- [ ] Coordinated host release and activation of 25; narrow deactivation of old 6.

Plan: `resources/onboarding/shopsbox-short-intro-v3.json`.
Operator: `tools/release/shopsbox-short-intro-v3.php`.

The draft is informational, auto_start=false, is_active=false,
invitation_enabled=true and requires_before_step=true. Its sole section is
`/owner`, without children or query matching. All three steps use `next`, not
interactive completion or target_link. Targets are the actual menu links for
appearance, products, and store settings, not the whole sidebar or headings.

The product copy describes the planned v3 demo controls; this draft must remain
inactive until ShopsBox implements and verifies those capabilities. There are
no additional steps on individual demo action buttons.

The native host owns the mandatory three-stage workflow, authorization guards,
persisted completion, unlock condition and once-only optional offer. SiteWidget
does not infer publication state from tour completion. Existing beforeStep and
onboardingInvitation capabilities suffice. Host metadata must select 25 before
activation, with the normal automatic trigger option. Manual launches remain
direct. Do not copy or reset old 5/6 progress.

Old tours 5 and 6 remain as they were. Disabling 6 and the final disposition of
manual tour 5 require coordinated cutover; no changes were made to them here.
No SDK, runtime source deployment, schema migration, messages or notifications
were part of this draft insertion.

Private scoped before snapshot SHA256:
`70ee37703476c029564ba0f1de056805ddbe885755f8552cb6af9d842306f498`.
The server copy is in application runtime, mode 0600, named
`shopsbox-short-intro-v3-before-20261210.json`; a verified external copy and the
creation receipt are in the owner's workspace outputs with the same date.
These are not committed. The inserted plan digest is
`859df6b44f06573b09fe97c5897cd4ff00b03deb9f744b9c2d06a661a4419ec3`.

Model validation passed on the actual schema. Final verification used a READ
ONLY transaction: correct three selectors and flags, `/tooltip` returns an empty
list for disabled 25, and no progress rows for 25. This is configuration/API
verification, not a claim that the new native workflow or its browser flow is ready.
