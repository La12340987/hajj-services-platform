<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class HousingRepository extends BaseRepository
{
    /**
     * Get housing records for a published campaign
     */
    public function getByCampaignId(int $campaignId): array
    {
        $sql = "SELECT 
                    ch.id, ch.campaign_id, ch.housing_location_id,
                    ch.accommodation_name, ch.accommodation_type, ch.address,
                    ch.latitude, ch.longitude, ch.room_type, ch.room_capacity,
                    ch.bathroom_type, ch.bathroom_count, ch.air_conditioning,
                    ch.accessibility_features, ch.distance_from_relevant_site,
                    ch.notes_ar, ch.notes_en,
                    hl.code AS location_code, hl.name_ar AS location_name_ar, hl.name_en AS location_name_en,
                    hl.sort_order AS location_sort_order
                FROM campaign_housing ch
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
                JOIN campaigns c ON ch.campaign_id = c.id
                WHERE ch.campaign_id = :campaign_id 
                  AND c.visibility_status = 'published'
                  AND EXISTS (
                      SELECT 1 FROM verification_records vr 
                      WHERE vr.entity_type IN ('campaign', 'campaigns') 
                        AND vr.entity_id = c.id 
                        AND vr.status = 'verified' 
                        AND vr.is_current = 1
                  )
                ORDER BY hl.sort_order ASC, ch.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':campaign_id' => $campaignId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get public accommodations across published campaigns
     */
    public function getAllPublished(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $params = [];
        $whereClauses = [
            "c.visibility_status = 'published'",
            "EXISTS (SELECT 1 FROM verification_records vr WHERE vr.entity_type IN ('campaign', 'campaigns') AND vr.entity_id = c.id AND vr.status = 'verified' AND vr.is_current = 1)"
        ];

        if (!empty($filters['campaign_id'])) {
            $whereClauses[] = "ch.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }
        if (!empty($filters['housing_location_id'])) {
            $whereClauses[] = "ch.housing_location_id = :housing_location_id";
            $params[':housing_location_id'] = (int)$filters['housing_location_id'];
        }
        if (!empty($filters['accommodation_type'])) {
            $whereClauses[] = "ch.accommodation_type = :accommodation_type";
            $params[':accommodation_type'] = $filters['accommodation_type'];
        }
        if (!empty($filters['room_type'])) {
            $whereClauses[] = "ch.room_type = :room_type";
            $params[':room_type'] = $filters['room_type'];
        }
        if (!empty($filters['q'])) {
            $whereClauses[] = "(ch.accommodation_name LIKE :search_q1 OR c.campaign_name_ar LIKE :search_q2 OR c.campaign_name_en LIKE :search_q3 OR co.name_ar LIKE :search_q4 OR co.name_en LIKE :search_q5 OR hl.name_ar LIKE :search_q6 OR hl.name_en LIKE :search_q7)";
            $qVal = '%' . trim($filters['q']) . '%';
            $params[':search_q1'] = $qVal;
            $params[':search_q2'] = $qVal;
            $params[':search_q3'] = $qVal;
            $params[':search_q4'] = $qVal;
            $params[':search_q5'] = $qVal;
            $params[':search_q6'] = $qVal;
            $params[':search_q7'] = $qVal;
        }

        $whereSql = implode(' AND ', $whereClauses);

        $countSql = "SELECT COUNT(*) FROM campaign_housing ch
                     JOIN housing_locations hl ON ch.housing_location_id = hl.id
                     JOIN campaigns c ON ch.campaign_id = c.id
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
                        ch.id, ch.campaign_id, ch.housing_location_id,
                        ch.accommodation_name, ch.accommodation_type, ch.address,
                        ch.latitude, ch.longitude,
                        ch.room_type, ch.room_capacity, ch.bathroom_type, ch.bathroom_count, ch.air_conditioning,
                        ch.accessibility_features, ch.distance_from_relevant_site,
                        ch.notes_ar, ch.notes_en,
                        hl.name_ar AS location_name_ar, hl.name_en AS location_name_en, hl.code AS location_code,
                        c.slug AS campaign_slug,
                        c.campaign_name_ar, c.campaign_name_en,
                        c.verification_summary, c.visibility_status,
                        co.name_ar AS company_name_ar, co.name_en AS company_name_en
                      FROM campaign_housing ch
                      JOIN housing_locations hl ON ch.housing_location_id = hl.id
                      JOIN campaigns c ON ch.campaign_id = c.id
                      JOIN companies co ON c.company_id = co.id
                      WHERE $whereSql
                      ORDER BY hl.sort_order ASC, ch.id ASC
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
     * Get all reference housing locations
     */
    public function getLocations(): array
    {
        return $this->db->query("SELECT id, code, name_ar, name_en FROM housing_locations ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
    }
}