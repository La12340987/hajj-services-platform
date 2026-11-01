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
        $whereClauses = ["c.visibility_status = 'published'"];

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

        $whereSql = implode(' AND ', $whereClauses);

        $countSql = "SELECT COUNT(*) FROM campaign_meals cm
                     JOIN campaigns c ON cm.campaign_id = c.id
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
                        c.campaign_name_ar, c.campaign_name_en,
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
}