-- ========================================================
-- Hajjk (حجك) - Guide CMS Persistence Migration
-- File: database/migrations/2026_10_26_create_guide_cms.sql
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ========================================================

-- 1. GUIDE SECTIONS TABLE
CREATE TABLE IF NOT EXISTS `guide_sections` (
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

-- 2. GUIDE CONTENTS TABLE
CREATE TABLE IF NOT EXISTS `guide_contents` (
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

-- 3. GUIDE FAQS TABLE
CREATE TABLE IF NOT EXISTS `guide_faqs` (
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
