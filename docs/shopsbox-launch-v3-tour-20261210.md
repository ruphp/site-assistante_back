# ShopsBox Initial Launch Tour

- [x] Agree optional interactive contract and exact targets with the host chat.
- [x] Create and verify an inactive draft: tour 26, section 34, steps 111/112/113.
- [x] Preserve every existing project catalog record and all progress.
- [x] Export the actual API fixture in a rolled-back transaction.
- [ ] Host markup and once-offer claim published.
- [ ] Paired native root/form, close/resume and viewport QA.
- [ ] Coordinated activation after actual host READY.

Plan: `resources/onboarding/shopsbox-launch-v3.json`.
Operator: `tools/release/inactive-onboarding-draft.php`.

This is distinct from optional informational menu tour 25. Tour 26 assists the
native details -> appearance -> publication workflow. It remains inactive with
auto_start=false, interaction_mode=interactive, invitation_enabled=false,
requires_before_step=true, is_blur=false. Section /owner includes its descendants,
ignores query matching, and contains exactly three steps. No target_link is used.

## Host Contract

The host supplies a single SSR marker for each data-launch-stage value details,
appearance, publication on every relevant root/form page. Each marker has
data-launch-state=pending|done and the same opaque data-onboarding-context.
Only persisted native server state can set done. No status is inferred from clicks,
form submissions before success, indexation requests, moderation, or SDK history.

Targets use the corresponding overview card's direct a.button CTA on /owner and
the corresponding launch.*.target control on forms. Exactly one target must be
visible per current step. The host accepted details on the description textarea,
appearance on the theme select or style radio fieldset (never both simultaneously),
and publication on the actual Publish button. No full form or heading is targeted.

The existing beforeStep subscription must also handle 26. The host's own CSRF
once-offer claim opens 26 once when native v3 is incomplete, after identity/bootstrap
is ready. Repeated explicit by-ID calls are not a resume mechanism: they would
reset the SDK's dismissed state. Normal SDK session restoration handles native
page transitions. A manual root button may restart the guide explicitly.

Interactive steps have a close button and pause while editing a form. Closing,
unknown state, errors or skipping do not block native CTAs or replace business
authorization. Invitation settings are ignored for interactive tours; no new
confirmation or fictional capabilities.interactive flag is introduced.

The host agreed to defer optional tour 25 from the first successful Publish SSR
to a subsequent owner GET, avoiding overlap while 26 resolves all-done. No private
SDK storage keys are read, and no nonexistent tourComplete event is assumed.

## Draft Verification

Model validation passed on the actual schema, including interactive completion
conditions. The insertion transaction compared the complete old project catalog
and the whole progress hash before/after; only the new inactive tour, section and
three steps were inserted. Tours 5, 6 and 25 and their history remain unchanged.

Scoped backup was downloaded and SHA-verified before insertion:
`213df8400059794851448484843e07c956c3b285654e556c167bbc95bc247898`.
Server private runtime file:
`inactive-onboarding-shopsbox-launch-v3-20261210-before.json`.
External backup/receipt: owner's workspace outputs/shopsbox-launch-v3-*-20261210.json.
These are not committed. Plan digest:
`c47c5bd8ca2926224b66e5461693d7ccd6578ec5ec2adaf6939680d563123d46`.

Actual API fixture (1642 bytes, including UTF-8 output BOM) is in workspace
outputs/shopsbox-launch-v3-api-fixture.json, SHA256
`df31546d40f763decefea863f737f025035429b6150f529aca6bb61371be9f23`.
Its wrapper's data field is the API array. The export temporarily enabled the
draft only within an uncommitted transaction, captured the actual controller
response, rolled back both flag and synthetic progress, then verified the draft
remained inactive and progress count unchanged. It was never visible externally.

Use the existing standard SDK JS
41de90e5b43234ce3edcbabd23219b691406a679082b01e3b390bef9f64f4412 and CSS
b3d308a87aefbd751c6418207acb58c7f4fbd094af2391476b7d5dd9767c71a7.
No SDK/runtime deployment, identity change or migration was needed. No messages,
SMS or real business operations were generated. End-to-end native browser QA
remains a host release gate, not a result of draft/model verification.
