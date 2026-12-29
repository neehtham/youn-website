# Youn Website V1 — Software Requirements & Schema Specification (SRS)

- **Status:** Draft for review
- **Aligned with:** `plan/requirements-youn-website.md` (V1 Requirements)
- **Target Stack:** PHP 8.4, Laravel 13, Filament 5, Inertia 3, Vue 3, MySQL

---

## Core Packages & Architecture

- **Translations (`javaabu/translatable`):** Use the JSON strategy (`IsJsonTranslatable`, `$table->jsonTranslatable()`), keeping English (`en`) in base columns and Dhivehi (`dv`) in the `translations` JSON column so each content record has one shared publication state, slug, and foreign keys.
  - Set `'lang_suffix_should_fallback' => false` in `config/translatable.php` and always read public content with `fallback: false` (or from locale-keyed published snapshots).
  - Block publishing unless every required `en` and `dv` field is populated (`LANG-001`).
  - Prefix public routes with `{locale}` (`en` | `dv`), serve `dir="rtl"` for `dv` and `dir="ltr"` for `en`, and share `alternateUrl` for switching to the equivalent page in the other language (`LANG-002`).
- **Media (`spatie/laravel-medialibrary` v11):** Store all uploaded images, proposals, payment proofs, and generated receipt PDFs on the private `local` disk and stream them through authorization-checked controllers.
- **Settings (`spatie/laravel-settings`):** Store global, donation, feedback, and receipt settings in the `settings` table. Settings take effect immediately on save without a separate publication step.
- **Rich Content (`athphane/filament-editorjs`):** Store bilingual Editor.js JSON documents (`en` and `dv`) normalized via `ContentDocument`.
- **Navigation (`spatie/laravel-menu`):** Optional menu builder for bilingual header and footer navigation.
- **Receipt PDFs:** Use a Chromium/HTML-capable PDF generator (e.g. `spatie/laravel-pdf` or mPDF) rather than DomPDF if Dhivehi/Thaana glyphs may appear on receipts.

---

## Shared Schema Conventions

### 1. Translatable Columns (`$table->jsonTranslatable()`)
Every table marked **Translatable** adds:

| Field        | Type   | Required | Description                                                          |
| ------------ | ------ | -------- | -------------------------------------------------------------------- |
| lang         | string | yes      | Primary language code (default `'en'`)                               |
| translations | json   | no       | Secondary locale map, e.g. `{"dv": { ... }}`                         |

Columns marked *(translatable)* in the tables below store English in the column and Dhivehi in `translations.dv.<column>`.

### 2. Draft & Published Revision Columns
Every **Publishable** table stores editable draft state in its regular columns and freezes public state on Super Admin approval:

| Field               | Type      | Required | Description                                                                 |
| ------------------- | --------- | -------- | --------------------------------------------------------------------------- |
| published_snapshot  | json      | no       | Frozen EN + DV fields, Editor.js blocks, and media references served live   |
| published_at        | timestamp | no       | Active publication date/time; `null` means unpublished                      |
| has_pending_changes | boolean   | yes      | `true` when edits are saved to an already-published record (default `false`) |

Editing a published record updates only the draft columns/relations and sets `has_pending_changes = true`; visitors continue seeing `published_snapshot` until a Super Admin publishes the revision.

---

## 1. Access Control & Audit

### `users`
Extends Laravel's default `users` table for Admin and Super Admin access (`ADMIN-001`, `ADMIN-002`).

| Field             | Type      | Required | Description                                                      |
| ----------------- | --------- | -------- | ---------------------------------------------------------------- |
| id                | bigint    | yes      | Unique identifier                                                |
| name              | string    | yes      | Display name                                                     |
| email             | string    | yes      | Unique email address                                             |
| email_verified_at | timestamp | no       | Email verification timestamp                                     |
| password          | string    | yes      | Hashed password                                                  |
| role              | string    | yes      | Enum: `admin` or `super_admin` (replaces `is_content_admin`)     |
| disabled_at       | timestamp | no       | Non-null disables sign-in and invalidates admin access           |
| remember_token    | string    | no       | Session remember token                                           |
| timestamps        | timestamp | yes      | `created_at`, `updated_at`                                       |

