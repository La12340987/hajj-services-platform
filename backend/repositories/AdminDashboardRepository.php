<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminDashboardRepository extends BaseRepository
{
    /**
     * Retrieve aggregated KPI metrics from authentic database tables.
     * Zero hardcoded counts, zero fake data.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total_campaigns' => 0,
            'published_campaigns' => 0,
            'pending_submissions'     => 0,
            'pending_representatives' => 0,
            'pending_companies'       => 0,
            'data_sources'            => 0,
            'total_users'             => 0,
            'representatives'         => 0,
            'housing_records'         => 0,
            'transport_records'       => 0,
            'meal_records'            => 0,
            'total_reviews'           => 0,
        ];

        try {
            // 1. Total Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns");
            $counts['total_campaigns'] = (int)$stmt->fetchColumn();

            // 2. Published Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns WHERE visibility_status = 'published'");
            $counts['published_campaigns'] = (int)$stmt->fetchColumn();

            // 3. Pending Submissions (submitted or under_review)
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_submissions WHERE submission_status IN ('submitted', 'under_review')");
            $counts['pending_submissions'] = (int)$stmt->fetchColumn();

            // 3b. Pending Representative Account Requests
            $hasApproval = (new UserRepository())->hasApprovalStatusColumn();
            if ($hasApproval) {
                $stmt = $this->db->query("
                    SELECT COUNT(u.id) 
                    FROM users u 
                    JOIN roles r ON u.role_id = r.id 
                    WHERE r.name = 'campaign_representative' AND u.approval_status = 'pending_approval'
                ");
                $counts['pending_representatives'] = (int)$stmt->fetchColumn();
            }

            // 3c. Pending Company Approval Requests
            $stmt = $this->db->query("
                SELECT COUNT(*) 
                FROM companies 
                WHERE approval_status IN ('submitted', 'under_review')
            ");
            $counts['pending_companies'] = (int)$stmt->fetchColumn();

            // 4. Data Sources (Verification & Provenance)
            $stmt = $this->db->query("SELECT COUNT(*) FROM data_sources");
            $counts['data_sources'] = (int)$stmt->fetchColumn();

            // 5. Total Registered Users
            $stmt = $this->db->query("SELECT COUNT(*) FROM users");
            $counts['total_users'] = (int)$stmt->fetchColumn();

            // 6. Campaign Representatives
            $stmt = $this->db->query("
                SELECT COUNT(u.id) 
                FROM users u 
                JOIN roles r ON u.role_id = r.id 
                WHERE r.name = 'campaign_representative'
            ");
            $counts['representatives'] = (int)$stmt->fetchColumn();

            // 7. Housing records
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_housing");
            $counts['housing_records'] = (int)$stmt->fetchColumn();

            // 8. Transport records
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_transportation");
            $counts['transport_records'] = (int)$stmt->fetchColumn();

            // 9. Meal records
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_meals");
            $counts['meal_records'] = (int)$stmt->fetchColumn();

            // 10. Reviews
            $stmt = $this->db->query("SELECT COUNT(*) FROM reviews");
            $counts['total_reviews'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            // Fail gracefully with authentic 0 counts if database tables are uninitialized
            error_log('AdminDashboardRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve unified review queue items from both Campaign Submissions and Representative Account Requests.
     * Real database records only, strictly labeled by type.
     *
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getReviewQueue(int $limit = 6): array
    {
        $unifiedQueue = [];

        try {
            // 1. Pending Representative Account Requests
            $hasApproval = (new UserRepository())->hasApprovalStatusColumn();
            if ($hasApproval) {
                $sqlRep = "
                    SELECT 
                        u.id AS entity_id,
                        'representative_account' AS queue_type,
                        u.full_name AS title_ar,
                        u.full_name AS title_en,
                        u.email AS subtitle,
                        u.phone AS secondary_info,
                        u.approval_status AS status,
                        'pending' AS verification_summary,
                        u.created_at AS submitted_at,
                        COALESCE(comp.name_ar, comp.name_en) AS org_name
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    LEFT JOIN companies comp ON comp.representative_id = u.id
                    WHERE r.name = 'campaign_representative' 
                      AND u.approval_status = 'pending_approval'
                    ORDER BY u.created_at DESC
                    LIMIT :limit_rep
                ";
                $stmtRep = $this->db->prepare($sqlRep);
                $stmtRep->bindValue(':limit_rep', $limit, PDO::PARAM_INT);
                $stmtRep->execute();
                $repRows = $stmtRep->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($repRows as $r) {
                    $unifiedQueue[] = [
                        'id'                   => $r['entity_id'],
                        'queue_type'           => 'representative_account',
                        'type_label_ar'        => 'طلب حساب ممثل',
                        'type_label_en'        => 'Representative Account',
                        'campaign_name_ar'     => $r['title_ar'],
                        'campaign_name_en'     => $r['title_en'],
                        'company_name_ar'      => $r['org_name'] ?: 'حساب ممثل جديد',
                        'company_name_en'      => $r['org_name'] ?: 'New Representative',
                        'representative_name'  => $r['title_ar'],
                        'representative_email' => $r['subtitle'],
                        'submission_status'    => $r['status'],
                        'verification_summary' => 'pending',
                        'submitted_at'         => $r['submitted_at'],
                        'created_at'           => $r['submitted_at'],
                        'action_url'           => 'website/admin/representatives/view.php?id=' . (int)$r['entity_id'],
                    ];
                }
            }

            // 2. Pending Company Approval Requests
            $sqlComp = "
                SELECT 
                    c.id AS entity_id,
                    'company_approval' AS queue_type,
                    c.name_ar,
                    c.name_en,
                    c.commercial_registration_number,
                    c.license_number,
                    c.approval_status,
                    c.submitted_at,
                    c.created_at,
                    u.full_name AS representative_name,
                    u.email AS representative_email
                FROM companies c
                LEFT JOIN users u ON c.representative_id = u.id
                WHERE c.approval_status IN ('submitted', 'under_review')
                ORDER BY c.submitted_at DESC, c.created_at DESC
                LIMIT :limit_comp
            ";
            $stmtComp = $this->db->prepare($sqlComp);
            $stmtComp->bindValue(':limit_comp', $limit, PDO::PARAM_INT);
            $stmtComp->execute();
            $compRows = $stmtComp->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($compRows as $c) {
                $unifiedQueue[] = [
                    'id'                   => $c['entity_id'],
                    'queue_type'           => 'company_approval',
                    'type_label_ar'        => 'طلب اعتماد منشأة',
                    'type_label_en'        => 'Company Approval Request',
                    'campaign_name_ar'     => $c['name_ar'],
                    'campaign_name_en'     => $c['name_en'],
                    'company_name_ar'      => $c['name_ar'],
                    'company_name_en'      => $c['name_en'],
                    'representative_name'  => $c['representative_name'] ?: 'ممثل الحملة',
                    'representative_email' => $c['representative_email'] ?: '',
                    'submission_status'    => $c['approval_status'],
                    'verification_summary' => 'pending',
                    'submitted_at'         => $c['submitted_at'],
                    'created_at'           => $c['created_at'],
                    'action_url'           => 'website/admin/companies/view.php?id=' . (int)$c['entity_id'],
                ];
            }

            // 3. Campaign Submissions
            $sqlCamp = "
                SELECT 
                    cs.id,
                    'campaign_publication' AS queue_type,
                    cs.submission_status,
                    cs.current_step,
                    cs.submitted_at,
                    cs.created_at,
                    u.full_name AS representative_name,
                    u.email AS representative_email,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    comp.license_status,
                    camp.id AS real_campaign_id,
                    camp.campaign_name_ar,
                    camp.campaign_name_en,
                    camp.visibility_status AS campaign_visibility,
                    camp.verification_summary
                FROM campaign_submissions cs
                JOIN users u ON cs.representative_id = u.id
                LEFT JOIN companies comp ON cs.company_id = comp.id
                LEFT JOIN campaigns camp ON cs.campaign_id = camp.id
                WHERE cs.submission_status IN ('submitted', 'under_review', 'changes_requested')
                ORDER BY 
                    CASE 
                        WHEN cs.submission_status = 'submitted' THEN 1
                        WHEN cs.submission_status = 'under_review' THEN 2
                        WHEN cs.submission_status = 'changes_requested' THEN 3
                        ELSE 4 
                    END,
                    cs.submitted_at DESC, 
                    cs.created_at DESC
                LIMIT :limit_camp
            ";
            $stmtCamp = $this->db->prepare($sqlCamp);
            $stmtCamp->bindValue(':limit_camp', $limit, PDO::PARAM_INT);
            $stmtCamp->execute();
            $campRows = $stmtCamp->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($campRows as $c) {
                $targetCampId = (int)($c['real_campaign_id'] ?: $c['id']);
                $unifiedQueue[] = [
                    'id'                   => $c['id'],
                    'queue_type'           => 'campaign_publication',
                    'type_label_ar'        => 'طلب نشر حملة',
                    'type_label_en'        => 'Campaign Publication',
                    'campaign_name_ar'     => $c['campaign_name_ar'],
                    'campaign_name_en'     => $c['campaign_name_en'],
                    'company_name_ar'      => $c['company_name_ar'],
                    'company_name_en'      => $c['company_name_en'],
                    'representative_name'  => $c['representative_name'],
                    'representative_email' => $c['representative_email'],
                    'submission_status'    => $c['submission_status'],
                    'verification_summary' => $c['verification_summary'] ?? 'unverified',
                    'submitted_at'         => $c['submitted_at'],
                    'created_at'           => $c['created_at'],
                    'action_url'           => 'website/admin/campaigns/review.php?id=' . $targetCampId,
                ];
            }

            // Sort merged queue by submitted_at DESC
            usort($unifiedQueue, function ($a, $b) {
                $tA = strtotime($a['submitted_at'] ?? $a['created_at'] ?? 'now');
                $tB = strtotime($b['submitted_at'] ?? $b['created_at'] ?? 'now');
                return $tB <=> $tA;
            });

            return array_slice($unifiedQueue, 0, $limit);
        } catch (Throwable $e) {
            error_log('AdminDashboardRepository::getReviewQueue error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve recent administrative activity from audit_logs and admin_review_actions.
     *
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getRecentActivity(int $limit = 6): array
    {
        $activities = [];

        try {
            // Check audit_logs first
            $sql = "
                SELECT 
                    al.id,
                    al.action,
                    al.entity_type,
                    al.entity_id,
                    al.created_at,
                    u.full_name AS actor_name,
                    u.email AS actor_email
                FROM audit_logs al
                LEFT JOIN users u ON al.actor_user_id = u.id
                ORDER BY al.created_at DESC
                LIMIT :limit
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // If audit_logs is empty, check admin_review_actions
            if (empty($activities)) {
                $sqlRev = "
                    SELECT 
                        ara.id,
                        ara.action,
                        ara.entity_type,
                        ara.entity_id,
                        ara.notes,
                        ara.created_at,
                        u.full_name AS actor_name,
                        u.email AS actor_email
                    FROM admin_review_actions ara
                    JOIN users u ON ara.admin_user_id = u.id
                    ORDER BY ara.created_at DESC
                    LIMIT :limit
                ";
                $stmtRev = $this->db->prepare($sqlRev);
                $stmtRev->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmtRev->execute();
                $activities = $stmtRev->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {
            error_log('AdminDashboardRepository::getRecentActivity error: ' . $e->getMessage());
        }

        return $activities;
    }

    /**
     * Retrieve campaign status breakdown for authentic analytics.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCampaignStatusBreakdown(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT visibility_status, COUNT(*) as count 
                FROM campaigns 
                GROUP BY visibility_status
                ORDER BY count DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Retrieve campaign verification summary breakdown for authentic analytics.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getVerificationBreakdown(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT verification_summary, COUNT(*) as count 
                FROM campaigns 
                GROUP BY verification_summary
                ORDER BY count DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Retrieve user distribution across roles.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUserRoleDistribution(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT 
                    r.name, 
                    r.display_name_ar, 
                    r.display_name_en, 
                    COUNT(u.id) AS count 
                FROM roles r 
                LEFT JOIN users u ON r.id = u.role_id 
                GROUP BY r.id, r.name, r.display_name_ar, r.display_name_en
                ORDER BY count DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Retrieve centralized operational Hajj season setting.
     *
     * @return string
     */
    public function getHajjSeason(): string
    {
        try {
            $stmt = $this->db->prepare("SELECT value FROM settings WHERE `key` = 'current_hajj_season' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            return !empty($val) ? (string)$val : '2026';
        } catch (Throwable) {
            return '2026';
        }
    }

    /**
     * Retrieve operational notifications for the Admin Header Bell.
     * Combines pending representative requests and pending campaign review submissions.
     *
     * @param int $limit
     * @return array{count: int, rep_count: int, camp_count: int, items: array<int, array<string, mixed>>}
     */
    public function getActionableNotifications(int $limit = 6): array
    {
        $repCount = 0;
        $compCount = 0;
        $campCount = 0;
        $items = [];

        try {
            // 1. Pending Campaign Representatives Count
            $hasApproval = (new UserRepository())->hasApprovalStatusColumn();
            if ($hasApproval) {
                $stmt = $this->db->query("
                    SELECT COUNT(u.id) 
                    FROM users u 
                    JOIN roles r ON u.role_id = r.id 
                    WHERE r.name = 'campaign_representative' AND u.approval_status = 'pending_approval'
                ");
                $repCount = (int)$stmt->fetchColumn();
            }

            // 2. Pending Company Approvals Count
            $stmt = $this->db->query("
                SELECT COUNT(*) 
                FROM companies 
                WHERE approval_status IN ('submitted', 'under_review')
            ");
            $compCount = (int)$stmt->fetchColumn();

            // 3. Pending Campaign Submissions Count
            $stmt = $this->db->query("
                SELECT COUNT(*) 
                FROM campaign_submissions 
                WHERE submission_status IN ('submitted', 'under_review')
            ");
            $campCount = (int)$stmt->fetchColumn();

            // 4. Operational Queue Items
            $items = $this->getReviewQueue($limit);
        } catch (Throwable $e) {
            error_log('AdminDashboardRepository::getActionableNotifications error: ' . $e->getMessage());
        }

        return [
            'count'      => $repCount + $compCount + $campCount,
            'rep_count'  => $repCount,
            'comp_count' => $compCount,
            'camp_count' => $campCount,
            'items'      => $items,
        ];
    }
}
