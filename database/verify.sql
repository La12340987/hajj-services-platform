-- ============================================================================
-- Hajjk Platform (حجك) — Read-Only Database Installation Verification Script
-- ============================================================================
-- Run this script after importing `database/schema.sql` and `database/seed.sql`
-- into a fresh empty database. All statements below are strictly READ-ONLY.
-- ============================================================================

-- 1. Engine & Database Identity
SELECT DATABASE() AS active_database, VERSION() AS server_version;

-- 2. Expected Table Count (Expected: 37)
SELECT COUNT(*) AS table_count,
       CASE WHEN COUNT(*) = 37 THEN 'PASS' ELSE 'FAIL' END AS status
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE';

-- 3. Expected Foreign Key Count (Expected: 45)
SELECT COUNT(*) AS foreign_key_count,
       CASE WHEN COUNT(*) = 45 THEN 'PASS' ELSE 'FAIL' END AS status
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY';

-- 4. Verify Zero Triggers (Dual MariaDB 10.4.27 + 11.8.9 Compatibility — Expected: 0)
SELECT COUNT(*) AS trigger_count,
       CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END AS status
FROM INFORMATION_SCHEMA.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE();

-- 5. Verify STORED Generated Normalization Keys on `company_season_participations`
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, EXTRA, GENERATION_EXPRESSION
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'company_season_participations'
  AND COLUMN_NAME IN ('campaign_key', 'category_key')
ORDER BY COLUMN_NAME;

-- 6. Verify MariaDB 11.8.9-Compatible `ON DELETE RESTRICT` Rules on `company_season_participations`
SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME, DELETE_RULE,
       CASE WHEN DELETE_RULE = 'RESTRICT' THEN 'PASS' ELSE 'FAIL' END AS status
FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME = 'company_season_participations'
  AND CONSTRAINT_NAME IN ('fk_csp_campaign', 'fk_csp_category')
ORDER BY CONSTRAINT_NAME;

-- 7. Verify Key Composite Unique Constraints
SELECT TABLE_NAME, INDEX_NAME,
       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ', ') AS indexed_columns
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND NON_UNIQUE = 0
  AND INDEX_NAME IN ('uq_company_season_camp_cat_norm', 'uq_reviews_user_campaign')
GROUP BY TABLE_NAME, INDEX_NAME
ORDER BY TABLE_NAME, INDEX_NAME;

-- 8. Verify Reference Seed Population
SELECT 'roles' AS reference_table, COUNT(*) AS row_count FROM roles
UNION ALL SELECT 'languages', COUNT(*) FROM languages
UNION ALL SELECT 'campaign_categories', COUNT(*) FROM campaign_categories
UNION ALL SELECT 'housing_locations', COUNT(*) FROM housing_locations
UNION ALL SELECT 'transport_modes', COUNT(*) FROM transport_modes
UNION ALL SELECT 'meal_types', COUNT(*) FROM meal_types
UNION ALL SELECT 'services', COUNT(*) FROM services
UNION ALL SELECT 'settings', COUNT(*) FROM settings
UNION ALL SELECT 'guide_sections', COUNT(*) FROM guide_sections
UNION ALL SELECT 'guide_contents', COUNT(*) FROM guide_contents
UNION ALL SELECT 'guide_faqs', COUNT(*) FROM guide_faqs
UNION ALL SELECT 'site_content_sections', COUNT(*) FROM site_content_sections
UNION ALL SELECT 'site_hero_slides', COUNT(*) FROM site_hero_slides;

-- 9. Verify Absence of Operational Users, Companies, Campaigns, and Secrets Immediately After Seed
SELECT 'users' AS operational_table, COUNT(*) AS row_count,
       CASE WHEN COUNT(*) = 0 THEN 'PASS (clean)' ELSE 'INFO (provisioned)' END AS status FROM users
UNION ALL SELECT 'companies', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END FROM companies
UNION ALL SELECT 'campaigns', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END FROM campaigns
UNION ALL SELECT 'company_season_participations', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END FROM company_season_participations
UNION ALL SELECT 'personal_access_tokens', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END FROM personal_access_tokens
UNION ALL SELECT 'password_reset_tokens', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END FROM password_reset_tokens
UNION ALL SELECT 'audit_logs', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'PASS' ELSE 'FAIL' END FROM audit_logs;

-- 10. Verify Essential Application & Branding Settings
SELECT `key`, `value`, `category`
FROM settings
WHERE `key` IN (
    'current_hajj_season',
    'current_hajj_season_hijri',
    'platform_default_language',
    'platform_name_ar',
    'platform_logo_url',
    'platform_icon_url',
    'platform_favicon_url',
    'maintenance_mode_enabled'
)
ORDER BY `key`;
