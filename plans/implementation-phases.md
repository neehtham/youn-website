# YOUN website V1 implementation phases

This plan expands the five phases in the [schema specification](../plan/srs.md#9-recommended-implementation-order). The [website requirements](../plan/requirements-youn-website.md) define the acceptance criteria. Status reflects commit `cf74660` on `feat/v1-phase-1-foundation`. Checkboxes distinguish work present at that revision from work still to deliver.

| Phase | Status | Outcome |
| --- | --- | --- |
| 1. Foundation | Implemented | Account controls, bilingual drafts and audited publication |
| 2. Core CMS and media | Partially implemented | News, events, pages, reusable media and public galleries |
| 3. Settings and podcast | Original scope implemented | Editable site settings and bilingual Unified episodes |
| 4. Fundraising, inquiries and feedback | Planned | Campaigns, event donation opportunities and private submissions |
| 5. Company receipts | Planned | Proof review, numbered PDFs and private downloads |

## Phase 1 — Foundation

**Requirements** · ADMIN-001–004, LANG-001–002, PUB-001–003

- [x] Restrict Filament to enabled Admins and Super Admins. Reserve account management and publication for Super Admins. Protect the last active Super Admin against removal, disabling or demotion.
- [x] Store English and Dhivehi together using Javaabu Translatable. Support `/en` and `/dv` routes, right-to-left layouts and Faruma for Thaana text.
- [x] Let editors preview saved drafts. Require complete translations before publication and keep the approved snapshot visible while revisions are pending.
- [x] Record the actor, time, action and snapshot in `publication_logs` on publication, republication and withdrawal.

**Acceptance check.** An Admin can preview an edit but cannot publish it through the panel or a direct request. A Super Admin can publish both translations together and withdraw them without deleting the draft.

## Phase 2 — Core CMS and media

**Requirements** · EVENT-001–002, NEWS-001–003, GALLERY-001–002

- [x] Edit events, news and pages in Filament using Editor.js. Render approved content, images and galleries in both languages.
- [x] Support standalone news and optional event associations. Preserve affected stories when an event is removed, withdraw them from public view and flag them for review.
- [x] Show recent news on the homepage, related stories on event pages and editorial status in Filament.
- [x] Introduce `MediaAsset` and `MediaAssetUsage` for podcast covers during Phase 3. Track draft and published uses separately and block deletion while referenced.
- [ ] Complete event dates, location, upcoming and past listings, and remaining per-item feedback controls.
- [ ] Allow one active news highlight. Use the site time zone for its countdown and leave the article published when the highlight expires.
- [ ] Implement ordered `NewsGalleryItem` records with bilingual alternative text and optional captions. Keep each gallery specific to its story.
- [ ] Extend shared media tracking to CMS covers and inline images. Add `GalleryAlbum` with localized metadata, cover, date and ordered images.

**Acceptance check.** Verify event removal preserves stories, the countdown expires on time, and published galleries retain their approved order while drafts change. Guests must be unable to retrieve draft-only media.

## Phase 3 — Settings and Unified podcast

**Requirements** · ADMIN-005, DON-001, DON-004, FEEDBACK-001, POD-001–002

- [x] Give both admin roles immediate, validated settings changes through Spatie Laravel Settings.
  - **General** controls the site time zone and feedback switches by section.
  - **Donation** stores bilingual bank details, instructions, response-time text and the private donations inbox.
  - **Feedback** stores the private feedback inbox.
  - **Receipt** stores issuer details, receipt numbering prefix, permitted proof formats and upload size.
- [x] Manage the Unified introduction through the page with slug `podcast`. Give each episode a unique slug, bilingual title and description, reusable cover with bilingual alternative text, YouTube and Spotify links, and a feedback switch.
- [x] List published episodes newest first. Keep changes to shared cover descriptions pending until each affected episode is republished.
- [ ] **Requested extension after the baseline commit.** Make contact details, social profiles, site links, the main logo and About Us editable in settings. Preserve existing defaults and check both languages wherever those values appear.

**Acceptance check.** Confirm public settings take effect after saving and private inboxes never appear in public responses. Check episode previews, platform validation, publication order and cover access after withdrawal.

**Before launch.** Replace demo search links with official episode URLs and confirm the bank, inbox and legal details. The feedback forms and receipt workflows belong to Phases 4 and 5.

## Phase 4 — Fundraising, inquiries and feedback

**Requirements** · FUND-001–003, DON-002–006, FEEDBACK-001–003

- [ ] Build standalone `FundraisingCampaign` records and `EventDonationOpportunity` records tied to published upcoming events. Require bilingual content and proposals, dates, currency, target and cover details.
- [ ] Show progress, status and proposal downloads in the visitor’s language. Stop inquiries at the deadline or manual closure. Keep closed published initiatives visible and require a future deadline to reopen.
- [ ] Let either admin role update verified amounts. Record the actor, time and previous and new values in `FundraisingProgressLog`. Preserve actual totals and percentages above the target.
- [ ] Accept general, campaign and event inquiries in `DonationInquiry`. Retain the relevant initiative and show the configured response timeframe after success.
- [ ] Accept `FeedbackSubmission` only for enabled sections or items. Store the source, language and submission time. Provide private filtering and open or resolved status in Filament.
- [ ] Validate name, email and message. Throttle submissions, deter automated abuse, prevent refresh duplicates and save before sending email. Retain delivery errors for staff.

**Acceptance check.** Exercise deadlines, closed initiatives, disabled feedback, repeat refreshes and failed mail delivery. Verify the correct inbox receives each submission and that inquiries never count as payments.

## Phase 5 — Company receipts

**Requirements** · RECEIPT-001–003

- [ ] Collect company, contact and offline donation details in `ReceiptRequest`. Allow general donations and published current or past initiatives. Validate payment proof against receipt settings and store it privately.
- [ ] Allow both admin roles to review requests. Reserve verification, rejection with a reason, generation and link reissue for Super Admins. Record the actor and time and notify the requester.
- [ ] Generate one uniquely numbered `DonationReceipt` PDF per verified request using issuer, company, donation and issue details. Keep fundraising progress independent.
- [ ] Email a private 30-day link. Store only the token hash in `ReceiptDownloadToken` and serve the associated PDF through `/receipts/download/{token}` with private, no-store caching. Reissue links without duplicating receipts.

**Acceptance check.** Reject unverified generation and invalid or expired tokens without revealing request details. Confirm authorized staff retain PDF access after link expiry.

## Verification across phases

- Test role boundaries, draft privacy and bilingual validation with Pest. Check migrations against both a fresh database and existing data.
- Build the frontend and review mobile and desktop layouts in English and Dhivehi, including keyboard navigation, dates, amounts and alternative text.
- Verify the public and Filament flows through the existing Lerd LAN forward over Tailscale. Check that navigation, uploads, images and downloads remain on the forwarded origin.