**Rules:**
- Only `super_admin` users can access user management, publish/unpublish content, or verify/reject/generate receipts.
- Demoting, disabling, or deleting a Super Admin runs inside a DB transaction locking active Super Admin rows (`lockForUpdate()`) and refuses the action if it would leave zero active Super Admins.

### `publication_logs`
Immutable audit log for all publish, republish, and unpublish actions (`ADMIN-004`).

| Field            | Type      | Required | Description                                                  |
| ---------------- | --------- | -------- | ------------------------------------------------------------ |
| id               | bigint    | yes      | Unique identifier                                            |
| publishable_type | string    | yes      | Morph class of the publishable model                         |
| publishable_id   | bigint    | yes      | Morph ID of the publishable model                            |
| action           | string    | yes      | Enum: `published`, `republished`, `unpublished`              |
| actor_id         | bigint    | yes      | Foreign key to `users.id` (acting Super Admin)               |
| snapshot         | json      | no       | Copy of the snapshot published or removed                    |
| occurred_at      | timestamp | yes      | Timestamp of the action                                      |

---

## 2. Core Content

### `events`
Informational events and programmes (`EVENT-001`, `EVENT-002`). **Translatable**, **Publishable**, **Soft Deletes**.

| Field                | Type      | Required | Description                                                        |
| -------------------- | --------- | -------- | ------------------------------------------------------------------ |
| id                   | bigint    | yes      | Unique identifier                                                  |
| title                | string    | yes      | Event title *(translatable)*                                       |
| slug                 | string    | yes      | Unique URL identifier                                              |
| summary              | text      | yes      | Short summary for cards and listings *(translatable)*              |
| content              | json      | yes      | Editor.js document *(translatable)*                                |
| starts_at            | timestamp | yes      | Event start date and time (evaluated in site timezone)             |
| ends_at              | timestamp | no       | Optional end date and time (`>= starts_at`)                        |
| location             | string    | yes      | Venue or online-location description *(translatable)*              |
| cover_media_asset_id | bigint    | no       | Nullable FK to `media_assets.id` (`nullOnDelete`)                  |
| feedback_enabled     | boolean   | yes      | Per-item feedback toggle (default `false`)                         |
| *(publishable)*      | —         | —        | `published_snapshot`, `published_at`, `has_pending_changes`        |
| *(translatable)*     | —         | —        | `lang`, `translations`                                             |
| deleted_at           | timestamp | no       | Soft delete to preserve historical inquiry/receipt references      |
| timestamps           | timestamp | yes      | `created_at`, `updated_at`                                         |

**Rules:**
- Upcoming events (`starts_at >= now($siteTz)`) sort by `starts_at ASC`; past events (`starts_at < now($siteTz)`) are displayed distinctly and sort by `starts_at DESC`.
- Removing an event detaches all linked `news` items (`event_id = null`), unpublishes them (`published_at = null`, `is_highlighted = false`), flags `needs_review = true`, and logs the unpublish event. Related news is never cascade-deleted.

### `news`
Event-related and standalone news items (`NEWS-001`, `NEWS-002`). **Translatable**, **Publishable**.

| Field                | Type      | Required | Description                                                        |
| -------------------- | --------- | -------- | ------------------------------------------------------------------ |
| id                   | bigint    | yes      | Unique identifier                                                  |
| event_id             | bigint    | no       | **Nullable** FK to `events.id` (`nullOnDelete`); `null` = standalone |
| title                | string    | yes      | News title *(translatable)*                                        |
| slug                 | string    | yes      | Unique URL identifier                                              |
| summary              | text      | yes      | Short summary *(translatable)*                                     |
| content              | json      | yes      | Editor.js document *(translatable)*                                |
| cover_media_asset_id | bigint    | no       | Nullable FK to `media_assets.id` (`nullOnDelete`)                  |
| is_highlighted       | boolean   | yes      | Marks item as the highlighted countdown news (default `false`)     |
| highlight_ends_at    | timestamp | no       | Countdown end date/time in site timezone                           |
| needs_review         | boolean   | yes      | Set `true` when parent event is deleted (default `false`)          |
| feedback_enabled     | boolean   | yes      | Per-item feedback toggle (default `false`)                         |
| *(publishable)*      | —         | —        | `published_snapshot`, `published_at`, `has_pending_changes`        |
| *(translatable)*     | —         | —        | `lang`, `translations`                                             |
| timestamps           | timestamp | yes      | `created_at`, `updated_at`                                         |

