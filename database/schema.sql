-- ============================================================================
-- Hajjk Platform (حجك) — Canonical Public Database Schema
-- ============================================================================
-- Baseline     : 37 tables, 45 foreign keys, 0 triggers
-- Engine       : InnoDB, utf8mb4 / utf8mb4_unicode_ci
-- Compatibility: MariaDB 10.4.27+ and MariaDB 11.8.9+ (MySQL 5.7.6+ / 8.0+)
--
-- IMPORTANT:
--   1. Import this schema into a NEW EMPTY database (do NOT run against a
--      populated production database).
--   2. Contains schema definitions ONLY (no operational rows, no users,
--      no password hashes, no private company or document records).
--   3. Incorporates all historical migrations through
--      `20261205_000002_mariadb_118_compatibility.sql` (including STORED
--      generated normalization keys `campaign_key`/`category_key` paired with
--      `ON DELETE RESTRICT` on `fk_csp_campaign`/`fk_csp_category`).
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION';
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Table: `campaign_categories`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_ar` varchar(150) NOT NULL,
  `name_en` varchar(150) NOT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `source_reference_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_cat_active_sort` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `data_sources`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `data_sources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `source_type` enum('ministry','nusuk','official_campaign_website','official_company_website','campaign_representative_submission','admin_verified_document','other') NOT NULL,
  `organization` varchar(200) NOT NULL,
  `canonical_url` varchar(500) DEFAULT NULL,
  `is_official` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_data_sources_type` (`source_type`,`is_official`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `guide_sections`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `guide_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `title_ar` varchar(150) NOT NULL,
  `title_en` varchar(150) NOT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'book',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','hidden') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_guide_sections_slug` (`slug`),
  KEY `idx_guide_sections_status` (`status`),
  KEY `idx_guide_sections_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `housing_locations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `housing_locations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_ar` varchar(100) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `languages`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `languages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `name_native` varchar(50) NOT NULL,
  `name_en` varchar(50) NOT NULL,
  `direction` enum('rtl','ltr') NOT NULL DEFAULT 'ltr',
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_lang_code` (`code`),
  KEY `idx_lang_enabled` (`is_enabled`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `meal_types`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `meal_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_ar` varchar(100) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `password_reset_tokens`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(150) NOT NULL,
  `token` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`email`),
  KEY `idx_pwd_reset_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `personal_access_tokens`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(100) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_tokens_lookup` (`tokenable_type`,`tokenable_id`),
  KEY `idx_tokens_hash` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `roles`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name_ar` varchar(100) NOT NULL,
  `display_name_en` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `idx_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `services`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_ar` varchar(150) NOT NULL,
  `name_en` varchar(150) NOT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `category` enum('guidance','medical','amenities','baggage','accessibility','general') NOT NULL DEFAULT 'general',
  `icon` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_services_active_category` (`is_active`,`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `settings`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`),
  KEY `idx_settings_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `site_content_sections`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_content_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section_key` varchar(60) NOT NULL,
  `title_ar` varchar(200) DEFAULT NULL,
  `title_en` varchar(200) DEFAULT NULL,
  `subtitle_ar` text DEFAULT NULL,
  `subtitle_en` text DEFAULT NULL,
  `content_ar` mediumtext DEFAULT NULL,
  `content_en` mediumtext DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `section_key` (`section_key`),
  KEY `idx_content_sections_key` (`section_key`),
  KEY `idx_content_sections_status` (`status`),
  KEY `idx_content_sections_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `site_hero_slides`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_hero_slides` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slide_key` varchar(60) NOT NULL,
  `badge_ar` varchar(150) DEFAULT NULL,
  `badge_en` varchar(150) DEFAULT NULL,
  `badge_icon` varchar(50) DEFAULT 'kaaba',
  `title_ar` varchar(200) NOT NULL,
  `highlight_ar` varchar(200) DEFAULT NULL,
  `title_en` varchar(200) NOT NULL,
  `highlight_en` varchar(200) DEFAULT NULL,
  `description_ar` text NOT NULL,
  `description_en` text NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `primary_cta_label_ar` varchar(100) DEFAULT NULL,
  `primary_cta_label_en` varchar(100) DEFAULT NULL,
  `primary_cta_url` varchar(255) DEFAULT NULL,
  `secondary_cta_label_ar` varchar(100) DEFAULT NULL,
  `secondary_cta_label_en` varchar(100) DEFAULT NULL,
  `secondary_cta_url` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slide_key` (`slide_key`),
  KEY `idx_hero_slides_status` (`status`),
  KEY `idx_hero_slides_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `transport_modes`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transport_modes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_ar` varchar(100) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `source_references`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `source_references` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `data_source_id` bigint(20) unsigned NOT NULL,
  `entity_type` varchar(64) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `reference_url` varchar(500) DEFAULT NULL,
  `document_reference` varchar(150) DEFAULT NULL,
  `retrieved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `source_updated_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_src_ref_ds` (`data_source_id`),
  KEY `idx_source_ref_entity` (`entity_type`,`entity_id`),
  CONSTRAINT `fk_src_ref_ds` FOREIGN KEY (`data_source_id`) REFERENCES `data_sources` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `users`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nationality` varchar(80) DEFAULT NULL,
  `national_id` varchar(50) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `approval_status` enum('pending_approval','approved','rejected') NOT NULL DEFAULT 'approved',
  `rejection_reason` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `national_id` (`national_id`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_phone` (`phone`),
  KEY `idx_users_role` (`role_id`),
  KEY `fk_users_reviewed_by` (`reviewed_by`),
  KEY `idx_users_approval` (`approval_status`),
  CONSTRAINT `fk_users_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `admin_review_actions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_review_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_user_id` bigint(20) unsigned NOT NULL,
  `entity_type` varchar(64) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `action` enum('submitted','opened_for_review','source_verified','changes_requested','approved','rejected','published','unpublished') NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_rev_act_user` (`admin_user_id`),
  KEY `idx_rev_act_entity` (`entity_type`,`entity_id`),
  CONSTRAINT `fk_rev_act_user` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `audit_logs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(64) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_audit_user` (`actor_user_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `companies`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `representative_id` bigint(20) unsigned DEFAULT NULL,
  `name_ar` varchar(200) NOT NULL,
  `name_en` varchar(200) NOT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `history_ar` text DEFAULT NULL,
  `history_en` text DEFAULT NULL,
  `commercial_registration_number` varchar(100) DEFAULT NULL,
  `license_number` varchar(100) DEFAULT NULL,
  `license_issuing_authority` varchar(200) DEFAULT NULL,
  `license_status` enum('unverified','verified','expired','suspended','cancelled') DEFAULT NULL,
  `license_issue_date` date DEFAULT NULL,
  `license_expiry_date` date DEFAULT NULL,
  `license_verified_at` timestamp NULL DEFAULT NULL,
  `establishment_year` int(10) unsigned DEFAULT NULL,
  `establishment_date` date DEFAULT NULL,
  `official_website_url` varchar(255) DEFAULT NULL,
  `app_store_android_url` varchar(500) DEFAULT NULL,
  `app_store_ios_url` varchar(500) DEFAULT NULL,
  `official_email` varchar(150) DEFAULT NULL,
  `official_phone` varchar(30) DEFAULT NULL,
  `secondary_phone` varchar(30) DEFAULT NULL,
  `headquarters_city` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `approval_status` enum('draft','submitted','under_review','changes_requested','approved','rejected') NOT NULL DEFAULT 'draft',
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_companies_rep` (`representative_id`),
  KEY `idx_companies_license` (`license_number`),
  KEY `idx_companies_active` (`is_active`),
  KEY `fk_companies_reviewed_by` (`reviewed_by`),
  KEY `idx_companies_approval` (`approval_status`),
  CONSTRAINT `fk_companies_rep` FOREIGN KEY (`representative_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_companies_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `contact_messages`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `message_type` varchar(50) NOT NULL DEFAULT 'general',
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `admin_note` text DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `status` enum('new','read','in_progress','resolved','archived') NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_contact_user` (`user_id`),
  KEY `idx_contact_status` (`status`),
  KEY `idx_contact_email` (`email`),
  KEY `idx_contact_created_at` (`created_at`),
  KEY `idx_contact_msg_type` (`message_type`),
  CONSTRAINT `fk_contact_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `guide_contents`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `guide_contents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guide_section_id` bigint(20) unsigned NOT NULL,
  `slug` varchar(120) NOT NULL,
  `content_type` varchar(50) NOT NULL DEFAULT 'guidance',
  `title_ar` varchar(200) NOT NULL,
  `title_en` varchar(200) NOT NULL,
  `summary_ar` text DEFAULT NULL,
  `summary_en` text DEFAULT NULL,
  `body_ar` mediumtext NOT NULL,
  `body_en` mediumtext NOT NULL,
  `notice_ar` text DEFAULT NULL,
  `notice_en` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `publication_status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_guide_content_created_by` (`created_by`),
  KEY `fk_guide_content_updated_by` (`updated_by`),
  KEY `idx_guide_content_slug` (`slug`),
  KEY `idx_guide_content_section` (`guide_section_id`),
  KEY `idx_guide_content_status` (`publication_status`),
  KEY `idx_guide_content_type` (`content_type`),
  KEY `idx_guide_content_sort` (`sort_order`),
  CONSTRAINT `fk_guide_content_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_guide_content_section` FOREIGN KEY (`guide_section_id`) REFERENCES `guide_sections` (`id`),
  CONSTRAINT `fk_guide_content_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `guide_faqs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `guide_faqs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guide_section_id` bigint(20) unsigned DEFAULT NULL,
  `question_ar` text NOT NULL,
  `question_en` text NOT NULL,
  `answer_ar` mediumtext NOT NULL,
  `answer_en` mediumtext NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `publication_status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_guide_faq_section` (`guide_section_id`),
  KEY `fk_guide_faq_created_by` (`created_by`),
  KEY `fk_guide_faq_updated_by` (`updated_by`),
  KEY `idx_guide_faq_status` (`publication_status`),
  KEY `idx_guide_faq_sort` (`sort_order`),
  CONSTRAINT `fk_guide_faq_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_guide_faq_section` FOREIGN KEY (`guide_section_id`) REFERENCES `guide_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_guide_faq_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `media_assets`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `media_assets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` int(10) unsigned NOT NULL,
  `width` int(10) unsigned DEFAULT NULL,
  `height` int(10) unsigned DEFAULT NULL,
  `alt_ar` varchar(255) DEFAULT NULL,
  `alt_en` varchar(255) DEFAULT NULL,
  `caption_ar` text DEFAULT NULL,
  `caption_en` text DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uploaded_by` (`uploaded_by`),
  CONSTRAINT `fk_media_assets_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `notifications`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `recipient_user_id` bigint(20) unsigned NOT NULL,
  `type` varchar(60) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `entity_type` varchar(60) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `action_url` varchar(255) DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_recipient` (`recipient_user_id`),
  KEY `idx_notif_read_at` (`read_at`),
  KEY `idx_notif_created_at` (`created_at`),
  KEY `idx_notif_recipient_read` (`recipient_user_id`,`read_at`),
  CONSTRAINT `fk_notif_recipient` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `verification_records`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `verification_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(64) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `field_name` varchar(64) NOT NULL,
  `status` enum('unverified','submitted','verified','conflicting','expired','rejected') NOT NULL DEFAULT 'unverified',
  `source_reference_id` bigint(20) unsigned DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_verif_src_ref` (`source_reference_id`),
  KEY `fk_verif_user` (`verified_by`),
  KEY `idx_verif_entity_field` (`entity_type`,`entity_id`,`field_name`,`is_current`),
  KEY `idx_verif_status` (`status`),
  CONSTRAINT `fk_verif_src_ref` FOREIGN KEY (`source_reference_id`) REFERENCES `source_references` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_verif_user` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaigns`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaigns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `establishment_date` date DEFAULT NULL,
  `campaign_name_ar` varchar(255) NOT NULL,
  `campaign_name_en` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `permit_number` varchar(100) DEFAULT NULL,
  `permit_number_status` enum('unverified','verified','pending_check','invalid') DEFAULT NULL,
  `permit_issue_date` date DEFAULT NULL,
  `permit_expiry_date` date DEFAULT NULL,
  `permit_issuing_authority` varchar(200) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `price_currency` varchar(10) NOT NULL DEFAULT 'SAR',
  `price_status` enum('unverified','verified','estimated','contact_required') DEFAULT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `history_ar` text DEFAULT NULL,
  `history_en` text DEFAULT NULL,
  `official_external_registration_url` varchar(500) DEFAULT NULL,
  `app_store_android_url` varchar(500) DEFAULT NULL,
  `app_store_ios_url` varchar(500) DEFAULT NULL,
  `official_contact_phone` varchar(30) DEFAULT NULL,
  `official_contact_email` varchar(150) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `season_year` int(10) unsigned NOT NULL DEFAULT 2026,
  `visibility_status` enum('draft','submitted','under_review','changes_requested','approved','published','rejected','archived') NOT NULL DEFAULT 'draft',
  `verification_summary` enum('unverified','partially_verified','verified','disputed') NOT NULL DEFAULT 'unverified',
  `featured_image_url` varchar(255) DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_campaigns_company` (`company_id`),
  KEY `fk_campaigns_category` (`category_id`),
  KEY `idx_campaigns_visibility` (`visibility_status`,`season_year`),
  KEY `idx_campaigns_verification` (`verification_summary`),
  KEY `idx_campaigns_permit` (`permit_number`),
  KEY `idx_campaigns_season` (`season_year`),
  CONSTRAINT `fk_campaigns_category` FOREIGN KEY (`category_id`) REFERENCES `campaign_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_campaigns_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `entity_media`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `entity_media` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `media_id` bigint(20) unsigned NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `media_role` varchar(50) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_entity_lookup` (`entity_type`,`entity_id`,`media_role`),
  KEY `idx_sort_order` (`sort_order`),
  KEY `idx_is_primary` (`is_primary`),
  KEY `idx_media_id` (`media_id`),
  CONSTRAINT `fk_entity_media_media_id` FOREIGN KEY (`media_id`) REFERENCES `media_assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaign_housing`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_housing` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `housing_location_id` bigint(20) unsigned NOT NULL,
  `accommodation_name` varchar(200) NOT NULL,
  `accommodation_type` enum('hotel','building','tent_camp','hospitality_tower','other') NOT NULL DEFAULT 'hotel',
  `address` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `room_type` varchar(100) DEFAULT NULL,
  `room_capacity` int(10) unsigned DEFAULT NULL,
  `bathroom_type` varchar(100) DEFAULT NULL,
  `bathroom_count` int(10) unsigned DEFAULT NULL,
  `air_conditioning` varchar(100) DEFAULT NULL,
  `accessibility_features` text DEFAULT NULL,
  `distance_from_relevant_site` varchar(150) DEFAULT NULL,
  `notes_ar` text DEFAULT NULL,
  `notes_en` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_housing_camp` (`campaign_id`),
  KEY `idx_housing_loc` (`housing_location_id`),
  CONSTRAINT `fk_housing_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_housing_loc` FOREIGN KEY (`housing_location_id`) REFERENCES `housing_locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaign_meals`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_meals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `meal_type_id` bigint(20) unsigned NOT NULL,
  `meal_category` enum('packaged','fresh_buffet','snack_box','other') NOT NULL DEFAULT 'fresh_buffet',
  `meal_name_ar` varchar(150) NOT NULL,
  `meal_name_en` varchar(150) NOT NULL,
  `serving_time` varchar(100) DEFAULT NULL,
  `days_available` varchar(150) DEFAULT NULL,
  `dietary_notes` text DEFAULT NULL,
  `included_in_price` tinyint(1) NOT NULL DEFAULT 1,
  `notes_ar` text DEFAULT NULL,
  `notes_en` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_meals_type` (`meal_type_id`),
  KEY `idx_meals_camp` (`campaign_id`,`meal_category`),
  CONSTRAINT `fk_meals_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_meals_type` FOREIGN KEY (`meal_type_id`) REFERENCES `meal_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaign_services`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `is_included` tinyint(1) NOT NULL DEFAULT 1,
  `additional_cost` decimal(10,2) DEFAULT NULL,
  `details_ar` varchar(255) DEFAULT NULL,
  `details_en` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_campaign_service` (`campaign_id`,`service_id`),
  KEY `fk_camp_serv_serv` (`service_id`),
  CONSTRAINT `fk_camp_serv_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_camp_serv_serv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaign_submissions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `representative_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `submission_status` enum('draft','submitted','under_review','changes_requested','approved','rejected') NOT NULL DEFAULT 'draft',
  `current_step` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_sub_rep` (`representative_id`),
  KEY `fk_sub_comp` (`company_id`),
  KEY `fk_sub_camp` (`campaign_id`),
  KEY `idx_sub_status` (`submission_status`),
  CONSTRAINT `fk_sub_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sub_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sub_rep` FOREIGN KEY (`representative_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaign_transportation`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_transportation` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `transport_mode_id` bigint(20) unsigned NOT NULL,
  `route_type` enum('city_to_makkah','holy_sites_corridor','internal_shuttle','other') NOT NULL,
  `origin` varchar(150) NOT NULL,
  `destination` varchar(150) NOT NULL,
  `provider_name` varchar(150) DEFAULT NULL,
  `vehicle_type` varchar(100) DEFAULT NULL,
  `schedule_text` text DEFAULT NULL,
  `departure_time` time DEFAULT NULL,
  `arrival_time` time DEFAULT NULL,
  `route_notes` text DEFAULT NULL,
  `included_in_price` tinyint(1) NOT NULL DEFAULT 1,
  `extra_cost` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_trans_mode` (`transport_mode_id`),
  KEY `idx_trans_camp_route` (`campaign_id`,`route_type`),
  CONSTRAINT `fk_trans_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trans_mode` FOREIGN KEY (`transport_mode_id`) REFERENCES `transport_modes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `company_season_participations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `company_season_participations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `season_year` int(10) unsigned NOT NULL,
  `hijri_year` int(10) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_key` bigint(20) unsigned GENERATED ALWAYS AS (ifnull(`campaign_id`,0)) STORED,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `category_key` bigint(20) unsigned GENERATED ALWAYS AS (ifnull(`category_id`,0)) STORED,
  `package_count` int(10) unsigned DEFAULT NULL,
  `permit_number` varchar(100) DEFAULT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `verification_status` enum('unverified','partially_verified','verified','disputed') NOT NULL DEFAULT 'unverified',
  `review_status` enum('draft','submitted','under_review','changes_requested','approved','rejected') NOT NULL DEFAULT 'draft',
  `source_reference_id` bigint(20) unsigned DEFAULT NULL,
  `supporting_reference` varchar(500) DEFAULT NULL,
  `document_path` varchar(500) DEFAULT NULL,
  `admin_feedback` text DEFAULT NULL,
  `submitted_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_company_season_camp_cat_norm` (`company_id`,`season_year`,`campaign_key`,`category_key`),
  KEY `idx_csp_company_season` (`company_id`,`season_year`),
  KEY `idx_csp_verification` (`verification_status`),
  KEY `fk_csp_campaign` (`campaign_id`),
  KEY `fk_csp_category` (`category_id`),
  KEY `fk_csp_source_ref` (`source_reference_id`),
  KEY `idx_csp_review_status` (`review_status`),
  KEY `idx_csp_submitted_by` (`submitted_by`),
  KEY `idx_csp_reviewed_by` (`reviewed_by`),
  CONSTRAINT `fk_csp_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`),
  CONSTRAINT `fk_csp_category` FOREIGN KEY (`category_id`) REFERENCES `campaign_categories` (`id`),
  CONSTRAINT `fk_csp_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_csp_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_csp_source_ref` FOREIGN KEY (`source_reference_id`) REFERENCES `source_references` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_csp_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `favorites`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `favorites` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_campaign_fav` (`user_id`,`campaign_id`),
  KEY `fk_fav_camp` (`campaign_id`),
  CONSTRAINT `fk_fav_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `reviews`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `review_title` varchar(150) DEFAULT NULL,
  `review_text` text NOT NULL,
  `status` enum('pending_moderation','approved','rejected','archived') NOT NULL DEFAULT 'pending_moderation',
  `is_verified_experience` tinyint(1) DEFAULT NULL,
  `verification_status` enum('unverified','verified','rejected') NOT NULL DEFAULT 'unverified',
  `moderated_by` bigint(20) unsigned DEFAULT NULL,
  `moderated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reviews_user_campaign` (`user_id`,`campaign_id`),
  KEY `fk_rev_user` (`user_id`),
  KEY `fk_rev_mod` (`moderated_by`),
  KEY `idx_reviews_campaign` (`campaign_id`,`status`),
  CONSTRAINT `fk_rev_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_mod` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaign_submission_documents`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_submission_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `submission_id` bigint(20) unsigned NOT NULL,
  `document_type` varchar(100) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `stored_path` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size_bytes` bigint(20) unsigned NOT NULL,
  `checksum_sha256` varchar(64) NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_sub_docs_sub` (`submission_id`),
  CONSTRAINT `fk_sub_docs_sub` FOREIGN KEY (`submission_id`) REFERENCES `campaign_submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: `campaign_submission_steps`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_submission_steps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `submission_id` bigint(20) unsigned NOT NULL,
  `step_number` tinyint(3) unsigned NOT NULL,
  `step_name` varchar(100) NOT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
  `step_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`step_data`)),
  `feedback_notes` text DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submission_step` (`submission_id`,`step_number`),
  CONSTRAINT `fk_sub_steps_sub` FOREIGN KEY (`submission_id`) REFERENCES `campaign_submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
