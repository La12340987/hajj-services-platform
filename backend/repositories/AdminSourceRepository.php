<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminSourceRepository extends BaseRepository
{
    /**
     * Retrieve aggregate KPI metrics for data sources and provenance.
     *
     * @return array{
     *     total_sources: int,
     *     official_sources: int,
     *     non_official_sources: int,
     *     linked_references: int,
     *     sources_with_url: int,
     *     sources_referenced: int
     * }
     */
    public function getCounts(): array
    {
        $counts = [
            'total_sources'        => 0,
            'official_sources'     => 0,
            'non_official_sources' => 0,
            'linked_references'    => 0,
            'sources_with_url'     => 0,
            'sources_referenced'   => 0,
        ];

        try {
            // 1. Total Data Sources
            $stmt = $this->db->query("SELECT COUNT(*) FROM `data_sources`");
            $counts['total_sources'] = (int)$stmt->fetchColumn();

            // 2. Official Sources
            $stmt = $this->db->query("SELECT COUNT(*) FROM `data_sources` WHERE `is_official` = 1");
            $counts['official_sources'] = (int)$stmt->fetchColumn();

            // 3. Non-Official Sources
            $counts['non_official_sources'] = max(0, $counts['total_sources'] - $counts['official_sources']);

            // 4. Linked Source References
            $stmt = $this->db->query("SELECT COUNT(*) FROM `source_references`");
            $counts['linked_references'] = (int)$stmt->fetchColumn();

            // 5. Sources with Canonical URL
            $stmt = $this->db->query("SELECT COUNT(*) FROM `data_sources` WHERE `canonical_url` IS NOT NULL AND TRIM(`canonical_url`) != ''");
            $counts['sources_with_url'] = (int)$stmt->fetchColumn();

            // 6. Sources Referenced by Entities
            $stmt = $this->db->query("SELECT COUNT(DISTINCT `data_source_id`) FROM `source_references`");
            $counts['sources_referenced'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminSourceRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Get paginated and filtered data sources list with aggregated reference counts.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array{items: array<int, array<string, mixed>>, total: int, totalPages: int}
     */
    public function getSources(array $filters, int $page = 1, int $perPage = 15): array
    {
        $where = [];
        $params = [];

        // 1. Search Query (Source name or Organization)
        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim((string)$filters['search']) . '%';
            $where[] = '(ds.name LIKE :search_name OR ds.organization LIKE :search_org)';
            $params[':search_name'] = $searchTerm;
            $params[':search_org'] = $searchTerm;
        }

        // 2. Source Type Filter
        if (!empty($filters['source_type']) && $filters['source_type'] !== 'all') {
            $where[] = 'ds.source_type = :source_type';
            $params[':source_type'] = (string)$filters['source_type'];
        }

        // 3. Official Classification Filter
        if (isset($filters['official']) && $filters['official'] !== 'all') {
            if ($filters['official'] === 'official' || $filters['official'] === '1') {
                $where[] = 'ds.is_official = 1';
            } elseif ($filters['official'] === 'non_official' || $filters['official'] === '0') {
                $where[] = 'ds.is_official = 0';
            }
        }

        // 4. Canonical URL Presence Filter
        if (isset($filters['url']) && $filters['url'] !== 'all') {
            if ($filters['url'] === 'has_url') {
                $where[] = "(ds.canonical_url IS NOT NULL AND TRIM(ds.canonical_url) != '')";
            } elseif ($filters['url'] === 'no_url') {
                $where[] = "(ds.canonical_url IS NULL OR TRIM(ds.canonical_url) = '')";
            }
        }

        // 5. Linked References Filter
        if (isset($filters['references']) && $filters['references'] !== 'all') {
            if ($filters['references'] === 'has_refs') {
                $where[] = 'EXISTS (SELECT 1 FROM `source_references` sr WHERE sr.data_source_id = ds.id)';
            } elseif ($filters['references'] === 'no_refs') {
                $where[] = 'NOT EXISTS (SELECT 1 FROM `source_references` sr WHERE sr.data_source_id = ds.id)';
            }
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Calculate total count
        $countSql = "SELECT COUNT(*) FROM `data_sources` ds {$whereSql}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();
        $totalPages = $perPage > 0 ? (int)ceil($total / $perPage) : 1;

        // Paginated records with aggregated reference counts
        $offset = max(0, ($page - 1) * $perPage);
        $sql = "
            SELECT 
                ds.*,
                COUNT(sr.id) AS references_count,
                MAX(sr.last_checked_at) AS latest_checked_at,
                MAX(sr.retrieved_at) AS latest_retrieved_at
            FROM `data_sources` ds
            LEFT JOIN `source_references` sr ON sr.data_source_id = ds.id
            {$whereSql}
            GROUP BY ds.id
            ORDER BY ds.is_official DESC, ds.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items'      => $items ?: [],
            'total'      => $total,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Find a single Data Source by ID including aggregated reference statistics.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findSourceById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT 
                ds.*,
                COUNT(sr.id) AS references_count,
                COUNT(DISTINCT CONCAT(sr.entity_type, ':', sr.entity_id)) AS distinct_entities_count,
                MAX(sr.last_checked_at) AS latest_checked_at,
                MAX(sr.retrieved_at) AS latest_retrieved_at
            FROM `data_sources` ds
            LEFT JOIN `source_references` sr ON sr.data_source_id = ds.id
            WHERE ds.id = :id
            GROUP BY ds.id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve source references linked to a specific data source.
     *
     * @param int $sourceId
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getSourceReferences(int $sourceId, int $limit = 50): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                sr.*,
                (SELECT COUNT(*) FROM `verification_records` vr WHERE vr.source_reference_id = sr.id) AS verifications_count
            FROM `source_references` sr
            WHERE sr.data_source_id = :id
            ORDER BY sr.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':id', $sourceId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve verification records summary tied to a data source's references.
     *
     * @param int $sourceId
     * @return array{total_verifications: int, verified_count: int, unverified_count: int, expired_count: int}
     */
    public function getVerificationUsageSummary(int $sourceId): array
    {
        $summary = [
            'total_verifications' => 0,
            'verified_count'      => 0,
            'unverified_count'    => 0,
            'expired_count'       => 0,
        ];

        try {
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(DISTINCT vr.id) AS total_verifications,
                    SUM(CASE WHEN vr.status = 'verified' THEN 1 ELSE 0 END) AS verified_count,
                    SUM(CASE WHEN vr.status = 'unverified' THEN 1 ELSE 0 END) AS unverified_count,
                    SUM(CASE WHEN vr.status = 'expired' THEN 1 ELSE 0 END) AS expired_count
                FROM `verification_records` vr
                JOIN `source_references` sr ON vr.source_reference_id = sr.id
                WHERE sr.data_source_id = :id
            ");
            $stmt->execute([':id' => $sourceId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $summary['total_verifications'] = (int)($row['total_verifications'] ?? 0);
                $summary['verified_count']      = (int)($row['verified_count'] ?? 0);
                $summary['unverified_count']    = (int)($row['unverified_count'] ?? 0);
                $summary['expired_count']       = (int)($row['expired_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('AdminSourceRepository::getVerificationUsageSummary error: ' . $e->getMessage());
        }

        return $summary;
    }

    /**
     * Create a new Data Source record.
     *
     * @param array<string, mixed> $data
     * @param int|null $userId
     * @return int New record ID
     */
    public function createSource(array $data, ?int $userId = null): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO `data_sources` (
                `name`, `source_type`, `organization`, `canonical_url`, `is_official`, `notes`,
                `created_at`, `updated_at`
            ) VALUES (
                :name, :source_type, :organization, :canonical_url, :is_official, :notes,
                NOW(), NOW()
            )
        ");

        $stmt->execute([
            ':name'          => $data['name'],
            ':source_type'   => $data['source_type'],
            ':organization'  => $data['organization'],
            ':canonical_url' => $data['canonical_url'] ?? null,
            ':is_official'   => (int)($data['is_official'] ?? 0),
            ':notes'         => $data['notes'] ?? null,
        ]);

        $newId = (int)$this->db->lastInsertId();

        $this->logAudit('data_source_created', 'data_source', $newId, $data, null, $userId);

        return $newId;
    }

    /**
     * Update an existing Data Source record.
     *
     * @param int $id
     * @param array<string, mixed> $data
     * @param int|null $userId
     * @return bool
     */
    public function updateSource(int $id, array $data, ?int $userId = null): bool
    {
        $old = $this->findSourceById($id);
        if (!$old) {
            return false;
        }

        $stmt = $this->db->prepare("
            UPDATE `data_sources`
            SET 
                `name`          = :name,
                `source_type`   = :source_type,
                `organization`  = :organization,
                `canonical_url` = :canonical_url,
                `is_official`   = :is_official,
                `notes`         = :notes,
                `updated_at`    = NOW()
            WHERE `id` = :id
        ");

        $ok = $stmt->execute([
            ':id'            => $id,
            ':name'          => $data['name'],
            ':source_type'   => $data['source_type'],
            ':organization'  => $data['organization'],
            ':canonical_url' => $data['canonical_url'] ?? null,
            ':is_official'   => (int)($data['is_official'] ?? 0),
            ':notes'         => $data['notes'] ?? null,
        ]);

        if ($ok) {
            $this->logAudit('data_source_updated', 'data_source', $id, $data, $old, $userId);
        }

        return $ok;
    }

    /**
     * Get distribution of data sources by source_type.
     *
     * @return array<int, array{source_type: string, count: int}>
     */
    public function getTypeDistribution(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT `source_type`, COUNT(*) AS `count`
                FROM `data_sources`
                GROUP BY `source_type`
                ORDER BY `count` DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminSourceRepository::getTypeDistribution error: ' . $e->getMessage());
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
            error_log('AdminSourceRepository::logAudit error: ' . $e->getMessage());
        }
    }
}