**Rules:**
- Ordered publicly by `published_at DESC`.
- A news item with a non-null `event_id` cannot be published unless that event is published.
- Publishing a news item with `is_highlighted = true` clears `is_highlighted = false` on all other news items inside the same transaction so at most one news item is actively highlighted.
- Active highlight query checks `published_at IS NOT NULL AND is_highlighted = true AND highlight_ends_at > now($siteTz)`. Expired highlights automatically revert to regular published news.

### `news_gallery_items`
Dedicated per-news image gallery (`NEWS-003`). **Translatable**.

| Field            | Type      | Required | Description                                                              |
| ---------------- | --------- | -------- | ------------------------------------------------------------------------ |
| id               | bigint    | yes      | Unique identifier                                                        |
| news_id          | bigint    | yes      | FK to `news.id` (`cascadeOnDelete`); belongs strictly to one news item   |
| sort_order       | int       | yes      | Display order within the news item                                       |
| alt_text         | string    | yes      | Image alternative text *(translatable)*                                  |
| caption          | string    | no       | Optional caption *(translatable)*                                        |
| *(translatable)* | —         | —        | `lang`, `translations`                                                   |
| timestamps       | timestamp | yes      | `created_at`, `updated_at`                                               |

**Media:** Spatie `singleFile()` collection (`image`) on the private `local` disk. Reorder/caption/image changes are frozen into `news.published_snapshot` on publish so edits to published news stay pending until approved.

### `pages`
Managed public section pages (Home, About, Unified Podcast intro, etc.) (`PUB-002`, `POD-001`). **Translatable**, **Publishable**.

| Field                | Type      | Required | Description                                                 |
| -------------------- | --------- | -------- | ----------------------------------------------------------- |
| id                   | bigint    | yes      | Unique identifier                                           |
| title                | string    | yes      | Page title *(translatable)*                                 |
| slug                 | string    | yes      | Unique URL identifier                                       |
| content              | json      | yes      | Editor.js document *(translatable)*                         |
| cover_media_asset_id | bigint    | no       | Nullable FK to `media_assets.id` (`nullOnDelete`)           |
| feedback_enabled     | boolean   | yes      | Per-page feedback toggle (default `false`)                  |
| *(publishable)*      | —         | —        | `published_snapshot`, `published_at`, `has_pending_changes` |
| *(translatable)*     | —         | —        | `lang`, `translations`                                      |
| timestamps           | timestamp | yes      | `created_at`, `updated_at`                                  |

---

## 3. Shared Media Library & Global Gallery

### `media_assets`
Reusable media library items (`GALLERY-001`). **Translatable**.

| Field            | Type      | Required | Description                                                |
| ---------------- | --------- | -------- | ---------------------------------------------------------- |
| id               | bigint    | yes      | Unique identifier                                          |
| uuid             | uuid      | yes      | Public-safe non-sequential identifier for delivery routes  |
| alt_text         | string    | yes      | Image alternative text *(translatable)*                    |
| caption          | string    | no       | Optional caption *(translatable)*                          |
| uploaded_by      | bigint    | yes      | FK to `users.id`                                           |
| *(translatable)* | —         | —        | `lang`, `translations`                                     |
| timestamps       | timestamp | yes      | `created_at`, `updated_at`                                 |

**Media:** Implements Spatie `HasMedia` with a `singleFile()` collection (`asset`) on the private `local` disk.

