-- ========================================================
-- Hajjk (حجك) - Representative Account Approval Lifecycle Migration
-- File: database/migrations/2026_10_27_add_representative_account_approval.sql
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ========================================================

-- 1. ADD REPRESENTATIVE ACCOUNT APPROVAL FIELDS TO USERS TABLE
ALTER TABLE `users`
    ADD COLUMN `approval_status` ENUM('pending_approval', 'approved', 'rejected') NOT NULL DEFAULT 'approved' AFTER `is_active`,
    ADD COLUMN `rejection_reason` TEXT NULL DEFAULT NULL AFTER `approval_status`,
    ADD COLUMN `admin_notes` TEXT NULL DEFAULT NULL AFTER `rejection_reason`,
    ADD COLUMN `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `admin_notes`,
    ADD COLUMN `reviewed_at` TIMESTAMP NULL DEFAULT NULL AFTER `reviewed_by`,
    ADD CONSTRAINT `fk_users_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    ADD INDEX `idx_users_approval` (`approval_status`);
