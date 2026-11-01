-- ========================================================
-- Hajjk (حجك) - Site Content & Homepage CMS Migration
-- File: database/migrations/2026_10_26_create_site_content_cms.sql
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ========================================================

-- 1. HERO SLIDES TABLE (Master photographic cinematic slides)
CREATE TABLE IF NOT EXISTS `site_hero_slides` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slide_key` VARCHAR(60) NOT NULL UNIQUE,
    `badge_ar` VARCHAR(150) NULL,
    `badge_en` VARCHAR(150) NULL,
    `badge_icon` VARCHAR(50) NULL DEFAULT 'kaaba',
    `title_ar` VARCHAR(200) NOT NULL,
    `highlight_ar` VARCHAR(200) NULL,
    `title_en` VARCHAR(200) NOT NULL,
    `highlight_en` VARCHAR(200) NULL,
    `description_ar` TEXT NOT NULL,
    `description_en` TEXT NOT NULL,
    `image_url` VARCHAR(255) NOT NULL,
    `primary_cta_label_ar` VARCHAR(100) NULL,
    `primary_cta_label_en` VARCHAR(100) NULL,
    `primary_cta_url` VARCHAR(255) NULL,
    `secondary_cta_label_ar` VARCHAR(100) NULL,
    `secondary_cta_label_en` VARCHAR(100) NULL,
    `secondary_cta_url` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_hero_slides_status` (`status`),
    INDEX `idx_hero_slides_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. SITE CONTENT SECTIONS TABLE (Configurable homepage & informational sections)
CREATE TABLE IF NOT EXISTS `site_content_sections` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `section_key` VARCHAR(60) NOT NULL UNIQUE,
    `title_ar` VARCHAR(200) NULL,
    `title_en` VARCHAR(200) NULL,
    `subtitle_ar` TEXT NULL,
    `subtitle_en` TEXT NULL,
    `content_ar` MEDIUMTEXT NULL,
    `content_en` MEDIUMTEXT NULL,
    `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_content_sections_key` (`section_key`),
    INDEX `idx_content_sections_status` (`status`),
    INDEX `idx_content_sections_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