### `media_asset_usages`
Reference index enforcing delete protection and private-by-default media access (`GALLERY-001`).

| Field          | Type      | Required | Description                                                              |
| -------------- | --------- | -------- | ------------------------------------------------------------------------ |
| id             | bigint    | yes      | Unique identifier                                                        |
| media_asset_id | bigint    | yes      | FK to `media_assets.id` (`restrictOnDelete`)                             |
| usable_type    | string    | yes      | Morph class of referencing model                                         |
| usable_id      | bigint    | yes      | Morph ID of referencing model                                            |
| context        | string    | yes      | Enum: `cover`, `editor_body`, `album_item`, `campaign_gallery`           |
| state          | string    | yes      | Enum: `draft` or `published`                                             |
| timestamps     | timestamp | yes      | `created_at`, `updated_at`                                               |

**Rules:**
- Synced on draft save (`state = 'draft'`, including parsing Editor.js image blocks) and on publish/unpublish (`state = 'published'`).
- A `MediaAsset` cannot be deleted while any `media_asset_usages` row exists (`draft` or `published`); the admin UI lists all referencing items.
- Public media controller streams a `MediaAsset` to guests **only** if at least one `state = 'published'` usage exists.

### `gallery_albums`
Curated bilingual Global Gallery albums (`GALLERY-002`). **Translatable**, **Publishable**.

| Field                | Type      | Required | Description                                                 |
| -------------------- | --------- | -------- | ----------------------------------------------------------- |
| id                   | bigint    | yes      | Unique identifier                                           |
| title                | string    | yes      | Album title *(translatable)*                                |
| slug                 | string    | yes      | Unique URL identifier                                       |
| description          | text      | yes      | Album description *(translatable)*                          |
| cover_media_asset_id | bigint    | yes      | FK to `media_assets.id`                                     |
| album_date           | date      | yes      | Album date (public listing ordered newest first)            |
| feedback_enabled     | boolean   | yes      | Per-album feedback toggle (default `false`)                 |
| *(publishable)*      | —         | —        | `published_snapshot`, `published_at`, `has_pending_changes` |
| *(translatable)*     | —         | —        | `lang`, `translations`                                      |
| timestamps           | timestamp | yes      | `created_at`, `updated_at`                                  |

### `gallery_album_media_asset`
Ordered pivot connecting `gallery_albums` to reusable `media_assets` (`GALLERY-002`).

| Field            | Type   | Required | Description                                      |
| ---------------- | ------ | -------- | ------------------------------------------------ |
| gallery_album_id | bigint | yes      | FK to `gallery_albums.id` (`cascadeOnDelete`)    |
| media_asset_id   | bigint | yes      | FK to `media_assets.id` (`restrictOnDelete`)     |
| sort_order       | int    | yes      | Display order within the album                   |

**Rule:** An album cannot be published without at least one image and complete `en` + `dv` fields.

---

## 4. Unified Podcast

### `podcast_episodes`
Unified podcast episodes (`POD-002`). **Translatable**, **Publishable**.

| Field                | Type      | Required | Description                                                 |
| -------------------- | --------- | -------- | ----------------------------------------------------------- |
| id                   | bigint    | yes      | Unique identifier                                           |
| title                | string    | yes      | Episode title *(translatable)*                              |
| slug                 | string    | yes      | Unique URL identifier                                       |
| description          | text      | yes      | Episode description *(translatable)*                        |
| cover_media_asset_id | bigint    | yes      | FK to `media_assets.id`                                     |
| youtube_url          | string    | yes      | Valid `http`/`https` YouTube destination URL                |
| spotify_url          | string    | yes      | Valid `http`/`https` Spotify destination URL                |
| feedback_enabled     | boolean   | yes      | Per-episode feedback toggle (default `false`)               |
| *(publishable)*      | —         | —        | `published_snapshot`, `published_at`, `has_pending_changes` |
| *(translatable)*     | —         | —        | `lang`, `translations`                                      |
| timestamps           | timestamp | yes      | `created_at`, `updated_at`                                  |

