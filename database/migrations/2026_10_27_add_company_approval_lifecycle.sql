-- ========================================================
-- Hajjk (حجك) - Company Profile & Approval Lifecycle Migration
-- File: database/migrations/2026_10_27_add_company_approval_lifecycle.sql
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ========================================================

ALTER TABLE `companies`
    ADD COLUMN `approval_status` ENUM('draft', 'submitted', 'under_review', 'changes_requested', 'approved', 'rejected') NOT NULL DEFAULT 'draft' AFTER `is_active`,
    ADD COLUMN `submitted_at` TIMESTAMP NULL DEFAULT NULL AFTER `approval_status`,
    ADD COLUMN `reviewed_at` TIMESTAMP NULL DEFAULT NULL AFTER `submitted_at`,
    ADD COLUMN `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `reviewed_at`,
    ADD COLUMN `rejection_reason` TEXT NULL DEFAULT NULL AFTER `reviewed_by`,
    ADD COLUMN `admin_notes` TEXT NULL DEFAULT NULL AFTER `rejection_reason`,
    ADD CONSTRAINT `fk_companies_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    ADD INDEX `idx_companies_approval` (`approval_status`);
