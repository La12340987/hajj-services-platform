-- ========================================================
-- Hajjk (حجك) - Baseline Reference Seed Data
-- Policy: ZERO fake campaigns, ZERO fake prices, ZERO fake permits,
--         ZERO fake reviews, ZERO fake classifications.
-- ========================================================

USE `hajj_services_db`;

-- 1. Essential Platform Roles
INSERT INTO `roles` (`id`, `name`, `display_name_ar`, `display_name_en`, `description`) VALUES
(1, 'pilgrim', 'حاج / زائر', 'Pilgrim / Visitor', 'Public visitor browsing verified campaigns, saving bookmarks, and submitting reviews'),
(2, 'campaign_representative', 'ممثل حملة', 'Campaign Representative', 'Campaign representative account for submitting campaign data for review and verification'),
(3, 'admin', 'مدير النظام', 'System Administrator', 'Platform auditor managing sources, verifying factual data points, and publishing approved records')
ON DUPLICATE KEY UPDATE 
    `display_name_ar` = VALUES(`display_name_ar`),
    `display_name_en` = VALUES(`display_name_en`);

-- 2. Languages (Relational Localization - Adjustment #2)
INSERT INTO `languages` (`id`, `code`, `name_native`, `name_en`, `direction`, `is_enabled`, `is_default`, `sort_order`) VALUES
(1, 'ar', 'العربية', 'Arabic', 'rtl', 1, 1, 1),
(2, 'en', 'English', 'English', 'ltr', 1, 0, 2)
ON DUPLICATE KEY UPDATE 
    `name_native` = VALUES(`name_native`),
    `name_en` = VALUES(`name_en`),
    `direction` = VALUES(`direction`);

-- 3. Housing Locations (Adjustment #8: Core Hajj pilgrimage locations)
INSERT INTO `housing_locations` (`id`, `code`, `name_ar`, `name_en`, `sort_order`) VALUES
(1, 'makkah', 'مكة المكرمة', 'Makkah', 1),
(2, 'mina', 'منى', 'Mina', 2),
(3, 'arafat', 'عرفات', 'Arafat', 3),
(4, 'muzdalifah', 'مزدلفة', 'Muzdalifah', 4)
ON DUPLICATE KEY UPDATE 
    `name_ar` = VALUES(`name_ar`),
    `name_en` = VALUES(`name_en`);

-- 4. Transport Modes (Adjustment #7: Neutral technical modes, zero campaign claims)
INSERT INTO `transport_modes` (`id`, `code`, `name_ar`, `name_en`) VALUES
(1, 'bus', 'حافلة', 'Bus'),
(2, 'shuttle_bus', 'حافلة ترددية', 'Shuttle Bus'),
(3, 'train', 'قطار', 'Train'),
(4, 'coach', 'حافلة سياحية', 'Coach'),
(5, 'other', 'أخرى', 'Other')
ON DUPLICATE KEY UPDATE 
    `name_ar` = VALUES(`name_ar`),
    `name_en` = VALUES(`name_en`);

-- 5. Meal Types (Neutral generic meal timing)
INSERT INTO `meal_types` (`id`, `code`, `name_ar`, `name_en`) VALUES
(1, 'breakfast', 'إفطار', 'Breakfast'),
(2, 'lunch', 'غداء', 'Lunch'),
(3, 'dinner', 'عشاء', 'Dinner'),
(4, 'refreshment', 'وجبات خفيفة ومشروبات', 'Refreshments & Beverages')
ON DUPLICATE KEY UPDATE 
    `name_ar` = VALUES(`name_ar`),
    `name_en` = VALUES(`name_en`);

-- 6. Reusable Master Services Catalog (Generic templates only)
INSERT INTO `services` (`id`, `code`, `name_ar`, `name_en`, `category`, `icon`) VALUES
(1, 'religious_guidance', 'مرشد ديني ومحاضرات توعوية', 'Religious Guidance & Lectures', 'guidance', 'book-open'),
(2, 'medical_support', 'رعاية وإسعافات طبية على مدار الساعة', '24/7 Medical Support', 'medical', 'activity'),
(3, 'luggage_handling', 'خدمات مناولة واستلام الأمتعة', 'Luggage Handling Services', 'baggage', 'package'),
(4, 'accessibility_support', 'خدمات مساندة كبار السن وذوي الإعاقة', 'Accessibility & Senior Support', 'accessibility', 'heart'),
(5, 'drinking_water', 'توفير مياه الشرب والمشروبات الباردة', 'Drinking Water & Refreshments', 'amenities', 'droplet'),
(6, 'wifi_access', 'شبكة إنترنت لاسلكي (واي فاي)', 'Wi-Fi Internet Access', 'amenities', 'wifi')
ON DUPLICATE KEY UPDATE 
    `name_ar` = VALUES(`name_ar`),
    `name_en` = VALUES(`name_en`);

-- 7. Platform Settings (Adjustment #5: reviews_enabled = 0 default, no comma-separated language strings)
INSERT INTO `settings` (`key`, `value`, `category`, `description`) VALUES
('current_hajj_season', '2026', 'season', 'Current default Hajj operational season year'),
('platform_default_language', 'ar', 'localization', 'Primary fallback platform language code'),
('campaign_submission_enabled', '1', 'features', 'Enable or disable campaign representative submission wizard'),
('favorites_enabled', '1', 'features', 'Enable pilgrim saved campaigns bookmarks feature'),
('reviews_enabled', '0', 'features', 'Reviews disabled until authentic independent pilgrim verification mechanism is operational (Adjustment #5)'),
('platform_contact_email', NULL, 'contact', 'Configured public contact email (NULL if no verified public address exists)')
ON DUPLICATE KEY UPDATE 
    `value` = VALUES(`value`),
    `description` = VALUES(`description`);
