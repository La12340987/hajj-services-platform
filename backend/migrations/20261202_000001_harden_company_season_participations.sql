-- ============================================================================
-- Migration: 20261202_000001_harden_company_season_participations.sql
-- Description:
--   1. Enforce database-level duplicate prevention across nullable columns
--      (`campaign_id`, `category_id`) using STORED generated keys and a
--      normalized composite UNIQUE index.
--   2. Add full administrative review & provenance lifecycle columns:
--      `review_status`, `supporting_reference`, `document_path`,
--      `admin_feedback`, `submitted_by`, `reviewed_by`, `submitted_at`,
--      and `reviewed_at` with canonical user foreign keys.
--
-- Compatibility: MariaDB 10.2+ / MySQL 5.7+ (InnoDB, utf8mb4_unicode_ci)
--
-- Safe Rollback Instructions:
--   ALTER TABLE `company_season_participations`
--     DROP FOREIGN KEY `fk_csp_submitted_by`,
--     DROP FOREIGN KEY `fk_csp_reviewed_by`,
--     DROP INDEX `uq_company_season_camp_cat_norm`,
--     DROP INDEX `idx_csp_review_status`,
--     DROP INDEX `idx_csp_submitted_by`,
--     DROP INDEX `idx_csp_reviewed_by`,
--     DROP COLUMN `campaign_key`,
--     DROP COLUMN `category_key`,
--     DROP COLUMN `review_status`,
--     DROP COLUMN `supporting_reference`,
--     DROP COLUMN `document_path`,
--     DROP COLUMN `admin_feedback`,
--     DROP COLUMN `submitted_by`,
--     DROP COLUMN `reviewed_by`,
--     DROP COLUMN `submitted_at`,
--     DROP COLUMN `reviewed_at`,
--     ADD UNIQUE KEY `uq_company_season_camp_cat` (`company_id`, `season_year`, `campaign_id`, `category_id`);
-- ============================================================================

ALTER TABLE `company_season_participations`
  ADD COLUMN `campaign_key` BIGINT(20) UNSIGNED AS (IFNULL(`campaign_id`, 0)) STORED AFTER `campaign_id`,
  ADD COLUMN `category_key` BIGINT(20) UNSIGNED AS (IFNULL(`category_id`, 0)) STORED AFTER `category_id`,
  ADD COLUMN `review_status` ENUM('draft','submitted','under_review','changes_requested','approved','rejected') NOT NULL DEFAULT 'draft' AFTER `verification_status`,
  ADD COLUMN `supporting_reference` VARCHAR(500) NULL DEFAULT NULL AFTER `source_reference_id`,
  ADD COLUMN `document_path` VARCHAR(500) NULL DEFAULT NULL AFTER `supporting_reference`,
  ADD COLUMN `admin_feedback` TEXT NULL DEFAULT NULL AFTER `document_path`,
  ADD COLUMN `submitted_by` BIGINT(20) UNSIGNED NULL DEFAULT NULL AFTER `admin_feedback`,
  ADD COLUMN `reviewed_by` BIGINT(20) UNSIGNED NULL DEFAULT NULL AFTER `submitted_by`,
  ADD COLUMN `submitted_at` TIMESTAMP NULL DEFAULT NULL AFTER `reviewed_by`,
  ADD COLUMN `reviewed_at` TIMESTAMP NULL DEFAULT NULL AFTER `submitted_at`,
  DROP INDEX `uq_company_season_camp_cat`,
  ADD UNIQUE KEY `uq_company_season_camp_cat_norm` (`company_id`, `season_year`, `campaign_key`, `category_key`),
  ADD KEY `idx_csp_review_status` (`review_status`),
  ADD KEY `idx_csp_submitted_by` (`submitted_by`),
  ADD KEY `idx_csp_reviewed_by` (`reviewed_by`),
  ADD CONSTRAINT `fk_csp_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_csp_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
