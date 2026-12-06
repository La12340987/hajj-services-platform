-- ============================================================================
-- Migration: 20261205_000001_phase1_functional_closure.sql
-- Description:
--   1. Extend `services` reference table with optional bilingual descriptions,
--      safe activation/deactivation flag (`is_active`), and `updated_at`.
--   2. Enforce database-level duplicate review prevention per (user_id, campaign_id)
--      on the existing `reviews` table.
--
-- Compatibility: MariaDB 10.2+ / MySQL 5.7+ (InnoDB, utf8mb4_unicode_ci)
--
-- Safe Rollback Instructions (Destructive for new service columns):
--   ALTER TABLE `reviews`
--     DROP INDEX `uq_reviews_user_campaign`;
--
--   ALTER TABLE `services`
--     DROP INDEX `idx_services_active_category`,
--     DROP COLUMN `updated_at`,
--     DROP COLUMN `is_active`,
--     DROP COLUMN `description_en`,
--     DROP COLUMN `description_ar`;
-- ============================================================================

ALTER TABLE `services`
  ADD COLUMN `description_ar` TEXT NULL DEFAULT NULL AFTER `name_en`,
  ADD COLUMN `description_en` TEXT NULL DEFAULT NULL AFTER `description_ar`,
  ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `icon`,
  ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`,
  ADD KEY `idx_services_active_category` (`is_active`, `category`);

ALTER TABLE `reviews`
  ADD UNIQUE KEY `uq_reviews_user_campaign` (`user_id`, `campaign_id`);
