<?php
declare(strict_types=1);

/**
 * Historical Migration Runner for Hajj Services Platform
 * Applies 20261129_000001_academic_historical_expansion safely on legacy databases.
 * NOTE: For fresh installations, import `database/schema.sql` directly instead of running this script.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Forbidden: Migration utilities can only be executed from PHP CLI.\n";
    exit(1);
}

require_once dirname(__DIR__) . '/core/Database.php';

try {
    $db = \HajjPlatform\core\Database::getConnection();
    echo "[MIGRATE] Connected to database: " . $db->query("SELECT DATABASE()")->fetchColumn() . "\n";

    // Helper to check column existence
    $columnExists = function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    };

    // Helper to check table existence
    $tableExists = function (PDO $pdo, string $table): bool {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $stmt->execute([$table]);
        return (int)$stmt->fetchColumn() > 0;
    };

    // 1. Companies Columns
    $companyColumns = [
        'establishment_date' => "ALTER TABLE `companies` ADD COLUMN `establishment_date` DATE NULL AFTER `establishment_year`",
        'description_ar' => "ALTER TABLE `companies` ADD COLUMN `description_ar` TEXT NULL AFTER `name_en`",
        'description_en' => "ALTER TABLE `companies` ADD COLUMN `description_en` TEXT NULL AFTER `description_ar`",
        'history_ar' => "ALTER TABLE `companies` ADD COLUMN `history_ar` TEXT NULL AFTER `description_en`",
        'history_en' => "ALTER TABLE `companies` ADD COLUMN `history_en` TEXT NULL AFTER `history_ar`",
        'license_issuing_authority' => "ALTER TABLE `companies` ADD COLUMN `license_issuing_authority` VARCHAR(200) NULL AFTER `license_number`",
        'license_issue_date' => "ALTER TABLE `companies` ADD COLUMN `license_issue_date` DATE NULL AFTER `license_status`",
        'license_expiry_date' => "ALTER TABLE `companies` ADD COLUMN `license_expiry_date` DATE NULL AFTER `license_issue_date`",
        'secondary_phone' => "ALTER TABLE `companies` ADD COLUMN `secondary_phone` VARCHAR(30) NULL AFTER `official_phone`",
        'app_store_android_url' => "ALTER TABLE `companies` ADD COLUMN `app_store_android_url` VARCHAR(500) NULL AFTER `official_website_url`",
        'app_store_ios_url' => "ALTER TABLE `companies` ADD COLUMN `app_store_ios_url` VARCHAR(500) NULL AFTER `app_store_android_url`",
    ];

    foreach ($companyColumns as $col => $sql) {
        if (!$columnExists($db, 'companies', $col)) {
            $db->exec($sql);
            echo "[MIGRATE] Added column `companies`.`$col`\n";
        } else {
            echo "[MIGRATE] Column `companies`.`$col` already exists (skipping)\n";
        }
    }

    // 2. Campaigns Columns
    $campaignColumns = [
        'establishment_date' => "ALTER TABLE `campaigns` ADD COLUMN `establishment_date` DATE NULL AFTER `category_id`",
        'history_ar' => "ALTER TABLE `campaigns` ADD COLUMN `history_ar` TEXT NULL AFTER `description_en`",
        'history_en' => "ALTER TABLE `campaigns` ADD COLUMN `history_en` TEXT NULL AFTER `history_ar`",
        'permit_issue_date' => "ALTER TABLE `campaigns` ADD COLUMN `permit_issue_date` DATE NULL AFTER `permit_number_status`",
        'permit_expiry_date' => "ALTER TABLE `campaigns` ADD COLUMN `permit_expiry_date` DATE NULL AFTER `permit_issue_date`",
        'permit_issuing_authority' => "ALTER TABLE `campaigns` ADD COLUMN `permit_issuing_authority` VARCHAR(200) NULL AFTER `permit_expiry_date`",
        'app_store_android_url' => "ALTER TABLE `campaigns` ADD COLUMN `app_store_android_url` VARCHAR(500) NULL AFTER `official_external_registration_url`",
        'app_store_ios_url' => "ALTER TABLE `campaigns` ADD COLUMN `app_store_ios_url` VARCHAR(500) NULL AFTER `app_store_android_url`",
    ];

    foreach ($campaignColumns as $col => $sql) {
        if (!$columnExists($db, 'campaigns', $col)) {
            $db->exec($sql);
            echo "[MIGRATE] Added column `campaigns`.`$col`\n";
        } else {
            echo "[MIGRATE] Column `campaigns`.`$col` already exists (skipping)\n";
        }
    }

    // 3. Create company_season_participations Table
    if (!$tableExists($db, 'company_season_participations')) {
        $createTableSql = "CREATE TABLE IF NOT EXISTS `company_season_participations` (
          `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
          `company_id` BIGINT(20) UNSIGNED NOT NULL,
          `season_year` INT(10) UNSIGNED NOT NULL,
          `hijri_year` INT(10) UNSIGNED NULL DEFAULT NULL,
          `campaign_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `category_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `package_count` INT(10) UNSIGNED NULL DEFAULT NULL,
          `permit_number` VARCHAR(100) NULL DEFAULT NULL,
          `description_ar` TEXT NULL DEFAULT NULL,
          `description_en` TEXT NULL DEFAULT NULL,
          `verification_status` ENUM('unverified','partially_verified','verified','disputed') NOT NULL DEFAULT 'unverified',
          `source_reference_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uq_company_season_camp_cat` (`company_id`, `season_year`, `campaign_id`, `category_id`),
          KEY `idx_csp_company_season` (`company_id`, `season_year`),
          KEY `idx_csp_verification` (`verification_status`),
          CONSTRAINT `fk_csp_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
          CONSTRAINT `fk_csp_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
          CONSTRAINT `fk_csp_category` FOREIGN KEY (`category_id`) REFERENCES `campaign_categories` (`id`) ON DELETE SET NULL,
          CONSTRAINT `fk_csp_source_ref` FOREIGN KEY (`source_reference_id`) REFERENCES `source_references` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $db->exec($createTableSql);
        echo "[MIGRATE] Created table `company_season_participations`\n";
    } else {
        echo "[MIGRATE] Table `company_season_participations` already exists (skipping)\n";
    }

    echo "\n>>> MIGRATION COMPLETED SUCCESSFULLY <<<\n";
} catch (Throwable $e) {
    echo "[MIGRATE ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
