<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class MealRepository extends BaseRepository
{
    /**
     * Get meal plans for a published campaign
     */
    public function getByCampaignId(int $campaignId): array
    {
        $sql = "SELECT 
                    cm.id, cm.campaign_id, cm.meal_type_id,
                    cm.meal_category, cm.meal_name_ar, cm.meal_name_en,
                    cm.serving_time, cm.days_available, cm.dietary_notes,
                    cm.included_in_price, cm.notes_ar, cm.notes_en,
                    mt.code AS type_code, mt.name_ar AS type_name_ar, mt.name_en AS type_name_en
                FROM campaign_meals cm
                JOIN meal_types mt ON cm.meal_type_id = mt.id
                JOIN campaigns c ON cm.campaign_id = c.id
                WHERE cm.campaign_id = :campaign_id 
                  AND c.visibility_status = 'published'
                  AND EXISTS (
                      SELECT 1 FROM verification_records vr 
                      WHERE vr.entity_type IN ('campaign', 'campaigns') 
                        AND vr.entity_id = c.id 
                        AND vr.status = 'verified' 
                        AND vr.is_current = 1
                  )
                ORDER BY cm.meal_type_id ASC, cm.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':campaign_id' => $campaignId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get public meals across published campaigns
     */
    public function getAllPublished(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $params = [];
        $whereClauses = [
            "c.visibility_status = 'published'",
            "EXISTS (SELECT 1 FROM verification_records vr WHERE vr.entity_type IN ('campaign', 'campaigns') AND vr.entity_id = c.id AND vr.status = 'verified' AND vr.is_current = 1)"
        ];

        if (!empty($filters['campaign_id'])) {
            $whereClauses[] = "cm.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }
        if (!empty($filters['meal_type_id'])) {
            $whereClauses[] = "cm.meal_type_id = :meal_type_id";
            $params[':meal_type_id'] = (int)$filters['meal_type_id'];
        }
        if (!empty($filters['meal_category'])) {
            $whereClauses[] = "cm.meal_category = :meal_category";
            $params[':meal_category'] = $filters['meal_category'];
        }
        if (!empty($filters['q'])) {
            $whereClauses[] = "(cm.meal_name_ar LIKE :search_q1 OR cm.meal_name_en LIKE :search_q2 OR c.campaign_name_ar LIKE :search_q3 OR c.campaign_name_en LIKE :search_q4 OR co.name_ar LIKE :search_q5 OR co.name_en LIKE :search_q6 OR cm.dietary_notes LIKE :search_q7 OR mt.name_ar LIKE :search_q8 OR mt.name_en LIKE :search_q9)";
            $qVal = '%' . trim((string)$filters['q']) . '%';
            $params[':search_q1'] = $qVal;
            $params[':search_q2'] = $qVal;
            $params[':search_q3'] = $qVal;
            $params[':search_q4'] = $qVal;
            $params[':search_q5'] = $qVal;
            $params[':search_q6'] = $qVal;
            $params[':search_q7'] = $qVal;
            $params[':search_q8'] = $qVal;
            $params[':search_q9'] = $qVal;
        }

        $whereSql = implode(' AND ', $whereClauses);

        $countSql = "SELECT COUNT(*) FROM campaign_meals cm
                     JOIN meal_types mt ON cm.meal_type_id = mt.id
                     JOIN campaigns c ON cm.campaign_id = c.id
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
                        cm.id, cm.campaign_id, cm.meal_type_id,
                        cm.meal_category, cm.meal_name_ar, cm.meal_name_en,
                        cm.serving_time, cm.days_available, cm.included_in_price,
                        cm.dietary_notes, cm.notes_ar, cm.notes_en,
                        mt.name_ar AS type_name_ar, mt.name_en AS type_name_en, mt.code AS type_code,
                        c.campaign_name_ar, c.campaign_name_en, c.slug AS campaign_slug,
                        c.verification_summary, c.visibility_status,
                        co.name_ar AS company_name_ar, co.name_en AS company_name_en
                      FROM campaign_meals cm
                      JOIN meal_types mt ON cm.meal_type_id = mt.id
                      JOIN campaigns c ON cm.campaign_id = c.id
                      JOIN companies co ON c.company_id = co.id
                      WHERE $whereSql
                      ORDER BY cm.id ASC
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
     * Get reference meal types
     */
    public function getTypes(): array
    {
        return $this->db->query("SELECT id, code, name_ar, name_en FROM meal_types ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get reference meal categories
     */
    public function getCategories(): array
    {
        return ['packaged', 'fresh_buffet', 'snack_box', 'other'];
    }
}