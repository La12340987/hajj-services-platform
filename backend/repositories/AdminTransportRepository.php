<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminTransportRepository extends BaseRepository
{
    /**
     * Retrieve authentic KPI counts for the Admin Transportation Management page.
     * Calculated strictly from campaign_transportation, transport_modes, and verification_records.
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
            // 1. Total transportation records
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_transportation");
            $counts['total'] = (int)$stmt->fetchColumn();

            // 2. Makkah records (Origin/Destination or city_to_makkah corridor)
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%مكة%' 
                   OR ct.destination LIKE '%مكة%' 
                   OR ct.origin LIKE '%makkah%' 
                   OR ct.destination LIKE '%makkah%' 
                   OR ct.route_type = 'city_to_makkah'
            ");
            $counts['makkah'] = (int)$stmt->fetchColumn();

            // 3. Mina records
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%منى%' 
                   OR ct.destination LIKE '%منى%' 
                   OR ct.origin LIKE '%mina%' 
                   OR ct.destination LIKE '%mina%'
            ");
            $counts['mina'] = (int)$stmt->fetchColumn();

            // 4. Arafat records
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%عرفات%' 
                   OR ct.destination LIKE '%عرفات%' 
                   OR ct.origin LIKE '%arafat%' 
                   OR ct.destination LIKE '%arafat%'
            ");
            $counts['arafat'] = (int)$stmt->fetchColumn();

            // 5. Muzdalifah records
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%مزدلفة%' 
                   OR ct.destination LIKE '%مزدلفة%' 
                   OR ct.origin LIKE '%muzdalifah%' 
                   OR ct.destination LIKE '%muzdalifah%'
            ");
            $counts['muzdalifah'] = (int)$stmt->fetchColumn();

            // 6. Verified records (field-level verification status = 'verified')
            $stmt = $this->db->query("
                SELECT COUNT(DISTINCT ct.id) 
                FROM campaign_transportation ct 
                JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
                    AND vr.status = 'verified' 
                    AND vr.is_current = 1
                )
            ");
            $counts['verified'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve canonical transport modes from transport_modes table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTransportModes(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en 
                FROM transport_modes 
                ORDER BY id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::getTransportModes error: ' . $e->getMessage());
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
            error_log('AdminTransportRepository::getCampaignsList error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Paginate transportation records with filters, search, and relations.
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

        // 1. Text Search: Origin, Destination, Provider name, Vehicle type, Campaign name, Company name
        if (!empty($filters['search'])) {
            $term = trim((string)$filters['search']);
            $where[] = "(
                ct.origin LIKE :term1
                OR ct.destination LIKE :term2
                OR ct.provider_name LIKE :term3
                OR ct.vehicle_type LIKE :term4
                OR c.campaign_name_ar LIKE :term5
                OR c.campaign_name_en LIKE :term6
                OR co.name_ar LIKE :term7
                OR co.name_en LIKE :term8
            )";
            $like = '%' . $term . '%';
            $params[':term1'] = $like;
            $params[':term2'] = $like;
            $params[':term3'] = $like;
            $params[':term4'] = $like;
            $params[':term5'] = $like;
            $params[':term6'] = $like;
            $params[':term7'] = $like;
            $params[':term8'] = $like;
        }

        // 2. Campaign Filter
        if (!empty($filters['campaign_id']) && $filters['campaign_id'] !== 'all') {
            $where[] = "ct.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }

        // 3. Transport Mode Filter
        if (!empty($filters['mode_id']) && $filters['mode_id'] !== 'all') {
            $where[] = "ct.transport_mode_id = :mode_id";
            $params[':mode_id'] = (int)$filters['mode_id'];
        }

        // 4. Route Type Filter
        if (!empty($filters['route_type']) && $filters['route_type'] !== 'all') {
            $where[] = "ct.route_type = :route_type";
            $params[':route_type'] = $filters['route_type'];
        }

        // 5. Canonical Location Filter (makkah, mina, arafat, muzdalifah)
        if (!empty($filters['location']) && $filters['location'] !== 'all') {
            $loc = strtolower(trim((string)$filters['location']));
            if ($loc === 'makkah') {
                $where[] = "(ct.origin LIKE '%مكة%' OR ct.destination LIKE '%مكة%' OR ct.origin LIKE '%makkah%' OR ct.destination LIKE '%makkah%' OR ct.route_type = 'city_to_makkah')";
            } elseif ($loc === 'mina') {
                $where[] = "(ct.origin LIKE '%منى%' OR ct.destination LIKE '%منى%' OR ct.origin LIKE '%mina%' OR ct.destination LIKE '%mina%')";
            } elseif ($loc === 'arafat') {
                $where[] = "(ct.origin LIKE '%عرفات%' OR ct.destination LIKE '%عرفات%' OR ct.origin LIKE '%arafat%' OR ct.destination LIKE '%arafat%')";
            } elseif ($loc === 'muzdalifah') {
                $where[] = "(ct.origin LIKE '%مزدلفة%' OR ct.destination LIKE '%مزدلفة%' OR ct.origin LIKE '%muzdalifah%' OR ct.destination LIKE '%muzdalifah%')";
            }
        }

        // 6. Verification Status Filter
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
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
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
                    ct.id,
                    ct.campaign_id,
                    ct.transport_mode_id,
                    ct.route_type,
                    ct.origin,
                    ct.destination,
                    ct.provider_name,
                    ct.vehicle_type,
                    ct.schedule_text,
                    ct.departure_time,
                    ct.arrival_time,
                    ct.route_notes,
                    ct.included_in_price,
                    ct.extra_cost,
                    ct.created_at,
                    ct.updated_at,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    tm.code AS mode_code,
                    tm.name_ar AS mode_name_ar,
                    tm.name_en AS mode_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
                    AND vr.is_current = 1
                )
                {$whereSql}
                ORDER BY ct.id DESC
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
            error_log('AdminTransportRepository::paginate error: ' . $e->getMessage());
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
     * Find single transportation record by ID with full relations.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        try {
            $sql = "
                SELECT 
                    ct.*,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    tm.code AS mode_code,
                    tm.name_ar AS mode_name_ar,
                    tm.name_en AS mode_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at,
                    vr.notes AS verification_notes
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
                    AND vr.is_current = 1
                )
                WHERE ct.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            return $record ?: null;
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }
}
