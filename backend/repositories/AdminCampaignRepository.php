<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminCampaignRepository extends BaseRepository
{
    /**
     * Retrieve aggregated KPI metrics for the Admin Campaign Management page.
     * All metrics are calculated honestly from authentic database tables.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total'           => 0,
            'published'       => 0,
            'under_review'    => 0,
            'rejected'        => 0,
            'archived'        => 0,
            'representatives' => 0,
        ];

        try {
            // Total Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns");
            $counts['total'] = (int)$stmt->fetchColumn();

            // Published Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns WHERE visibility_status = 'published'");
            $counts['published'] = (int)$stmt->fetchColumn();

            // Pending Review Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns WHERE visibility_status IN ('under_review', 'submitted')");
            $counts['under_review'] = (int)$stmt->fetchColumn();

            // Rejected Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns WHERE visibility_status = 'rejected'");
            $counts['rejected'] = (int)$stmt->fetchColumn();

            // Archived Campaigns
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaigns WHERE visibility_status = 'archived'");
            $counts['archived'] = (int)$stmt->fetchColumn();

            // Campaign Representatives
            $stmt = $this->db->query("
                SELECT COUNT(u.id) 
                FROM users u 
                JOIN roles r ON u.role_id = r.id 
                WHERE r.name = 'campaign_representative'
            ");
            $counts['representatives'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Find campaigns with administrative filtering, search, pagination, and company/category relations.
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

        // 5. Season filter
        if (!empty($filters['season_year']) && $filters['season_year'] !== 'all') {
            $where[] = "c.season_year = :season_year";
            $params[':season_year'] = (int)$filters['season_year'];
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

            // Fetch records
            $dataSql = "
                SELECT 
                    c.id,
                    c.company_id,
                    c.category_id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug,
                    c.permit_number,
                    c.permit_number_status,
                    c.price,
                    c.price_currency,
                    c.price_status,
                    c.region,
                    c.city,
                    c.season_year,
                    c.visibility_status,
                    c.verification_summary,
                    c.featured_image_url,
                    c.published_at,
                    c.created_at,
                    c.updated_at,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    co.license_number,
                    co.license_status,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en
                FROM campaigns c
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                {$whereSql}
                ORDER BY c.updated_at DESC, c.id DESC
                LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->db->prepare($dataSql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $totalPages = (int)ceil($total / $perPage);

            return [
                'items'      => $items,
                'total'      => $total,
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => $totalPages,
            ];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::paginate error: ' . $e->getMessage());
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
     * Retrieve available real campaign categories from database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        try {
            $stmt = $this->db->query("SELECT id, code, name_ar, name_en FROM campaign_categories ORDER BY id ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve complete review details for a campaign submission.
     * Loads campaign info, company info, pricing, permit, housing, transportation,
     * meals, services, submitted documents, verification records, and review trail.
     *
     * @param int $campaignId
     * @return array<string, mixed>|null
     */
    public function findReviewDetails(int $campaignId): ?array
    {
        try {
            // 1. Campaign core and associated company
            $sql = "
                SELECT 
                    c.*,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    co.commercial_registration_number,
                    co.license_number,
                    co.license_status,
                    co.official_website_url,
                    co.official_email,
                    co.official_phone,
                    co.headquarters_city,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en,
                    cs.id AS submission_id,
                    cs.submission_status,
                    cs.current_step,
                    cs.submitted_at,
                    cs.reviewed_at AS submission_reviewed_at,
                    u.id AS representative_id,
                    u.full_name AS representative_name,
                    u.email AS representative_email,
                    u.phone AS representative_phone
                FROM campaigns c
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                LEFT JOIN campaign_submissions cs ON cs.id = (
                    SELECT cs2.id FROM campaign_submissions cs2 
                    WHERE cs2.campaign_id = c.id 
                    ORDER BY cs2.created_at DESC, cs2.id DESC 
                    LIMIT 1
                )
                LEFT JOIN users u ON u.id = COALESCE(cs.representative_id, co.representative_id)
                WHERE c.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $campaignId]);
            $campaign = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$campaign) {
                return null;
            }

            // 2. Housing records
            $hStmt = $this->db->prepare("
                SELECT ch.*, hl.name_ar AS location_name_ar, hl.name_en AS location_name_en
                FROM campaign_housing ch
                LEFT JOIN housing_locations hl ON ch.housing_location_id = hl.id
                WHERE ch.campaign_id = :id
                ORDER BY hl.sort_order ASC, ch.id ASC
            ");
            $hStmt->execute([':id' => $campaignId]);
            $housing = $hStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 3. Transport records
            $tStmt = $this->db->prepare("
                SELECT ct.*, tm.name_ar AS mode_name_ar, tm.name_en AS mode_name_en
                FROM campaign_transportation ct
                LEFT JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                WHERE ct.campaign_id = :id
                ORDER BY ct.id ASC
            ");
            $tStmt->execute([':id' => $campaignId]);
            $transport = $tStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 4. Meal records
            $mStmt = $this->db->prepare("
                SELECT cm.*, mt.name_ar AS type_name_ar, mt.name_en AS type_name_en
                FROM campaign_meals cm
                LEFT JOIN meal_types mt ON cm.meal_type_id = mt.id
                WHERE cm.campaign_id = :id
                ORDER BY cm.id ASC
            ");
            $mStmt->execute([':id' => $campaignId]);
            $meals = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 5. Additional Services records
            $sStmt = $this->db->prepare("
                SELECT csrv.*, s.name_ar AS service_name_ar, s.name_en AS service_name_en, s.category AS service_category, s.icon AS service_icon
                FROM campaign_services csrv
                LEFT JOIN services s ON csrv.service_id = s.id
                WHERE csrv.campaign_id = :id
                ORDER BY csrv.id ASC
            ");
            $sStmt->execute([':id' => $campaignId]);
            $services = $sStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 6. Verification Records (canonical field-level provenance)
            $vStmt = $this->db->prepare("
                SELECT vr.*, ds.name AS source_name, ds.organization AS source_organization, ds.source_type, ds.canonical_url, ds.is_official
                FROM verification_records vr
                LEFT JOIN source_references sr ON vr.source_reference_id = sr.id
                LEFT JOIN data_sources ds ON sr.data_source_id = ds.id
                WHERE vr.entity_type = 'campaigns' AND vr.entity_id = :id
                ORDER BY vr.created_at DESC
            ");
            $vStmt->execute([':id' => $campaignId]);
            $verifications = $vStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 7. Submitted documents (if submission exists)
            $documents = [];
            if (!empty($campaign['submission_id'])) {
                $dStmt = $this->db->prepare("
                    SELECT * FROM campaign_submission_documents
                    WHERE submission_id = :sub_id
                    ORDER BY uploaded_at DESC
                ");
                $dStmt->execute([':sub_id' => $campaign['submission_id']]);
                $documents = $dStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            // 8. Admin review actions trail
            $rStmt = $this->db->prepare("
                SELECT ara.*, u.full_name AS admin_name
                FROM admin_review_actions ara
                LEFT JOIN users u ON ara.admin_user_id = u.id
                WHERE ara.entity_type = 'campaigns' AND ara.entity_id = :id
                ORDER BY ara.created_at DESC
            ");
            $rStmt->execute([':id' => $campaignId]);
            $reviewHistory = $rStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return [
                'campaign'       => $campaign,
                'housing'        => $housing,
                'transport'      => $transport,
                'meals'          => $meals,
                'services'       => $services,
                'verifications'  => $verifications,
                'documents'      => $documents,
                'review_history' => $reviewHistory,
            ];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::findReviewDetails error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Start administrative review on a submitted campaign.
     * Transitions: submitted -> under_review.
     *
     * @param int $campaignId
     * @param int $adminUserId
     * @return bool
     */
    public function startReview(int $campaignId, int $adminUserId): bool
    {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT visibility_status FROM campaigns WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $campaignId]);
            $currentStatus = $stmt->fetchColumn();

            if ($currentStatus === 'submitted') {
                $updateCamp = $this->db->prepare("
                    UPDATE campaigns 
                    SET visibility_status = 'under_review', updated_at = NOW() 
                    WHERE id = :id
                ");
                $updateCamp->execute([':id' => $campaignId]);

                $updateSub = $this->db->prepare("
                    UPDATE campaign_submissions 
                    SET submission_status = 'under_review', updated_at = NOW() 
                    WHERE campaign_id = :id AND submission_status = 'submitted'
                ");
                $updateSub->execute([':id' => $campaignId]);

                // Append review action
                $revStmt = $this->db->prepare("
                    INSERT INTO admin_review_actions (
                        admin_user_id, entity_type, entity_id, action, notes, created_at
                    ) VALUES (
                        :admin_id, 'campaigns', :camp_id, 'opened_for_review', 'Admin opened submission for active review', NOW()
                    )
                ");
                $revStmt->execute([
                    ':admin_id' => $adminUserId,
                    ':camp_id'  => $campaignId,
                ]);

                // Append audit log
                $auditStmt = $this->db->prepare("
                    INSERT INTO audit_logs (
                        actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                    ) VALUES (
                        :admin_id, 'campaign_review_started', 'campaigns', :camp_id, 
                        :old_val, :new_val, NOW()
                    )
                ");
                $auditStmt->execute([
                    ':admin_id' => $adminUserId,
                    ':camp_id'  => $campaignId,
                    ':old_val'  => json_encode(['visibility_status' => 'submitted'], JSON_UNESCAPED_UNICODE),
                    ':new_val'  => json_encode(['visibility_status' => 'under_review'], JSON_UNESCAPED_UNICODE),
                ]);
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::startReview error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Request changes from representative.
     * Transitions: under_review/submitted -> changes_requested.
     * Campaign remains strictly non-public.
     *
     * @param int $campaignId
     * @param string $notes Representative-visible feedback
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function requestChanges(
        int $campaignId,
        string $notes,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            return false;
        }

        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT visibility_status FROM campaigns WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $campaignId]);
            $oldStatus = (string)$stmt->fetchColumn();

            if (!in_array($oldStatus, ['under_review', 'submitted', 'approved'], true)) {
                $this->rollBack();
                return false;
            }

            // Update campaign status to changes_requested
            $campStmt = $this->db->prepare("
                UPDATE campaigns 
                SET visibility_status = 'changes_requested', updated_at = NOW() 
                WHERE id = :id
            ");
            $campStmt->execute([':id' => $campaignId]);

            // Update latest submission status
            $subStmt = $this->db->prepare("
                UPDATE campaign_submissions 
                SET submission_status = 'changes_requested', reviewed_at = NOW(), updated_at = NOW() 
                WHERE campaign_id = :id
                ORDER BY id DESC LIMIT 1
            ");
            $subStmt->execute([':id' => $campaignId]);

            // Append admin review action
            $revStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'campaigns', :camp_id, 'changes_requested', :notes, NOW()
                )
            ");
            $revStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':notes'    => $cleanNotes,
            ]);

            // Append audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :admin_id, 'campaign_changes_requested', 'campaigns', :camp_id, :old_val, :new_val, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':old_val'  => json_encode(['visibility_status' => $oldStatus], JSON_UNESCAPED_UNICODE),
                ':new_val'  => json_encode(['visibility_status' => 'changes_requested', 'notes' => $cleanNotes], JSON_UNESCAPED_UNICODE),
                ':ip'       => $ipAddress,
                ':ua'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::requestChanges error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Reject a campaign publication request.
     * Transitions: under_review/submitted/changes_requested/approved -> rejected.
     * Campaign remains strictly non-public. Historical records preserved.
     *
     * @param int $campaignId
     * @param string $notes Rejection reason
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function rejectCampaign(
        int $campaignId,
        string $notes,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            return false;
        }

        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT visibility_status FROM campaigns WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $campaignId]);
            $oldStatus = (string)$stmt->fetchColumn();

            if (!in_array($oldStatus, ['under_review', 'submitted', 'changes_requested', 'approved'], true)) {
                $this->rollBack();
                return false;
            }

            // Update campaign status to rejected
            $campStmt = $this->db->prepare("
                UPDATE campaigns 
                SET visibility_status = 'rejected', updated_at = NOW() 
                WHERE id = :id
            ");
            $campStmt->execute([':id' => $campaignId]);

            // Update latest submission status
            $subStmt = $this->db->prepare("
                UPDATE campaign_submissions 
                SET submission_status = 'rejected', reviewed_at = NOW(), updated_at = NOW() 
                WHERE campaign_id = :id
                ORDER BY id DESC LIMIT 1
            ");
            $subStmt->execute([':id' => $campaignId]);

            // Append admin review action
            $revStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'campaigns', :camp_id, 'rejected', :notes, NOW()
                )
            ");
            $revStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':notes'    => $cleanNotes,
            ]);

            // Append audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :admin_id, 'campaign_rejected', 'campaigns', :camp_id, :old_val, :new_val, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':old_val'  => json_encode(['visibility_status' => $oldStatus], JSON_UNESCAPED_UNICODE),
                ':new_val'  => json_encode(['visibility_status' => 'rejected', 'notes' => $cleanNotes], JSON_UNESCAPED_UNICODE),
                ':ip'       => $ipAddress,
                ':ua'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::rejectCampaign error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Approve campaign without publishing.
     * Transitions: under_review/submitted -> approved.
     * Campaign remains non-public until explicit publication.
     * Field-level trust remains independent via verification_records.
     *
     * @param int $campaignId
     * @param string|null $notes
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function approveCampaign(
        int $campaignId,
        ?string $notes,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT visibility_status FROM campaigns WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $campaignId]);
            $oldStatus = (string)$stmt->fetchColumn();

            if (!in_array($oldStatus, ['under_review', 'submitted'], true)) {
                $this->rollBack();
                return false;
            }

            // Set approved on campaigns table (remains non-public)
            $campStmt = $this->db->prepare("
                UPDATE campaigns 
                SET visibility_status = 'approved', 
                    updated_at = NOW() 
                WHERE id = :id
            ");
            $campStmt->execute([':id' => $campaignId]);

            // Update latest submission status to approved
            $subStmt = $this->db->prepare("
                UPDATE campaign_submissions 
                SET submission_status = 'approved', 
                    reviewed_at = NOW(), 
                    updated_at = NOW() 
                WHERE campaign_id = :id
                ORDER BY id DESC LIMIT 1
            ");
            $subStmt->execute([':id' => $campaignId]);

            // Append admin review action
            $revStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'campaigns', :camp_id, 'approved', :notes, NOW()
                )
            ");
            $revStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':notes'    => !empty($notes) ? trim($notes) : 'Campaign approved by administrator',
            ]);

            // Append audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :admin_id, 'campaign_approved', 'campaigns', :camp_id, :old_val, :new_val, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':old_val'  => json_encode(['visibility_status' => $oldStatus], JSON_UNESCAPED_UNICODE),
                ':new_val'  => json_encode(['visibility_status' => 'approved'], JSON_UNESCAPED_UNICODE),
                ':ip'       => $ipAddress,
                ':ua'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::approveCampaign error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Publish an approved or under-review campaign.
     * Transitions: approved/under_review -> published.
     * Campaign becomes visible in public catalog and API.
     * Field-level trust remains independent via verification_records.
     *
     * @param int $campaignId
     * @param string|null $notes
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function publishCampaign(
        int $campaignId,
        ?string $notes,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT visibility_status FROM campaigns WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $campaignId]);
            $oldStatus = (string)$stmt->fetchColumn();

            if (!in_array($oldStatus, ['approved', 'under_review'], true)) {
                $this->rollBack();
                return false;
            }

            // Set published on campaigns table
            $campStmt = $this->db->prepare("
                UPDATE campaigns 
                SET visibility_status = 'published', 
                    published_at = NOW(), 
                    updated_at = NOW() 
                WHERE id = :id
            ");
            $campStmt->execute([':id' => $campaignId]);

            // Update latest submission status to approved
            $subStmt = $this->db->prepare("
                UPDATE campaign_submissions 
                SET submission_status = 'approved', 
                    reviewed_at = NOW(), 
                    updated_at = NOW() 
                WHERE campaign_id = :id
                ORDER BY id DESC LIMIT 1
            ");
            $subStmt->execute([':id' => $campaignId]);

            // Append admin review action
            $revStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'campaigns', :camp_id, 'published', :notes, NOW()
                )
            ");
            $revStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':notes'    => !empty($notes) ? trim($notes) : 'Campaign published by administrator',
            ]);

            // Append audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :admin_id, 'campaign_published', 'campaigns', :camp_id, :old_val, :new_val, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':old_val'  => json_encode(['visibility_status' => $oldStatus], JSON_UNESCAPED_UNICODE),
                ':new_val'  => json_encode(['visibility_status' => 'published'], JSON_UNESCAPED_UNICODE),
                ':ip'       => $ipAddress,
                ':ua'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::publishCampaign error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Approve and Publish a campaign in a single step.
     * Transitions: under_review/submitted/approved -> published.
     * Strictly Admin-only authorization.
     * Field-level trust remains independent via verification_records.
     *
     * @param int $campaignId
     * @param string|null $notes
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function approveAndPublish(
        int $campaignId,
        ?string $notes,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT visibility_status FROM campaigns WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $campaignId]);
            $oldStatus = (string)$stmt->fetchColumn();

            if (!in_array($oldStatus, ['under_review', 'submitted', 'approved'], true)) {
                $this->rollBack();
                return false;
            }

            // Set published on campaigns table
            $campStmt = $this->db->prepare("
                UPDATE campaigns 
                SET visibility_status = 'published', 
                    published_at = NOW(), 
                    updated_at = NOW() 
                WHERE id = :id
            ");
            $campStmt->execute([':id' => $campaignId]);

            // Update latest submission status to approved
            $subStmt = $this->db->prepare("
                UPDATE campaign_submissions 
                SET submission_status = 'approved', 
                    reviewed_at = NOW(), 
                    updated_at = NOW() 
                WHERE campaign_id = :id
                ORDER BY id DESC LIMIT 1
            ");
            $subStmt->execute([':id' => $campaignId]);

            // Append admin review action
            $revStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'campaigns', :camp_id, 'published', :notes, NOW()
                )
            ");
            $revStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':notes'    => !empty($notes) ? trim($notes) : 'Approved and published by administrator',
            ]);

            // Append audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :admin_id, 'campaign_published', 'campaigns', :camp_id, :old_val, :new_val, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':old_val'  => json_encode(['visibility_status' => $oldStatus], JSON_UNESCAPED_UNICODE),
                ':new_val'  => json_encode(['visibility_status' => 'published'], JSON_UNESCAPED_UNICODE),
                ':ip'       => $ipAddress,
                ':ua'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::approveAndPublish error: ' . $e->getMessage());
            return false;
        }
    }
}
