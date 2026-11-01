-- ========================================================
-- Hajjk (حجك) - Relational Database Schema & Information Trust Model
-- Database Name: hajj_services_db
-- Target: MySQL 8.0+ / MariaDB 10.4+ (XAMPP Environment)
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Total Tables: 27
-- ========================================================

CREATE DATABASE IF NOT EXISTS `hajj_services_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `hajj_services_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- ========================================================
-- GROUP 1: IDENTITY, ACCESS CONTROL & LOCALIZATION (5 Tables)
-- ========================================================

-- 1. ROLES TABLE
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `display_name_ar` VARCHAR(100) NOT NULL,
    `display_name_en` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. USERS TABLE
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` BIGINT UNSIGNED NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(30) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `nationality` VARCHAR(80) NULL,
    `national_id` VARCHAR(50) NULL UNIQUE,
    `avatar_url` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `approval_status` ENUM('pending_approval', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
    `rejection_reason` TEXT NULL DEFAULT NULL,
    `admin_notes` TEXT NULL DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `email_verified_at` TIMESTAMP NULL,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_users_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_phone` (`phone`),
    INDEX `idx_users_role` (`role_id`),
    INDEX `idx_users_approval` (`approval_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. PERSONAL ACCESS TOKENS TABLE (API Authentication)
DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tokenable_type` VARCHAR(100) NOT NULL,
    `tokenable_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `abilities` TEXT NULL,
    `last_used_at` TIMESTAMP NULL,
    `expires_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_tokens_lookup` (`tokenable_type`, `tokenable_id`),
    INDEX `idx_tokens_hash` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. PASSWORD RESET TOKENS
DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
    `email` VARCHAR(150) NOT NULL PRIMARY KEY,
    `token` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pwd_reset_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. LANGUAGES TABLE (Relational Localization - Adjustment #2)
DROP TABLE IF EXISTS `languages`;
CREATE TABLE `languages` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(10) NOT NULL UNIQUE,
    `name_native` VARCHAR(50) NOT NULL,
    `name_en` VARCHAR(50) NOT NULL,
    `direction` ENUM('rtl', 'ltr') NOT NULL DEFAULT 'ltr',
    `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_lang_code` (`code`),
    INDEX `idx_lang_enabled` (`is_enabled`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- GROUP 2: COMPANIES & CAMPAIGN CATALOG (3 Tables)
-- ========================================================

-- 6. COMPANIES TABLE (Hajj Campaign / Company Profiles - Adjustment #4: Neutral, not assumed licensed)
DROP TABLE IF EXISTS `companies`;
CREATE TABLE `companies` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `representative_id` BIGINT UNSIGNED NULL,
    `name_ar` VARCHAR(200) NOT NULL,
    `name_en` VARCHAR(200) NOT NULL,
    `commercial_registration_number` VARCHAR(100) NULL,
    `license_number` VARCHAR(100) NULL,
    `license_status` ENUM('unverified', 'verified', 'expired', 'suspended', 'cancelled') NULL DEFAULT NULL,
    `license_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `establishment_year` INT UNSIGNED NULL DEFAULT NULL,
    `official_website_url` VARCHAR(255) NULL,
    `official_email` VARCHAR(150) NULL,
    `official_phone` VARCHAR(30) NULL,
    `headquarters_city` VARCHAR(100) NULL,
    `address` VARCHAR(255) NULL,
    `logo_url` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `approval_status` ENUM('draft', 'submitted', 'under_review', 'changes_requested', 'approved', 'rejected') NOT NULL DEFAULT 'draft',
    `submitted_at` TIMESTAMP NULL DEFAULT NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `rejection_reason` TEXT NULL DEFAULT NULL,
    `admin_notes` TEXT NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `archived_at` TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT `fk_companies_rep` FOREIGN KEY (`representative_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_companies_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_companies_license` (`license_number`),
    INDEX `idx_companies_active` (`is_active`),
    INDEX `idx_companies_approval` (`approval_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. CAMPAIGN CATEGORIES TABLE (Adjustment #3: Ready for verified taxonomy, zero fake classifications)
DROP TABLE IF EXISTS `campaign_categories`;
CREATE TABLE `campaign_categories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `description_ar` TEXT NULL,
    `description_en` TEXT NULL,
    `source_reference_id` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. CAMPAIGNS TABLE (Master Catalog - Adjustment #12 & #13: Distinct visibility/verification, nullable factuals)
DROP TABLE IF EXISTS `campaigns`;
CREATE TABLE `campaigns` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `category_id` BIGINT UNSIGNED NULL,
    `campaign_name_ar` VARCHAR(255) NOT NULL,
    `campaign_name_en` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `permit_number` VARCHAR(100) NULL DEFAULT NULL,
    `permit_number_status` ENUM('unverified', 'verified', 'pending_check', 'invalid') NULL DEFAULT NULL,
    `price` DECIMAL(10, 2) NULL DEFAULT NULL,
    `price_currency` VARCHAR(10) NOT NULL DEFAULT 'SAR',
    `price_status` ENUM('unverified', 'verified', 'estimated', 'contact_required') NULL DEFAULT NULL,
    `description_ar` TEXT NULL,
    `description_en` TEXT NULL,
    `official_external_registration_url` VARCHAR(500) NULL DEFAULT NULL,
    `official_contact_phone` VARCHAR(30) NULL DEFAULT NULL,
    `official_contact_email` VARCHAR(150) NULL DEFAULT NULL,
    `region` VARCHAR(100) NULL,
    `city` VARCHAR(100) NULL,
    `season_year` INT UNSIGNED NOT NULL DEFAULT 2026,
    `visibility_status` ENUM('draft', 'submitted', 'under_review', 'changes_requested', 'approved', 'published', 'rejected', 'archived') NOT NULL DEFAULT 'draft',
    `verification_summary` ENUM('unverified', 'partially_verified', 'verified', 'disputed') NOT NULL DEFAULT 'unverified',
    `featured_image_url` VARCHAR(255) NULL,
    `published_at` TIMESTAMP NULL DEFAULT NULL,
    `archived_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_campaigns_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_campaigns_category` FOREIGN KEY (`category_id`) REFERENCES `campaign_categories` (`id`) ON DELETE SET NULL,
    INDEX `idx_campaigns_visibility` (`visibility_status`, `season_year`),
    INDEX `idx_campaigns_verification` (`verification_summary`),
    INDEX `idx_campaigns_permit` (`permit_number`),
    INDEX `idx_campaigns_season` (`season_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- GROUP 3: LOGISTICS & SERVICES (8 Tables)
-- ========================================================

-- 9. HOUSING LOCATIONS TABLE (Adjustment #8: Core Hajj locations Makkah, Mina, Arafat, Muzdalifah)
DROP TABLE IF EXISTS `housing_locations`;
CREATE TABLE `housing_locations` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. CAMPAIGN HOUSING TABLE (Multi-location accommodation - Adjustment #14: Canonical verification via verification_records)
DROP TABLE IF EXISTS `campaign_housing`;
CREATE TABLE `campaign_housing` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `housing_location_id` BIGINT UNSIGNED NOT NULL,
    `accommodation_name` VARCHAR(200) NOT NULL,
    `accommodation_type` ENUM('hotel', 'building', 'tent_camp', 'hospitality_tower', 'other') NOT NULL DEFAULT 'hotel',
    `address` VARCHAR(255) NULL,
    `latitude` DECIMAL(10, 8) NULL,
    `longitude` DECIMAL(11, 8) NULL,
    `room_type` VARCHAR(100) NULL,
    `room_capacity` INT UNSIGNED NULL,
    `bathroom_type` VARCHAR(100) NULL,
    `bathroom_count` INT UNSIGNED NULL,
    `air_conditioning` VARCHAR(100) NULL,
    `accessibility_features` TEXT NULL,
    `distance_from_relevant_site` VARCHAR(150) NULL,
    `notes_ar` TEXT NULL,
    `notes_en` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_housing_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_housing_loc` FOREIGN KEY (`housing_location_id`) REFERENCES `housing_locations` (`id`) ON DELETE RESTRICT,
    INDEX `idx_housing_camp` (`campaign_id`),
    INDEX `idx_housing_loc` (`housing_location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. TRANSPORT MODES TABLE (Adjustment #7: Neutral technical modes, zero campaign claims)
DROP TABLE IF EXISTS `transport_modes`;
CREATE TABLE `transport_modes` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. CAMPAIGN TRANSPORTATION TABLE (City-to-Makkah and Holy-site transit corridors)
DROP TABLE IF EXISTS `campaign_transportation`;
CREATE TABLE `campaign_transportation` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `transport_mode_id` BIGINT UNSIGNED NOT NULL,
    `route_type` ENUM('city_to_makkah', 'holy_sites_corridor', 'internal_shuttle', 'other') NOT NULL,
    `origin` VARCHAR(150) NOT NULL,
    `destination` VARCHAR(150) NOT NULL,
    `provider_name` VARCHAR(150) NULL,
    `vehicle_type` VARCHAR(100) NULL,
    `schedule_text` TEXT NULL,
    `departure_time` TIME NULL,
    `arrival_time` TIME NULL,
    `route_notes` TEXT NULL,
    `included_in_price` TINYINT(1) NOT NULL DEFAULT 1,
    `extra_cost` DECIMAL(10, 2) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_trans_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_trans_mode` FOREIGN KEY (`transport_mode_id`) REFERENCES `transport_modes` (`id`) ON DELETE RESTRICT,
    INDEX `idx_trans_camp_route` (`campaign_id`, `route_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. MEAL TYPES TABLE (Generic meal timing: Breakfast, Lunch, Dinner, Refreshments)
DROP TABLE IF EXISTS `meal_types`;
CREATE TABLE `meal_types` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. CAMPAIGN MEALS TABLE (Distinguishing Packaged Meals vs. Fresh/Hot Buffet)
DROP TABLE IF EXISTS `campaign_meals`;
CREATE TABLE `campaign_meals` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `meal_type_id` BIGINT UNSIGNED NOT NULL,
    `meal_category` ENUM('packaged', 'fresh_buffet', 'snack_box', 'other') NOT NULL DEFAULT 'fresh_buffet',
    `meal_name_ar` VARCHAR(150) NOT NULL,
    `meal_name_en` VARCHAR(150) NOT NULL,
    `serving_time` VARCHAR(100) NULL,
    `days_available` VARCHAR(150) NULL,
    `dietary_notes` TEXT NULL,
    `included_in_price` TINYINT(1) NOT NULL DEFAULT 1,
    `notes_ar` TEXT NULL,
    `notes_en` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_meals_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meals_type` FOREIGN KEY (`meal_type_id`) REFERENCES `meal_types` (`id`) ON DELETE RESTRICT,
    INDEX `idx_meals_camp` (`campaign_id`, `meal_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. SERVICES TABLE (Master reusable service catalog)
DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `category` ENUM('guidance', 'medical', 'amenities', 'baggage', 'accessibility', 'general') NOT NULL DEFAULT 'general',
    `icon` VARCHAR(50) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. CAMPAIGN SERVICES TABLE (Campaign to service mappings)
DROP TABLE IF EXISTS `campaign_services`;
CREATE TABLE `campaign_services` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `service_id` BIGINT UNSIGNED NOT NULL,
    `is_included` TINYINT(1) NOT NULL DEFAULT 1,
    `additional_cost` DECIMAL(10, 2) NULL DEFAULT NULL,
    `details_ar` VARCHAR(255) NULL,
    `details_en` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_camp_serv_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_camp_serv_serv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT,
    UNIQUE KEY `uq_campaign_service` (`campaign_id`, `service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- GROUP 4: PROVENANCE, DATA SOURCES & VERIFICATION (3 Tables)
-- ========================================================

-- 17. DATA SOURCES TABLE (Authoritative Source Definitions - Adjustment #19)
DROP TABLE IF EXISTS `data_sources`;
CREATE TABLE `data_sources` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(200) NOT NULL,
    `source_type` ENUM('ministry', 'nusuk', 'official_campaign_website', 'official_company_website', 'campaign_representative_submission', 'admin_verified_document', 'other') NOT NULL,
    `organization` VARCHAR(200) NOT NULL,
    `canonical_url` VARCHAR(500) NULL,
    `is_official` TINYINT(1) NOT NULL DEFAULT 0,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_data_sources_type` (`source_type`, `is_official`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. SOURCE REFERENCES TABLE (Polymorphic Source Provenance Links - Adjustment #10)
DROP TABLE IF EXISTS `source_references`;
CREATE TABLE `source_references` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `data_source_id` BIGINT UNSIGNED NOT NULL,
    `entity_type` VARCHAR(64) NOT NULL,
    `entity_id` BIGINT UNSIGNED NOT NULL,
    `reference_url` VARCHAR(500) NULL,
    `document_reference` VARCHAR(150) NULL,
    `retrieved_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_checked_at` TIMESTAMP NULL DEFAULT NULL,
    `source_updated_at` TIMESTAMP NULL DEFAULT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_src_ref_ds` FOREIGN KEY (`data_source_id`) REFERENCES `data_sources` (`id`) ON DELETE RESTRICT,
    INDEX `idx_source_ref_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. VERIFICATION RECORDS TABLE (Historical Field-Level Trust State Machine - Adjustment #11)
DROP TABLE IF EXISTS `verification_records`;
CREATE TABLE `verification_records` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `entity_type` VARCHAR(64) NOT NULL,
    `entity_id` BIGINT UNSIGNED NOT NULL,
    `field_name` VARCHAR(64) NOT NULL,
    `status` ENUM('unverified', 'submitted', 'verified', 'conflicting', 'expired', 'rejected') NOT NULL DEFAULT 'unverified',
    `source_reference_id` BIGINT UNSIGNED NULL,
    `verified_by` BIGINT UNSIGNED NULL,
    `verified_at` TIMESTAMP NULL DEFAULT NULL,
    `last_checked_at` TIMESTAMP NULL DEFAULT NULL,
    `expires_at` TIMESTAMP NULL DEFAULT NULL,
    `is_current` TINYINT(1) NOT NULL DEFAULT 1,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_verif_src_ref` FOREIGN KEY (`source_reference_id`) REFERENCES `source_references` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_verif_user` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_verif_entity_field` (`entity_type`, `entity_id`, `field_name`, `is_current`),
    INDEX `idx_verif_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- GROUP 5: REPRESENTATIVE SUBMISSIONS & ADMIN REVIEW (4 Tables)
-- ========================================================

-- 20. CAMPAIGN SUBMISSIONS TABLE (Master representative draft workflow)
DROP TABLE IF EXISTS `campaign_submissions`;
CREATE TABLE `campaign_submissions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `representative_id` BIGINT UNSIGNED NOT NULL,
    `company_id` BIGINT UNSIGNED NULL,
    `campaign_id` BIGINT UNSIGNED NULL,
    `submission_status` ENUM('draft', 'submitted', 'under_review', 'changes_requested', 'approved', 'rejected') NOT NULL DEFAULT 'draft',
    `current_step` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `submitted_at` TIMESTAMP NULL DEFAULT NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sub_rep` FOREIGN KEY (`representative_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_sub_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sub_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
    INDEX `idx_sub_status` (`submission_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. CAMPAIGN SUBMISSION STEPS TABLE (11 Steps - Adjustment #9: JSON for draft wizard state only)
DROP TABLE IF EXISTS `campaign_submission_steps`;
CREATE TABLE `campaign_submission_steps` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `submission_id` BIGINT UNSIGNED NOT NULL,
    `step_number` TINYINT UNSIGNED NOT NULL,
    `step_name` VARCHAR(100) NOT NULL,
    `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
    `step_data` JSON NULL,
    `feedback_notes` TEXT NULL,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sub_steps_sub` FOREIGN KEY (`submission_id`) REFERENCES `campaign_submissions` (`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_submission_step` (`submission_id`, `step_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. CAMPAIGN SUBMISSION DOCUMENTS TABLE (Adjustment #15: File metadata only, zero binary blobs)
DROP TABLE IF EXISTS `campaign_submission_documents`;
CREATE TABLE `campaign_submission_documents` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `submission_id` BIGINT UNSIGNED NOT NULL,
    `document_type` VARCHAR(100) NOT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `stored_path` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL,
    `checksum_sha256` VARCHAR(64) NOT NULL,
    `uploaded_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sub_docs_sub` FOREIGN KEY (`submission_id`) REFERENCES `campaign_submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. ADMIN REVIEW ACTIONS TABLE (Append-only governance trail)
DROP TABLE IF EXISTS `admin_review_actions`;
CREATE TABLE `admin_review_actions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `admin_user_id` BIGINT UNSIGNED NOT NULL,
    `entity_type` VARCHAR(64) NOT NULL,
    `entity_id` BIGINT UNSIGNED NOT NULL,
    `action` ENUM('submitted', 'opened_for_review', 'source_verified', 'changes_requested', 'approved', 'rejected', 'published', 'unpublished') NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rev_act_user` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    INDEX `idx_rev_act_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- GROUP 6: ENGAGEMENT, AUDITING & SETTINGS (4 Tables)
-- ========================================================

-- 24. FAVORITES TABLE (Strict unique pilgrim bookmarking)
DROP TABLE IF EXISTS `favorites`;
CREATE TABLE `favorites` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fav_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_user_campaign_fav` (`user_id`, `campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. REVIEWS TABLE (Adjustment #5: Genuine user reviews only, zero fake defaults, verification_status)
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `review_title` VARCHAR(150) NULL,
    `review_text` TEXT NOT NULL,
    `status` ENUM('pending_moderation', 'approved', 'rejected', 'archived') NOT NULL DEFAULT 'pending_moderation',
    `is_verified_experience` TINYINT(1) NULL DEFAULT NULL,
    `verification_status` ENUM('unverified', 'verified', 'rejected') NOT NULL DEFAULT 'unverified',
    `moderated_by` BIGINT UNSIGNED NULL,
    `moderated_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rev_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rev_mod` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_reviews_campaign` (`campaign_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. AUDIT LOGS TABLE (Immutable administrative audit trail)
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `actor_user_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(64) NOT NULL,
    `entity_id` BIGINT UNSIGNED NOT NULL,
    `old_values` JSON NULL,
    `new_values` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_audit_action` (`action`),
    INDEX `idx_audit_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 27. SETTINGS TABLE (Platform system configurations - Adjustment #20: No encoded language lists)
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    `value` TEXT NULL,
    `category` VARCHAR(50) NOT NULL DEFAULT 'general',
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_settings_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 28. GUIDE SECTIONS TABLE (Hajj Guide CMS Core Sections)
DROP TABLE IF EXISTS `guide_sections`;
CREATE TABLE `guide_sections` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(80) NOT NULL UNIQUE,
    `title_ar` VARCHAR(150) NOT NULL,
    `title_en` VARCHAR(150) NOT NULL,
    `description_ar` TEXT NULL,
    `description_en` TEXT NULL,
    `icon` VARCHAR(50) NULL DEFAULT 'book',
    `sort_order` INT NOT NULL DEFAULT 0,
    `status` ENUM('active', 'hidden') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_guide_sections_slug` (`slug`),
    INDEX `idx_guide_sections_status` (`status`),
    INDEX `idx_guide_sections_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 29. GUIDE CONTENTS TABLE (Hajj Guide CMS Educational Content)
DROP TABLE IF EXISTS `guide_contents`;
CREATE TABLE `guide_contents` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `guide_section_id` BIGINT UNSIGNED NOT NULL,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `content_type` VARCHAR(50) NOT NULL DEFAULT 'guidance',
    `title_ar` VARCHAR(200) NOT NULL,
    `title_en` VARCHAR(200) NOT NULL,
    `summary_ar` TEXT NULL,
    `summary_en` TEXT NULL,
    `body_ar` MEDIUMTEXT NOT NULL,
    `body_en` MEDIUMTEXT NOT NULL,
    `notice_ar` TEXT NULL,
    `notice_en` TEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `publication_status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
    `published_at` TIMESTAMP NULL DEFAULT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `updated_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_guide_content_section` FOREIGN KEY (`guide_section_id`) REFERENCES `guide_sections` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_guide_content_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_guide_content_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_guide_content_slug` (`slug`),
    INDEX `idx_guide_content_section` (`guide_section_id`),
    INDEX `idx_guide_content_status` (`publication_status`),
    INDEX `idx_guide_content_type` (`content_type`),
    INDEX `idx_guide_content_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 30. GUIDE FAQS TABLE (Hajj Guide CMS Frequently Asked Questions)
DROP TABLE IF EXISTS `guide_faqs`;
CREATE TABLE `guide_faqs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `guide_section_id` BIGINT UNSIGNED NULL,
    `question_ar` TEXT NOT NULL,
    `question_en` TEXT NOT NULL,
    `answer_ar` MEDIUMTEXT NOT NULL,
    `answer_en` MEDIUMTEXT NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `publication_status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
    `published_at` TIMESTAMP NULL DEFAULT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `updated_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_guide_faq_section` FOREIGN KEY (`guide_section_id`) REFERENCES `guide_sections` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_guide_faq_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_guide_faq_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_guide_faq_status` (`publication_status`),
    INDEX `idx_guide_faq_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
