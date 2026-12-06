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
                    cat.name_en AS category_name_en,
                    (SELECT ma.file_path 
                     FROM entity_media em 
                     JOIN media_assets ma ON em.media_id = ma.id 
                     WHERE em.entity_type = 'campaign' 
                       AND em.entity_id = c.id 
                       AND em.media_role = 'cover' 
                     ORDER BY em.is_primary DESC, em.sort_order ASC, em.id ASC 
                     LIMIT 1) AS media_cover_path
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
            $websiteBase = function_exists('web_root_path')
                ? (rtrim(web_root_path(), '/') . '/')
                : (dirname(__DIR__, 2) . '/website/');
            foreach ($items as &$item) {
                $rawPath = $item['media_cover_path'] ?? $item['featured_image_url'] ?? null;
                $thumbUrl = null;
                if (!empty($rawPath)) {
                    if (str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://')) {
                        $thumbUrl = $rawPath;
                    } else {
                        $ext = pathinfo($rawPath, PATHINFO_EXTENSION);
                        $base = pathinfo($rawPath, PATHINFO_FILENAME);
                        $dir = dirname($rawPath);
                        $thumbRel = "{$dir}/{$base}_thumb.{$ext}";
                        if (is_file($websiteBase . $thumbRel)) {
                            $thumbUrl = asset_url($thumbRel);
                        } else {
                            $thumbUrl = asset_url($rawPath);
                        }
                    }
                }
                $item['thumbnail_url'] = $thumbUrl;
            }
            unset($item);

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
            $stmt = $this->db->query("SELECT id, code, name_ar, name_en, sort_order, is_active FROM campaign_categories ORDER BY sort_order ASC, name_ar ASC, id ASC");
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
                    co.secondary_phone AS company_secondary_phone,
                    co.headquarters_city,
                    co.establishment_date AS company_establishment_date,
                    co.license_issuing_authority,
                    co.license_issue_date,
                    co.license_expiry_date,
                    co.app_store_android_url AS company_app_android,
                    co.app_store_ios_url AS company_app_ios,
                    co.description_ar AS company_description_ar,
                    co.description_en AS company_description_en,
                    co.history_ar AS company_history_ar,
                    co.history_en AS company_history_en,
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
                WHERE vr.entity_type IN ('campaign', 'campaigns') AND vr.entity_id = :id
                ORDER BY vr.is_current DESC, vr.created_at DESC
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

            $campaign['is_verified'] = $this->isCampaignVerified($campaignId);

            return [
                'campaign'       => $campaign,
                'housing'        => $housing,
                'transport'      => $transport,
                'meals'          => $meals,
                'services'       => $services,
                'verifications'  => $verifications,
                'documents'      => $documents,
                'review_history' => $reviewHistory,
                'is_verified'    => $campaign['is_verified'],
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

    /**
     * Check if a specific campaign has a current verified record in verification_records.
     *
     * @param int $campaignId
     * @return bool
     */
    public function isCampaignVerified(int $campaignId): bool
    {
        try {
            $stmt = $this->db->prepare("
                SELECT 1 FROM verification_records 
                WHERE entity_type IN ('campaign', 'campaigns') 
                  AND entity_id = :id 
                  AND status = 'verified' 
                  AND is_current = 1 
                LIMIT 1
            ");
            $stmt->execute([':id' => $campaignId]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::isCampaignVerified error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Canonical Campaign Verification Action.
     * Updates authoritative verification_records system with is_current = 1,
     * supersedes prior current verification records, updates campaigns.verification_summary = 'verified',
     * logs admin review action ('source_verified'), and creates immutable audit log.
     *
     * @param int $campaignId
     * @param string|null $notes
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function verifyCampaign(
        int $campaignId,
        ?string $notes,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT id, campaign_name_ar, campaign_name_en, verification_summary, visibility_status 
                FROM campaigns 
                WHERE id = :id 
                FOR UPDATE
            ");
            $stmt->execute([':id' => $campaignId]);
            $campaign = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$campaign) {
                $this->rollBack();
                return false;
            }

            $oldSummary = (string)($campaign['verification_summary'] ?? 'unverified');

            // 1. Supersede any existing current verification records for this campaign
            $superStmt = $this->db->prepare("
                UPDATE verification_records 
                SET is_current = 0 
                WHERE entity_type IN ('campaign', 'campaigns') 
                  AND entity_id = :id 
                  AND is_current = 1
            ");
            $superStmt->execute([':id' => $campaignId]);

            // 2. Link source reference if official data source reference exists
            $sourceRefId = null;
            $srStmt = $this->db->prepare("
                SELECT sr.id 
                FROM source_references sr
                JOIN data_sources ds ON sr.data_source_id = ds.id
                WHERE sr.entity_type IN ('campaign', 'campaigns') 
                  AND sr.entity_id = :id 
                  AND ds.is_official = 1
                ORDER BY sr.id DESC LIMIT 1
            ");
            $srStmt->execute([':id' => $campaignId]);
            $foundSr = $srStmt->fetchColumn();
            if ($foundSr) {
                $sourceRefId = (int)$foundSr;
            }

            // 3. Insert new canonical verification record
            $vrStmt = $this->db->prepare("
                INSERT INTO verification_records (
                    entity_type, entity_id, field_name, status,
                    source_reference_id, verified_by, verified_at,
                    last_checked_at, is_current, notes, created_at
                ) VALUES (
                    'campaign', :camp_id, 'overall', 'verified',
                    :source_ref_id, :admin_id, NOW(),
                    NOW(), 1, :notes, NOW()
                )
            ");
            $vrStmt->execute([
                ':camp_id'       => $campaignId,
                ':source_ref_id' => $sourceRefId,
                ':admin_id'      => $adminUserId,
                ':notes'         => !empty($notes) ? trim($notes) : 'Campaign verified by authorized administrator',
            ]);

            // 4. Update campaigns table verification_summary
            $upCampStmt = $this->db->prepare("
                UPDATE campaigns 
                SET verification_summary = 'verified', 
                    updated_at = NOW() 
                WHERE id = :id
            ");
            $upCampStmt->execute([':id' => $campaignId]);

            // 5. Append admin review action ('source_verified' is valid enum value)
            $revStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'campaigns', :camp_id, 'source_verified', :notes, NOW()
                )
            ");
            $revStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':notes'    => !empty($notes) ? trim($notes) : 'Campaign verified by administrator',
            ]);

            // 6. Append audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :admin_id, 'campaign_verified', 'campaigns', :camp_id, :old_val, :new_val, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':old_val'  => json_encode(['verification_summary' => $oldSummary], JSON_UNESCAPED_UNICODE),
                ':new_val'  => json_encode(['verification_summary' => 'verified', 'verified_by' => $adminUserId], JSON_UNESCAPED_UNICODE),
                ':ip'       => $ipAddress,
                ':ua'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::verifyCampaign error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Permanently delete a campaign and all its dependencies inside one atomic transaction.
     * Safely cleans orphaned media assets and physical upload files.
     *
     * @param int $campaignId
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message: string}
     */
    public function deleteCampaignPermanently(
        int $campaignId,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        try {
            $this->beginTransaction();

            // 1. Fetch campaign details for audit log and existence check
            $stmt = $this->db->prepare("
                SELECT c.id, c.campaign_name_ar, c.campaign_name_en, c.permit_number, c.season_year, c.visibility_status, c.verification_summary, co.name_ar AS company_name
                FROM campaigns c
                LEFT JOIN companies co ON c.company_id = co.id
                WHERE c.id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $campaignId]);
            $campaign = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$campaign) {
                $this->rollBack();
                return ['success' => false, 'message' => 'Campaign not found or already deleted.'];
            }

            // 1b. Safe historical participation detachment check (required for MariaDB 11.8+ ON DELETE RESTRICT compatibility)
            // Lock any historical participations linked to this campaign and ensure setting campaign_id = NULL
            // will NOT collide with an existing normalized (company_id, season_year, campaign_key=0, category_key) row.
            $linkedPartStmt = $this->db->prepare("
                SELECT id, company_id, season_year, category_key
                FROM company_season_participations
                WHERE campaign_id = :camp_id
                FOR UPDATE
            ");
            $linkedPartStmt->execute([':camp_id' => $campaignId]);
            $linkedParticipations = $linkedPartStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (!empty($linkedParticipations)) {
                $seenDetachedKeys = [];
                $conflictCheckStmt = $this->db->prepare("
                    SELECT id
                    FROM company_season_participations
                    WHERE company_id = :comp_id
                      AND season_year = :season
                      AND campaign_key = 0
                      AND category_key = :cat_key
                      AND id != :self_id
                    LIMIT 1
                    FOR UPDATE
                ");
                foreach ($linkedParticipations as $lp) {
                    $tupleKey = (int)$lp['company_id'] . ':' . (int)$lp['season_year'] . ':' . (int)$lp['category_key'];
                    if (isset($seenDetachedKeys[$tupleKey])) {
                        $this->rollBack();
                        return [
                            'success'  => false,
                            'conflict' => true,
                            'message'  => 'لا يمكن حذف الحملة نهائياً لأن فك ارتباط سجلات المشاركة التاريخية المرتبطة بها سيؤدي إلى تكرار سجل مشاركة لنفس المنشأة والموسم والتصنيف. يرجى مراجعة سجلات المشاركة التاريخية أولاً.',
                        ];
                    }
                    $seenDetachedKeys[$tupleKey] = true;

                    $conflictCheckStmt->execute([
                        ':comp_id' => (int)$lp['company_id'],
                        ':season'  => (int)$lp['season_year'],
                        ':cat_key' => (int)$lp['category_key'],
                        ':self_id' => (int)$lp['id'],
                    ]);
                    if ($conflictCheckStmt->fetchColumn()) {
                        $this->rollBack();
                        return [
                            'success'  => false,
                            'conflict' => true,
                            'message'  => 'لا يمكن حذف الحملة نهائياً لأن فك ارتباط سجل المشاركة التاريخية المرتبط بها سيؤدي إلى تعارض مع سجل مشاركة قائم لنفس المنشأة والموسم والتصنيف. يرجى مراجعة سجل المشاركة التاريخية أولاً.',
                        ];
                    }
                }
            }

            // 2. Audit log BEFORE deletion (recording full context)
            $oldValues = [
                'id'                   => $campaign['id'],
                'campaign_name_ar'     => $campaign['campaign_name_ar'],
                'campaign_name_en'     => $campaign['campaign_name_en'],
                'company_name'         => $campaign['company_name'],
                'permit_number'        => $campaign['permit_number'],
                'season_year'          => $campaign['season_year'],
                'visibility_status'    => $campaign['visibility_status'],
                'verification_summary' => $campaign['verification_summary'],
            ];

            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :admin_id, 'permanent_campaign_delete', 'campaigns', :camp_id, :old_val, NULL, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':camp_id'  => $campaignId,
                ':old_val'  => json_encode($oldValues, JSON_UNESCAPED_UNICODE),
                ':ip'       => $ipAddress,
                ':ua'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            // 3. Collect submission documents file paths for physical deletion post-commit
            $docPaths = [];
            $docStmt = $this->db->prepare("
                SELECT csd.stored_path 
                FROM campaign_submission_documents csd
                JOIN campaign_submissions cs ON csd.submission_id = cs.id
                WHERE cs.campaign_id = :camp_id
            ");
            $docStmt->execute([':camp_id' => $campaignId]);
            $docRows = $docStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($docRows as $dr) {
                if (!empty($dr['stored_path'])) {
                    $docPaths[] = (string)$dr['stored_path'];
                }
            }

            // 4. Collect child entity IDs for media cleanup
            $housingIds = $this->fetchColumnList("SELECT id FROM campaign_housing WHERE campaign_id = :id", $campaignId);
            $transportIds = $this->fetchColumnList("SELECT id FROM campaign_transportation WHERE campaign_id = :id", $campaignId);
            $mealIds = $this->fetchColumnList("SELECT id FROM campaign_meals WHERE campaign_id = :id", $campaignId);
            $serviceIds = $this->fetchColumnList("SELECT id FROM campaign_services WHERE campaign_id = :id", $campaignId);

            // 5. Collect all entity_media records belonging to the campaign or its children
            $whereParts = ["(em.entity_type = 'campaign' AND em.entity_id = :camp_id)"];

            if (!empty($housingIds)) {
                $in = implode(',', array_map('intval', $housingIds));
                $whereParts[] = "(em.entity_type IN ('campaign_housing', 'housing') AND em.entity_id IN ($in))";
            }
            if (!empty($transportIds)) {
                $in = implode(',', array_map('intval', $transportIds));
                $whereParts[] = "(em.entity_type IN ('campaign_transportation', 'transportation', 'transport') AND em.entity_id IN ($in))";
            }
            if (!empty($mealIds)) {
                $in = implode(',', array_map('intval', $mealIds));
                $whereParts[] = "(em.entity_type IN ('campaign_meals', 'meals', 'meal') AND em.entity_id IN ($in))";
            }
            if (!empty($serviceIds)) {
                $in = implode(',', array_map('intval', $serviceIds));
                $whereParts[] = "(em.entity_type IN ('campaign_services', 'services', 'service') AND em.entity_id IN ($in))";
            }

            $emWhereSql = implode(' OR ', $whereParts);
            $emStmt = $this->db->prepare("
                SELECT em.id AS entity_media_id, em.media_id, ma.file_path, ma.stored_name
                FROM entity_media em
                JOIN media_assets ma ON em.media_id = ma.id
                WHERE {$emWhereSql}
            ");
            $emStmt->execute([':camp_id' => $campaignId]);
            $emRows = $emStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Group media assets to inspect orphaned status after detach
            $mediaAssetsToCheck = [];
            $entityMediaIdsToDelete = [];
            foreach ($emRows as $emRow) {
                $entityMediaIdsToDelete[] = (int)$emRow['entity_media_id'];
                $mId = (int)$emRow['media_id'];
                if (!isset($mediaAssetsToCheck[$mId])) {
                    $mediaAssetsToCheck[$mId] = [
                        'file_path'   => $emRow['file_path'],
                        'stored_name' => $emRow['stored_name'],
                    ];
                }
            }

            // 6. Delete entity_media mappings
            if (!empty($entityMediaIdsToDelete)) {
                $inClause = implode(',', $entityMediaIdsToDelete);
                $this->db->exec("DELETE FROM entity_media WHERE id IN ($inClause)");
            }

            // 7. Check each media asset: if no remaining entity_media mappings, delete asset row and collect physical file
            $mediaFilesToUnlink = [];
            require_once dirname(__DIR__) . '/repositories/MediaRepository.php';
            $mediaRepo = new MediaRepository($this->db);
            foreach ($mediaAssetsToCheck as $mId => $assetData) {
                $remainingCount = $mediaRepo->countMediaUsage($mId);
                if ($remainingCount === 0) {
                    $mediaRepo->deleteAsset($mId);
                    $mediaFilesToUnlink[] = $assetData;
                }
            }

            // 8. Delete generic entities referencing campaign (no foreign keys)
            $this->db->prepare("DELETE FROM verification_records WHERE entity_type IN ('campaign', 'campaigns') AND entity_id = :id")
                     ->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM admin_review_actions WHERE entity_type IN ('campaign', 'campaigns') AND entity_id = :id")
                     ->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM notifications WHERE entity_type = 'campaigns' AND entity_id = :id")
                     ->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM source_references WHERE entity_type IN ('campaign', 'campaigns') AND entity_id = :id")
                     ->execute([':id' => $campaignId]);

            // 9. Delete campaign_submissions (cascades to campaign_submission_documents and campaign_submission_steps)
            $this->db->prepare("DELETE FROM campaign_submissions WHERE campaign_id = :id")
                     ->execute([':id' => $campaignId]);

            // 10. Delete child records with FK CASCADE (explicit for absolute referential safety)
            $this->db->prepare("DELETE FROM favorites WHERE campaign_id = :id")->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM reviews WHERE campaign_id = :id")->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM campaign_housing WHERE campaign_id = :id")->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM campaign_transportation WHERE campaign_id = :id")->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM campaign_meals WHERE campaign_id = :id")->execute([':id' => $campaignId]);
            $this->db->prepare("DELETE FROM campaign_services WHERE campaign_id = :id")->execute([':id' => $campaignId]);

            // 10b. Safely detach historical participation links before campaign deletion
            // (preserves all historical records and recalculates STORED campaign_key = 0 atomically)
            if (!empty($linkedParticipations)) {
                $this->db->prepare("
                    UPDATE company_season_participations
                    SET campaign_id = NULL, updated_at = NOW()
                    WHERE campaign_id = :id
                ")->execute([':id' => $campaignId]);
            }

            // 11. Delete the campaign record itself
            $delCampStmt = $this->db->prepare("DELETE FROM campaigns WHERE id = :id");
            $delCampStmt->execute([':id' => $campaignId]);

            // 12. Commit transaction
            $this->commit();

            // 13. Post-commit: Physical file cleanup
            $webRoot = function_exists('web_root_path')
                ? web_root_path()
                : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'website');
            $uploadsBase = realpath($webRoot . DIRECTORY_SEPARATOR . 'uploads');

            // Unlink document files safely
            foreach ($docPaths as $docRel) {
                $candidate = $webRoot . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $docRel), DIRECTORY_SEPARATOR);
                $real = realpath($candidate);
                if ($uploadsBase && $real && strpos($real, $uploadsBase) === 0 && is_file($real)) {
                    @unlink($real);
                }
            }

            // Unlink unshared media files safely (original + variants)
            foreach ($mediaFilesToUnlink as $mediaAsset) {
                $relPath = $mediaAsset['file_path'] ?? '';
                if (empty($relPath)) continue;

                $candidate = $webRoot . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relPath), DIRECTORY_SEPARATOR);
                $real = realpath($candidate);
                if ($uploadsBase && $real && strpos($real, $uploadsBase) === 0 && is_file($real)) {
                    @unlink($real);
                }

                $dir = dirname($candidate);
                $storedName = $mediaAsset['stored_name'] ?? basename($candidate);
                $baseName = pathinfo($storedName, PATHINFO_FILENAME);
                $ext = pathinfo($storedName, PATHINFO_EXTENSION);
                foreach (['thumb', 'card', 'detail'] as $suffix) {
                    $variantPath = $dir . DIRECTORY_SEPARATOR . $baseName . '_' . $suffix . '.' . $ext;
                    $realVariant = realpath($variantPath);
                    if ($uploadsBase && $realVariant && strpos($realVariant, $uploadsBase) === 0 && is_file($realVariant)) {
                        @unlink($realVariant);
                    }
                }
            }

            return ['success' => true, 'message' => 'Campaign permanently deleted successfully.'];
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::deleteCampaignPermanently error: ' . $e->getMessage());
            $isConflict = str_contains($e->getMessage(), 'uq_company_season_camp_cat_norm') || str_contains($e->getMessage(), '1062');
            if ($isConflict) {
                return [
                    'success'  => false,
                    'conflict' => true,
                    'message'  => 'لا يمكن حذف الحملة نهائياً لأن فك ارتباط سجل المشاركة التاريخية المرتبط بها يؤدي إلى تعارض تكرار مع سجل قائم. يرجى مراجعة سجلات المشاركة التاريخية أولاً.',
                ];
            }
            return ['success' => false, 'message' => 'Failed to delete campaign: ' . $e->getMessage()];
        }
    }

    /**
     * Helper to fetch list of integer IDs for child tables
     */
    private function fetchColumnList(string $sql, int $paramId): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $paramId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    /**
     * Get list of active companies for campaign assignment
     */
    public function getAvailableCompanies(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, name_ar, name_en, license_number, headquarters_city, approval_status, representative_id
                FROM companies
                WHERE is_active = 1
                ORDER BY name_ar ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getAvailableCompanies error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get list of active campaign categories
     */
    public function getAvailableCategories(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en, sort_order, is_active
                FROM campaign_categories
                WHERE is_active = 1
                ORDER BY sort_order ASC, name_ar ASC, id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getAvailableCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get list of housing locations (Makkah, Mina, Arafat, Muzdalifah)
     */
    public function getHousingLocations(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en, sort_order
                FROM housing_locations
                ORDER BY sort_order ASC, id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getHousingLocations error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get list of transport modes
     */
    public function getTransportModes(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, name_ar, name_en, code
                FROM transport_modes
                ORDER BY id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getTransportModes error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get list of meal types
     */
    public function getMealTypes(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, name_ar, name_en, code
                FROM meal_types
                ORDER BY id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getMealTypes error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get list of canonical services
     */
    public function getAllServices(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, name_ar, name_en, description_ar, description_en, code, category, icon
                FROM services
                WHERE is_active = 1
                ORDER BY category ASC, name_ar ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignRepository::getAllServices error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Generate unique URL-friendly slug
     */
    public function generateUniqueSlug(string $name): string
    {
        $base = mb_strtolower(trim($name));
        $base = preg_replace('/[^\p{L}\p{N}]+/u', '-', $base);
        $base = trim($base, '-');
        if ($base === '') {
            $base = 'campaign-' . time();
        }
        $slug = $base;
        $counter = 1;
        while (true) {
            $stmt = $this->db->prepare("SELECT id FROM campaigns WHERE slug = :slug LIMIT 1");
            $stmt->execute([':slug' => $slug]);
            if (!$stmt->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . $counter;
            $counter++;
        }
    }

    /**
     * Atomically create a new Campaign and associated child entities by Administrator.
     *
     * @param array<string, mixed> $data
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message?: string, campaign_id?: int, submission_id?: int, housing_ids?: array, transport_ids?: array, meal_ids?: array}
     */
    public function createCampaignByAdmin(array $data, int $adminUserId, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        // 1. Company validation
        $companyId = (int)($data['company_id'] ?? 0);
        $compStmt = $this->db->prepare("SELECT id, representative_id FROM companies WHERE id = :id AND is_active = 1 LIMIT 1");
        $compStmt->execute([':id' => $companyId]);
        $company = $compStmt->fetch(PDO::FETCH_ASSOC);
        if (!$company) {
            return ['success' => false, 'message' => 'المنشأة المحددة غير موجودة أو غير نشطة في النظام.'];
        }

        // 2. Category validation (optional or must be active)
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        if ($categoryId !== null) {
            $catStmt = $this->db->prepare("SELECT id, is_active FROM campaign_categories WHERE id = :id LIMIT 1");
            $catStmt->execute([':id' => $categoryId]);
            $catRow = $catStmt->fetch(PDO::FETCH_ASSOC);
            if (!$catRow || (int)$catRow['is_active'] !== 1) {
                return ['success' => false, 'message' => 'تصنيف الحملة المحدد غير صالح أو غير نشط.'];
            }
        }

        // 3. Name validation
        $nameAr = trim((string)($data['campaign_name_ar'] ?? ''));
        $nameEn = trim((string)($data['campaign_name_en'] ?? ''));
        if ($nameAr === '') {
            return ['success' => false, 'message' => 'اسم الحملة باللغة العربية مطلوب.'];
        }
        if (mb_strlen($nameAr) > 255) {
            return ['success' => false, 'message' => 'اسم الحملة بالعربية يجب ألا يتجاوز 255 حرفاً.'];
        }
        if ($nameEn !== '' && mb_strlen($nameEn) > 255) {
            return ['success' => false, 'message' => 'اسم الحملة بالإنجليزية يجب ألا يتجاوز 255 حرفاً.'];
        }

        // 4. Season normalization
        $seasonYear = isset($data['season_year']) && (int)$data['season_year'] > 2000
            ? (int)$data['season_year']
            : (function_exists('get_current_hajj_season') ? (int)get_current_hajj_season() : 2027);

        // 5. Price & Permit normalization
        $price = null;
        if (isset($data['price']) && $data['price'] !== '' && is_numeric($data['price'])) {
            $price = round((float)$data['price'], 2);
            if ($price < 0) {
                $price = 0.00;
            }
        }
        $permitNumber = !empty($data['permit_number']) ? trim((string)$data['permit_number']) : null;
        $city = !empty($data['city']) ? trim((string)$data['city']) : null;
        $descAr = !empty($data['description_ar']) ? trim((string)$data['description_ar']) : null;
        $descEn = !empty($data['description_en']) ? trim((string)$data['description_en']) : null;
        $officialUrl = !empty($data['official_external_registration_url']) ? trim((string)$data['official_external_registration_url']) : null;
        $estDate = !empty($data['establishment_date']) ? trim((string)$data['establishment_date']) : null;
        $historyAr = !empty($data['history_ar']) ? trim((string)$data['history_ar']) : null;
        $historyEn = !empty($data['history_en']) ? trim((string)$data['history_en']) : null;
        $permitIssueDate = !empty($data['permit_issue_date']) ? trim((string)$data['permit_issue_date']) : null;
        $permitExpiryDate = !empty($data['permit_expiry_date']) ? trim((string)$data['permit_expiry_date']) : null;
        $permitAuthority = !empty($data['permit_issuing_authority']) ? trim((string)$data['permit_issuing_authority']) : null;
        $appAndroid = !empty($data['app_store_android_url']) ? trim((string)$data['app_store_android_url']) : null;
        $appIos = !empty($data['app_store_ios_url']) ? trim((string)$data['app_store_ios_url']) : null;

        // 6. Publication state & Slug
        $statusCandidate = $data['visibility_status'] ?? $data['target_status'] ?? 'draft';
        $visibilityStatus = $statusCandidate === 'published' ? 'published' : 'draft';
        $publishedAt = ($visibilityStatus === 'published') ? date('Y-m-d H:i:s') : null;
        $slug = $this->generateUniqueSlug($nameAr);

        $existingCampaignId = (int)($data['campaign_id'] ?? 0);
        if ($existingCampaignId > 0) {
            $chkStmt = $this->db->prepare("SELECT id, slug FROM campaigns WHERE id = :id LIMIT 1");
            $chkStmt->execute([':id' => $existingCampaignId]);
            $existingRow = $chkStmt->fetch(PDO::FETCH_ASSOC);
            if ($existingRow) {
                $slug = (string)$existingRow['slug'];
            } else {
                $existingCampaignId = 0;
            }
        }

        $this->beginTransaction();
        try {
            if ($existingCampaignId > 0) {
                // Update existing campaign
                $campaignId = $existingCampaignId;
                $stmtCamp = $this->db->prepare("
                    UPDATE campaigns SET
                        company_id = :comp_id, category_id = :cat_id,
                        campaign_name_ar = :name_ar, campaign_name_en = :name_en,
                        establishment_date = :est_date, history_ar = :hist_ar, history_en = :hist_en,
                        permit_number = :permit, permit_issue_date = :p_issue, permit_expiry_date = :p_expiry, permit_issuing_authority = :p_auth,
                        price = :price,
                        description_ar = :desc_ar, description_en = :desc_en,
                        official_external_registration_url = :reg_url,
                        app_store_android_url = :app_android, app_store_ios_url = :app_ios,
                        city = :city, season_year = :season,
                        visibility_status = :status,
                        published_at = CASE WHEN :pub_status = 'published' AND published_at IS NULL THEN NOW() ELSE published_at END,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $stmtCamp->execute([
                    ':comp_id'     => $companyId,
                    ':cat_id'      => $categoryId,
                    ':name_ar'     => $nameAr,
                    ':name_en'     => $nameEn !== '' ? $nameEn : $nameAr,
                    ':est_date'    => $estDate,
                    ':hist_ar'     => $historyAr,
                    ':hist_en'     => $historyEn,
                    ':permit'      => $permitNumber,
                    ':p_issue'     => $permitIssueDate,
                    ':p_expiry'    => $permitExpiryDate,
                    ':p_auth'      => $permitAuthority,
                    ':price'       => $price,
                    ':desc_ar'     => $descAr,
                    ':desc_en'     => $descEn,
                    ':reg_url'     => $officialUrl,
                    ':app_android' => $appAndroid,
                    ':app_ios'     => $appIos,
                    ':city'        => $city,
                    ':season'      => $seasonYear,
                    ':status'      => $visibilityStatus,
                    ':pub_status'  => $visibilityStatus,
                    ':id'          => $campaignId,
                ]);

                // Re-use or update submission
                $subFind = $this->db->prepare("SELECT id FROM campaign_submissions WHERE campaign_id = :id ORDER BY id DESC LIMIT 1");
                $subFind->execute([':id' => $campaignId]);
                $submissionId = (int)$subFind->fetchColumn();
                if ($submissionId > 0) {
                    $this->db->prepare("UPDATE campaign_submissions SET company_id = :comp_id, submission_status = :sub_status, updated_at = NOW() WHERE id = :sub_id")
                        ->execute([
                            ':comp_id'    => $companyId,
                            ':sub_status' => ($visibilityStatus === 'published') ? 'approved' : 'draft',
                            ':sub_id'     => $submissionId,
                        ]);
                } else {
                    $repId = (int)($company['representative_id'] ?? 0);
                    if ($repId <= 0) $repId = $adminUserId;
                    $stmtSub = $this->db->prepare("
                        INSERT INTO campaign_submissions (representative_id, company_id, campaign_id, submission_status, current_step, submitted_at, reviewed_at, created_at, updated_at)
                        VALUES (:rep_id, :comp_id, :camp_id, :sub_status, 7, :sub_at, :rev_at, NOW(), NOW())
                    ");
                    $stmtSub->execute([
                        ':rep_id'     => $repId,
                        ':comp_id'    => $companyId,
                        ':camp_id'    => $campaignId,
                        ':sub_status' => ($visibilityStatus === 'published') ? 'approved' : 'draft',
                        ':sub_at'     => ($visibilityStatus === 'published') ? date('Y-m-d H:i:s') : null,
                        ':rev_at'     => ($visibilityStatus === 'published') ? date('Y-m-d H:i:s') : null,
                    ]);
                    $submissionId = (int)$this->db->lastInsertId();
                }

                // Remove previous child relational rows before re-inserting to avoid duplicates
                $this->db->prepare("DELETE FROM campaign_housing WHERE campaign_id = :id")->execute([':id' => $campaignId]);
                $this->db->prepare("DELETE FROM campaign_transportation WHERE campaign_id = :id")->execute([':id' => $campaignId]);
                $this->db->prepare("DELETE FROM campaign_meals WHERE campaign_id = :id")->execute([':id' => $campaignId]);
                $this->db->prepare("DELETE FROM campaign_services WHERE campaign_id = :id")->execute([':id' => $campaignId]);
            } else {
                // 1. Insert Campaign record
                $stmtCamp = $this->db->prepare("
                    INSERT INTO campaigns (
                        company_id, category_id, campaign_name_ar, campaign_name_en, slug,
                        establishment_date, history_ar, history_en,
                        permit_number, permit_issue_date, permit_expiry_date, permit_issuing_authority, permit_number_status,
                        price, price_currency, price_status,
                        description_ar, description_en, official_external_registration_url,
                        app_store_android_url, app_store_ios_url,
                        city, season_year, visibility_status, verification_summary,
                        published_at, created_at, updated_at
                    ) VALUES (
                        :comp_id, :cat_id, :name_ar, :name_en, :slug,
                        :est_date, :hist_ar, :hist_en,
                        :permit, :p_issue, :p_expiry, :p_auth, 'unverified',
                        :price, 'SAR', 'unverified',
                        :desc_ar, :desc_en, :reg_url,
                        :app_android, :app_ios,
                        :city, :season, :status, 'unverified',
                        :pub_at, NOW(), NOW()
                    )
                ");
                $stmtCamp->execute([
                    ':comp_id'     => $companyId,
                    ':cat_id'      => $categoryId,
                    ':name_ar'     => $nameAr,
                    ':name_en'     => $nameEn !== '' ? $nameEn : $nameAr,
                    ':slug'        => $slug,
                    ':est_date'    => $estDate,
                    ':hist_ar'     => $historyAr,
                    ':hist_en'     => $historyEn,
                    ':permit'      => $permitNumber,
                    ':p_issue'     => $permitIssueDate,
                    ':p_expiry'    => $permitExpiryDate,
                    ':p_auth'      => $permitAuthority,
                    ':price'       => $price,
                    ':desc_ar'     => $descAr,
                    ':desc_en'     => $descEn,
                    ':reg_url'     => $officialUrl,
                    ':app_android' => $appAndroid,
                    ':app_ios'     => $appIos,
                    ':city'        => $city,
                    ':season'      => $seasonYear,
                    ':status'      => $visibilityStatus,
                    ':pub_at'      => $publishedAt,
                ]);
                $campaignId = (int)$this->db->lastInsertId();

                // 2. Insert Campaign Submissions record
                $repId = (int)($company['representative_id'] ?? 0);
                if ($repId <= 0) {
                    $repId = $adminUserId;
                }
                $subStatus = ($visibilityStatus === 'published') ? 'approved' : 'draft';
                $now = date('Y-m-d H:i:s');
                $stmtSub = $this->db->prepare("
                    INSERT INTO campaign_submissions (
                        representative_id, company_id, campaign_id, submission_status,
                        current_step, submitted_at, reviewed_at, created_at, updated_at
                    ) VALUES (
                        :rep_id, :comp_id, :camp_id, :sub_status,
                        7, :sub_at, :rev_at, NOW(), NOW()
                    )
                ");
                $stmtSub->execute([
                    ':rep_id'     => $repId,
                    ':comp_id'    => $companyId,
                    ':camp_id'    => $campaignId,
                    ':sub_status' => $subStatus,
                    ':sub_at'     => ($visibilityStatus === 'published') ? $now : null,
                    ':rev_at'     => ($visibilityStatus === 'published') ? $now : null,
                ]);
                $submissionId = (int)$this->db->lastInsertId();

                // 3. Complete 7 wizard steps in campaign_submission_steps
                $stepStmt = $this->db->prepare("
                    INSERT INTO campaign_submission_steps (submission_id, step_number, step_name, is_completed, created_at, updated_at)
                    VALUES (:sub_id, :s_num, :s_name, 1, NOW(), NOW())
                ");
                $steps = [
                    1 => 'basic', 2 => 'accommodation', 3 => 'transportation',
                    4 => 'meals', 5 => 'services', 6 => 'documents', 7 => 'review'
                ];
                foreach ($steps as $sNum => $sName) {
                    $stepStmt->execute([':sub_id' => $submissionId, ':s_num' => $sNum, ':s_name' => $sName]);
                }
            }

            // 4. Housing items
            $createdHousingIds = [];
            if (!empty($data['housing']) && is_array($data['housing'])) {
                $houseStmt = $this->db->prepare("
                    INSERT INTO campaign_housing (
                        campaign_id, housing_location_id, accommodation_name, accommodation_type,
                        address, room_type, room_capacity, distance_from_relevant_site, notes_ar,
                        created_at, updated_at
                    ) VALUES (
                        :cid, :hlid, :name, :type,
                        :addr, :rtype, :rcap, :dist, :notes,
                        NOW(), NOW()
                    )
                ");
                foreach ($data['housing'] as $h) {
                    $hlId = (int)($h['housing_location_id'] ?? 0);
                    $hName = trim((string)($h['accommodation_name'] ?? ''));
                    if ($hlId > 0 && $hName !== '') {
                        $houseStmt->execute([
                            ':cid'   => $campaignId,
                            ':hlid'  => $hlId,
                            ':name'  => $hName,
                            ':type'  => in_array($h['accommodation_type'] ?? '', ['hotel', 'camp', 'building', 'other'], true) ? $h['accommodation_type'] : 'hotel',
                            ':addr'  => trim((string)($h['address'] ?? '')),
                            ':rtype' => trim((string)($h['room_type'] ?? '')),
                            ':rcap'  => !empty($h['room_capacity']) ? (int)$h['room_capacity'] : null,
                            ':dist'  => trim((string)($h['distance_from_relevant_site'] ?? '')),
                            ':notes' => trim((string)($h['notes_ar'] ?? '')),
                        ]);
                        $createdHousingIds[] = (int)$this->db->lastInsertId();
                    }
                }
            }

            // 5. Transportation items
            $createdTransportIds = [];
            if (!empty($data['transportation']) && is_array($data['transportation'])) {
                $transStmt = $this->db->prepare("
                    INSERT INTO campaign_transportation (
                        campaign_id, transport_mode_id, route_type, origin, destination,
                        provider_name, vehicle_type, route_notes, included_in_price,
                        created_at, updated_at
                    ) VALUES (
                        :cid, :tmid, :rtype, :orig, :dest,
                        :pname, :vtype, :notes, :inc,
                        NOW(), NOW()
                    )
                ");
                foreach ($data['transportation'] as $t) {
                    $tmId = (int)($t['transport_mode_id'] ?? 0);
                    if ($tmId > 0) {
                        $transStmt->execute([
                            ':cid'   => $campaignId,
                            ':tmid'  => $tmId,
                            ':rtype' => trim((string)($t['route_type'] ?? 'city_to_makkah')),
                            ':orig'  => trim((string)($t['origin'] ?? '')),
                            ':dest'  => trim((string)($t['destination'] ?? 'مكة المكرمة')),
                            ':pname' => trim((string)($t['provider_name'] ?? '')),
                            ':vtype' => trim((string)($t['vehicle_type'] ?? '')),
                            ':notes' => trim((string)($t['route_notes'] ?? '')),
                            ':inc'   => !empty($t['included_in_price']) ? 1 : 0,
                        ]);
                        $createdTransportIds[] = (int)$this->db->lastInsertId();
                    }
                }
            }

            // 6. Meal items
            $createdMealIds = [];
            if (!empty($data['meals']) && is_array($data['meals'])) {
                $mealStmt = $this->db->prepare("
                    INSERT INTO campaign_meals (
                        campaign_id, meal_type_id, meal_category, meal_name_ar, meal_name_en,
                        serving_time, dietary_notes, notes_ar, included_in_price,
                        created_at, updated_at
                    ) VALUES (
                        :cid, :mtid, :mcat, :name_ar, :name_en,
                        :time, :diet, :notes, :inc,
                        NOW(), NOW()
                    )
                ");
                foreach ($data['meals'] as $m) {
                    $mtId = (int)($m['meal_type_id'] ?? 0);
                    $mNameAr = trim((string)($m['meal_name_ar'] ?? ''));
                    if ($mtId > 0 && $mNameAr !== '') {
                        $mealStmt->execute([
                            ':cid'     => $campaignId,
                            ':mtid'    => $mtId,
                            ':mcat'    => in_array($m['meal_category'] ?? '', ['packaged', 'fresh_buffet', 'snack_box', 'other'], true) ? $m['meal_category'] : 'fresh_buffet',
                            ':name_ar' => $mNameAr,
                            ':name_en' => trim((string)($m['meal_name_en'] ?? $mNameAr)),
                            ':time'    => trim((string)($m['serving_time'] ?? '')),
                            ':diet'    => trim((string)($m['dietary_notes'] ?? '')),
                            ':notes'   => trim((string)($m['notes_ar'] ?? '')),
                            ':inc'     => !empty($m['included_in_price']) ? 1 : 0,
                        ]);
                        $createdMealIds[] = (int)$this->db->lastInsertId();
                    }
                }
            }

            // 7. Services
            if (!empty($data['services']) && is_array($data['services'])) {
                $srvValid = array_map('intval', $this->db->query("SELECT id FROM services")->fetchAll(PDO::FETCH_COLUMN) ?: []);
                $srvLookup = array_flip($srvValid);
                $srvStmt = $this->db->prepare("
                    INSERT INTO campaign_services (campaign_id, service_id, is_included, details_ar, created_at)
                    VALUES (:cid, :sid, 1, :details, NOW())
                ");
                foreach ($data['services'] as $sId) {
                    $sId = (int)$sId;
                    if (isset($srvLookup[$sId])) {
                        $srvStmt->execute([
                            ':cid'     => $campaignId,
                            ':sid'     => $sId,
                            ':details' => null,
                        ]);
                    }
                }
            }

            // 8. Audit Log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :uid, 'admin_campaign_created', 'campaigns', :cid, NULL, :new_val, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':uid'     => $adminUserId,
                ':cid'     => $campaignId,
                ':new_val' => json_encode([
                    'campaign_name_ar'  => $nameAr,
                    'company_id'        => $companyId,
                    'category_id'       => $categoryId,
                    'season_year'       => $seasonYear,
                    'visibility_status' => $visibilityStatus,
                ], JSON_UNESCAPED_UNICODE),
                ':ip'      => $ipAddress,
                ':ua'      => $userAgent,
            ]);

            $this->commit();

            return [
                'success'       => true,
                'campaign_id'   => $campaignId,
                'submission_id' => $submissionId,
                'housing_ids'   => $createdHousingIds,
                'transport_ids' => $createdTransportIds,
                'meal_ids'      => $createdMealIds,
            ];

        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminCampaignRepository::createCampaignByAdmin error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ الحملة: ' . $e->getMessage()];
        }
    }

    /**
     * Attach official document to campaign submission
     */
    public function attachDocument(int $submissionId, string $docType, array $file): array
    {
        $allowedTypes = [
            'hajj_permit_copy',
            'commercial_registration',
            'housing_contract',
            'transport_contract',
            'catering_contract',
            'other',
        ];
        if (!in_array($docType, $allowedTypes, true)) {
            return ['success' => false, 'message' => 'نوع المستند غير صالح.'];
        }

        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'خطأ في ملف المستند المرفوع.'];
        }

        $maxBytes = 5 * 1024 * 1024; // 5 MB
        if (($file['size'] ?? 0) > $maxBytes) {
            return ['success' => false, 'message' => 'حجم المستند يتجاوز الحد الأقصى (5 ميجابايت).'];
        }

        $origName = basename($file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return ['success' => false, 'message' => 'صيغة المستند غير مسموح بها. الصيغ المعتمدة: PDF, JPG, PNG.'];
        }

        $uploadBaseDir = function_exists('web_root_path')
            ? web_root_path('uploads/campaign_documents')
            : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'website' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'campaign_documents');
        if (!is_dir($uploadBaseDir)) {
            @mkdir($uploadBaseDir, 0755, true);
        }

        $randomName = 'sub_' . $submissionId . '_' . bin2hex(random_bytes(10)) . '.' . $ext;
        $destPath = $uploadBaseDir . DIRECTORY_SEPARATOR . $randomName;

        $moved = is_uploaded_file($file['tmp_name']) 
            ? move_uploaded_file($file['tmp_name'], $destPath) 
            : copy($file['tmp_name'], $destPath);

        if (!$moved) {
            return ['success' => false, 'message' => 'تعذر حفظ المستند على الخادم.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($destPath);
        $checksum = hash_file('sha256', $destPath);
        $fileSize = filesize($destPath);
        $storedRelPath = 'uploads/campaign_documents/' . $randomName;

        $stmt = $this->db->prepare("
            INSERT INTO campaign_submission_documents (
                submission_id, document_type, original_filename, stored_path,
                mime_type, file_size_bytes, checksum_sha256, uploaded_at
            ) VALUES (
                :sub_id, :doc_type, :filename, :path,
                :mime, :size, :checksum, NOW()
            )
        ");
        $stmt->execute([
            ':sub_id'   => $submissionId,
            ':doc_type' => $docType,
            ':filename' => $origName,
            ':path'     => $storedRelPath,
            ':mime'     => $realMime,
            ':size'     => $fileSize,
            ':checksum' => $checksum,
        ]);

        return ['success' => true, 'doc_id' => (int)$this->db->lastInsertId(), 'stored_path' => $storedRelPath];
    }
}