**Rule:** Ordered publicly by `published_at DESC`. Section intro text/media is managed as a `Page` record (`slug = 'podcast'`).

---

## 5. Fundraising Campaigns & Event Donation Opportunities

### `fundraising_campaigns`
Standalone fundraising campaigns (`FUND-001`–`003`). **Translatable**, **Publishable**, **Soft Deletes**.

| Field                 | Type          | Required | Description                                                          |
| --------------------- | ------------- | -------- | -------------------------------------------------------------------- |
| id                    | bigint        | yes      | Unique identifier                                                    |
| title                 | string        | yes      | Campaign title *(translatable)*                                      |
| slug                  | string        | yes      | Unique URL identifier                                                |
| description           | json          | yes      | Campaign description / Editor.js document *(translatable)*           |
| target_amount         | decimal(14,2) | yes      | Positive target fundraising amount                                   |
| current_amount_raised | decimal(14,2) | yes      | Manually maintained verified amount (default `0.00`, `>= 0`)         |
| currency              | char(3)       | yes      | ISO currency code (e.g. `MVR`, `USD`)                                |
| starts_at             | timestamp     | yes      | Campaign start date/time (site timezone)                             |
| ends_at               | timestamp     | yes      | Campaign end / inquiry cutoff date/time (site timezone)              |
| is_open               | boolean       | yes      | Manual open/closed status (default `true`)                           |
| cover_media_asset_id  | bigint        | yes      | FK to `media_assets.id`                                              |
| feedback_enabled      | boolean       | yes      | Per-campaign feedback toggle (default `false`)                       |
| *(publishable)*       | —             | —        | `published_snapshot`, `published_at`, `has_pending_changes`          |
| *(translatable)*      | —             | —        | `lang`, `translations`                                               |
| deleted_at            | timestamp     | no       | Soft delete to preserve historical inquiry/receipt relationships     |
| timestamps            | timestamp     | yes      | `created_at`, `updated_at`                                           |

**Media:** Spatie `singleFile()` collections `proposal_en` and `proposal_dv` on private disk (streamed publicly when published without sign-in). Optional extra media via `campaign_media_asset` pivot (`fundraising_campaign_id`, `media_asset_id`, `sort_order`).

### `event_donation_opportunities`
Donation opportunities attached to an upcoming event (`DON-005`, `DON-006`). **Translatable**, **Publishable**, **Soft Deletes**.

| Field                 | Type          | Required | Description                                                          |
| --------------------- | ------------- | -------- | -------------------------------------------------------------------- |
| id                    | bigint        | yes      | Unique identifier                                                    |
| event_id              | bigint        | yes      | Required FK to `events.id`                                           |
| title                 | string        | yes      | Opportunity title *(translatable)*                                   |
| slug                  | string        | yes      | Unique URL identifier within the event                               |
| description           | text          | yes      | Opportunity description *(translatable)*                             |
| target_amount         | decimal(14,2) | yes      | Positive target amount                                               |
| current_amount_raised | decimal(14,2) | yes      | Manually maintained verified amount (default `0.00`, `>= 0`)         |
| currency              | char(3)       | yes      | ISO currency code                                                    |
| inquiry_deadline_at   | timestamp     | yes      | Cutoff date/time for accepting inquiries (site timezone)             |
| is_open               | boolean       | yes      | Manual open/closed status (default `true`)                           |
| *(publishable)*       | —             | —        | `published_snapshot`, `published_at`, `has_pending_changes`          |
| *(translatable)*      | —             | —        | `lang`, `translations`                                               |
| deleted_at            | timestamp     | no       | Soft delete to preserve historical inquiry/receipt relationships     |
| timestamps            | timestamp     | yes      | `created_at`, `updated_at`                                           |

**Media:** Spatie `singleFile()` collections `proposal_en` and `proposal_dv` strictly owned by this opportunity.

