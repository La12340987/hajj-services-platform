-- ============================================================================
-- Rollback: 20261129_000001_academic_historical_expansion_rollback.sql
-- Description: Revert academic historical expansion changes.
-- ============================================================================

-- 1. Drop company season participations table
DROP TABLE IF EXISTS `company_season_participations`;

-- 2. Drop added columns from `campaigns`
ALTER TABLE `campaigns`
  DROP COLUMN IF EXISTS `app_store_ios_url`,
  DROP COLUMN IF EXISTS `app_store_android_url`,
  DROP COLUMN IF EXISTS `permit_issuing_authority`,
  DROP COLUMN IF EXISTS `permit_expiry_date`,
  DROP COLUMN IF EXISTS `permit_issue_date`,
  DROP COLUMN IF EXISTS `history_en`,
  DROP COLUMN IF EXISTS `history_ar`,
  DROP COLUMN IF EXISTS `establishment_date`;

-- 3. Drop added columns from `companies`
ALTER TABLE `companies`
  DROP COLUMN IF EXISTS `app_store_ios_url`,
  DROP COLUMN IF EXISTS `app_store_android_url`,
  DROP COLUMN IF EXISTS `secondary_phone`,
  DROP COLUMN IF EXISTS `license_expiry_date`,
  DROP COLUMN IF EXISTS `license_issue_date`,
  DROP COLUMN IF EXISTS `license_issuing_authority`,
  DROP COLUMN IF EXISTS `history_en`,
  DROP COLUMN IF EXISTS `history_ar`,
  DROP COLUMN IF EXISTS `description_en`,
  DROP COLUMN IF EXISTS `description_ar`,
  DROP COLUMN IF EXISTS `establishment_date`;
