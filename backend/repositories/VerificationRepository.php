<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class VerificationRepository extends BaseRepository
{
    /**
     * Get active verification records and associated data source provenance for an entity
     */
    public function getForEntity(string $entityType, int $entityId): array
    {
        $sql = "SELECT 
                    vr.id, vr.entity_type, vr.entity_id, vr.field_name,
                    vr.status, vr.verified_at, vr.last_checked_at, vr.is_current,
                    sr.reference_url, sr.retrieved_at,
                    ds.name AS source_name, ds.organization AS source_organization,
                    ds.canonical_url AS source_canonical_url, ds.is_official
                FROM verification_records vr
                LEFT JOIN source_references sr ON vr.source_reference_id = sr.id
                LEFT JOIN data_sources ds ON sr.data_source_id = ds.id
                WHERE vr.entity_type = :entity_type 
                  AND vr.entity_id = :entity_id
                  AND vr.is_current = 1
                ORDER BY vr.field_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':entity_type' => $entityType,
            ':entity_id' => $entityId
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get specific field verification record
     */
    public function getFieldVerification(string $entityType, int $entityId, string $fieldName): ?array
    {
        $sql = "SELECT 
                    vr.id, vr.status, vr.verified_at,
                    sr.reference_url,
                    ds.name AS source_name, ds.organization AS source_organization,
                    ds.canonical_url, ds.is_official
                FROM verification_records vr
                LEFT JOIN source_references sr ON vr.source_reference_id = sr.id
                LEFT JOIN data_sources ds ON sr.data_source_id = ds.id
                WHERE vr.entity_type = :entity_type 
                  AND vr.entity_id = :entity_id
                  AND vr.field_name = :field_name
                  AND vr.is_current = 1
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':field_name' => $fieldName
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}