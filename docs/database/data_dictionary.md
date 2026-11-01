# Hajjk (حجك) - Comprehensive Data Dictionary

## 1. Summary of Database Specifications
- **Database Engine**: InnoDB
- **Default Character Set**: `utf8mb4`
- **Default Collation**: `utf8mb4_unicode_ci`
- **Table Count**: 27 Tables
- **Foreign Key Behavior**:
  - Critical historical records (`users`, `companies` with campaigns, `data_sources`): `ON DELETE RESTRICT`
  - Audit & Verification actor references: `ON DELETE SET NULL`
  - Subordinate draft/submission details: `ON DELETE CASCADE`

---

## 2. Table Catalog

### 1. `roles`
Defines system access levels.
- `id` (BIGINT UNSIGNED, PK, Auto Increment)
- `name` (VARCHAR(50), Unique, Not Null) — e.g. `pilgrim`, `campaign_representative`, `admin`
- `display_name_ar` (VARCHAR(100), Not Null)
- `display_name_en` (VARCHAR(100), Not Null)
- `description` (VARCHAR(255), Null)

### 2. `users`
Stores authentication, identity, and profile data.
- `id` (BIGINT UNSIGNED, PK, Auto Increment)
- `role_id` (BIGINT UNSIGNED, FK to `roles.id`, RESTRICT)
- `full_name` (VARCHAR(150), Not Null)
- `email` (VARCHAR(150), Unique, Not Null)
- `phone` (VARCHAR(30), Unique, Not Null)
- `password` (VARCHAR(255), Not Null)
- `nationality` (VARCHAR(80), Null)
- `national_id` (VARCHAR(50), Unique, Null)
- `is_active` (TINYINT(1), Default 1)

### 3. `personal_access_tokens`
Bearer authentication tokens.
- `id` (BIGINT UNSIGNED, PK, Auto Increment)
- `tokenable_type` (VARCHAR(100), Not Null)
- `tokenable_id` (BIGINT UNSIGNED, Not Null)
- `token` (VARCHAR(64), Unique, Not Null)
- `abilities` (TEXT, Null)
- `expires_at` (TIMESTAMP, Null)

### 4. `password_reset_tokens`
Password reset tokens.
- `email` (VARCHAR(150), PK)
- `token` (VARCHAR(100), Not Null)

### 5. `languages`
Supported platform localization options.
- `id` (BIGINT UNSIGNED, PK, Auto Increment)
- `code` (VARCHAR(10), Unique, Not Null) — e.g. `ar`, `en`
- `name_native` (VARCHAR(50), Not Null)
- `name_en` (VARCHAR(50), Not Null)
- `direction` (ENUM('rtl', 'ltr'), Default 'ltr')
- `is_enabled` (TINYINT(1), Default 1)
- `is_default` (TINYINT(1), Default 0)
- `sort_order` (INT UNSIGNED, Default 0)

### 6. `companies`
Hajj campaign/company profiles.
- `id` (BIGINT UNSIGNED, PK, Auto Increment)
- `representative_id` (BIGINT UNSIGNED, FK to `users.id`, SET NULL)
- `name_ar` (VARCHAR(200), Not Null)
- `name_en` (VARCHAR(200), Not Null)
- `commercial_registration_number` (VARCHAR(100), Null)
- `license_number` (VARCHAR(100), Null)
- `license_status` (ENUM('unverified', 'verified', 'expired', 'suspended', 'cancelled'), Null)
- `license_verified_at` (TIMESTAMP, Null)
- `establishment_year` (INT UNSIGNED, Null)
- `official_website_url` (VARCHAR(255), Null)

### 7. `campaign_categories`
Classifications for domestic campaigns.
- `id` (BIGINT UNSIGNED, PK, Auto Increment)
- `code` (VARCHAR(50), Unique, Not Null)
- `name_ar` (VARCHAR(150), Not Null)
- `name_en` (VARCHAR(150), Not Null)

### 8. `campaigns`
Master campaign details.
- `id` (BIGINT UNSIGNED, PK, Auto Increment)
- `company_id` (BIGINT UNSIGNED, FK to `companies.id`, RESTRICT)
- `category_id` (BIGINT UNSIGNED, FK to `campaign_categories.id`, SET NULL)
- `campaign_name_ar` (VARCHAR(255), Not Null)
- `campaign_name_en` (VARCHAR(255), Not Null)
- `slug` (VARCHAR(255), Unique, Not Null)
- `permit_number` (VARCHAR(100), Null)
- `permit_number_status` (ENUM('unverified', 'verified', 'pending_check', 'invalid'), Null)
- `price` (DECIMAL(10, 2), Null)
- `price_status` (ENUM('unverified', 'verified', 'estimated', 'contact_required'), Null)
- `official_external_registration_url` (VARCHAR(500), Null)
- `visibility_status` (ENUM('draft', 'submitted', 'under_review', 'changes_requested', 'approved', 'published', 'rejected', 'archived'), Default 'draft')
- `verification_summary` (ENUM('unverified', 'partially_verified', 'verified', 'disputed'), Default 'unverified')

### 9. `housing_locations`
Hajj locations (`Makkah`, `Mina`, `Arafat`, `Muzdalifah`).

### 10. `campaign_housing`
Campaign accommodation details.

### 11. `transport_modes`
Neutral technical transport types.

### 12. `campaign_transportation`
Corridors and vehicle transit information.

### 13. `meal_types`
Timing categories (Breakfast, Lunch, Dinner, Refreshments).

### 14. `campaign_meals`
Food arrangements (Packaged vs Fresh Buffet).

### 15. `services`
Master service definitions.

### 16. `campaign_services`
Campaign service inclusion mapping.

### 17. `data_sources`
Authoritative sources of information.

### 18. `source_references`
Provenance references tying data to sources.

### 19. `verification_records`
Granular field-level historical trust state machine.

### 20. `campaign_submissions`
Multi-step representative draft progress.

### 21. `campaign_submission_steps`
Step completion and draft JSON storage.

### 22. `campaign_submission_documents`
Uploaded document metadata (MIME, checksum, path).

### 23. `admin_review_actions`
Append-only administrative governance history.

### 24. `favorites`
Pilgrim bookmarks with unique constraint.

### 25. `reviews`
Genuine user feedback with moderation and zero fake defaults.

### 26. `audit_logs`
Actor changes snapshot with old/new values.

### 27. `settings`
Platform system configurations.
