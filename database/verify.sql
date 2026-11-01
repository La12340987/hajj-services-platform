-- ========================================================
-- Hajjk (حجك) - Comprehensive Phase 2 Database Verification
-- Checks: Exact 27 tables, InnoDB, utf8mb4_unicode_ci,
--         Foreign keys, zero fake records, polymorphic integrity
-- ========================================================

USE `hajj_services_db`;

-- 1. Check Exact Table Count (Must be exactly 27)
SELECT 
    COUNT(*) AS total_tables,
    CASE WHEN COUNT(*) = 27 THEN 'PASSED' ELSE 'FAILED' END AS table_count_check
FROM information_schema.tables 
WHERE table_schema = 'hajj_services_db';

-- 2. Verify Character Set & Collation (Must be utf8mb4 / utf8mb4_unicode_ci)
SELECT 
    table_name, engine, table_collation
FROM information_schema.tables 
WHERE table_schema = 'hajj_services_db'
ORDER BY table_name;

-- 3. Confirm Zero Booking and Payment Tables (Informational scope - Adjustment #17)
SELECT 
    COUNT(*) AS forbidden_booking_payment_tables,
    CASE WHEN COUNT(*) = 0 THEN 'PASSED' ELSE 'FAILED' END AS forbidden_tables_check
FROM information_schema.tables 
WHERE table_schema = 'hajj_services_db'
  AND table_name IN ('bookings', 'booking_pilgrims', 'payments', 'packages', 'package_features');

-- 4. Check Languages Table (Adjustment #2)
SELECT id, code, name_native, name_en, direction, is_enabled, is_default FROM languages;

-- 5. Confirm Zero Fake Campaigns, Companies, Users, Reviews (Adjustment #21)
SELECT 
    (SELECT COUNT(*) FROM campaigns) AS total_campaigns,
    (SELECT COUNT(*) FROM companies) AS total_companies,
    (SELECT COUNT(*) FROM users) AS total_users,
    (SELECT COUNT(*) FROM reviews) AS total_reviews,
    (SELECT COUNT(*) FROM campaign_categories) AS total_categories;

-- 6. Verify Roles Exist
SELECT id, name, display_name_ar, display_name_en FROM roles;

-- 7. Verify Housing Locations & Transport Modes
SELECT id, code, name_ar, name_en FROM housing_locations;
SELECT id, code, name_ar, name_en FROM transport_modes;

-- 8. Verify Essential Settings (reviews_enabled must be 0)
SELECT `key`, `value`, `category` FROM settings;

-- 9. Check Polymorphic Integrity (Zero Dangling Source References or Verification Records - Adjustment #10)
SELECT 
    (SELECT COUNT(*) FROM source_references sr WHERE sr.entity_type = 'campaigns' AND sr.entity_id NOT IN (SELECT id FROM campaigns)) AS dangling_sr_campaigns,
    (SELECT COUNT(*) FROM verification_records vr WHERE vr.entity_type = 'campaigns' AND vr.entity_id NOT IN (SELECT id FROM campaigns)) AS dangling_vr_campaigns;

-- 10. Verify Foreign Key Constraints Count
SELECT 
    COUNT(*) AS total_foreign_keys
FROM information_schema.table_constraints
WHERE constraint_schema = 'hajj_services_db'
  AND constraint_type = 'FOREIGN KEY';
