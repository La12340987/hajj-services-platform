<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

/**
 * Strictly Read-Only Admin Audit Logs Repository.
 * Provides filtering, pagination, and recursive sensitive-metadata redaction
 * over the canonical `audit_logs` table. Contains ZERO delete/update/truncate methods.
 */
class AdminAuditLogRepository extends BaseRepository
{
    /**
     * Sensitive JSON key substrings that must ALWAYS be redacted before display.
     */
    private const SENSITIVE_KEY_PATTERNS = [
        'password',
        'passwd',
        'secret',
        'token',
        'credential',
        'session',
        'cookie',
        'authorization',
        'bearer',
        'api_key',
        'private_key',
        'document_path',
        'file_path',
        'storage_path',
        'reset_link',
        'reset_url',
    ];

    public function getSummaryCounts(): array
    {
        $counts = [
            'total'       => 0,
            'today'       => 0,
            'last_7_days' => 0,
            'actors'      => 0,
            'actions'     => 0,
        ];
        try {
            $row = $this->db->query("
                SELECT
                    COUNT(*) AS total_cnt,
                    SUM(CASE WHEN created_at >= CURDATE() THEN 1 ELSE 0 END) AS today_cnt,
                    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS week_cnt,
                    COUNT(DISTINCT actor_user_id) AS actors_cnt,
                    COUNT(DISTINCT action) AS actions_cnt
                FROM audit_logs
            ")->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $counts['total'] = (int)($row['total_cnt'] ?? 0);
                $counts['today'] = (int)($row['today_cnt'] ?? 0);
                $counts['last_7_days'] = (int)($row['week_cnt'] ?? 0);
                $counts['actors'] = (int)($row['actors_cnt'] ?? 0);
                $counts['actions'] = (int)($row['actions_cnt'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('AdminAuditLogRepository::getSummaryCounts error: ' . $e->getMessage());
        }
        return $counts;
    }

    public function getDistinctActions(): array
    {
        try {
            return $this->db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getDistinctEntityTypes(): array
    {
        try {
            return $this->db->query("SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type ASC")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getActorsList(): array
    {
        try {
            return $this->db->query("
                SELECT DISTINCT u.id, u.full_name, r.name AS role_code
                FROM audit_logs al
                JOIN users u ON u.id = al.actor_user_id
                LEFT JOIN roles r ON r.id = u.role_id
                ORDER BY u.full_name ASC
            ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $term = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(al.action LIKE :q1 OR al.entity_type LIKE :q2 OR CAST(al.entity_id AS CHAR) LIKE :q3 OR u.full_name LIKE :q4 OR al.ip_address LIKE :q5)";
            for ($i = 1; $i <= 5; $i++) {
                $params[':q' . $i] = $term;
            }
        }

        if (!empty($filters['action']) && $filters['action'] !== 'all') {
            $where[] = "al.action = :action";
            $params[':action'] = trim((string)$filters['action']);
        }

        if (!empty($filters['entity_type']) && $filters['entity_type'] !== 'all') {
            $where[] = "al.entity_type = :entity_type";
            $params[':entity_type'] = trim((string)$filters['entity_type']);
        }

        if (isset($filters['actor_id']) && $filters['actor_id'] !== '' && $filters['actor_id'] !== 'all') {
            if ($filters['actor_id'] === 'system') {
                $where[] = "al.actor_user_id IS NULL";
            } elseif (is_numeric($filters['actor_id'])) {
                $where[] = "al.actor_user_id = :actor_id";
                $params[':actor_id'] = (int)$filters['actor_id'];
            }
        }

        if (!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['date_from'])) {
            $where[] = "al.created_at >= :date_from";
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['date_to'])) {
            $where[] = "al.created_at <= :date_to";
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("
            SELECT COUNT(al.id)
            FROM audit_logs al
            LEFT JOIN users u ON u.id = al.actor_user_id
            {$whereSql}
        ");
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $items = [];
        if ($total > 0) {
            $stmt = $this->db->prepare("
                SELECT
                    al.id,
                    al.actor_user_id,
                    al.action,
                    al.entity_type,
                    al.entity_id,
                    al.old_values,
                    al.new_values,
                    al.ip_address,
                    al.user_agent,
                    al.created_at,
                    u.full_name AS actor_name,
                    r.name AS actor_role
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.actor_user_id
                LEFT JOIN roles r ON r.id = u.role_id
                {$whereSql}
                ORDER BY al.created_at DESC, al.id DESC
                LIMIT :limit OFFSET :offset
            ");
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $row['sanitized_old_values'] = self::sanitizeJsonMetadata($row['old_values'] ?? null);
                $row['sanitized_new_values'] = self::sanitizeJsonMetadata($row['new_values'] ?? null);
                // Strip raw unredacted strings from returned row
                unset($row['old_values'], $row['new_values']);
                $items[] = $row;
            }
        }

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $perPage > 0 ? (int)ceil($total / $perPage) : 0,
        ];
    }

    /**
     * Safely parse and recursively redact sensitive JSON metadata values.
     *
     * @return array<string, mixed>|null
     */
    public static function sanitizeJsonMetadata(?string $rawJson): ?array
    {
        if ($rawJson === null || trim($rawJson) === '') {
            return null;
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return ['summary' => self::redactStringValue($rawJson)];
        }

        return self::redactRecursive($decoded);
    }

    private static function redactRecursive(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $keyStr = strtolower((string)$key);
            if (self::isSensitiveKey($keyStr)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = self::redactRecursive($value);
            } elseif (is_string($value)) {
                $clean[$key] = self::redactStringValue($value);
            } else {
                $clean[$key] = $value;
            }
        }
        return $clean;
    }

    private static function isSensitiveKey(string $lowerKey): bool
    {
        foreach (self::SENSITIVE_KEY_PATTERNS as $pattern) {
            if (str_contains($lowerKey, $pattern)) {
                return true;
            }
        }
        return false;
    }

    private static function redactStringValue(string $val): string
    {
        // Redact Bearer tokens, private document paths, or 64+ hex secrets embedded in text
        if (preg_match('/(private_documents|Bearer\s+[A-Za-z0-9._\-]+|token=[A-Za-z0-9._\-]+)/i', $val)) {
            return '[REDACTED]';
        }
        if (preg_match('/^[a-f0-9]{64,}$/i', trim($val))) {
            return '[REDACTED]';
        }
        return $val;
    }
}
