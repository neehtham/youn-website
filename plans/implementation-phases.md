# YOUN website V1 implementation phases

This plan expands the five phases in the [schema specification](../plan/srs.md#9-recommended-implementation-order). The [website requirements](../plan/requirements-youn-website.md) define the acceptance criteria. Updated 2 January 2027 after completing the fundraising, inquiries and feedback work.

| Phase | Status | Outcome |
| --- | --- | --- |
| 1. Foundation | Implemented | Account controls, bilingual drafts and audited publication |
| 2. Core CMS and media | Implemented | News, events, pages, reusable media and public galleries |
| 3. Settings and podcast | Implemented | Editable site settings and bilingual Unified episodes |
| 4. Fundraising, inquiries and feedback | Implemented | Campaigns, event donation opportunities and private submissions |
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
- [x] Group published news and programme photos into bilingual albums, excluding covers. Support keyboard and swipe navigation in expanded galleries.
- [x] Include feedback switches in the approved revisions of news, events and pages.
- [x] Publish programme start times, optional end times and bilingual locations. List upcoming and past programmes separately in date order. Retain older undated programmes under their own heading.
- [x] Allow one active news highlight. Show the deadline in the site time zone and remove the highlight at expiry while keeping the story published.
- [x] Manage ordered `NewsGalleryItem` records with bilingual alternative text and optional captions. Older news photos retain their URLs and approved order.
- [x] Track draft and published uses of shared covers, Editor.js library images, news photos and curated albums. Give each `GalleryAlbum` bilingual copy, a cover, a date, ordered images and a feedback switch.

**Acceptance check.** Automated tests cover event removal, countdown expiry, bilingual publication, approved gallery order and draft media privacy. The migration brings existing news photos into the gallery editor while preserving their published URLs.

## Phase 3 — Settings and Unified podcast

**Requirements** · ADMIN-005, DON-001, DON-004, FEEDBACK-001, POD-001–002

- [x] Give both admin roles immediate, validated settings changes through Spatie Laravel Settings.
  - **General** controls the site time zone and feedback switches by section.
  - **Donation** stores bilingual bank details, instructions, response-time text and the private donations inbox.
  - **Feedback** stores the private feedback inbox.
  - **Receipt** stores issuer details, receipt numbering prefix, permitted proof formats and upload size.
- [x] Manage the Unified introduction through the page with slug `podcast`. Give each episode a unique slug, bilingual title and description, reusable cover with bilingual alternative text, YouTube and Spotify links, and a feedback switch.
- [x] List published episodes newest first. Keep changes to shared cover descriptions pending until each affected episode is republished.
- [x] Make contact details, social profiles, site links, the main logo and About Us editable in settings. Preserve existing defaults and support both languages.
- [x] Sync Unified episodes from YouTube and Spotify on Fridays, preserve editorial changes and record automated publications.

**Acceptance check.** Confirm public settings take effect after saving and private inboxes never appear in public responses. Check episode previews, platform validation, publication order and cover access after withdrawal.

**Before launch.** Replace demo search links with official episode URLs and confirm the bank, inbox and legal details. Configure both inboxes and the bilingual inquiry response time before enabling email notifications. A missing inbox leaves the submission in Filament with a delivery error.

## Phase 4 — Fundraising, inquiries and feedback

**Requirements** · FUND-001–003, DON-002–006, FEEDBACK-001–003

- [x] Build standalone `FundraisingCampaign` records and `EventDonationOpportunity` records tied to published upcoming events. Require bilingual content and PDF proposals, dates, currency and a target. Campaigns require a cover. Programmes can include a cover on each donation opportunity.
- [x] Show progress, status and proposal downloads in the visitor’s language. Accept inquiries within the published schedule while manually open. Keep closed published initiatives visible and require an approved future deadline to reopen.
- [x] Let either admin role update verified amounts. Record the actor, time and previous and new values in `FundraisingProgressLog`. Preserve actual totals and percentages above the target.
- [x] Accept general donation inquiries in `DonationInquiry`, show the configured response timeframe after success and let staff review, resolve or reopen inquiries.
- [x] Associate campaign and event inquiries with the relevant initiative and enforce its opening rules on submission.
- [x] Accept `FeedbackSubmission` on enabled sections and individually enabled published news, events, pages and podcast episodes. Store the source, language and submission time. Provide private filtering and open or resolved status in Filament.
- [x] Accept feedback on individually enabled published gallery albums.
- [x] Accept feedback on individually enabled published campaigns.
- [x] Validate name, email and message for all inquiries and feedback. Throttle submissions, deter automated abuse, prevent refresh duplicates and save before sending email. Retain delivery errors for staff.

**Acceptance check.** Automated tests cover deadlines, manual closure and reopening, unpublished and replaced proposals, disabled feedback, refreshes, mail routing and delivery failures. Inquiry submissions leave verified totals unchanged.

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
