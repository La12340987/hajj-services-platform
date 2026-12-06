<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Services\MediaService;
use PDO;
use Throwable;

class RepresentativeDashboardRepository extends BaseRepository
{
    /**
     * Compute authentic aggregated KPI values for the representative dashboard.
     * Guaranteed server-side ownership enforcement (IDOR prevention).
     *
     * @param int $repUserId
     * @return array{total: int, under_review: int, changes_requested: int, approved: int}
     */
    public function getKpis(int $repUserId): array
    {
        $kpi = [
            'total'             => 0,
            'under_review'      => 0,
            'changes_requested' => 0,
            'approved'          => 0,
            'rejected'          => 0,
        ];

        try {
            $sql = "
                SELECT 
                    COUNT(DISTINCT cs.id) AS total_count,
                    COALESCE(SUM(CASE WHEN cs.submission_status IN ('submitted', 'under_review') OR c.visibility_status IN ('submitted', 'under_review') THEN 1 ELSE 0 END), 0) AS under_review_count,
                    COALESCE(SUM(CASE WHEN cs.submission_status = 'changes_requested' OR c.visibility_status = 'changes_requested' THEN 1 ELSE 0 END), 0) AS changes_requested_count,
                    COALESCE(SUM(CASE WHEN cs.submission_status = 'approved' OR c.visibility_status IN ('approved', 'published') THEN 1 ELSE 0 END), 0) AS approved_count,
                    COALESCE(SUM(CASE WHEN cs.submission_status = 'rejected' OR c.visibility_status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected_count
                FROM campaign_submissions cs
                LEFT JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                WHERE cs.representative_id = :rep_id1 OR comp.representative_id = :rep_id2
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':rep_id1', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':rep_id2', $repUserId, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $kpi['total']             = (int)($row['total_count'] ?? 0);
                $kpi['under_review']      = (int)($row['under_review_count'] ?? 0);
                $kpi['changes_requested'] = (int)($row['changes_requested_count'] ?? 0);
                $kpi['approved']          = (int)($row['approved_count'] ?? 0);
                $kpi['rejected']          = (int)($row['rejected_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::getKpis error: ' . $e->getMessage());
        }

        return $kpi;
    }

    /**
     * Retrieve recent owned submissions/campaigns for the representative dashboard.
     *
     * @param int $repUserId
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getRecentSubmissions(int $repUserId, int $limit = 6): array
    {
        try {
            $sql = "
                SELECT 
                    cs.id AS submission_id,
                    cs.representative_id,
                    cs.company_id,
                    cs.campaign_id,
                    cs.submission_status,
                    cs.current_step,
                    cs.submitted_at,
                    cs.reviewed_at,
                    cs.created_at AS submission_created_at,
                    cs.updated_at AS submission_updated_at,
                    c.id AS real_campaign_id,
                    c.category_id,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.permit_number,
                    c.price,
                    c.price_currency,
                    c.season_year,
                    c.city,
                    c.region,
                    c.featured_image_url,
                    c.visibility_status AS campaign_visibility,
                    c.verification_summary,
                    c.published_at,
                    c.updated_at AS campaign_updated_at,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    (SELECT ct.origin FROM campaign_transportation ct WHERE ct.campaign_id = c.id AND ct.origin IS NOT NULL AND ct.origin != '' ORDER BY (ct.route_type = 'city_to_makkah') DESC, ct.id ASC LIMIT 1) AS departure_city,
                    latest_rev.notes AS latest_feedback_notes,
                    latest_rev.action AS latest_review_action,
                    latest_rev.created_at AS latest_feedback_date
                FROM campaign_submissions cs
                LEFT JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                LEFT JOIN (
                    SELECT 
                        ara.entity_id,
                        ara.action,
                        ara.notes,
                        ara.created_at
                    FROM admin_review_actions ara
                    INNER JOIN (
                        SELECT entity_id, MAX(id) AS max_id
                        FROM admin_review_actions
                        WHERE entity_type = 'campaigns'
                        GROUP BY entity_id
                    ) latest_ara ON ara.id = latest_ara.max_id
                ) latest_rev ON latest_rev.entity_id = c.id
                WHERE cs.representative_id = :rep_id1
                   OR comp.representative_id = :rep_id2
                ORDER BY COALESCE(cs.updated_at, cs.created_at) DESC, cs.id DESC
                LIMIT :limit
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':rep_id1', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':rep_id2', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $this->attachCanonicalCoverMedia($rows);
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::getRecentSubmissions error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve authentic, representative-visible recent activities.
     * Strictly omits internal admin-only notes. Scoped to representative's campaigns.
     *
     * @param int $repUserId
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getRecentActivity(int $repUserId, int $limit = 6): array
    {
        $activities = [];

        try {
            // 1. Audit logs relevant to representative campaigns or representative's own actions
            $sql = "
                SELECT 
                    al.id,
                    al.action,
                    al.entity_type,
                    al.entity_id,
                    al.created_at,
                    u.full_name AS actor_name
                FROM audit_logs al
                LEFT JOIN users u ON al.actor_user_id = u.id
                WHERE al.actor_user_id = :rep_id
                   OR (
                       al.entity_type = 'campaigns'
                       AND al.entity_id IN (
                           SELECT c.id 
                           FROM campaigns c 
                           LEFT JOIN campaign_submissions cs ON cs.campaign_id = c.id
                           LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                           WHERE cs.representative_id = :rep_id_inner1 OR comp.representative_id = :rep_id_inner2
                       )
                   )
                ORDER BY al.created_at DESC
                LIMIT :limit
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':rep_id', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':rep_id_inner1', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':rep_id_inner2', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 2. If audit logs is empty, look up admin_review_actions for representative's campaigns
            if (empty($activities)) {
                $sqlRev = "
                    SELECT 
                        ara.id,
                        ara.action,
                        'campaigns' AS entity_type,
                        ara.entity_id,
                        ara.created_at,
                        'إدارة حجك' AS actor_name
                    FROM admin_review_actions ara
                    WHERE ara.entity_type = 'campaigns'
                      AND ara.entity_id IN (
                          SELECT c.id 
                          FROM campaigns c 
                          LEFT JOIN campaign_submissions cs ON cs.campaign_id = c.id
                          LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                          WHERE cs.representative_id = :rep_id_inner3 OR comp.representative_id = :rep_id_inner4
                      )
                    ORDER BY ara.created_at DESC
                    LIMIT :limit
                ";
                $stmtRev = $this->db->prepare($sqlRev);
                $stmtRev->bindValue(':rep_id_inner3', $repUserId, PDO::PARAM_INT);
                $stmtRev->bindValue(':rep_id_inner4', $repUserId, PDO::PARAM_INT);
                $stmtRev->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmtRev->execute();
                $activities = $stmtRev->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::getRecentActivity error: ' . $e->getMessage());
        }

        return $activities;
    }

    /**
     * Retrieve operational notifications for the representative header.
     * Derived strictly from real representative-owned campaign states (no fake notifications).
     *
     * @param int $repUserId
     * @param int $limit
     * @return array{count: int, items: array<int, array<string, mixed>>}
     */
    public function getOperationalAlerts(int $repUserId, int $limit = 10): array
    {
        $alerts = [
            'count' => 0,
            'items' => [],
        ];

        try {
            // 1. Retrieve latest review events for representative-owned campaigns (one row per campaign max)
            $sqlCamps = "
                SELECT 
                    c.id AS campaign_id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    COALESCE(latest_sub.id, 0) AS submission_id,
                    COALESCE(latest_sub.submission_status, c.visibility_status) AS submission_status,
                    COALESCE(latest_ara.action, latest_sub.submission_status, c.visibility_status) AS feedback_action,
                    latest_ara.notes AS feedback_notes,
                    COALESCE(latest_ara.created_at, latest_sub.reviewed_at, latest_sub.updated_at, c.updated_at) AS event_date
                FROM campaigns c
                JOIN companies comp ON c.company_id = comp.id
                LEFT JOIN (
                    SELECT cs1.*
                    FROM campaign_submissions cs1
                    INNER JOIN (
                        SELECT campaign_id, MAX(id) AS max_id
                        FROM campaign_submissions
                        GROUP BY campaign_id
                    ) cs_max ON cs1.id = cs_max.max_id
                ) latest_sub ON latest_sub.campaign_id = c.id
                LEFT JOIN (
                    SELECT ara1.*
                    FROM admin_review_actions ara1
                    INNER JOIN (
                        SELECT entity_id, MAX(id) AS max_id
                        FROM admin_review_actions
                        WHERE entity_type = 'campaigns'
                        GROUP BY entity_id
                    ) ara_max ON ara1.id = ara_max.max_id
                ) latest_ara ON latest_ara.entity_id = c.id
                WHERE (
                    comp.representative_id = :rep_id_comp
                    OR EXISTS (
                        SELECT 1
                        FROM campaign_submissions cs2
                        WHERE cs2.campaign_id = c.id
                          AND cs2.representative_id = :rep_id_cs
                    )
                )
                AND (
                    COALESCE(latest_sub.submission_status, c.visibility_status) IN ('changes_requested', 'rejected', 'approved')
                    OR c.visibility_status IN ('published', 'changes_requested', 'approved', 'rejected')
                    OR latest_ara.action IN ('changes_requested', 'approved', 'rejected', 'published')
                )
            ";
            $stmtCamps = $this->db->prepare($sqlCamps);
            $stmtCamps->bindValue(':rep_id_comp', $repUserId, PDO::PARAM_INT);
            $stmtCamps->bindValue(':rep_id_cs', $repUserId, PDO::PARAM_INT);
            $stmtCamps->execute();
            $campRows = $stmtCamps->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 2. Retrieve company review status for representative-owned company
            $sqlComp = "
                SELECT 
                    c.id AS company_id,
                    c.name_ar AS campaign_name_ar,
                    c.name_en AS campaign_name_en,
                    c.approval_status AS submission_status,
                    c.approval_status AS visibility_status,
                    c.rejection_reason,
                    c.admin_notes,
                    latest_comp_ara.notes AS ara_notes,
                    latest_comp_ara.action AS comp_ara_action,
                    COALESCE(latest_comp_ara.created_at, c.reviewed_at, c.updated_at) AS event_date
                FROM companies c
                LEFT JOIN (
                    SELECT ara.*
                    FROM admin_review_actions ara
                    INNER JOIN (
                        SELECT entity_id, MAX(id) AS max_id
                        FROM admin_review_actions
                        WHERE entity_type = 'companies'
                        GROUP BY entity_id
                    ) comp_ara_max ON ara.id = comp_ara_max.max_id
                ) latest_comp_ara ON latest_comp_ara.entity_id = c.id
                WHERE c.representative_id = :rep_id_comp
                  AND c.approval_status IN ('changes_requested', 'rejected', 'approved')
            ";
            $stmtComp = $this->db->prepare($sqlComp);
            $stmtComp->bindValue(':rep_id_comp', $repUserId, PDO::PARAM_INT);
            $stmtComp->execute();
            $compRows = $stmtComp->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $allAlerts = [];
            foreach ($campRows as $cr) {
                $cr['is_company_alert'] = false;
                $cr['feedback_date'] = $cr['event_date'];
                $allAlerts[] = $cr;
            }

            foreach ($compRows as $compr) {
                $allAlerts[] = [
                    'submission_id'     => 0,
                    'campaign_id'       => 0,
                    'is_company_alert'  => true,
                    'company_id'        => (int)$compr['company_id'],
                    'submission_status' => $compr['submission_status'],
                    'visibility_status' => $compr['visibility_status'],
                    'campaign_name_ar'  => $compr['campaign_name_ar'],
                    'campaign_name_en'  => $compr['campaign_name_en'],
                    'updated_at'        => $compr['event_date'],
                    'feedback_notes'    => $compr['ara_notes'] ?: ($compr['submission_status'] === 'rejected' ? $compr['rejection_reason'] : $compr['admin_notes']),
                    'feedback_action'   => $compr['comp_ara_action'] ?: $compr['submission_status'],
                    'feedback_date'     => $compr['event_date'],
                ];
            }

            // Sort all real actionable events descending by event date
            usort($allAlerts, function($a, $b) {
                return strcmp((string)($b['feedback_date'] ?? ''), (string)($a['feedback_date'] ?? ''));
            });

            $alerts['count'] = count($allAlerts);
            $alerts['items'] = array_slice($allAlerts, 0, $limit);
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::getOperationalAlerts error: ' . $e->getMessage());
        }

        return $alerts;
    }

    /**
     * Compute authentic aggregated KPI metrics for the representative campaigns page.
     * Guaranteed server-side ownership enforcement (IDOR prevention).
     *
     * @param int $repUserId
     * @return array{total: int, drafts: int, under_review: int, published: int}
     */
    public function getRepresentativeCampaignKpis(int $repUserId): array
    {
        $kpi = [
            'total'        => 0,
            'drafts'       => 0,
            'under_review' => 0,
            'published'    => 0,
        ];

        try {
            $sql = "
                SELECT 
                    COUNT(DISTINCT cs.id) AS total_count,
                    COALESCE(SUM(CASE WHEN cs.submission_status = 'draft' AND (c.visibility_status IS NULL OR c.visibility_status = 'draft') THEN 1 ELSE 0 END), 0) AS drafts_count,
                    COALESCE(SUM(CASE WHEN cs.submission_status IN ('submitted', 'under_review') OR c.visibility_status IN ('submitted', 'under_review') THEN 1 ELSE 0 END), 0) AS under_review_count,
                    COALESCE(SUM(CASE WHEN c.visibility_status = 'published' THEN 1 ELSE 0 END), 0) AS published_count
                FROM campaign_submissions cs
                LEFT JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                WHERE cs.representative_id = :rep_id1 OR comp.representative_id = :rep_id2
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':rep_id1', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':rep_id2', $repUserId, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $kpi['total']        = (int)($row['total_count'] ?? 0);
                $kpi['drafts']       = (int)($row['drafts_count'] ?? 0);
                $kpi['under_review'] = (int)($row['under_review_count'] ?? 0);
                $kpi['published']    = (int)($row['published_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::getRepresentativeCampaignKpis error: ' . $e->getMessage());
        }

        return $kpi;
    }

    /**
     * Retrieve available seasons from representative-owned campaigns.
     * Guaranteed real data only - no hardcoded years.
     *
     * @param int $repUserId
     * @return array<int, int>
     */
    public function getRepresentativeAvailableSeasons(int $repUserId): array
    {
        try {
            $sql = "
                SELECT DISTINCT c.season_year 
                FROM campaign_submissions cs
                LEFT JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                WHERE (cs.representative_id = :rep_id1 OR comp.representative_id = :rep_id2)
                  AND c.season_year IS NOT NULL
                ORDER BY c.season_year DESC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':rep_id1', $repUserId, PDO::PARAM_INT);
            $stmt->bindValue(':rep_id2', $repUserId, PDO::PARAM_INT);
            $stmt->execute();
            $years = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            return array_map('intval', $years);
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::getRepresentativeAvailableSeasons error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Paginate representative-owned campaigns with safe filtering, whitelist sorting, and IDOR protection.
     *
     * @param int $repUserId
     * @param array<string, mixed> $filters
     * @param string $sort
     * @param int $page
     * @param int $perPage
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function paginateRepresentativeCampaigns(
        int $repUserId,
        array $filters = [],
        string $sort = 'updated_desc',
        int $page = 1,
        int $perPage = 10
    ): array {
        $where = ["(cs.representative_id = :rep_id1 OR comp.representative_id = :rep_id2)"];
        $params = [
            ':rep_id1' => $repUserId,
            ':rep_id2' => $repUserId,
        ];

        // 1. Search (Arabic/English name, permit number, company name)
        if (!empty($filters['search'])) {
            $search = trim((string)$filters['search']);
            $where[] = "(c.campaign_name_ar LIKE :search1 OR c.campaign_name_en LIKE :search2 OR c.permit_number LIKE :search3 OR comp.name_ar LIKE :search4 OR comp.name_en LIKE :search5)";
            $like = '%' . $search . '%';
            $params[':search1'] = $like;
            $params[':search2'] = $like;
            $params[':search3'] = $like;
            $params[':search4'] = $like;
            $params[':search5'] = $like;
        }

        // 2. Season filter
        if (!empty($filters['season']) && is_numeric($filters['season'])) {
            $where[] = "c.season_year = :season";
            $params[':season'] = (int)$filters['season'];
        }

        // 3. Review scope (exclude pure draft/archived unless explicitly queried)
        $isReviewScope = !empty($filters['review_scope']);
        if ($isReviewScope) {
            $where[] = "(cs.submission_status IN ('submitted', 'under_review', 'changes_requested', 'approved', 'rejected') OR c.visibility_status IN ('submitted', 'under_review', 'changes_requested', 'approved', 'published', 'rejected'))";
        }

        // 4. Status filter
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $status = trim((string)$filters['status']);
            switch ($status) {
                case 'draft':
                    $where[] = "cs.submission_status = 'draft'";
                    break;
                case 'under_review':
                    $where[] = "(cs.submission_status IN ('submitted', 'under_review') OR c.visibility_status IN ('submitted', 'under_review'))";
                    break;
                case 'changes_requested':
                    $where[] = "(cs.submission_status = 'changes_requested' OR c.visibility_status = 'changes_requested')";
                    break;
                case 'approved':
                    $where[] = $isReviewScope
                        ? "(cs.submission_status = 'approved' OR c.visibility_status IN ('approved', 'published'))"
                        : "(cs.submission_status = 'approved' OR c.visibility_status = 'approved')";
                    break;
                case 'published':
                    $where[] = "c.visibility_status = 'published'";
                    break;
                case 'rejected':
                    $where[] = "(cs.submission_status = 'rejected' OR c.visibility_status = 'rejected')";
                    break;
                case 'archived':
                    $where[] = "c.visibility_status = 'archived'";
                    break;
            }
        }

        $whereSql = implode(' AND ', $where);

        // 5. Safe whitelist sort
        $sortMap = [
            'updated_desc' => 'COALESCE(cs.updated_at, c.updated_at, cs.created_at) DESC, cs.id DESC',
            'updated_asc'  => 'COALESCE(cs.updated_at, c.updated_at, cs.created_at) ASC, cs.id ASC',
            'price_desc'   => 'COALESCE(c.price, 0) DESC, cs.id DESC',
            'price_asc'    => 'COALESCE(c.price, 99999999) ASC, cs.id ASC',
            'name_asc'     => 'COALESCE(c.campaign_name_ar, c.campaign_name_en, cs.id) ASC',
        ];
        $orderBy = $sortMap[$sort] ?? $sortMap['updated_desc'];

        $total = 0;
        $items = [];

        try {
            // Count total matching items
            $countSql = "
                SELECT COUNT(DISTINCT cs.id) 
                FROM campaign_submissions cs
                LEFT JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                WHERE {$whereSql}
            ";
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            // Pagination calculation
            $page = max(1, $page);
            $perPage = max(1, min(50, $perPage));
            $totalPages = (int)ceil($total / $perPage);
            if ($totalPages > 0 && $page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $perPage;

            // Fetch paginated records
            $sql = "
                SELECT 
                    cs.id AS submission_id,
                    cs.representative_id,
                    cs.company_id,
                    cs.campaign_id,
                    cs.submission_status,
                    cs.current_step,
                    cs.submitted_at,
                    cs.reviewed_at,
                    cs.created_at AS submission_created_at,
                    cs.updated_at AS submission_updated_at,
                    c.id AS real_campaign_id,
                    c.category_id,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.permit_number,
                    c.price,
                    c.price_currency,
                    c.season_year,
                    c.city,
                    c.region,
                    c.featured_image_url,
                    c.visibility_status AS campaign_visibility,
                    c.verification_summary,
                    c.published_at,
                    c.updated_at AS campaign_updated_at,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    (SELECT ct.origin FROM campaign_transportation ct WHERE ct.campaign_id = c.id AND ct.origin IS NOT NULL AND ct.origin != '' ORDER BY (ct.route_type = 'city_to_makkah') DESC, ct.id ASC LIMIT 1) AS departure_city,
                    latest_rev.notes AS latest_feedback_notes,
                    latest_rev.action AS latest_review_action,
                    latest_rev.created_at AS latest_feedback_date
                FROM campaign_submissions cs
                LEFT JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                LEFT JOIN (
                    SELECT 
                        ara.entity_id,
                        ara.action,
                        ara.notes,
                        ara.created_at
                    FROM admin_review_actions ara
                    INNER JOIN (
                        SELECT entity_id, MAX(id) AS max_id
                        FROM admin_review_actions
                        WHERE entity_type = 'campaigns'
                        GROUP BY entity_id
                    ) latest_ara ON ara.id = latest_ara.max_id
                ) latest_rev ON latest_rev.entity_id = c.id
                WHERE {$whereSql}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $items = $this->attachCanonicalCoverMedia($items);
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::paginateRepresentativeCampaigns error: ' . $e->getMessage());
        }

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'perPage'     => $perPage,
            'totalPages'  => (int)ceil($total / $perPage),
        ];
    }

    /**
     * Enrich representative campaign rows with canonical cover_image variants & normalized featured_image_url
     * identical to the public CampaignService contract.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function attachCanonicalCoverMedia(array $rows): array
    {
        if (empty($rows)) {
            return $rows;
        }

        try {
            $mediaRepo = new MediaRepository($this->db);
            $mediaService = new MediaService($mediaRepo);

            foreach ($rows as &$row) {
                $campId = (int)($row['real_campaign_id'] ?? $row['campaign_id'] ?? 0);
                $coverMedia = $campId > 0 ? $mediaRepo->getPrimaryForEntity('campaign', $campId, 'cover') : null;
                if (!$coverMedia && $campId > 0 && empty($row['featured_image_url'])) {
                    $coverMedia = $mediaRepo->getPrimaryForEntity('campaign', $campId, 'gallery');
                }
                $coverFormatted = $coverMedia ? $mediaService->formatMediaForDisplay($coverMedia) : null;

                $rawFeatured = $row['featured_image_url'] ?? null;
                $featuredUrl = $coverFormatted['url'] ?? (
                    !empty($rawFeatured)
                        ? (str_starts_with((string)$rawFeatured, 'http')
                            ? (string)$rawFeatured
                            : asset_url((string)$rawFeatured))
                        : null
                );

                if (!$coverFormatted && $featuredUrl) {
                    $coverFormatted = [
                        'id'            => 0,
                        'media_id'      => 0,
                        'url'           => $featuredUrl,
                        'original_url'  => $featuredUrl,
                        'thumbnail_url' => $featuredUrl,
                        'card_url'      => $featuredUrl,
                        'detail_url'    => $featuredUrl,
                        'is_primary'    => true,
                        'role'          => 'cover',
                    ];
                }

                $row['cover_image'] = $coverFormatted;
                $row['featured_image_url'] = $featuredUrl;
            }
            unset($row);
        } catch (Throwable $e) {
            error_log('RepresentativeDashboardRepository::attachCanonicalCoverMedia error: ' . $e->getMessage());
        }

        return $rows;
    }
}