**Shared Rules (Campaigns & Opportunities):**
- Event opportunities can be published only when their parent event is published and upcoming.
- Neither can be reopened after its `ends_at` / `inquiry_deadline_at` unless the date is extended into the future.
- Inquiries are accepted only while published, `is_open = true`, before the deadline, and (for opportunities) while the parent event is upcoming and published. Closed published initiatives remain visible as closed.
- Publishing requires both `proposal_en` and `proposal_dv` to be attached.

### `fundraising_progress_logs`
Audit history of manual verified-amount updates (`FUND-002`, `DON-005`).

| Field             | Type          | Required | Description                                                          |
| ----------------- | ------------- | -------- | -------------------------------------------------------------------- |
| id                | bigint        | yes      | Unique identifier                                                    |
| fundraisable_type | string        | yes      | Morph class (`FundraisingCampaign` or `EventDonationOpportunity`)    |
| fundraisable_id   | bigint        | yes      | Morph ID                                                             |
| previous_amount   | decimal(14,2) | yes      | Amount before the update                                             |
| new_amount        | decimal(14,2) | yes      | New verified amount (`>= 0`; may exceed `target_amount`)             |
| currency          | char(3)       | yes      | Currency at time of update                                           |
| changed_by        | bigint        | yes      | FK to `users.id` (acting Admin or Super Admin)                       |
| created_at        | timestamp     | yes      | Timestamp of update                                                  |

**Rules:**
- Updating `current_amount_raised` takes effect immediately on save via a dedicated action that does not modify `target_amount`.
- Receipt verification/generation never modifies `current_amount_raised` or creates progress logs.

---

## 6. Public Submissions (Inquiries & Feedback)

### `donation_inquiries`
General, campaign, and event-opportunity donation inquiries (`DON-002`, `DON-003`, `DON-006`, `FUND-003`).

| Field                        | Type      | Required | Description                                                               |
| ---------------------------- | --------- | -------- | ------------------------------------------------------------------------- |
| id                           | bigint    | yes      | Unique identifier                                                         |
| type                         | string    | yes      | Enum: `general`, `campaign`, `event_opportunity`                          |
| event_id                     | bigint    | no       | Nullable FK to `events.id` (set for `event_opportunity`)                  |
| event_donation_opportunity_id | bigint   | no       | Nullable FK to `event_donation_opportunities.id`                          |
| fundraising_campaign_id      | bigint    | no       | Nullable FK to `fundraising_campaigns.id`                                 |
| name                         | string    | yes      | Visitor name (retained as submitted, no translation)                      |
| email                        | string    | yes      | Visitor email address                                                     |
| message                      | text      | yes      | Inquiry message                                                           |
| locale                       | string    | yes      | Language selected by visitor (`en` or `dv`)                               |
| status                       | string    | yes      | Enum: `open` or `resolved` (default `open`)                               |
| resolved_by                  | bigint    | no       | Nullable FK to `users.id`                                                 |
| resolved_at                  | timestamp | no       | Timestamp marked resolved                                                 |
| email_sent_at                | timestamp | no       | Populated when notification to donations inbox succeeds                   |
| email_error                  | text      | no       | Error details if email delivery failed                                    |
| timestamps                   | timestamp | yes      | `created_at`, `updated_at`                                                |

### `feedback_submissions`
Section- and content-specific visitor feedback (`FEEDBACK-001`–`003`).

| Field             | Type      | Required | Description                                                              |
| ----------------- | --------- | -------- | ------------------------------------------------------------------------ |
| id                | bigint    | yes      | Unique identifier                                                        |
| section_key       | string    | yes      | Section identifier (`home`, `about`, `news`, `events`, `podcast`, etc.)  |
| feedbackable_type | string    | no       | Optional morph class of the specific content item                        |
| feedbackable_id   | bigint    | no       | Optional morph ID of the specific content item                           |
| source_url        | string    | yes      | Page URL where the feedback form was submitted                           |
| locale            | string    | yes      | Language selected by visitor (`en` or `dv`)                              |
| name              | string    | yes      | Visitor name                                                             |
| email             | string    | yes      | Visitor email address                                                    |
| message           | text      | yes      | Feedback message                                                         |
| status            | string    | yes      | Enum: `open` or `resolved` (default `open`)                              |
| resolved_by       | bigint    | no       | Nullable FK to `users.id`                                                |
| resolved_at       | timestamp | no       | Timestamp marked resolved                                                |
| email_sent_at     | timestamp | no       | Populated when notification to feedback inbox succeeds                   |
| email_error       | text      | no       | Error details if email delivery failed                                   |
| timestamps        | timestamp | yes      | `created_at`, `updated_at`                                               |

