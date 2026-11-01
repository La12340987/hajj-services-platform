<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminAccommodationRepository extends BaseRepository
{
    /**
     * Retrieve authentic KPI counts for the Admin Accommodation Management page.
     * Calculated strictly from housing_locations, campaign_housing, and verification_records.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total'      => 0,
            'makkah'     => 0,
            'mina'       => 0,
            'arafat'     => 0,
            'muzdalifah' => 0,
            'verified'   => 0,
        ];

        try {
            // 1. Total accommodation records
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_housing");
            $counts['total'] = (int)$stmt->fetchColumn();

            // 2. Makkah records
            $stmt = $this->db->query("
                SELECT COUNT(ch.id) 
                FROM campaign_housing ch 
                JOIN housing_locations hl ON ch.housing_location_id = hl.id 
                WHERE hl.code = 'makkah'
            ");
            $counts['makkah'] = (int)$stmt->fetchColumn();

            // 3. Mina records
            $stmt = $this->db->query("
                SELECT COUNT(ch.id) 
                FROM campaign_housing ch 
                JOIN housing_locations hl ON ch.housing_location_id = hl.id 
                WHERE hl.code = 'mina'
            ");
            $counts['mina'] = (int)$stmt->fetchColumn();

            // 4. Arafat records
            $stmt = $this->db->query("
                SELECT COUNT(ch.id) 
                FROM campaign_housing ch 
                JOIN housing_locations hl ON ch.housing_location_id = hl.id 
                WHERE hl.code = 'arafat'
            ");
            $counts['arafat'] = (int)$stmt->fetchColumn();

            // 5. Muzdalifah records
            $stmt = $this->db->query("
                SELECT COUNT(ch.id) 
                FROM campaign_housing ch 
                JOIN housing_locations hl ON ch.housing_location_id = hl.id 
                WHERE hl.code = 'muzdalifah'
            ");
            $counts['muzdalifah'] = (int)$stmt->fetchColumn();

            // 6. Verified records (field-level verification status = 'verified')
            $stmt = $this->db->query("
                SELECT COUNT(DISTINCT ch.id) 
                FROM campaign_housing ch 
                JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_housing', 'housing') 
                    AND vr.entity_id = ch.id 
                    AND vr.status = 'verified' 
                    AND vr.is_current = 1
                )
            ");
            $counts['verified'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminAccommodationRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve canonical housing locations for filters.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLocations(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en 
                FROM housing_locations 
                ORDER BY sort_order ASC, id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('AdminAccommodationRepository::getLocations error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve campaigns list for filtering.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCampaignsList(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, campaign_name_ar, campaign_name_en 
                FROM campaigns 
                ORDER BY campaign_name_ar ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('AdminAccommodationRepository::getCampaignsList error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Paginate accommodation records with filters, search, and relations.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        // 1. Text Search: Accommodation name, Address, Campaign name (AR/EN), Company name (AR/EN)
        if (!empty($filters['search'])) {
            $term = trim((string)$filters['search']);
            $where[] = "(
                ch.accommodation_name LIKE :term1
                OR ch.address LIKE :term2
                OR c.campaign_name_ar LIKE :term3
                OR c.campaign_name_en LIKE :term4
                OR co.name_ar LIKE :term5
                OR co.name_en LIKE :term6
            )";
            $like = '%' . $term . '%';
            $params[':term1'] = $like;
            $params[':term2'] = $like;
            $params[':term3'] = $like;
            $params[':term4'] = $like;
            $params[':term5'] = $like;
            $params[':term6'] = $like;
        }

        // 2. Campaign Filter
        if (!empty($filters['campaign_id']) && $filters['campaign_id'] !== 'all') {
            $where[] = "ch.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }

        // 3. Location Filter (housing_location_id)
        if (!empty($filters['location_id']) && $filters['location_id'] !== 'all') {
            $where[] = "ch.housing_location_id = :location_id";
            $params[':location_id'] = (int)$filters['location_id'];
        }

        // 4. Accommodation Type Filter (hotel, building, tent_camp, hospitality_tower, other)
        if (!empty($filters['accommodation_type']) && $filters['accommodation_type'] !== 'all') {
            $where[] = "ch.accommodation_type = :accommodation_type";
            $params[':accommodation_type'] = $filters['accommodation_type'];
        }

        // 5. Verification Status Filter
        if (!empty($filters['verification_status']) && $filters['verification_status'] !== 'all') {
            if ($filters['verification_status'] === 'unverified') {
                $where[] = "(vr.status IS NULL OR vr.status = 'unverified')";
            } else {
                $where[] = "vr.status = :verif_status";
                $params[':verif_status'] = $filters['verification_status'];
            }
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        try {
            // Count matching records
            $countSql = "
                SELECT COUNT(ch.id) 
                FROM campaign_housing ch
                JOIN campaigns c ON ch.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_housing', 'housing') 
                    AND vr.entity_id = ch.id 
                    AND vr.is_current = 1
                )
                {$whereSql}
            ";
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v);
            }
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            if ($total === 0) {
                return [
                    'items'      => [],
                    'total'      => 0,
                    'page'       => $page,
                    'perPage'    => $perPage,
                    'totalPages' => 0,
                ];
            }

            // Fetch records with efficient joins
            $dataSql = "
                SELECT 
                    ch.id,
                    ch.campaign_id,
                    ch.housing_location_id,
                    ch.accommodation_name,
                    ch.accommodation_type,
                    ch.address,
                    ch.latitude,
                    ch.longitude,
                    ch.room_type,
                    ch.room_capacity,
                    ch.bathroom_type,
                    ch.bathroom_count,
                    ch.air_conditioning,
                    ch.accessibility_features,
                    ch.distance_from_relevant_site,
                    ch.notes_ar,
                    ch.notes_en,
                    ch.created_at,
                    ch.updated_at,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    hl.code AS location_code,
                    hl.name_ar AS location_name_ar,
                    hl.name_en AS location_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at
                FROM campaign_housing ch
                JOIN campaigns c ON ch.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_housing', 'housing') 
                    AND vr.entity_id = ch.id 
                    AND vr.is_current = 1
                )
                {$whereSql}
                ORDER BY ch.id DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->db->prepare($dataSql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $totalPages = (int)ceil($total / $perPage);

            return [
                'items'      => $items,
                'total'      => $total,
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => $totalPages,
            ];
        } catch (Throwable $e) {
            error_log('AdminAccommodationRepository::paginate error: ' . $e->getMessage());
            return [
                'items'      => [],
                'total'      => 0,
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => 0,
            ];
        }
    }

    /**
     * Find single accommodation record by ID with full relations.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        try {
            $sql = "
                SELECT 
                    ch.*,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    hl.code AS location_code,
                    hl.name_ar AS location_name_ar,
                    hl.name_en AS location_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at,
                    vr.notes AS verification_notes
                FROM campaign_housing ch
                JOIN campaigns c ON ch.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_housing', 'housing') 
                    AND vr.entity_id = ch.id 
                    AND vr.is_current = 1
                )
                WHERE ch.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            return $record ?: null;
        } catch (Throwable $e) {
            error_log('AdminAccommodationRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }
}
