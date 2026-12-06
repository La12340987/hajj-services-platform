-- ============================================================================
-- Migration: 20261205_000002_mariadb_118_compatibility.sql
-- Description:
--   Resolve MariaDB 11.8.9 compatibility error #1901:
--     "Function or expression 'campaign_id' cannot be used in the GENERATED
--      ALWAYS AS clause of 'campaign_key'"
--
-- Root Cause:
--   In MariaDB 11.8.9 (and newer InnoDB releases enforcing generated-column /
--   FK referential-action safety), a STORED generated column cannot reference
--   a nullable base column (`campaign_id`, `category_id`) whose FOREIGN KEY
--   uses a cascading/mutating referential action such as `ON DELETE SET NULL`.
--   (Note: switching `campaign_key`/`category_key` to VIRTUAL with ON DELETE
--   SET NULL was empirically tested and REJECTED because MariaDB 10.4.27
--   silently fails to update the secondary UNIQUE index after FK nullification,
--   causing duplicate-prevention bypass and InnoDB FK corruption.)
--
-- Permanent Dual-Version Solution (MariaDB 10.4.27 + MariaDB 11.8.9):
--   1. Preserve `campaign_key` and `category_key` as STORED generated columns
--      and preserve `UNIQUE KEY uq_company_season_camp_cat_norm` so InnoDB
--      atomically enforces normalized uniqueness across nullable columns with
--      zero trigger privileges required (safe under Hostinger MariaDB 11.8.9-log).
--   2. Update `fk_csp_campaign` and `fk_csp_category` from `ON DELETE SET NULL`
--      to `ON DELETE RESTRICT`.
--   3. Pair with explicit transactional safe-detach & duplicate-conflict
--      protection in `AdminCampaignRepository::deleteCampaignPermanently()` and
--      `AdminCampaignCategoryRepository::deleteSafely()`.
--
-- Compatibility:
--   - MariaDB 10.4.27 (verified)
--   - MariaDB 11.8.9 (verified)
--   - MySQL 5.7.6+ / 8.0+ (InnoDB, utf8mb4_unicode_ci)
--   - Requires ZERO triggers and ZERO SUPER/TRIGGER privileges.
--
-- Fresh Installation Note for MariaDB 11.8.9:
--   Historical migration `20261202_000001_harden_company_season_participations.sql`
--   is preserved unmodified for audit history and cannot be replayed directly
--   on MariaDB 11.8.9 without first altering `fk_csp_campaign`/`fk_csp_category`
--   to `ON DELETE RESTRICT`. For fresh MariaDB 11.8.9 installations, import the
--   consolidated `deployment/database/Hajjk_Production_Clean.sql` export.
--
-- Preflight Checks (Read-Only — verify before executing on populated DB):
--   SELECT TABLE_NAME, CONSTRAINT_NAME, DELETE_RULE
--   FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
--   WHERE CONSTRAINT_SCHEMA = DATABASE()
--     AND TABLE_NAME = 'company_season_participations'
--     AND CONSTRAINT_NAME IN ('fk_csp_campaign', 'fk_csp_category');
--
--   SELECT COUNT(*) AS orphan_campaigns
--   FROM company_season_participations p
--   LEFT JOIN campaigns c ON c.id = p.campaign_id
--   WHERE p.campaign_id IS NOT NULL AND c.id IS NULL;
--
--   SELECT COUNT(*) AS orphan_categories
--   FROM company_season_participations p
--   LEFT JOIN campaign_categories cc ON cc.id = p.category_id
--   WHERE p.category_id IS NOT NULL AND cc.id IS NULL;
--
-- Rollback Instructions & Limitations:
--   WARNING: Rolling back to `ON DELETE SET NULL` is ONLY syntactically
--   accepted on legacy MariaDB 10.4.x. It WILL FAIL with Error #1901 on
--   MariaDB 11.8.9+ unless the STORED generated columns are also dropped.
--   Legacy MariaDB 10.4.x rollback ONLY:
--     ALTER TABLE `company_season_participations`
--       DROP FOREIGN KEY `fk_csp_campaign`,
--       DROP FOREIGN KEY `fk_csp_category`;
--     ALTER TABLE `company_season_participations`
--       ADD CONSTRAINT `fk_csp_campaign`
--         FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
--       ADD CONSTRAINT `fk_csp_category`
--         FOREIGN KEY (`category_id`) REFERENCES `campaign_categories` (`id`) ON DELETE SET NULL;
-- ============================================================================

ALTER TABLE `company_season_participations`
  DROP FOREIGN KEY `fk_csp_campaign`,
  DROP FOREIGN KEY `fk_csp_category`;

ALTER TABLE `company_season_participations`
  ADD CONSTRAINT `fk_csp_campaign`
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_csp_category`
    FOREIGN KEY (`category_id`) REFERENCES `campaign_categories` (`id`) ON DELETE RESTRICT;