**Shared Submission Rules (`QR-003`, `QR-005`):**
- Never displayed publicly.
- Protected by request throttling, automated-submission protection (honeypot/challenge), and Post/Redirect/Get (PRG) to prevent duplicate rows on page refresh.
- Persist the DB record **before** sending mail; if email delivery fails, store `email_error`, retain the record for admins, and never falsely claim email succeeded.

---

## 7. Company Donation Receipts

### `receipt_requests`
Company-submitted receipt requests with payment proof (`RECEIPT-001`, `RECEIPT-002`).

| Field                         | Type          | Required | Description                                                               |
| ----------------------------- | ------------- | -------- | ------------------------------------------------------------------------- |
| id                            | bigint        | yes      | Unique identifier                                                         |
| uuid                          | uuid          | yes      | Non-sequential identifier                                                 |
| company_name                  | string        | yes      | Company legal name                                                        |
| company_registration_number   | string        | yes      | Company registration number                                               |
| company_address               | text          | yes      | Company address                                                           |
| contact_name                  | string        | yes      | Contact person name                                                       |
| contact_email                 | string        | yes      | Contact email address                                                     |
| amount                        | decimal(14,2) | yes      | Positive donation amount                                                  |
| currency                      | char(3)       | yes      | ISO currency code                                                         |
| donated_at                    | date          | yes      | Date of offline donation                                                  |
| purpose                       | string        | yes      | Enum: `general`, `campaign`, `event_opportunity`                          |
| fundraising_campaign_id       | bigint        | no       | Required when `purpose = 'campaign'` (FK to `fundraising_campaigns.id`)   |
| event_donation_opportunity_id | bigint        | no       | Required when `purpose = 'event_opportunity'` (FK)                        |
| locale                        | string        | yes      | Language selected by requester (`en` or `dv`)                             |
| status                        | string        | yes      | Enum: `submitted`, `verified`, `rejected`, `issued` (default `submitted`) |
| verified_by                   | bigint        | no       | Nullable FK to `users.id` (Super Admin)                                   |
| verified_at                   | timestamp     | no       | Verification timestamp                                                    |
| rejected_by                   | bigint        | no       | Nullable FK to `users.id` (Super Admin)                                   |
| rejected_at                   | timestamp     | no       | Rejection timestamp                                                       |
| rejection_reason              | text          | no       | Required when rejected; emailed to requester                              |
| timestamps                    | timestamp     | yes      | `created_at`, `updated_at`                                                |

**Media:** Spatie `singleFile()` collection `payment_proof` on the private `local` disk, validated against `ReceiptSettings` allowed MIME types and max size. Never routed publicly — streamed only to authenticated enabled Admins/Super Admins.

### `donation_receipts`
Final generated receipts (1-to-1 with verified `receipt_requests`, `RECEIPT-002`).

| Field                 | Type      | Required | Description                                                               |
| --------------------- | --------- | -------- | ------------------------------------------------------------------------- |
| id                    | bigint    | yes      | Unique identifier                                                         |
| receipt_request_id    | bigint    | yes      | **Unique** FK to `receipt_requests.id` (prevents duplicate receipts)      |
| receipt_number        | string    | yes      | Unique sequential receipt number generated atomically under a DB lock     |
| issued_by             | bigint    | yes      | FK to `users.id` (issuing Super Admin)                                    |
| issued_at             | timestamp | yes      | Official issue date/time                                                  |
| organization_snapshot | json      | yes      | Frozen `ReceiptSettings` org legal details at issue time                  |
| timestamps            | timestamp | yes      | `created_at`, `updated_at`                                                |

