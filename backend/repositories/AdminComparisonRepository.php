<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminComparisonRepository extends BaseRepository
{
    /**
     * Retrieve authentic KPI counts for the Admin Campaign Comparison Management page.
     * Evaluates real database tables: campaigns, campaign_housing, campaign_transportation, campaign_meals, campaign_services.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total_published' => 0,
            'ready'           => 0,
            'missing_data'    => 0,
            'with_housing'    => 0,
            'with_transport'  => 0,
            'with_meals'      => 0,
        ];

        try {
            // 1. Total Published Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns WHERE visibility_status = 'published'");
            $counts['total_published'] = (int)$stmt->fetchColumn();

            // 2. Campaigns Ready for Comparison (Published + Price + Housing + Transport + Meals + Services all present)
            $readySql = "
                SELECT COUNT(c.id) 
                FROM campaigns c
                WHERE c.visibility_status = 'published'
                  AND c.price IS NOT NULL AND c.price > 0
                  AND EXISTS (SELECT 1 FROM campaign_housing ch WHERE ch.campaign_id = c.id)
                  AND EXISTS (SELECT 1 FROM campaign_transportation ct WHERE ct.campaign_id = c.id)
                  AND EXISTS (SELECT 1 FROM campaign_meals cm WHERE cm.campaign_id = c.id)
                  AND EXISTS (SELECT 1 FROM campaign_services cs WHERE cs.campaign_id = c.id)
            ";
            $stmt = $this->db->query($readySql);
            $counts['ready'] = (int)$stmt->fetchColumn();

            // 3. Campaigns with Missing Comparison Data (Published but missing 1 or more dimensions)
            $missingSql = "
                SELECT COUNT(c.id) 
                FROM campaigns c
                WHERE c.visibility_status = 'published'
                  AND (
                    c.price IS NULL OR c.price <= 0
                    OR NOT EXISTS (SELECT 1 FROM campaign_housing ch WHERE ch.campaign_id = c.id)
                    OR NOT EXISTS (SELECT 1 FROM campaign_transportation ct WHERE ct.campaign_id = c.id)
                    OR NOT EXISTS (SELECT 1 FROM campaign_meals cm WHERE cm.campaign_id = c.id)
                    OR NOT EXISTS (SELECT 1 FROM campaign_services cs WHERE cs.campaign_id = c.id)
                  )
            ";
            $stmt = $this->db->query($missingSql);
            $counts['missing_data'] = (int)$stmt->fetchColumn();

            // 4. Campaigns with Housing Data
            $stmt = $this->db->query("SELECT COUNT(DISTINCT campaign_id) FROM campaign_housing");
            $counts['with_housing'] = (int)$stmt->fetchColumn();

            // 5. Campaigns with Transportation Data
            $stmt = $this->db->query("SELECT COUNT(DISTINCT campaign_id) FROM campaign_transportation");
            $counts['with_transport'] = (int)$stmt->fetchColumn();

            // 6. Campaigns with Meals Data
            $stmt = $this->db->query("SELECT COUNT(DISTINCT campaign_id) FROM campaign_meals");
            $counts['with_meals'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminComparisonRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve canonical campaign categories for filtering.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en, sort_order, is_active 
                FROM campaign_categories 
                ORDER BY sort_order ASC, name_ar ASC, id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('AdminComparisonRepository::getCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Paginate campaigns with dimension counts, filters, and computed readiness.
     * Uses aggregated subqueries to completely eliminate N+1 database queries.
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

        // 1. Text Search: Campaign name (AR/EN), Company name (AR/EN), Permit number
        if (!empty($filters['search'])) {
            $term = trim((string)$filters['search']);
            $where[] = "(
                c.campaign_name_ar LIKE :term1
                OR c.campaign_name_en LIKE :term2
                OR co.name_ar LIKE :term3
                OR co.name_en LIKE :term4
                OR c.permit_number LIKE :term5
            )";
            $like = '%' . $term . '%';
            $params[':term1'] = $like;
            $params[':term2'] = $like;
            $params[':term3'] = $like;
            $params[':term4'] = $like;
            $params[':term5'] = $like;
        }

        // 2. Publication/Visibility Status filter
        if (!empty($filters['visibility_status']) && $filters['visibility_status'] !== 'all') {
            $where[] = "c.visibility_status = :vis_status";
            $params[':vis_status'] = $filters['visibility_status'];
        }

        // 3. Verification Status filter
        if (!empty($filters['verification_summary']) && $filters['verification_summary'] !== 'all') {
            $where[] = "c.verification_summary = :verif_status";
            $params[':verif_status'] = $filters['verification_summary'];
        }

        // 4. Category filter
        if (!empty($filters['category_id']) && $filters['category_id'] !== 'all') {
            $where[] = "c.category_id = :cat_id";
            $params[':cat_id'] = (int)$filters['category_id'];
        }

        // 5. Readiness Filter
        if (!empty($filters['readiness']) && $filters['readiness'] !== 'all') {
            $r = $filters['readiness'];
            if ($r === 'ready') {
                $where[] = "(
                    c.visibility_status = 'published'
                    AND c.price IS NOT NULL AND c.price > 0
                    AND EXISTS (SELECT 1 FROM campaign_housing ch WHERE ch.campaign_id = c.id)
                    AND EXISTS (SELECT 1 FROM campaign_transportation ct WHERE ct.campaign_id = c.id)
                    AND EXISTS (SELECT 1 FROM campaign_meals cm WHERE cm.campaign_id = c.id)
                    AND EXISTS (SELECT 1 FROM campaign_services cs WHERE cs.campaign_id = c.id)
                )";
            } elseif ($r === 'missing_data') {
                $where[] = "(
                    c.visibility_status = 'published'
                    AND (
                        c.price IS NULL OR c.price <= 0
                        OR NOT EXISTS (SELECT 1 FROM campaign_housing ch WHERE ch.campaign_id = c.id)
                        OR NOT EXISTS (SELECT 1 FROM campaign_transportation ct WHERE ct.campaign_id = c.id)
                        OR NOT EXISTS (SELECT 1 FROM campaign_meals cm WHERE cm.campaign_id = c.id)
                        OR NOT EXISTS (SELECT 1 FROM campaign_services cs WHERE cs.campaign_id = c.id)
                    )
                )";
            } elseif ($r === 'not_eligible') {
                $where[] = "c.visibility_status != 'published'";
            }
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        try {
            // Count matching records
            $countSql = "
                SELECT COUNT(*) 
                FROM campaigns c
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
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

            // Fetch records with subquery counts for dimensions
            $dataSql = "
                SELECT 
                    c.id,
                    c.company_id,
                    c.category_id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug,
                    c.permit_number,
                    c.price,
                    c.price_currency,
                    c.price_status,
                    c.visibility_status,
                    c.verification_summary,
                    c.created_at,
                    c.updated_at,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en,
                    (SELECT COUNT(*) FROM campaign_housing ch WHERE ch.campaign_id = c.id) AS housing_count,
                    (SELECT COUNT(*) FROM campaign_transportation ct WHERE ct.campaign_id = c.id) AS transport_count,
                    (SELECT COUNT(*) FROM campaign_meals cm WHERE cm.campaign_id = c.id) AS meals_count,
                    (SELECT COUNT(*) FROM campaign_services cs WHERE cs.campaign_id = c.id) AS services_count
                FROM campaigns c
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                {$whereSql}
                ORDER BY c.id DESC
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
            error_log('AdminComparisonRepository::paginate error: ' . $e->getMessage());
            return [
                'items'      => [],
                'total'      => 0,
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => 0,
            ];
        }
    }
}
