-- ============================================================================
-- Migration: 20261129_000001_academic_historical_expansion.sql
-- Description: Year-round informational Hajj platform expansion:
--              1. Company historical profile, licensing, contacts & official app links.
--              2. Campaign historical fields, permits & official app links.
--              3. Dedicated company season historical participation table.
-- ============================================================================

-- 1. Extend `companies` with historical profile, licensing, and official links
ALTER TABLE `companies`
  ADD COLUMN `establishment_date` DATE NULL AFTER `establishment_year`,
  ADD COLUMN `description_ar` TEXT NULL AFTER `name_en`,
  ADD COLUMN `description_en` TEXT NULL AFTER `description_ar`,
  ADD COLUMN `history_ar` TEXT NULL AFTER `description_en`,
  ADD COLUMN `history_en` TEXT NULL AFTER `history_ar`,
  ADD COLUMN `license_issuing_authority` VARCHAR(200) NULL AFTER `license_number`,
  ADD COLUMN `license_issue_date` DATE NULL AFTER `license_status`,
  ADD COLUMN `license_expiry_date` DATE NULL AFTER `license_issue_date`,
  ADD COLUMN `secondary_phone` VARCHAR(30) NULL AFTER `official_phone`,
  ADD COLUMN `app_store_android_url` VARCHAR(500) NULL AFTER `official_website_url`,
  ADD COLUMN `app_store_ios_url` VARCHAR(500) NULL AFTER `app_store_android_url`;

-- 2. Extend `campaigns` with historical background, permits, and campaign-level app links
ALTER TABLE `campaigns`
  ADD COLUMN `establishment_date` DATE NULL AFTER `category_id`,
  ADD COLUMN `history_ar` TEXT NULL AFTER `description_en`,
  ADD COLUMN `history_en` TEXT NULL AFTER `history_ar`,
  ADD COLUMN `permit_issue_date` DATE NULL AFTER `permit_number_status`,
  ADD COLUMN `permit_expiry_date` DATE NULL AFTER `permit_issue_date`,
  ADD COLUMN `permit_issuing_authority` VARCHAR(200) NULL AFTER `permit_expiry_date`,
  ADD COLUMN `app_store_android_url` VARCHAR(500) NULL AFTER `official_external_registration_url`,
  ADD COLUMN `app_store_ios_url` VARCHAR(500) NULL AFTER `app_store_android_url`;

-- 3. Dedicated Company Historical Season Participation Table
CREATE TABLE IF NOT EXISTS `company_season_participations` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` BIGINT(20) UNSIGNED NOT NULL,
  `season_year` INT(10) UNSIGNED NOT NULL,
  `hijri_year` INT(10) UNSIGNED NULL DEFAULT NULL,
  `campaign_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
  `category_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
  `package_count` INT(10) UNSIGNED NULL DEFAULT NULL,
  `permit_number` VARCHAR(100) NULL DEFAULT NULL,
  `description_ar` TEXT NULL DEFAULT NULL,
  `description_en` TEXT NULL DEFAULT NULL,
  `verification_status` ENUM('unverified','partially_verified','verified','disputed') NOT NULL DEFAULT 'unverified',
  `source_reference_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_company_season_camp_cat` (`company_id`, `season_year`, `campaign_id`, `category_id`),
  KEY `idx_csp_company_season` (`company_id`, `season_year`),
  KEY `idx_csp_verification` (`verification_status`),
  CONSTRAINT `fk_csp_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_csp_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_csp_category` FOREIGN KEY (`category_id`) REFERENCES `campaign_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_csp_source_ref` FOREIGN KEY (`source_reference_id`) REFERENCES `source_references` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