**Media:** Spatie `singleFile()` collection `receipt_pdf` on the private `local` disk. Remains available to Admins and Super Admins after public download tokens expire.

### `receipt_download_tokens`
Private 30-day download links for generated receipts (`RECEIPT-003`).

| Field               | Type      | Required | Description                                                            |
| ------------------- | --------- | -------- | ---------------------------------------------------------------------- |
| id                  | bigint    | yes      | Unique identifier                                                      |
| donation_receipt_id | bigint    | yes      | FK to `donation_receipts.id`                                           |
| token_hash          | string    | yes      | Unique SHA-256 hash of a 64-byte random opaque token                   |
| expires_at          | timestamp | yes      | `created_at + 30 days`                                                 |
| issued_by           | bigint    | yes      | FK to `users.id` (Super Admin who generated or reissued the link)      |
| email_sent_at       | timestamp | no       | Timestamp download link email succeeded                                |
| email_error         | text      | no       | Error details if email delivery failed                                 |
| last_downloaded_at  | timestamp | no       | Last successful download timestamp                                     |
| created_at          | timestamp | yes      | Token issue timestamp                                                  |

**Rules:**
- Only `super_admin` can verify, reject, generate a receipt, or reissue a replacement 30-day link (reissuing creates a new token row without duplicating `donation_receipts`).
- Public route `/receipts/download/{token}` hashes the incoming token, validates `expires_at > now()`, streams the single associated PDF (`Cache-Control: private, no-store`), and returns a generic 404/410 on invalid or expired tokens without leaking request details.

---

## 8. Global Settings (`spatie/laravel-settings`)

Stored in Spatie's `settings` table and managed via Filament Settings pages by Admins and Super Admins (`ADMIN-005`, `DON-001`, `DON-004`, `FEEDBACK-001`).

| Settings Class     | Properties                                                                                                                    | Public Exposure                                                       |
| ------------------ | ----------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| `GeneralSettings`  | `timezone`, `feedback_enabled_sections` (map of section keys to booleans)                                                     | Public (used for timezone display & feedback form visibility)         |
| `DonationSettings` | Bilingual (`en`/`dv`) `account_holder_name`, `bank_name`, `account_number`, `branch_routing`, `payment_instructions`, `inquiry_response_time_text`; `donations_inbox_email` | Bank details & confirmation text public; **`donations_inbox_email` private** |
| `FeedbackSettings` | `feedback_inbox_email`                                                                                                        | **Private only**                                                      |
| `ReceiptSettings`  | Organization legal name, registration/tax number, address, signatory/footer note, `receipt_number_prefix`, `allowed_proof_mimes`, `max_proof_size_kb` | Allowed MIME/size rules used on form validation; legal details printed on receipts |

---

## 9. Recommended Implementation Order

1. **Phase 1 — Foundation:** User roles + last-Super-Admin lock, `javaabu/translatable` (`IsJsonTranslatable`, `{locale}` routing, RTL shell, no-fallback checks), and shared `HasPublishableRevisions` trait + `publication_logs`.
2. **Phase 2 — Core CMS & Media:** Safe nullable `news.event_id`, missing Event/News fields & highlight countdown, `MediaAsset` + `media_asset_usages`, `NewsGalleryItem`, and `GalleryAlbum`.
3. **Phase 3 — Settings & Podcast:** Spatie Settings classes (`General`, `Donation`, `Feedback`, `Receipt`) and `PodcastEpisode`.
4. **Phase 4 — Fundraising, Inquiries & Feedback:** `FundraisingCampaign`, `EventDonationOpportunity`, `FundraisingProgressLog`, `DonationInquiry`, and `FeedbackSubmission`.
5. **Phase 5 — Company Receipts:** `ReceiptRequest`, `DonationReceipt`, PDF generation, and `ReceiptDownloadToken` delivery flow.
