# ShopsBox Short Intro Draft

- [x] Confirm existing SDK contract and native menu targets.
- [x] Prepare an independent informational tour, without reusing old progress.
- [x] Download and SHA-verify the scoped catalog backup before insertion.
- [x] Create inactive tour 25, section 33 and steps 108/109/110.
- [x] Assert all pre-existing project 14 catalog rows and history unchanged.
- [x] Verify flags/targets and that the actual tooltip API hides the inactive draft.
- [x] ShopsBox native three-stage workflow and demo controls ready (host 3b87ea5).
- [x] Joint browser QA at desktop/mobile sizes (reported by the host chat).
- [x] Coordinated host release and activation of 25; narrow deactivation of old 6.

Plan: `resources/onboarding/shopsbox-short-intro-v3.json`.
Operator: `tools/release/shopsbox-short-intro-v3.php`.

The initial draft was informational, auto_start=false, is_active=false,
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

During draft preparation, old tours 5 and 6 remained as they were. The later
coordinated cutover below disables 6 and leaves manual tour 5 unchanged.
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

## Coordinated Activation

The owner authorized activation, and the host chat subsequently reported production
READY at 3b87ea5e48e360c4179dd8aa8323f55ae12a3086. Host paired QA used the actual
HTTPS SDK SHA256 41de90e5b43234ce3edcbabd23219b691406a679082b01e3b390bef9f64f4412
and CSS b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7,
with the actual API fixture exported in a rolled-back transaction. Reported passing
viewports: Chromium 1440/390/320 and Firefox 390, height 700, accept and all three
steps including finish, with business writes intercepted.

Activation operator: `tools/release/shopsbox-short-intro-v3-activate.php`.
Exactly two committed field changes: 25.is_active=true and 6.is_active=false.
Tour 5, every other field in the three full rows, the steps, and the whole progress
hash stayed unchanged. No reset, history migration or deletion occurred.

The pre-cutover scoped snapshot was downloaded and SHA-verified before application:
`2b701db38766ca1cc023df30ff077f5e49b19fc88563dece9a2800873b59059c`.
Private file name: `shopsbox-short-intro-v3-cutover-before-20261210.json` in server
application runtime and the owner's external outputs. These files are not committed.

Final actual READ ONLY verification confirmed 25 active and gated, 6 inactive and
hidden even to the capable tooltip request, and old SDK requests do not receive 25.
Tour 5 remains active with auto_start=false. No messages, SMS, SDK changes, host
configuration changes or additional schema migrations accompanied this cutover.
Publication/indexation eligibility remains the responsibility of the host workflow.
