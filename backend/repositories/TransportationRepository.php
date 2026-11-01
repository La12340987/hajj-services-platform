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
        $whereClauses = ["c.visibility_status = 'published'"];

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

        $whereSql = implode(' AND ', $whereClauses);

        $countSql = "SELECT COUNT(*) FROM campaign_transportation ct
                     JOIN campaigns c ON ct.campaign_id = c.id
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
                        c.campaign_name_ar, c.campaign_name_en,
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
}