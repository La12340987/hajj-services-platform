# Hajjk Platform — Database Data Dictionary

- **Database Engine**: MariaDB `10.4.27+` / `11.8.9+` (`InnoDB`, `utf8mb4_unicode_ci`)
- **Total Tables**: `37`
- **Total Foreign Keys**: `45`
- **Total Triggers**: `0` (zero trigger/SUPER privileges required)
- **Generated Directly From**: Verified live MariaDB `INFORMATION_SCHEMA` matching `database/schema.sql`

---

## Table Index

| # | Table | Columns | Foreign Keys | Purpose |
|---:|---|---:|---:|---|
| 1 | [`admin_review_actions`](#admin-review-actions) | 7 | 1 | Structured log of administrative approval, rejection, and change-request decisions. |
| 2 | [`audit_logs`](#audit-logs) | 10 | 1 | Immutable security and administrative action audit trail across platform entities. |
| 3 | [`campaigns`](#campaigns) | 34 | 2 | Seasonal Hajj campaign listings with pricing, capacity, permits, historical context, verification, and publication status. |
| 4 | [`campaign_categories`](#campaign-categories) | 11 | 0 | Reference classification tiers for Hajj campaigns (bilingual AR/EN). |
| 5 | [`campaign_housing`](#campaign-housing) | 19 | 2 | Campaign-specific accommodation packages linked to `campaigns` and `housing_locations`. |
| 6 | [`campaign_meals`](#campaign-meals) | 14 | 2 | Campaign-specific meal services linked to `campaigns` and `meal_types`. |
| 7 | [`campaign_services`](#campaign-services) | 8 | 2 | Many-to-many association mapping additional services offered by each campaign. |
| 8 | [`campaign_submissions`](#campaign-submissions) | 10 | 3 | Multi-step campaign submission drafts and review applications managed by approved company representatives. |
| 9 | [`campaign_submission_documents`](#campaign-submission-documents) | 9 | 1 | Confidential supporting documents attached to representative campaign submissions. |
| 10 | [`campaign_submission_steps`](#campaign-submission-steps) | 10 | 1 | Per-step completion tracking for representative campaign submission wizard. |
| 11 | [`campaign_transportation`](#campaign-transportation) | 16 | 2 | Campaign-specific transportation arrangements linked to `campaigns` and `transport_modes`. |
| 12 | [`companies`](#companies) | 36 | 2 | Hajj service provider companies, licensing metadata, historical profile, and approval lifecycle. |
| 13 | [`company_season_participations`](#company-season-participations) | 24 | 6 | Year-round historical season participation records linking companies to seasons, optional campaigns/categories, provenance documents, and admin review workflow. Uses STORED generated columns (`campaign_key`, `category_key`) with `ON DELETE RESTRICT` on `fk_csp_campaign` and `fk_csp_category` for dual MariaDB 10.4.27 + 11.8.9 compatibility. |
| 14 | [`contact_messages`](#contact-messages) | 16 | 1 | Public inquiry and support messages submitted through the contact page. |
| 15 | [`data_sources`](#data-sources) | 9 | 0 | Registry of official and institutional data sources used for verification provenance. |
| 16 | [`entity_media`](#entity-media) | 9 | 1 | Polymorphic junction linking `media_assets` to campaigns, housing, transportation, meals, or companies. |
| 17 | [`favorites`](#favorites) | 4 | 2 | Pilgrim-saved bookmark list of campaigns. |
| 18 | [`guide_contents`](#guide-contents) | 19 | 3 | Structured bilingual educational articles and steps within each guide section. |
| 19 | [`guide_faqs`](#guide-faqs) | 13 | 3 | Frequently asked questions managed in the Hajj guide CMS. |
| 20 | [`guide_sections`](#guide-sections) | 11 | 0 | Top-level bilingual sections of the informational Hajj guide CMS. |
| 21 | [`housing_locations`](#housing-locations) | 6 | 0 | Reference Hajj accommodation locations (Makkah, Madinah, Mina, Arafat, etc.). |
| 22 | [`languages`](#languages) | 10 | 0 | Supported UI localization languages (`ar`, `en`) and text direction metadata. |
| 23 | [`meal_types`](#meal-types) | 5 | 0 | Reference meal plan types (buffet, full board, boxed meals, etc.). |
| 24 | [`media_assets`](#media-assets) | 15 | 1 | Centralized registry of uploaded image/media assets and metadata. |
| 25 | [`notifications`](#notifications) | 11 | 1 | In-app user notifications for review outcomes, status updates, and platform announcements. |
| 26 | [`password_reset_tokens`](#password-reset-tokens) | 3 | 0 | Expiring hashed single-use password recovery tokens. |
| 27 | [`personal_access_tokens`](#personal-access-tokens) | 10 | 0 | Hashed Bearer authentication tokens issued to Flutter mobile and REST API clients. |
| 28 | [`reviews`](#reviews) | 13 | 3 | Moderated pilgrim ratings and reviews for campaigns with `UNIQUE (user_id, campaign_id)` duplicate prevention. |
| 29 | [`roles`](#roles) | 7 | 0 | Platform authorization roles (`admin`, `campaign_representative`, `pilgrim`). |
| 30 | [`services`](#services) | 11 | 0 | Master catalog of additional Hajj services with bilingual names, descriptions, icons, and active state. |
| 31 | [`settings`](#settings) | 7 | 0 | Key-value platform operational settings (current season, branding asset URLs, feature flags, maintenance toggle). |
| 32 | [`site_content_sections`](#site-content-sections) | 13 | 0 | Dynamic homepage CMS content blocks and visibility toggles. |
| 33 | [`site_hero_slides`](#site-hero-slides) | 22 | 0 | Homepage hero slider banners with bilingual titles, descriptions, and approved image URLs. |
| 34 | [`source_references`](#source-references) | 12 | 1 | Specific source citations linking verification records or historical participations to `data_sources`. |
| 35 | [`transport_modes`](#transport-modes) | 5 | 0 | Reference transportation modes (bus, Haramain high-speed rail, domestic flights, etc.). |
| 36 | [`users`](#users) | 19 | 2 | Registered platform accounts (pilgrims, company representatives, and general administrators). |
| 37 | [`verification_records`](#verification-records) | 13 | 2 | Formal verification assessments documenting campaign/company authenticity and verification status. |

---

## `admin_review_actions`

Structured log of administrative approval, rejection, and change-request decisions.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `admin_user_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `entity_type` | `varchar(64)` | NO | MUL | `NULL` | — |
| `entity_id` | `bigint(20) unsigned` | NO | — | `NULL` | — |
| `action` | `enum('submitted','opened_for_review','source_verified','changes_requested','approved','rejected','published','unpublished')` | NO | — | `NULL` | — |
| `notes` | `text` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Foreign Keys**:
- `fk_rev_act_user`: `admin_user_id` → `users.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `audit_logs`

Immutable security and administrative action audit trail across platform entities.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `actor_user_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `action` | `varchar(100)` | NO | MUL | `NULL` | — |
| `entity_type` | `varchar(64)` | NO | MUL | `NULL` | — |
| `entity_id` | `bigint(20) unsigned` | NO | — | `NULL` | — |
| `old_values` | `longtext` | YES | — | `NULL` | — |
| `new_values` | `longtext` | YES | — | `NULL` | — |
| `ip_address` | `varchar(45)` | YES | — | `NULL` | — |
| `user_agent` | `varchar(255)` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Foreign Keys**:
- `fk_audit_user`: `actor_user_id` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)

## `campaigns`

Seasonal Hajj campaign listings with pricing, capacity, permits, historical context, verification, and publication status.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `company_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `category_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `establishment_date` | `date` | YES | — | `NULL` | — |
| `campaign_name_ar` | `varchar(255)` | NO | — | `NULL` | — |
| `campaign_name_en` | `varchar(255)` | NO | — | `NULL` | — |
| `slug` | `varchar(255)` | NO | UNI | `NULL` | — |
| `permit_number` | `varchar(100)` | YES | MUL | `NULL` | — |
| `permit_number_status` | `enum('unverified','verified','pending_check','invalid')` | YES | — | `NULL` | — |
| `permit_issue_date` | `date` | YES | — | `NULL` | — |
| `permit_expiry_date` | `date` | YES | — | `NULL` | — |
| `permit_issuing_authority` | `varchar(200)` | YES | — | `NULL` | — |
| `price` | `decimal(10,2)` | YES | — | `NULL` | — |
| `price_currency` | `varchar(10)` | NO | — | `'SAR'` | — |
| `price_status` | `enum('unverified','verified','estimated','contact_required')` | YES | — | `NULL` | — |
| `description_ar` | `text` | YES | — | `NULL` | — |
| `description_en` | `text` | YES | — | `NULL` | — |
| `history_ar` | `text` | YES | — | `NULL` | — |
| `history_en` | `text` | YES | — | `NULL` | — |
| `official_external_registration_url` | `varchar(500)` | YES | — | `NULL` | — |
| `app_store_android_url` | `varchar(500)` | YES | — | `NULL` | — |
| `app_store_ios_url` | `varchar(500)` | YES | — | `NULL` | — |
| `official_contact_phone` | `varchar(30)` | YES | — | `NULL` | — |
| `official_contact_email` | `varchar(150)` | YES | — | `NULL` | — |
| `region` | `varchar(100)` | YES | — | `NULL` | — |
| `city` | `varchar(100)` | YES | — | `NULL` | — |
| `season_year` | `int(10) unsigned` | NO | MUL | `2026` | — |
| `visibility_status` | `enum('draft','submitted','under_review','changes_requested','approved','published','rejected','archived')` | NO | MUL | `'draft'` | — |
| `verification_summary` | `enum('unverified','partially_verified','verified','disputed')` | NO | MUL | `'unverified'` | — |
| `featured_image_url` | `varchar(255)` | YES | — | `NULL` | — |
| `published_at` | `timestamp` | YES | — | `NULL` | — |
| `archived_at` | `timestamp` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `slug` (`slug`)

**Foreign Keys**:
- `fk_campaigns_category`: `category_id` → `campaign_categories.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_campaigns_company`: `company_id` → `companies.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `campaign_categories`

Reference classification tiers for Hajj campaigns (bilingual AR/EN).

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `code` | `varchar(50)` | NO | UNI | `NULL` | — |
| `name_ar` | `varchar(150)` | NO | — | `NULL` | — |
| `name_en` | `varchar(150)` | NO | — | `NULL` | — |
| `description_ar` | `text` | YES | — | `NULL` | — |
| `description_en` | `text` | YES | — | `NULL` | — |
| `sort_order` | `int(11)` | NO | — | `0` | — |
| `is_active` | `tinyint(1)` | NO | MUL | `1` | — |
| `source_reference_id` | `bigint(20) unsigned` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `code` (`code`)

## `campaign_housing`

Campaign-specific accommodation packages linked to `campaigns` and `housing_locations`.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `campaign_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `housing_location_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `accommodation_name` | `varchar(200)` | NO | — | `NULL` | — |
| `accommodation_type` | `enum('hotel','building','tent_camp','hospitality_tower','other')` | NO | — | `'hotel'` | — |
| `address` | `varchar(255)` | YES | — | `NULL` | — |
| `latitude` | `decimal(10,8)` | YES | — | `NULL` | — |
| `longitude` | `decimal(11,8)` | YES | — | `NULL` | — |
| `room_type` | `varchar(100)` | YES | — | `NULL` | — |
| `room_capacity` | `int(10) unsigned` | YES | — | `NULL` | — |
| `bathroom_type` | `varchar(100)` | YES | — | `NULL` | — |
| `bathroom_count` | `int(10) unsigned` | YES | — | `NULL` | — |
| `air_conditioning` | `varchar(100)` | YES | — | `NULL` | — |
| `accessibility_features` | `text` | YES | — | `NULL` | — |
| `distance_from_relevant_site` | `varchar(150)` | YES | — | `NULL` | — |
| `notes_ar` | `text` | YES | — | `NULL` | — |
| `notes_en` | `text` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_housing_camp`: `campaign_id` → `campaigns.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)
- `fk_housing_loc`: `housing_location_id` → `housing_locations.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `campaign_meals`

Campaign-specific meal services linked to `campaigns` and `meal_types`.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `campaign_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `meal_type_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `meal_category` | `enum('packaged','fresh_buffet','snack_box','other')` | NO | — | `'fresh_buffet'` | — |
| `meal_name_ar` | `varchar(150)` | NO | — | `NULL` | — |
| `meal_name_en` | `varchar(150)` | NO | — | `NULL` | — |
| `serving_time` | `varchar(100)` | YES | — | `NULL` | — |
| `days_available` | `varchar(150)` | YES | — | `NULL` | — |
| `dietary_notes` | `text` | YES | — | `NULL` | — |
| `included_in_price` | `tinyint(1)` | NO | — | `1` | — |
| `notes_ar` | `text` | YES | — | `NULL` | — |
| `notes_en` | `text` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_meals_camp`: `campaign_id` → `campaigns.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)
- `fk_meals_type`: `meal_type_id` → `meal_types.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `campaign_services`

Many-to-many association mapping additional services offered by each campaign.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `campaign_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `service_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `is_included` | `tinyint(1)` | NO | — | `1` | — |
| `additional_cost` | `decimal(10,2)` | YES | — | `NULL` | — |
| `details_ar` | `varchar(255)` | YES | — | `NULL` | — |
| `details_en` | `varchar(255)` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Unique Constraints**:
- `uq_campaign_service` (`campaign_id, service_id`)

**Foreign Keys**:
- `fk_camp_serv_camp`: `campaign_id` → `campaigns.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)
- `fk_camp_serv_serv`: `service_id` → `services.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `campaign_submissions`

Multi-step campaign submission drafts and review applications managed by approved company representatives.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `representative_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `company_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `campaign_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `submission_status` | `enum('draft','submitted','under_review','changes_requested','approved','rejected')` | NO | MUL | `'draft'` | — |
| `current_step` | `tinyint(3) unsigned` | NO | — | `1` | — |
| `submitted_at` | `timestamp` | YES | — | `NULL` | — |
| `reviewed_at` | `timestamp` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_sub_camp`: `campaign_id` → `campaigns.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_sub_comp`: `company_id` → `companies.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_sub_rep`: `representative_id` → `users.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `campaign_submission_documents`

Confidential supporting documents attached to representative campaign submissions.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `submission_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `document_type` | `varchar(100)` | NO | — | `NULL` | — |
| `original_filename` | `varchar(255)` | NO | — | `NULL` | — |
| `stored_path` | `varchar(255)` | NO | — | `NULL` | — |
| `mime_type` | `varchar(100)` | NO | — | `NULL` | — |
| `file_size_bytes` | `bigint(20) unsigned` | NO | — | `NULL` | — |
| `checksum_sha256` | `varchar(64)` | NO | — | `NULL` | — |
| `uploaded_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Foreign Keys**:
- `fk_sub_docs_sub`: `submission_id` → `campaign_submissions.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)

## `campaign_submission_steps`

Per-step completion tracking for representative campaign submission wizard.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `submission_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `step_number` | `tinyint(3) unsigned` | NO | — | `NULL` | — |
| `step_name` | `varchar(100)` | NO | — | `NULL` | — |
| `is_completed` | `tinyint(1)` | NO | — | `0` | — |
| `step_data` | `longtext` | YES | — | `NULL` | — |
| `feedback_notes` | `text` | YES | — | `NULL` | — |
| `completed_at` | `timestamp` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `uq_submission_step` (`submission_id, step_number`)

**Foreign Keys**:
- `fk_sub_steps_sub`: `submission_id` → `campaign_submissions.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)

## `campaign_transportation`

Campaign-specific transportation arrangements linked to `campaigns` and `transport_modes`.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `campaign_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `transport_mode_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `route_type` | `enum('city_to_makkah','holy_sites_corridor','internal_shuttle','other')` | NO | — | `NULL` | — |
| `origin` | `varchar(150)` | NO | — | `NULL` | — |
| `destination` | `varchar(150)` | NO | — | `NULL` | — |
| `provider_name` | `varchar(150)` | YES | — | `NULL` | — |
| `vehicle_type` | `varchar(100)` | YES | — | `NULL` | — |
| `schedule_text` | `text` | YES | — | `NULL` | — |
| `departure_time` | `time` | YES | — | `NULL` | — |
| `arrival_time` | `time` | YES | — | `NULL` | — |
| `route_notes` | `text` | YES | — | `NULL` | — |
| `included_in_price` | `tinyint(1)` | NO | — | `1` | — |
| `extra_cost` | `decimal(10,2)` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_trans_camp`: `campaign_id` → `campaigns.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)
- `fk_trans_mode`: `transport_mode_id` → `transport_modes.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `companies`

Hajj service provider companies, licensing metadata, historical profile, and approval lifecycle.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `representative_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `name_ar` | `varchar(200)` | NO | — | `NULL` | — |
| `name_en` | `varchar(200)` | NO | — | `NULL` | — |
| `description_ar` | `text` | YES | — | `NULL` | — |
| `description_en` | `text` | YES | — | `NULL` | — |
| `history_ar` | `text` | YES | — | `NULL` | — |
| `history_en` | `text` | YES | — | `NULL` | — |
| `commercial_registration_number` | `varchar(100)` | YES | — | `NULL` | — |
| `license_number` | `varchar(100)` | YES | MUL | `NULL` | — |
| `license_issuing_authority` | `varchar(200)` | YES | — | `NULL` | — |
| `license_status` | `enum('unverified','verified','expired','suspended','cancelled')` | YES | — | `NULL` | — |
| `license_issue_date` | `date` | YES | — | `NULL` | — |
| `license_expiry_date` | `date` | YES | — | `NULL` | — |
| `license_verified_at` | `timestamp` | YES | — | `NULL` | — |
| `establishment_year` | `int(10) unsigned` | YES | — | `NULL` | — |
| `establishment_date` | `date` | YES | — | `NULL` | — |
| `official_website_url` | `varchar(255)` | YES | — | `NULL` | — |
| `app_store_android_url` | `varchar(500)` | YES | — | `NULL` | — |
| `app_store_ios_url` | `varchar(500)` | YES | — | `NULL` | — |
| `official_email` | `varchar(150)` | YES | — | `NULL` | — |
| `official_phone` | `varchar(30)` | YES | — | `NULL` | — |
| `secondary_phone` | `varchar(30)` | YES | — | `NULL` | — |
| `headquarters_city` | `varchar(100)` | YES | — | `NULL` | — |
| `address` | `varchar(255)` | YES | — | `NULL` | — |
| `logo_url` | `varchar(255)` | YES | — | `NULL` | — |
| `is_active` | `tinyint(1)` | NO | MUL | `1` | — |
| `approval_status` | `enum('draft','submitted','under_review','changes_requested','approved','rejected')` | NO | MUL | `'draft'` | — |
| `submitted_at` | `timestamp` | YES | — | `NULL` | — |
| `reviewed_at` | `timestamp` | YES | — | `NULL` | — |
| `reviewed_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `rejection_reason` | `text` | YES | — | `NULL` | — |
| `admin_notes` | `text` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |
| `archived_at` | `timestamp` | YES | — | `NULL` | — |

**Foreign Keys**:
- `fk_companies_rep`: `representative_id` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_companies_reviewed_by`: `reviewed_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)

## `company_season_participations`

Year-round historical season participation records linking companies to seasons, optional campaigns/categories, provenance documents, and admin review workflow. Uses STORED generated columns (`campaign_key`, `category_key`) with `ON DELETE RESTRICT` on `fk_csp_campaign` and `fk_csp_category` for dual MariaDB 10.4.27 + 11.8.9 compatibility.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `company_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `season_year` | `int(10) unsigned` | NO | — | `NULL` | — |
| `hijri_year` | `int(10) unsigned` | YES | — | `NULL` | — |
| `campaign_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `campaign_key` | `bigint(20) unsigned` | YES | — | `NULL` | STORED GENERATED (`AS (ifnull(`campaign_id`,0))`) |
| `category_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `category_key` | `bigint(20) unsigned` | YES | — | `NULL` | STORED GENERATED (`AS (ifnull(`category_id`,0))`) |
| `package_count` | `int(10) unsigned` | YES | — | `NULL` | — |
| `permit_number` | `varchar(100)` | YES | — | `NULL` | — |
| `description_ar` | `text` | YES | — | `NULL` | — |
| `description_en` | `text` | YES | — | `NULL` | — |
| `verification_status` | `enum('unverified','partially_verified','verified','disputed')` | NO | MUL | `'unverified'` | — |
| `review_status` | `enum('draft','submitted','under_review','changes_requested','approved','rejected')` | NO | MUL | `'draft'` | — |
| `source_reference_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `supporting_reference` | `varchar(500)` | YES | — | `NULL` | — |
| `document_path` | `varchar(500)` | YES | — | `NULL` | — |
| `admin_feedback` | `text` | YES | — | `NULL` | — |
| `submitted_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `reviewed_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `submitted_at` | `timestamp` | YES | — | `NULL` | — |
| `reviewed_at` | `timestamp` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `uq_company_season_camp_cat_norm` (`company_id, season_year, campaign_key, category_key`)

**Foreign Keys**:
- `fk_csp_campaign`: `campaign_id` → `campaigns.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)
- `fk_csp_category`: `category_id` → `campaign_categories.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)
- `fk_csp_company`: `company_id` → `companies.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)
- `fk_csp_reviewed_by`: `reviewed_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_csp_source_ref`: `source_reference_id` → `source_references.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_csp_submitted_by`: `submitted_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)

## `contact_messages`

Public inquiry and support messages submitted through the contact page.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `user_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `name` | `varchar(150)` | NO | — | `NULL` | — |
| `email` | `varchar(150)` | NO | MUL | `NULL` | — |
| `phone` | `varchar(50)` | YES | — | `NULL` | — |
| `message_type` | `varchar(50)` | NO | MUL | `'general'` | — |
| `subject` | `varchar(200)` | NO | — | `NULL` | — |
| `message` | `text` | NO | — | `NULL` | — |
| `admin_note` | `text` | YES | — | `NULL` | — |
| `read_at` | `timestamp` | YES | — | `NULL` | — |
| `resolved_at` | `timestamp` | YES | — | `NULL` | — |
| `ip_address` | `varchar(45)` | YES | — | `NULL` | — |
| `user_agent` | `varchar(255)` | YES | — | `NULL` | — |
| `status` | `enum('new','read','in_progress','resolved','archived')` | NO | MUL | `'new'` | — |
| `created_at` | `timestamp` | YES | MUL | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_contact_user`: `user_id` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)

## `data_sources`

Registry of official and institutional data sources used for verification provenance.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `name` | `varchar(200)` | NO | — | `NULL` | — |
| `source_type` | `enum('ministry','nusuk','official_campaign_website','official_company_website','campaign_representative_submission','admin_verified_document','other')` | NO | MUL | `NULL` | — |
| `organization` | `varchar(200)` | NO | — | `NULL` | — |
| `canonical_url` | `varchar(500)` | YES | — | `NULL` | — |
| `is_official` | `tinyint(1)` | NO | — | `0` | — |
| `notes` | `text` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

## `entity_media`

Polymorphic junction linking `media_assets` to campaigns, housing, transportation, meals, or companies.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `media_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `entity_type` | `varchar(50)` | NO | MUL | `NULL` | — |
| `entity_id` | `bigint(20) unsigned` | NO | — | `NULL` | — |
| `media_role` | `varchar(50)` | NO | — | `NULL` | — |
| `sort_order` | `int(11)` | NO | MUL | `0` | — |
| `is_primary` | `tinyint(1)` | NO | MUL | `0` | — |
| `created_at` | `timestamp` | NO | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | NO | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_entity_media_media_id`: `media_id` → `media_assets.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)

## `favorites`

Pilgrim-saved bookmark list of campaigns.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `user_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `campaign_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Unique Constraints**:
- `uq_user_campaign_fav` (`user_id, campaign_id`)

**Foreign Keys**:
- `fk_fav_camp`: `campaign_id` → `campaigns.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)
- `fk_fav_user`: `user_id` → `users.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)

## `guide_contents`

Structured bilingual educational articles and steps within each guide section.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `guide_section_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `slug` | `varchar(120)` | NO | UNI | `NULL` | — |
| `content_type` | `varchar(50)` | NO | MUL | `'guidance'` | — |
| `title_ar` | `varchar(200)` | NO | — | `NULL` | — |
| `title_en` | `varchar(200)` | NO | — | `NULL` | — |
| `summary_ar` | `text` | YES | — | `NULL` | — |
| `summary_en` | `text` | YES | — | `NULL` | — |
| `body_ar` | `mediumtext` | NO | — | `NULL` | — |
| `body_en` | `mediumtext` | NO | — | `NULL` | — |
| `notice_ar` | `text` | YES | — | `NULL` | — |
| `notice_en` | `text` | YES | — | `NULL` | — |
| `sort_order` | `int(11)` | NO | MUL | `0` | — |
| `publication_status` | `enum('draft','published','archived')` | NO | MUL | `'published'` | — |
| `published_at` | `timestamp` | YES | — | `NULL` | — |
| `created_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `updated_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `slug` (`slug`)

**Foreign Keys**:
- `fk_guide_content_created_by`: `created_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_guide_content_section`: `guide_section_id` → `guide_sections.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)
- `fk_guide_content_updated_by`: `updated_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)

## `guide_faqs`

Frequently asked questions managed in the Hajj guide CMS.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `guide_section_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `question_ar` | `text` | NO | — | `NULL` | — |
| `question_en` | `text` | NO | — | `NULL` | — |
| `answer_ar` | `mediumtext` | NO | — | `NULL` | — |
| `answer_en` | `mediumtext` | NO | — | `NULL` | — |
| `sort_order` | `int(11)` | NO | MUL | `0` | — |
| `publication_status` | `enum('draft','published','archived')` | NO | MUL | `'published'` | — |
| `published_at` | `timestamp` | YES | — | `NULL` | — |
| `created_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `updated_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_guide_faq_created_by`: `created_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_guide_faq_section`: `guide_section_id` → `guide_sections.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_guide_faq_updated_by`: `updated_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)

## `guide_sections`

Top-level bilingual sections of the informational Hajj guide CMS.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `slug` | `varchar(80)` | NO | UNI | `NULL` | — |
| `title_ar` | `varchar(150)` | NO | — | `NULL` | — |
| `title_en` | `varchar(150)` | NO | — | `NULL` | — |
| `description_ar` | `text` | YES | — | `NULL` | — |
| `description_en` | `text` | YES | — | `NULL` | — |
| `icon` | `varchar(50)` | YES | — | `'book'` | — |
| `sort_order` | `int(11)` | NO | MUL | `0` | — |
| `status` | `enum('active','hidden')` | NO | MUL | `'active'` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `slug` (`slug`)

## `housing_locations`

Reference Hajj accommodation locations (Makkah, Madinah, Mina, Arafat, etc.).

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `code` | `varchar(50)` | NO | UNI | `NULL` | — |
| `name_ar` | `varchar(100)` | NO | — | `NULL` | — |
| `name_en` | `varchar(100)` | NO | — | `NULL` | — |
| `sort_order` | `int(10) unsigned` | NO | — | `0` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Unique Constraints**:
- `code` (`code`)

## `languages`

Supported UI localization languages (`ar`, `en`) and text direction metadata.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `code` | `varchar(10)` | NO | UNI | `NULL` | — |
| `name_native` | `varchar(50)` | NO | — | `NULL` | — |
| `name_en` | `varchar(50)` | NO | — | `NULL` | — |
| `direction` | `enum('rtl','ltr')` | NO | — | `'ltr'` | — |
| `is_enabled` | `tinyint(1)` | NO | MUL | `1` | — |
| `is_default` | `tinyint(1)` | NO | — | `0` | — |
| `sort_order` | `int(10) unsigned` | NO | — | `0` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `code` (`code`)

## `meal_types`

Reference meal plan types (buffet, full board, boxed meals, etc.).

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `code` | `varchar(50)` | NO | UNI | `NULL` | — |
| `name_ar` | `varchar(100)` | NO | — | `NULL` | — |
| `name_en` | `varchar(100)` | NO | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Unique Constraints**:
- `code` (`code`)

## `media_assets`

Centralized registry of uploaded image/media assets and metadata.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `file_path` | `varchar(255)` | NO | — | `NULL` | — |
| `original_name` | `varchar(255)` | NO | — | `NULL` | — |
| `stored_name` | `varchar(255)` | NO | — | `NULL` | — |
| `mime_type` | `varchar(100)` | NO | — | `NULL` | — |
| `file_size` | `int(10) unsigned` | NO | — | `NULL` | — |
| `width` | `int(10) unsigned` | YES | — | `NULL` | — |
| `height` | `int(10) unsigned` | YES | — | `NULL` | — |
| `alt_ar` | `varchar(255)` | YES | — | `NULL` | — |
| `alt_en` | `varchar(255)` | YES | — | `NULL` | — |
| `caption_ar` | `text` | YES | — | `NULL` | — |
| `caption_en` | `text` | YES | — | `NULL` | — |
| `uploaded_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `created_at` | `timestamp` | NO | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | NO | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_media_assets_uploaded_by`: `uploaded_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)

## `notifications`

In-app user notifications for review outcomes, status updates, and platform announcements.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `recipient_user_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `type` | `varchar(60)` | NO | — | `NULL` | — |
| `title` | `varchar(255)` | NO | — | `NULL` | — |
| `message` | `text` | NO | — | `NULL` | — |
| `actor_user_id` | `bigint(20) unsigned` | YES | — | `NULL` | — |
| `entity_type` | `varchar(60)` | YES | — | `NULL` | — |
| `entity_id` | `bigint(20) unsigned` | YES | — | `NULL` | — |
| `action_url` | `varchar(255)` | YES | — | `NULL` | — |
| `read_at` | `datetime` | YES | MUL | `NULL` | — |
| `created_at` | `datetime` | NO | MUL | `current_timestamp()` | — |

**Foreign Keys**:
- `fk_notif_recipient`: `recipient_user_id` → `users.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)

## `password_reset_tokens`

Expiring hashed single-use password recovery tokens.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `email` | `varchar(150)` | NO | PRI | `NULL` | — |
| `token` | `varchar(100)` | NO | MUL | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

## `personal_access_tokens`

Hashed Bearer authentication tokens issued to Flutter mobile and REST API clients.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `tokenable_type` | `varchar(100)` | NO | MUL | `NULL` | — |
| `tokenable_id` | `bigint(20) unsigned` | NO | — | `NULL` | — |
| `name` | `varchar(100)` | NO | — | `NULL` | — |
| `token` | `varchar(64)` | NO | UNI | `NULL` | — |
| `abilities` | `text` | YES | — | `NULL` | — |
| `last_used_at` | `timestamp` | YES | — | `NULL` | — |
| `expires_at` | `timestamp` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `token` (`token`)

## `reviews`

Moderated pilgrim ratings and reviews for campaigns with `UNIQUE (user_id, campaign_id)` duplicate prevention.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `user_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `campaign_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `rating` | `tinyint(3) unsigned` | NO | — | `NULL` | — |
| `review_title` | `varchar(150)` | YES | — | `NULL` | — |
| `review_text` | `text` | NO | — | `NULL` | — |
| `status` | `enum('pending_moderation','approved','rejected','archived')` | NO | — | `'pending_moderation'` | — |
| `is_verified_experience` | `tinyint(1)` | YES | — | `NULL` | — |
| `verification_status` | `enum('unverified','verified','rejected')` | NO | — | `'unverified'` | — |
| `moderated_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `moderated_at` | `timestamp` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `uq_reviews_user_campaign` (`user_id, campaign_id`)

**Foreign Keys**:
- `fk_rev_camp`: `campaign_id` → `campaigns.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)
- `fk_rev_mod`: `moderated_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_rev_user`: `user_id` → `users.id` (`ON DELETE CASCADE`, `ON UPDATE RESTRICT`)

## `roles`

Platform authorization roles (`admin`, `campaign_representative`, `pilgrim`).

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `name` | `varchar(50)` | NO | UNI | `NULL` | — |
| `display_name_ar` | `varchar(100)` | NO | — | `NULL` | — |
| `display_name_en` | `varchar(100)` | NO | — | `NULL` | — |
| `description` | `varchar(255)` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `name` (`name`)

## `services`

Master catalog of additional Hajj services with bilingual names, descriptions, icons, and active state.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `code` | `varchar(50)` | NO | UNI | `NULL` | — |
| `name_ar` | `varchar(150)` | NO | — | `NULL` | — |
| `name_en` | `varchar(150)` | NO | — | `NULL` | — |
| `description_ar` | `text` | YES | — | `NULL` | — |
| `description_en` | `text` | YES | — | `NULL` | — |
| `category` | `enum('guidance','medical','amenities','baggage','accessibility','general')` | NO | — | `'general'` | — |
| `icon` | `varchar(50)` | YES | — | `NULL` | — |
| `is_active` | `tinyint(1)` | NO | MUL | `1` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `code` (`code`)

## `settings`

Key-value platform operational settings (current season, branding asset URLs, feature flags, maintenance toggle).

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `key` | `varchar(100)` | NO | UNI | `NULL` | — |
| `value` | `text` | YES | — | `NULL` | — |
| `category` | `varchar(50)` | NO | — | `'general'` | — |
| `description` | `varchar(255)` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `key` (`key`)

## `site_content_sections`

Dynamic homepage CMS content blocks and visibility toggles.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `section_key` | `varchar(60)` | NO | UNI | `NULL` | — |
| `title_ar` | `varchar(200)` | YES | — | `NULL` | — |
| `title_en` | `varchar(200)` | YES | — | `NULL` | — |
| `subtitle_ar` | `text` | YES | — | `NULL` | — |
| `subtitle_en` | `text` | YES | — | `NULL` | — |
| `content_ar` | `mediumtext` | YES | — | `NULL` | — |
| `content_en` | `mediumtext` | YES | — | `NULL` | — |
| `is_enabled` | `tinyint(1)` | NO | — | `1` | — |
| `sort_order` | `int(11)` | NO | MUL | `0` | — |
| `status` | `enum('draft','published','archived')` | NO | MUL | `'published'` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `section_key` (`section_key`)

## `site_hero_slides`

Homepage hero slider banners with bilingual titles, descriptions, and approved image URLs.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `slide_key` | `varchar(60)` | NO | UNI | `NULL` | — |
| `badge_ar` | `varchar(150)` | YES | — | `NULL` | — |
| `badge_en` | `varchar(150)` | YES | — | `NULL` | — |
| `badge_icon` | `varchar(50)` | YES | — | `'kaaba'` | — |
| `title_ar` | `varchar(200)` | NO | — | `NULL` | — |
| `highlight_ar` | `varchar(200)` | YES | — | `NULL` | — |
| `title_en` | `varchar(200)` | NO | — | `NULL` | — |
| `highlight_en` | `varchar(200)` | YES | — | `NULL` | — |
| `description_ar` | `text` | NO | — | `NULL` | — |
| `description_en` | `text` | NO | — | `NULL` | — |
| `image_url` | `varchar(255)` | NO | — | `NULL` | — |
| `primary_cta_label_ar` | `varchar(100)` | YES | — | `NULL` | — |
| `primary_cta_label_en` | `varchar(100)` | YES | — | `NULL` | — |
| `primary_cta_url` | `varchar(255)` | YES | — | `NULL` | — |
| `secondary_cta_label_ar` | `varchar(100)` | YES | — | `NULL` | — |
| `secondary_cta_label_en` | `varchar(100)` | YES | — | `NULL` | — |
| `secondary_cta_url` | `varchar(255)` | YES | — | `NULL` | — |
| `sort_order` | `int(11)` | NO | MUL | `0` | — |
| `status` | `enum('draft','published','archived')` | NO | MUL | `'published'` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `slide_key` (`slide_key`)

## `source_references`

Specific source citations linking verification records or historical participations to `data_sources`.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `data_source_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `entity_type` | `varchar(64)` | NO | MUL | `NULL` | — |
| `entity_id` | `bigint(20) unsigned` | NO | — | `NULL` | — |
| `reference_url` | `varchar(500)` | YES | — | `NULL` | — |
| `document_reference` | `varchar(150)` | YES | — | `NULL` | — |
| `retrieved_at` | `timestamp` | NO | — | `current_timestamp()` | — |
| `last_checked_at` | `timestamp` | YES | — | `NULL` | — |
| `source_updated_at` | `timestamp` | YES | — | `NULL` | — |
| `notes` | `text` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Foreign Keys**:
- `fk_src_ref_ds`: `data_source_id` → `data_sources.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `transport_modes`

Reference transportation modes (bus, Haramain high-speed rail, domestic flights, etc.).

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `code` | `varchar(50)` | NO | UNI | `NULL` | — |
| `name_ar` | `varchar(100)` | NO | — | `NULL` | — |
| `name_en` | `varchar(100)` | NO | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Unique Constraints**:
- `code` (`code`)

## `users`

Registered platform accounts (pilgrims, company representatives, and general administrators).

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `role_id` | `bigint(20) unsigned` | NO | MUL, FK | `NULL` | — |
| `full_name` | `varchar(150)` | NO | — | `NULL` | — |
| `email` | `varchar(150)` | NO | UNI | `NULL` | — |
| `phone` | `varchar(30)` | NO | UNI | `NULL` | — |
| `password` | `varchar(255)` | NO | — | `NULL` | — |
| `nationality` | `varchar(80)` | YES | — | `NULL` | — |
| `national_id` | `varchar(50)` | YES | UNI | `NULL` | — |
| `avatar_url` | `varchar(255)` | YES | — | `NULL` | — |
| `is_active` | `tinyint(1)` | NO | — | `1` | — |
| `approval_status` | `enum('pending_approval','approved','rejected')` | NO | MUL | `'approved'` | — |
| `rejection_reason` | `text` | YES | — | `NULL` | — |
| `admin_notes` | `text` | YES | — | `NULL` | — |
| `reviewed_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `reviewed_at` | `timestamp` | YES | — | `NULL` | — |
| `email_verified_at` | `timestamp` | YES | — | `NULL` | — |
| `remember_token` | `varchar(100)` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |
| `updated_at` | `timestamp` | YES | — | `current_timestamp()` | on update current_timestamp() |

**Unique Constraints**:
- `email` (`email`)
- `national_id` (`national_id`)
- `phone` (`phone`)

**Foreign Keys**:
- `fk_users_reviewed_by`: `reviewed_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_users_role`: `role_id` → `roles.id` (`ON DELETE RESTRICT`, `ON UPDATE RESTRICT`)

## `verification_records`

Formal verification assessments documenting campaign/company authenticity and verification status.

| Column | Data Type | Nullable | Key | Default | Extra / Generated |
|---|---|---:|---|---|---|
| `id` | `bigint(20) unsigned` | NO | PRI | `NULL` | auto_increment |
| `entity_type` | `varchar(64)` | NO | MUL | `NULL` | — |
| `entity_id` | `bigint(20) unsigned` | NO | — | `NULL` | — |
| `field_name` | `varchar(64)` | NO | — | `NULL` | — |
| `status` | `enum('unverified','submitted','verified','conflicting','expired','rejected')` | NO | MUL | `'unverified'` | — |
| `source_reference_id` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `verified_by` | `bigint(20) unsigned` | YES | MUL, FK | `NULL` | — |
| `verified_at` | `timestamp` | YES | — | `NULL` | — |
| `last_checked_at` | `timestamp` | YES | — | `NULL` | — |
| `expires_at` | `timestamp` | YES | — | `NULL` | — |
| `is_current` | `tinyint(1)` | NO | — | `1` | — |
| `notes` | `text` | YES | — | `NULL` | — |
| `created_at` | `timestamp` | YES | — | `current_timestamp()` | — |

**Foreign Keys**:
- `fk_verif_src_ref`: `source_reference_id` → `source_references.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
- `fk_verif_user`: `verified_by` → `users.id` (`ON DELETE SET NULL`, `ON UPDATE RESTRICT`)
