# ShopsBox Initial Launch Tour

- [x] Agree optional interactive contract and exact targets with the host chat.
- [x] Create and verify an inactive draft: tour 26, section 34, steps 111/112/113.
- [x] Preserve every existing project catalog record and all progress.
- [x] Export the actual API fixture in a rolled-back transaction.
- [x] Host markup and once-offer claim published (1546c4b).
- [x] Paired native root/form, close/resume and viewport QA (host report).
- [x] Coordinated activation after actual host READY.

Plan: `resources/onboarding/shopsbox-launch-v3.json`.
Operator: `tools/release/inactive-onboarding-draft.php`.

This is distinct from optional informational menu tour 25. Tour 26 assists the
native details -> appearance -> publication workflow. Its initial draft was inactive with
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

## Live Activation

Host READY: 1546c4b6db11c29338376c8b9347458c29cb4376. Host reported the full
0/3 through 3/3 workflow passing on Chrome 1440/390/320 and Firefox 390 at height
700 with the actual standard SDK and fixture above. Coverage included root,
settings, theme, style, publication, close/reload without reopening, manual replay,
form reload resume, a single claim, and deferred offer 25 after publication.
Provider APIs, progress, support and WebSockets were intercepted during browser QA;
native business writes used only the isolated local host server. Host full PHP
suite: 743 tests/4336 assertions. Final actual HTTPS host assets matched its release.

After that READY, `tools/release/activate-onboarding-draft.php` changed only
26.is_active to true. Full-row CAS covered every project 14 tour and the selected
section/steps. The post-update snapshot matched exactly that one field change;
the whole progress hash was unchanged. Tours 5, 6 and 25 were not modified.

Downloaded and SHA-verified activation backup before mutation:
`99a4d2f0970363390ecd69ca55642bee9bfcca2cdd6036d2dc52777af8c14e2c`.
Private server runtime file:
`onboarding-activation-shopsbox-launch-v3-20261210-before.json`.
The external backup and receipt are in workspace outputs/shopsbox-launch-v3-activation-*-20261210.json,
not committed.

Final actual READ ONLY catalog/API check: 5 active, 6 inactive, 25 active, 26
active with interactive/auto_start=false/invitation=false/requires_before_step=true/
is_blur=false, exactly three active steps; 6 remains hidden and old SDK requests
cannot retrieve 26. No positive tooltip request for a new visitor or host once
claim was made during this check, so the owner's first offer was not consumed.
No account or progress reset, additional migrations, SDK deployments, identity
changes, messages, SMS or business POSTs accompanied activation.

## Account-First Copy Follow-Up

After host READY 07c51fb2f3b0a93af6bf99429e055c4176348939 and its paired QA,
two text fields were updated by `tools/release/onboarding-step-copy.php` using
`resources/onboarding/shopsbox-launch-v3-account-copy.json`:

- 111: «Укажите данные владельца аккаунта и сохраните их»
- 113: «Укажите название магазина, проверьте адрес и нажмите «Опубликовать»»

Both strings intentionally have no final period, matching the host candidate.
Step 112 is unchanged. The current plan JSON now carries these strings; the
earlier creation plan digest above remains a historical record, not its new hash.

The host reported full candidate coverage with 747 tests/4369 assertions and
Chrome 1440/390/320 plus Firefox 390 at height 700, using the actual SDK and these
exact candidate texts. Legal information reminder uses a native dismissible
constructor notice linked to system pages; no fourth step was appended to 25.

Before-copy catalog snapshot was downloaded and SHA-verified before the text CAS:
`28d0be1a25483d84835fa90066b03f47f1820c13f9d4fdc3b7535132421b352d`.
Private runtime name: `onboarding-step-copy-shopsbox-account-first-20261210-before.json`.
External backup/receipt/live-check names begin with outputs/shopsbox-launch-v3-account-copy-.
Full-row catalog assertions confirmed that only the two texts changed and the
whole progress hash remained identical. Final READ ONLY verification confirmed
all three strings and unchanged activation flags: 5=true, 6=false, 25=true, 26=true.

No account/reset/claim/identity/support changes were made by the provider. A local
source probe with actual fixture 26 also confirmed that count_viewed=2 and
start_step=2 do not override SSR pending/done state, and even stale finished=3
returns to step 111 when all three native states are pending. This does not erase
the old raw viewing history; replay eligibility belongs to the host's separately
authorized store-scoped native reset and offer claim.

## Retirement By Owner Request

The latest owner decision removed the launch guide entirely while the native
workflow is being reduced to two stages. The provider disabled only 26.is_active
using `activate-onboarding-draft.php` with DESIRED_ACTIVE=0. The helper uses a
separate disable backup name and validates the expected current state before CAS.

Backup was downloaded and SHA-verified before mutation:
`abf5191782a81b502f9b53e141e3892386053e41824a20460ccbc639caffaa16`.
All other project tour fields and the whole progress hash remained unchanged.
New two-step draft 27 was already created, but remains inactive and is not deleted.
Final actual READ ONLY verification confirmed 5=true, 6=false, 25=true, 26=false,
27=false, with 6/26/27 hidden even to fully capable tooltip calls. Menu tour 25,
identity, support bootstrap and every user's history were not changed.
