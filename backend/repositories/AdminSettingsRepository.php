<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminSettingsRepository extends BaseRepository
{
    /**
     * Retrieve all settings as a key-value map.
     *
     * @return array<string, string|null>
     */
    public function getAllSettings(): array
    {
        try {
            $stmt = $this->db->query("SELECT `key`, `value` FROM `settings`");
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('AdminSettingsRepository::getAllSettings error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve a single setting by key.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        try {
            $stmt = $this->db->prepare("SELECT `value` FROM `settings` WHERE `key` = :key LIMIT 1");
            $stmt->execute([':key' => $key]);
            $val = $stmt->fetchColumn();
            if ($val !== false && $val !== null) {
                return $val;
            }
        } catch (Throwable $e) {
            error_log("AdminSettingsRepository::getSetting error for key {$key}: " . $e->getMessage());
        }
        return $default;
    }

    /**
     * Save or update a specific setting value.
     *
     * @param string $key
     * @param string|null $value
     * @param string $category
     * @param string|null $description
     * @return bool
     */
    public function saveSetting(string $key, ?string $value, string $category = 'general', ?string $description = null): bool
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO `settings` (`key`, `value`, `category`, `description`, `created_at`, `updated_at`)
                VALUES (:key, :val, :cat, :descr, NOW(), NOW())
                ON DUPLICATE KEY UPDATE 
                    `value` = VALUES(`value`),
                    `updated_at` = NOW()
            ");

            return $stmt->execute([
                ':key'   => $key,
                ':val'   => $value,
                ':cat'   => $category,
                ':descr' => $description,
            ]);
        } catch (Throwable $e) {
            error_log("AdminSettingsRepository::saveSetting error for key {$key}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all active platform languages.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLanguages(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT `id`, `code`, `name_native`, `name_en`, `direction`, `is_enabled`, `is_default`
                FROM `languages`
                WHERE `is_enabled` = 1
                ORDER BY `sort_order` ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminSettingsRepository::getLanguages error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Set canonical default language in both settings and languages tables.
     *
     * @param string $langCode
     * @return bool
     */
    public function setDefaultLanguage(string $langCode): bool
    {
        try {
            $this->beginTransaction();

            // 1. Update settings table
            $this->saveSetting('platform_default_language', $langCode, 'localization', 'Primary fallback platform language code');

            // 2. Update languages table is_default column
            $stmt = $this->db->prepare("
                UPDATE `languages`
                SET `is_default` = CASE WHEN `code` = :code THEN 1 ELSE 0 END
            ");
            $stmt->execute([':code' => $langCode]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminSettingsRepository::setDefaultLanguage error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Count total managed settings rows.
     *
     * @return int
     */
    public function countTotalSettings(): int
    {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) FROM `settings`");
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Retrieve recent administrative audit events relating to settings.
     *
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getRecentSettingsAudit(int $limit = 10): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    al.*,
                    u.full_name AS actor_name,
                    u.email AS actor_email
                FROM `audit_logs` al
                LEFT JOIN `users` u ON al.actor_user_id = u.id
                WHERE 
                    al.entity_type = 'setting' 
                    OR al.action LIKE '%setting%'
                    OR al.action LIKE '%maintenance%'
                    OR al.action LIKE '%submission%'
                    OR al.action LIKE '%favorite%'
                    OR al.action LIKE '%review%'
                ORDER BY al.id DESC
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminSettingsRepository::getRecentSettingsAudit error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Immutable administrative audit trail logger.
     *
     * @param string $action
     * @param string $entityType
     * @param int $entityId
     * @param array<string, mixed>|null $newValues
     * @param array<string, mixed>|null $oldValues
     * @param int|null $userId
     */
    public function logAudit(
        string $action,
        string $entityType,
        int $entityId,
        ?array $newValues = null,
        ?array $oldValues = null,
        ?int $userId = null
    ): void {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'CLI/System'), 0, 255);

            $stmt = $this->db->prepare("
                INSERT INTO `audit_logs` (
                    `actor_user_id`, `action`, `entity_type`, `entity_id`,
                    `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`
                ) VALUES (
                    :actor_id, :action, :entity_type, :entity_id,
                    :old_values, :new_values, :ip_address, :user_agent, NOW()
                )
            ");

            $stmt->execute([
                ':actor_id'    => $userId,
                ':action'      => $action,
                ':entity_type' => $entityType,
                ':entity_id'   => $entityId,
                ':old_values'  => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                ':new_values'  => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                ':ip_address'  => $ip,
                ':user_agent'  => $ua,
            ]);
        } catch (Throwable $e) {
            error_log('AdminSettingsRepository::logAudit error: ' . $e->getMessage());
        }
    }
}
