<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class TransportationRepository extends BaseRepository
{
    /**
     * Get transportation plans for a published campaign
     */
    public function getByCampaignId(int $campaignId): array
    {
        $sql = "SELECT 
                    ct.id, ct.campaign_id, ct.transport_mode_id,
                    ct.route_type, ct.origin, ct.destination,
                    ct.provider_name, ct.vehicle_type, ct.schedule_text,
                    ct.departure_time, ct.arrival_time, ct.route_notes,
                    ct.included_in_price, ct.extra_cost,
                    tm.code AS mode_code, tm.name_ar AS mode_name_ar, tm.name_en AS mode_name_en
                FROM campaign_transportation ct
                JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                JOIN campaigns c ON ct.campaign_id = c.id
                WHERE ct.campaign_id = :campaign_id 
                  AND c.visibility_status = 'published'
                  AND EXISTS (
                      SELECT 1 FROM verification_records vr 
                      WHERE vr.entity_type IN ('campaign', 'campaigns') 
                        AND vr.entity_id = c.id 
                        AND vr.status = 'verified' 
                        AND vr.is_current = 1
                  )
                ORDER BY ct.route_type ASC, ct.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':campaign_id' => $campaignId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get public transportation routes across published campaigns
     */
    public function getAllPublished(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $params = [];
        $whereClauses = [
            "c.visibility_status = 'published'",
            "EXISTS (SELECT 1 FROM verification_records vr WHERE vr.entity_type IN ('campaign', 'campaigns') AND vr.entity_id = c.id AND vr.status = 'verified' AND vr.is_current = 1)"
        ];

        if (!empty($filters['campaign_id'])) {
            $whereClauses[] = "ct.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }
        if (!empty($filters['transport_mode_id'])) {
            $whereClauses[] = "ct.transport_mode_id = :transport_mode_id";
            $params[':transport_mode_id'] = (int)$filters['transport_mode_id'];
        }
        if (!empty($filters['route_type'])) {
            $whereClauses[] = "ct.route_type = :route_type";
            $params[':route_type'] = $filters['route_type'];
        }
        if (!empty($filters['q'])) {
            $whereClauses[] = "(ct.origin LIKE :search_q1 OR ct.destination LIKE :search_q2 OR ct.provider_name LIKE :search_q3 OR ct.vehicle_type LIKE :search_q4 OR c.campaign_name_ar LIKE :search_q5 OR c.campaign_name_en LIKE :search_q6 OR co.name_ar LIKE :search_q7 OR co.name_en LIKE :search_q8 OR tm.name_ar LIKE :search_q9 OR tm.name_en LIKE :search_q10)";
            $qVal = '%' . trim($filters['q']) . '%';
            $params[':search_q1'] = $qVal;
            $params[':search_q2'] = $qVal;
            $params[':search_q3'] = $qVal;
            $params[':search_q4'] = $qVal;
            $params[':search_q5'] = $qVal;
            $params[':search_q6'] = $qVal;
            $params[':search_q7'] = $qVal;
            $params[':search_q8'] = $qVal;
            $params[':search_q9'] = $qVal;
            $params[':search_q10'] = $qVal;
        }

        $whereSql = implode(' AND ', $whereClauses);

        $countSql = "SELECT COUNT(*) FROM campaign_transportation ct
                     JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                     JOIN campaigns c ON ct.campaign_id = c.id
                     JOIN companies co ON c.company_id = co.id
                     WHERE $whereSql";
        $stmtCount = $this->db->prepare($countSql);
        $stmtCount->execute($params);
        $totalItems = (int)$stmtCount->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $totalPages = $totalItems > 0 ? (int)ceil($totalItems / $perPage) : 1;
        $offset = ($page - 1) * $perPage;

        $selectSql = "SELECT 
                        ct.id, ct.campaign_id, ct.transport_mode_id,
                        ct.route_type, ct.origin, ct.destination,
                        ct.provider_name, ct.vehicle_type, ct.schedule_text,
                        ct.departure_time, ct.arrival_time, ct.route_notes,
                        ct.included_in_price, ct.extra_cost,
                        tm.name_ar AS mode_name_ar, tm.name_en AS mode_name_en, tm.code AS mode_code,
                        c.slug AS campaign_slug,
                        c.campaign_name_ar, c.campaign_name_en,
                        c.verification_summary, c.visibility_status,
                        co.name_ar AS company_name_ar, co.name_en AS company_name_en
                      FROM campaign_transportation ct
                      JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                      JOIN campaigns c ON ct.campaign_id = c.id
                      JOIN companies co ON c.company_id = co.id
                      WHERE $whereSql
                      ORDER BY ct.id ASC
                      LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($selectSql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_items' => $totalItems,
                'total_pages' => $totalPages
            ]
        ];
    }

    /**
     * Get reference transport modes (generic only)
     */
    public function getModes(): array
    {
        return $this->db->query("SELECT id, code, name_ar, name_en FROM transport_modes ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get canonical supported route types
     */
    public function getRouteTypes(): array
    {
        return ['city_to_makkah', 'holy_sites_corridor', 'internal_shuttle', 'other'];
    }
}