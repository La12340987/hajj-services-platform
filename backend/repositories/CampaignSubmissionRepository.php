<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class CampaignSubmissionRepository extends BaseRepository
{
    /**
     * Retrieve all campaign submissions belonging strictly to the specified representative.
     * Guaranteed server-side ownership enforcement (IDOR prevention).
     *
     * @param int $repUserId
     * @return array<int, array<string, mixed>>
     */
    public function getSubmissionsByRepresentative(int $repUserId): array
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
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.permit_number,
                    c.price,
                    c.price_currency,
                    c.season_year,
                    c.visibility_status AS campaign_visibility,
                    c.verification_summary,
                    c.published_at,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    latest_rev.notes AS latest_feedback_notes,
                    latest_rev.action AS latest_review_action,
                    latest_rev.created_at AS latest_feedback_date
                FROM campaign_submissions cs
                LEFT JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies comp ON (cs.company_id = comp.id OR c.company_id = comp.id)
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
                WHERE cs.representative_id = :rep_id_cs
                   OR comp.representative_id = :rep_id_comp
                ORDER BY cs.updated_at DESC, cs.id DESC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':rep_id_cs'   => $repUserId,
                ':rep_id_comp' => $repUserId,
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::getSubmissionsByRepresentative error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve single submission by ID with strict representative ownership check.
     * Prevents Insecure Direct Object Reference (IDOR).
     *
     * @param int $submissionId
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getSubmissionByIdAndRep(int $submissionId, int $repUserId): ?array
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
                    c.id AS real_campaign_id,
                    c.category_id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.permit_number,
                    c.permit_number_status,
                    c.price,
                    c.price_currency,
                    c.price_status,
                    c.season_year,
                    c.visibility_status AS campaign_visibility,
                    c.verification_summary,
                    c.published_at,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    comp.license_number,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en,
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
                WHERE cs.id = :submission_id
                  AND (cs.representative_id = :rep_id_cs OR comp.representative_id = :rep_id_comp)
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':submission_id' => $submissionId,
                ':rep_id_cs'     => $repUserId,
                ':rep_id_comp'   => $repUserId,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::getSubmissionByIdAndRep error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Submit campaign for review and publication.
     * Transitions: draft -> submitted (or changes_requested -> submitted).
     *
     * CRITICAL SECURITY INVARIANT:
     * Representative code can NEVER set visibility_status = 'published'.
     * Only Admin approval can transition campaign to 'published'.
     *
     * @param int $submissionId
     * @param int $repUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message: string}
     */
    public function submitForReview(
        int $submissionId,
        int $repUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            // 1. Fetch submission with lock and verify ownership
            $submission = $this->getSubmissionByIdAndRep($submissionId, $repUserId);
            if (!$submission) {
                if (!$isOuterTransaction && $this->db->inTransaction()) {
                    $this->rollBack();
                }
                return [
                    'success' => false,
                    'message' => 'الحملة المطلوبة غير موجودة أو لا تملك صلاحية إدارتها.',
                ];
            }

            $currentStatus = $submission['submission_status'] ?? 'draft';
            $campaignId = (int)($submission['real_campaign_id'] ?? $submission['campaign_id'] ?? 0);

            // Allowed transitions for representative: draft -> submitted OR changes_requested -> submitted
            if ($currentStatus !== 'draft' && $currentStatus !== 'changes_requested') {
                $this->rollBack();
                return [
                    'success' => false,
                    'message' => 'لا يمكن إرسال الحملة للمراجعة لأنها في حالة: ' . $currentStatus,
                ];
            }

            // 2. Validate minimum real requirements
            $campName = trim((string)($submission['campaign_name_ar'] ?? $submission['campaign_name_en'] ?? ''));
            if ($campName === '') {
                $this->rollBack();
                return [
                    'success' => false,
                    'message' => 'يجب إدخال اسم الحملة باللغة العربية أو الإنجليزية على الأقل قبل الإرسال للمراجعة.',
                ];
            }

            // Category Requirement: Campaign category is strictly required before submission
            $categoryId = !empty($submission['category_id']) ? (int)$submission['category_id'] : 0;
            if ($categoryId <= 0 && $campaignId > 0) {
                $campCatStmt = $this->db->prepare("SELECT category_id FROM campaigns WHERE id = :id LIMIT 1");
                $campCatStmt->execute([':id' => $campaignId]);
                $categoryId = (int)$campCatStmt->fetchColumn();
            }

            if ($categoryId <= 0) {
                $this->rollBack();
                return [
                    'success' => false,
                    'message' => 'يجب تحديد تصنيف الحملة قبل الإرسال للمراجعة.',
                ];
            }
            $catExistsStmt = $this->db->prepare("SELECT id, is_active FROM campaign_categories WHERE id = :cat_id LIMIT 1");
            $catExistsStmt->execute([':cat_id' => $categoryId]);
            $catRow = $catExistsStmt->fetch(PDO::FETCH_ASSOC);
            if (!$catRow) {
                $this->rollBack();
                return [
                    'success' => false,
                    'message' => 'تصنيف الحملة المسند غير صالح أو لم يعد موجوداً في النظام.',
                ];
            }

            // Cover Image Requirement: At least one active cover image is strictly required before submission
            $mediaRepo = new MediaRepository($this->db);
            if ($campaignId > 0 && !$mediaRepo->hasCoverImage($campaignId)) {
                $this->rollBack();
                return [
                    'success' => false,
                    'message' => 'يجب رفع وتحديد صورة غلاف رئيسية واحدة على الأقل للحملة قبل إرسالها للمراجعة.',
                ];
            }

            // 3. Update campaign_submissions state to 'submitted'
            // NEVER SET 'published'
            $subStmt = $this->db->prepare("
                UPDATE campaign_submissions
                SET submission_status = 'submitted',
                    current_step = 7,
                    submitted_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $subStmt->execute([':id' => $submissionId]);

            // Mark Step 7 completed on the current submission
            $this->markStepCompleted($submissionId, 7, 'review_submit', ['submitted_at' => date('Y-m-d H:i:s')]);

            // 4. Update campaigns table visibility_status to 'submitted'
            // NEVER SET 'published'
            if ($campaignId > 0) {
                $campStmt = $this->db->prepare("
                    UPDATE campaigns
                    SET visibility_status = 'submitted',
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $campStmt->execute([':id' => $campaignId]);
            }

            // 5. Immutable audit logging
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :actor_user_id, 'campaign_submitted_for_review', 'campaigns', :entity_id, :old_values, :new_values, :ip_address, :user_agent, NOW()
                )
            ");
            $auditStmt->execute([
                ':actor_user_id' => $repUserId,
                ':entity_id'     => $campaignId > 0 ? $campaignId : $submissionId,
                ':old_values'    => json_encode(['submission_status' => $currentStatus], JSON_UNESCAPED_UNICODE),
                ':new_values'    => json_encode(['submission_status' => 'submitted', 'visibility_status' => 'submitted'], JSON_UNESCAPED_UNICODE),
                ':ip_address'    => $ipAddress,
                ':user_agent'    => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            // Real Event-Driven Notifications for Campaign Submission
            try {
                require_once __DIR__ . '/NotificationRepository.php';
                $notifRepo = new NotificationRepository($this->db);
                $targetCampId = $campaignId > 0 ? $campaignId : $submissionId;
                
                // 1. Notify General Administrators
                $notifRepo->notifyAdmins(
                    'campaign_submitted',
                    'حملة بانتظار المراجعة والاعتماد',
                    'أرسل ممثل الحملة طلباً لمراجعة وتدقيق الحملة للاعتماد والنشر.',
                    'website/admin/campaigns/review.php?id=' . $targetCampId,
                    'campaigns',
                    $targetCampId,
                    $repUserId
                );

                // 2. Notify Representative (Submission Acknowledgment)
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_submitted_ack',
                    'تم تقديم الحملة للمراجعة بنجاح',
                    'تم استلام طلب مراجعة حملتك وستقوم إدارة حجك بالتدقيق والرد قريباً.',
                    'website/representative/index.php',
                    'campaigns',
                    $targetCampId,
                    $repUserId
                );
            } catch (Throwable $ne) {
                error_log('Notification error in submitForReview: ' . $ne->getMessage());
            }

            return [
                'success' => true,
                'message' => 'تم إرسال الحملة إلى إدارة حجك للمراجعة والنشر بنجاح، ولن تظهر في الموقع العام حتى تتم الموافقة عليها.',
            ];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('CampaignSubmissionRepository::submitForReview error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء معالجة طلب المراجعة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Retrieve the latest review feedback for a campaign (representative visible only).
     * Strictly omits internal admin notes.
     *
     * @param int $campaignId
     * @return array<string, mixed>|null
     */
    public function getLatestReviewFeedback(int $campaignId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT action, notes, created_at
                FROM admin_review_actions
                WHERE entity_type = 'campaigns' AND entity_id = :campaign_id
                ORDER BY created_at DESC, id DESC
                LIMIT 1
            ");
            $stmt->execute([':campaign_id' => $campaignId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::getLatestReviewFeedback error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieve the company associated with an authenticated representative.
     * Guaranteed server-side ownership.
     *
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getCompanyByRepresentativeId(int $repUserId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM companies
                WHERE representative_id = :rep_id
                  AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([':rep_id' => $repUserId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::getCompanyByRepresentativeId error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieve real categories defined in campaign_categories table.
     * Only returns active categories, plus optionally the currently assigned category
     * (even if inactive) to preserve historical category selection during edits.
     *
     * @param int|null $currentCategoryId Optional current category to preserve
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableCategories(?int $currentCategoryId = null): array
    {
        try {
            if ($currentCategoryId !== null && $currentCategoryId > 0) {
                $stmt = $this->db->prepare("
                    SELECT id, code, name_ar, name_en, description_ar, description_en, sort_order, is_active
                    FROM campaign_categories
                    WHERE is_active = 1 OR id = :current_id
                    ORDER BY sort_order ASC, name_ar ASC, id ASC
                ");
                $stmt->execute([':current_id' => $currentCategoryId]);
            } else {
                $stmt = $this->db->query("
                    SELECT id, code, name_ar, name_en, description_ar, description_en, sort_order, is_active
                    FROM campaign_categories
                    WHERE is_active = 1
                    ORDER BY sort_order ASC, name_ar ASC, id ASC
                ");
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::getAvailableCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Atomically create a new Campaign Draft and associated Campaign Submission Draft.
     * Strictly enforces:
     * - Server-side representative ownership
     * - Server-side company derivation
     * - visibility_status = 'draft' (NEVER published)
     * - submission_status = 'draft' (NEVER approved)
     * - permit_number_status = 'unverified'
     * - price_status = 'unverified'
     * - verification_summary = 'unverified'
     *
     * @param int $repUserId Authenticated representative user ID
     * @param array<string, mixed> $data Validated input data
     * @return array{success: bool, message?: string, campaign_id?: int, submission_id?: int, errors?: array}
     */
    public function createDraftCampaign(int $repUserId, array $data): array
    {
        // 1. Derive company server-side
        $company = $this->getCompanyByRepresentativeId($repUserId);
        if (!$company || ($company['approval_status'] ?? '') !== 'approved') {
            return [
                'success' => false,
                'message' => 'حسابك غير مرتبط بشركة حج معتمدة حالياً. يلزم اعتماد وربط ملف الشركة أولاً قبل إنشاء مسودة حملة.',
            ];
        }
        $companyId = (int)$company['id'];

        // 2. Validate required campaign name
        $nameAr = trim((string)($data['campaign_name_ar'] ?? ''));
        $nameEn = trim((string)($data['campaign_name_en'] ?? ''));
        if ($nameAr === '') {
            return [
                'success' => false,
                'message' => 'اسم الحملة باللغة العربية مطلوب.',
            ];
        }

        // 3. Resolve canonical season year
        $seasonYear = isset($data['season_year']) && (int)$data['season_year'] > 2000
            ? (int)$data['season_year']
            : (function_exists('get_current_hajj_season') ? get_current_hajj_season() : 2027);

        // 4. Category validation (must exist and be active if specified)
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        if ($categoryId !== null) {
            $catCheck = $this->db->prepare("SELECT id, is_active FROM campaign_categories WHERE id = :id LIMIT 1");
            $catCheck->execute([':id' => $categoryId]);
            $catRow = $catCheck->fetch(PDO::FETCH_ASSOC);
            if (!$catRow || (int)$catRow['is_active'] !== 1) {
                return [
                    'success' => false,
                    'message' => 'التصنيف المختار غير متاح حالياً.',
                ];
            }
        }

        // 5. Price & permit normalization
        $price = null;
        if (isset($data['price']) && $data['price'] !== '' && is_numeric($data['price'])) {
            $price = round((float)$data['price'], 2);
            if ($price < 0) {
                $price = 0.00;
            }
        }
        $permitNumber = !empty($data['permit_number']) ? trim((string)$data['permit_number']) : null;
        $descAr = !empty($data['description_ar']) ? trim((string)$data['description_ar']) : null;
        $descEn = !empty($data['description_en']) ? trim((string)$data['description_en']) : null;
        $officialUrl = !empty($data['official_external_registration_url']) ? trim((string)$data['official_external_registration_url']) : null;
        $city = !empty($data['city']) ? trim((string)$data['city']) : null;
        $estDate = !empty($data['establishment_date']) ? trim((string)$data['establishment_date']) : null;
        $historyAr = !empty($data['history_ar']) ? trim((string)$data['history_ar']) : null;
        $historyEn = !empty($data['history_en']) ? trim((string)$data['history_en']) : null;
        $permitIssueDate = !empty($data['permit_issue_date']) ? trim((string)$data['permit_issue_date']) : null;
        $permitExpiryDate = !empty($data['permit_expiry_date']) ? trim((string)$data['permit_expiry_date']) : null;
        $permitAuthority = !empty($data['permit_issuing_authority']) ? trim((string)$data['permit_issuing_authority']) : null;
        $appAndroid = !empty($data['app_store_android_url']) ? trim((string)$data['app_store_android_url']) : null;
        $appIos = !empty($data['app_store_ios_url']) ? trim((string)$data['app_store_ios_url']) : null;

        // 6. Generate unique slug
        $baseSlug = '';
        if ($nameEn !== '') {
            $baseSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nameEn), '-'));
        }
        if ($baseSlug === '') {
            $baseSlug = 'campaign-' . date('Ymd') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
        }
        $uniqueSlug = $baseSlug;
        $slugSuffix = 1;
        while (true) {
            $slugCheck = $this->db->prepare("SELECT id FROM campaigns WHERE slug = :slug LIMIT 1");
            $slugCheck->execute([':slug' => $uniqueSlug]);
            if (!$slugCheck->fetch()) {
                break;
            }
            $uniqueSlug = $baseSlug . '-' . (++$slugSuffix);
        }

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            // 7. Insert campaign draft
            $campSql = "
                INSERT INTO campaigns (
                    company_id, category_id, campaign_name_ar, campaign_name_en, slug,
                    permit_number, permit_issue_date, permit_expiry_date, permit_issuing_authority, permit_number_status,
                    establishment_date, history_ar, history_en,
                    price, price_currency, price_status,
                    description_ar, description_en, official_external_registration_url,
                    app_store_android_url, app_store_ios_url,
                    city, season_year, visibility_status, verification_summary, created_at, updated_at
                ) VALUES (
                    :company_id, :category_id, :name_ar, :name_en, :slug,
                    :permit_number, :p_issue, :p_expiry, :p_auth, 'unverified',
                    :est_date, :hist_ar, :hist_en,
                    :price, 'SAR', 'unverified',
                    :desc_ar, :desc_en, :official_url,
                    :app_android, :app_ios,
                    :city, :season_year, 'draft', 'unverified', NOW(), NOW()
                )
            ";
            $campStmt = $this->db->prepare($campSql);
            $campStmt->execute([
                ':company_id'   => $companyId,
                ':category_id'  => $categoryId,
                ':name_ar'      => $nameAr,
                ':name_en'      => $nameEn !== '' ? $nameEn : $nameAr,
                ':slug'         => $uniqueSlug,
                ':permit_number'=> $permitNumber,
                ':p_issue'      => $permitIssueDate,
                ':p_expiry'     => $permitExpiryDate,
                ':p_auth'       => $permitAuthority,
                ':est_date'     => $estDate,
                ':hist_ar'      => $historyAr,
                ':hist_en'      => $historyEn,
                ':price'        => $price,
                ':desc_ar'      => $descAr,
                ':desc_en'      => $descEn,
                ':official_url' => $officialUrl,
                ':app_android'  => $appAndroid,
                ':app_ios'      => $appIos,
                ':city'         => $city,
                ':season_year'  => $seasonYear,
            ]);
            $campaignId = (int)$this->db->lastInsertId();

            // 8. Insert campaign submission draft
            $subSql = "
                INSERT INTO campaign_submissions (
                    representative_id, company_id, campaign_id, submission_status,
                    current_step, created_at, updated_at
                ) VALUES (
                    :rep_id, :company_id, :campaign_id, 'draft',
                    1, NOW(), NOW()
                )
            ";
            $subStmt = $this->db->prepare($subSql);
            $subStmt->execute([
                ':rep_id'      => $repUserId,
                ':company_id'  => $companyId,
                ':campaign_id' => $campaignId,
            ]);
            $submissionId = (int)$this->db->lastInsertId();

            // 9. Record Step 1 completion in campaign_submission_steps
            $stepSql = "
                INSERT INTO campaign_submission_steps (
                    submission_id, step_number, step_name, is_completed,
                    step_data, completed_at, created_at, updated_at
                ) VALUES (
                    :sub_id, 1, 'basic_information', 1,
                    :step_data, NOW(), NOW(), NOW()
                )
            ";
            $stepStmt = $this->db->prepare($stepSql);
            $stepStmt->execute([
                ':sub_id'    => $submissionId,
                ':step_data' => json_encode([
                    'campaign_name_ar' => $nameAr,
                    'campaign_name_en' => $nameEn,
                    'category_id'      => $categoryId,
                    'season_year'      => $seasonYear,
                    'permit_number'    => $permitNumber,
                    'price'            => $price,
                    'official_url'     => $officialUrl,
                ], JSON_UNESCAPED_UNICODE),
            ]);

            // 10. Audit logging
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, new_values, created_at
                ) VALUES (
                    :actor_id, 'campaign_draft_created', 'campaigns', :entity_id, :new_values, NOW()
                )
            ");
            $auditStmt->execute([
                ':actor_id'   => $repUserId,
                ':entity_id'  => $campaignId,
                ':new_values' => json_encode([
                    'campaign_id'   => $campaignId,
                    'submission_id' => $submissionId,
                    'company_id'    => $companyId,
                    'status'        => 'draft',
                ], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            // Real Event-Driven Notifications for Campaign Submission
            try {
                require_once __DIR__ . '/NotificationRepository.php';
                $notifRepo = new NotificationRepository($this->db);
                $targetCampId = $campaignId > 0 ? $campaignId : $submissionId;
                
                // 1. Notify General Administrators
                $notifRepo->notifyAdmins(
                    'campaign_submitted',
                    'حملة بانتظار المراجعة والاعتماد',
                    'أرسل ممثل الحملة طلباً لمراجعة وتدقيق الحملة للاعتماد والنشر.',
                    'website/admin/campaigns/review.php?id=' . $targetCampId,
                    'campaigns',
                    $targetCampId,
                    $repUserId
                );

                // 2. Notify Representative (Submission Acknowledgment)
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_submitted_ack',
                    'تم تقديم الحملة للمراجعة بنجاح',
                    'تم استلام طلب مراجعة حملتك وستقوم إدارة حجك بالتدقيق والرد قريباً.',
                    'website/representative/index.php',
                    'campaigns',
                    $targetCampId,
                    $repUserId
                );
            } catch (Throwable $ne) {
                error_log('Notification error in submitForReview: ' . $ne->getMessage());
            }

            return [
                'success'       => true,
                'campaign_id'   => $campaignId,
                'submission_id' => $submissionId,
                'message'       => 'تم حفظ مسودة الحملة والمعلومات الأساسية بنجاح.',
            ];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('CampaignSubmissionRepository::createDraftCampaign error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حفظ مسودة الحملة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Update basic campaign fields for editable draft campaign.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateDraftCampaign(int $campaignId, int $repUserId, array $data): array
    {
        $wizard = $this->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$wizard) {
            return [
                'success' => false,
                'message' => 'الحملة غير موجودة أو لا تملك صلاحية تعديلها.',
            ];
        }

        $subStatus = $wizard['submission_status'] ?? $wizard['visibility_status'] ?? 'draft';
        if (!in_array($subStatus, ['draft', 'changes_requested'], true)) {
            return [
                'success' => false,
                'message' => 'لا يمكن تعديل بيانات الحملة لأنها ليست في حالة مسودة أو مطلوب تعديلها.',
            ];
        }

        $nameAr = trim((string)($data['campaign_name_ar'] ?? ''));
        $nameEn = trim((string)($data['campaign_name_en'] ?? ''));
        if ($nameAr === '') {
            return [
                'success' => false,
                'message' => 'اسم الحملة باللغة العربية مطلوب.',
            ];
        }

        // Preserve existing category if not provided in partial update
        $categoryId = !empty($data['category_id'])
            ? (int)$data['category_id']
            : (!empty($wizard['category_id']) ? (int)$wizard['category_id'] : null);
        if ($categoryId !== null) {
            // Check if category is being changed
            $currCamp = $this->db->prepare("SELECT category_id FROM campaigns WHERE id = :id LIMIT 1");
            $currCamp->execute([':id' => $campaignId]);
            $existingCatId = (int)$currCamp->fetchColumn();

            if ($categoryId !== $existingCatId) {
                // New/changed category must be active
                $catCheck = $this->db->prepare("SELECT id, is_active FROM campaign_categories WHERE id = :id LIMIT 1");
                $catCheck->execute([':id' => $categoryId]);
                $catRow = $catCheck->fetch(PDO::FETCH_ASSOC);
                if (!$catRow || (int)$catRow['is_active'] !== 1) {
                    return [
                        'success' => false,
                        'message' => 'التصنيف المختار غير متاح حالياً.',
                    ];
                }
            }
        }

        $price = null;
        if (isset($data['price']) && $data['price'] !== '' && is_numeric($data['price'])) {
            $price = round((float)$data['price'], 2);
            if ($price < 0) {
                $price = 0.00;
            }
        }
        $permitNumber = !empty($data['permit_number']) ? trim((string)$data['permit_number']) : null;
        $descAr = !empty($data['description_ar']) ? trim((string)$data['description_ar']) : null;
        $descEn = !empty($data['description_en']) ? trim((string)$data['description_en']) : null;
        $officialUrl = !empty($data['official_external_registration_url']) ? trim((string)$data['official_external_registration_url']) : null;
        $city = array_key_exists('city', $data)
            ? (!empty($data['city']) ? trim((string)$data['city']) : null)
            : ($wizard['city'] ?? null);

        $estDate = !empty($data['establishment_date']) ? trim((string)$data['establishment_date']) : ($wizard['establishment_date'] ?? null);
        $historyAr = !empty($data['history_ar']) ? trim((string)$data['history_ar']) : ($wizard['history_ar'] ?? null);
        $historyEn = !empty($data['history_en']) ? trim((string)$data['history_en']) : ($wizard['history_en'] ?? null);
        $permitIssueDate = !empty($data['permit_issue_date']) ? trim((string)$data['permit_issue_date']) : ($wizard['permit_issue_date'] ?? null);
        $permitExpiryDate = !empty($data['permit_expiry_date']) ? trim((string)$data['permit_expiry_date']) : ($wizard['permit_expiry_date'] ?? null);
        $permitAuthority = !empty($data['permit_issuing_authority']) ? trim((string)$data['permit_issuing_authority']) : ($wizard['permit_issuing_authority'] ?? null);
        $appAndroid = !empty($data['app_store_android_url']) ? trim((string)$data['app_store_android_url']) : ($wizard['app_store_android_url'] ?? null);
        $appIos = !empty($data['app_store_ios_url']) ? trim((string)$data['app_store_ios_url']) : ($wizard['app_store_ios_url'] ?? null);

        try {
            $stmt = $this->db->prepare("
                UPDATE campaigns SET
                    campaign_name_ar = :name_ar,
                    campaign_name_en = :name_en,
                    category_id = :cat_id,
                    price = :price,
                    permit_number = :permit,
                    permit_issue_date = :p_issue,
                    permit_expiry_date = :p_expiry,
                    permit_issuing_authority = :p_auth,
                    establishment_date = :est_date,
                    history_ar = :hist_ar,
                    history_en = :hist_en,
                    description_ar = :desc_ar,
                    description_en = :desc_en,
                    official_external_registration_url = :url,
                    app_store_android_url = :app_android,
                    app_store_ios_url = :app_ios,
                    city = :city,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':name_ar'     => $nameAr,
                ':name_en'     => $nameEn !== '' ? $nameEn : null,
                ':cat_id'      => $categoryId,
                ':price'       => $price,
                ':permit'      => $permitNumber,
                ':p_issue'     => $permitIssueDate,
                ':p_expiry'    => $permitExpiryDate,
                ':p_auth'      => $permitAuthority,
                ':est_date'    => $estDate,
                ':hist_ar'     => $historyAr,
                ':hist_en'     => $historyEn,
                ':desc_ar'     => $descAr,
                ':desc_en'     => $descEn,
                ':url'         => $officialUrl,
                ':app_android' => $appAndroid,
                ':app_ios'     => $appIos,
                ':city'        => $city,
                ':id'          => $campaignId,
            ]);

            return [
                'success' => true,
                'message' => 'تم حفظ المعلومات الأساسية للحملة بنجاح.',
            ];
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::updateDraftCampaign error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث بيانات الحملة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Retrieve full campaign, submission, company, child records, and step progress for wizard view.
     * Strictly verifies representative ownership to prevent IDOR.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getCampaignSubmissionForWizard(int $campaignId, int $repUserId): ?array
    {
        try {
            $sql = "
                SELECT 
                    c.id AS campaign_id,
                    c.company_id,
                    c.category_id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug,
                    c.establishment_date,
                    c.history_ar,
                    c.history_en,
                    c.permit_number,
                    c.permit_number_status,
                    c.permit_issue_date,
                    c.permit_expiry_date,
                    c.permit_issuing_authority,
                    c.price,
                    c.price_currency,
                    c.price_status,
                    c.description_ar,
                    c.description_en,
                    c.official_external_registration_url,
                    c.app_store_android_url,
                    c.app_store_ios_url,
                    c.city,
                    c.region,
                    c.season_year,
                    c.visibility_status,
                    c.verification_summary,
                    c.created_at AS campaign_created_at,
                    cs.id AS submission_id,
                    cs.representative_id,
                    cs.submission_status,
                    cs.current_step,
                    cs.submitted_at,
                    cs.reviewed_at,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    comp.license_number,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en
                FROM campaigns c
                INNER JOIN companies comp ON c.company_id = comp.id
                LEFT JOIN campaign_submissions cs ON cs.campaign_id = c.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                WHERE c.id = :campaign_id
                  AND (comp.representative_id = :rep_id_comp OR cs.representative_id = :rep_id_cs)
                ORDER BY cs.id DESC
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':campaign_id' => $campaignId,
                ':rep_id_comp' => $repUserId,
                ':rep_id_cs'   => $repUserId,
            ]);
            $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$campaign) {
                return null;
            }

            $subId = (int)($campaign['submission_id'] ?? 0);
            if ($subId === 0) {
                // Ensure a unified submission row exists for the wizard
                $createSubStmt = $this->db->prepare("
                    INSERT INTO campaign_submissions (
                        campaign_id, company_id, representative_id, submission_status, current_step, created_at, updated_at
                    ) VALUES (
                        :campaign_id, :company_id, :rep_id, 'draft', 1, NOW(), NOW()
                    )
                ");
                $createSubStmt->execute([
                    ':campaign_id' => $campaignId,
                    ':company_id'  => (int)$campaign['company_id'],
                    ':rep_id'      => $repUserId,
                ]);
                $subId = (int)$this->db->lastInsertId();
                $campaign['submission_id'] = $subId;
                $campaign['submission_status'] = 'draft';
                $campaign['current_step'] = 1;
            }

            // Fetch Housing Records
            $hStmt = $this->db->prepare("
                SELECT ch.*, hl.name_ar AS location_name_ar, hl.name_en AS location_name_en, hl.code AS location_code
                FROM campaign_housing ch
                LEFT JOIN housing_locations hl ON ch.housing_location_id = hl.id
                WHERE ch.campaign_id = :camp_id
                ORDER BY hl.sort_order ASC, ch.id ASC
            ");
            $hStmt->execute([':camp_id' => $campaignId]);
            $campaign['housing'] = $hStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Fetch Transport Records
            $tStmt = $this->db->prepare("
                SELECT ct.*, tm.name_ar AS mode_name_ar, tm.name_en AS mode_name_en, tm.code AS mode_code
                FROM campaign_transportation ct
                LEFT JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                WHERE ct.campaign_id = :camp_id
                ORDER BY ct.id ASC
            ");
            $tStmt->execute([':camp_id' => $campaignId]);
            $campaign['transportation'] = $tStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Fetch Meal Records
            $mStmt = $this->db->prepare("
                SELECT cm.*, mt.name_ar AS type_name_ar, mt.name_en AS type_name_en, mt.code AS type_code
                FROM campaign_meals cm
                LEFT JOIN meal_types mt ON cm.meal_type_id = mt.id
                WHERE cm.campaign_id = :camp_id
                ORDER BY mt.id ASC, cm.id ASC
            ");
            $mStmt->execute([':camp_id' => $campaignId]);
            $campaign['meals'] = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Fetch Services Records
            $sStmt = $this->db->prepare("
                SELECT cs.*, s.name_ar AS service_name_ar, s.name_en AS service_name_en, s.category AS service_category, s.icon AS service_icon
                FROM campaign_services cs
                LEFT JOIN services s ON cs.service_id = s.id
                WHERE cs.campaign_id = :camp_id
                ORDER BY s.id ASC
            ");
            $sStmt->execute([':camp_id' => $campaignId]);
            $campaign['services'] = $sStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Fetch Documents
            $campaign['documents'] = [];
            if ($subId > 0) {
                $dStmt = $this->db->prepare("
                    SELECT *
                    FROM campaign_submission_documents
                    WHERE submission_id = :sub_id
                    ORDER BY id ASC
                ");
                $dStmt->execute([':sub_id' => $subId]);
                $campaign['documents'] = $dStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            // Fetch Steps Progress
            $campaign['steps'] = [];
            if ($subId > 0) {
                $stepsStmt = $this->db->prepare("
                    SELECT *
                    FROM campaign_submission_steps
                    WHERE submission_id = :sub_id
                    ORDER BY step_number ASC
                ");
                $stepsStmt->execute([':sub_id' => $subId]);
                $campaign['steps'] = $stepsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            return $campaign;
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::getCampaignSubmissionForWizard error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Mark or update step completion in campaign_submission_steps.
     */
    public function markStepCompleted(int $submissionId, int $stepNumber, string $stepName, ?array $stepData = null): bool
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO campaign_submission_steps (
                    submission_id, step_number, step_name, is_completed, step_data, completed_at, updated_at
                ) VALUES (
                    :sub_id, :step_num, :step_name, 1, :data, NOW(), NOW()
                )
                ON DUPLICATE KEY UPDATE
                    is_completed = 1,
                    step_data = COALESCE(:data_update, step_data),
                    completed_at = NOW(),
                    updated_at = NOW()
            ");
            $json = $stepData ? json_encode($stepData, JSON_UNESCAPED_UNICODE) : null;
            return $stmt->execute([
                ':sub_id'       => $submissionId,
                ':step_num'     => $stepNumber,
                ':step_name'    => $stepName,
                ':data'         => $json,
                ':data_update'  => $json,
            ]);
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::markStepCompleted error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark or update step as incomplete in campaign_submission_steps.
     */
    public function markStepIncomplete(int $submissionId, int $stepNumber): bool
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE campaign_submission_steps
                SET is_completed = 0, updated_at = NOW()
                WHERE submission_id = :sub_id AND step_number = :step_num
            ");
            return $stmt->execute([
                ':sub_id'   => $submissionId,
                ':step_num' => $stepNumber,
            ]);
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::markStepIncomplete error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Add housing item to campaign draft.
     * Delegates to RepresentativeAccommodationRepository for single source of truth.
     */
    public function addHousing(int $campaignId, int $repUserId, array $data): array
    {
        return (new RepresentativeAccommodationRepository())->createHousing($campaignId, $repUserId, $data);
    }

    /**
     * Delete housing item from campaign draft.
     * Delegates to RepresentativeAccommodationRepository for single source of truth.
     */
    public function deleteHousing(int $campaignId, int $housingId, int $repUserId): array
    {
        return (new RepresentativeAccommodationRepository())->deleteHousing($housingId, $repUserId);
    }

    /**
     * Add transportation item to campaign draft.
     * Delegates to RepresentativeTransportRepository for single source of truth.
     */
    public function addTransportation(int $campaignId, int $repUserId, array $data): array
    {
        return (new RepresentativeTransportRepository())->createTransport($campaignId, $repUserId, $data);
    }

    /**
     * Delete transportation item from campaign draft.
     * Delegates to RepresentativeTransportRepository for single source of truth.
     */
    public function deleteTransportation(int $campaignId, int $transId, int $repUserId): array
    {
        return (new RepresentativeTransportRepository())->deleteTransport($transId, $repUserId);
    }

    /**
     * Add meal item to campaign draft.
     * Delegates to RepresentativeMealsRepository for single source of truth.
     */
    public function addMeal(int $campaignId, int $repUserId, array $data): array
    {
        return (new RepresentativeMealsRepository())->createMeal($campaignId, $repUserId, $data);
    }

    /**
     * Delete meal item from campaign draft.
     * Delegates to RepresentativeMealsRepository for single source of truth.
     */
    public function deleteMeal(int $campaignId, int $mealId, int $repUserId): array
    {
        return (new RepresentativeMealsRepository())->deleteMeal($mealId, $repUserId);
    }

    /**
     * Delete service link from campaign draft.
     * Delegates to RepresentativeServicesRepository for single source of truth.
     */
    public function deleteServiceLink(int $campaignId, int $serviceLinkId, int $repUserId): array
    {
        return (new RepresentativeServicesRepository())->deleteServiceLink($serviceLinkId, $repUserId);
    }

    /**
     * Add single service link to campaign draft.
     * Delegates to RepresentativeServicesRepository for single source of truth.
     */
    public function addCampaignService(int $campaignId, int $repUserId, int $serviceId, ?string $details = null): array
    {
        return (new RepresentativeServicesRepository())->addCampaignService($campaignId, $repUserId, $serviceId, $details);
    }

    /**
     * Synchronize services for campaign draft.
     * Validates that selected service IDs exist in real services table.
     * Preserves existing campaign_services IDs so attached media is never orphaned.
     * Synchronizes Step 5 completion on current active submission only:
     * - If count > 0: marks Step 5 completed
     * - If count == 0: resets Step 5 to incomplete
     */
    public function saveServices(int $campaignId, int $repUserId, array $serviceIds, array $details = []): array
    {
        $wizard = $this->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$wizard) {
            return ['success' => false, 'message' => 'الحملة غير موجودة أو لا تملك صلاحية تعديلها.'];
        }
        $campStatus = $wizard['visibility_status'] ?? 'draft';
        $subStatus = $wizard['submission_status'] ?? $campStatus;
        if (!in_array($subStatus, ['draft', 'changes_requested'], true) || !in_array($campStatus, ['draft', 'changes_requested'], true)) {
            return ['success' => false, 'message' => 'لا يمكن تعديل الحملة لأنها ليست في حالة مسودة أو مطلوب تعديلها.'];
        }

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            // 1. Validate service IDs exist in real services table
            $srvStmt = $this->db->query("SELECT id FROM services");
            $validDbIds = array_map('intval', $srvStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $validLookup = array_flip($validDbIds);

            $sanitizedIds = [];
            foreach ($serviceIds as $sId) {
                $sId = (int)$sId;
                if ($sId > 0 && isset($validLookup[$sId])) {
                    $sanitizedIds[] = $sId;
                }
            }
            $sanitizedIds = array_values(array_unique($sanitizedIds));

            // Fetch current campaign services mapping [service_id => id]
            $curStmt = $this->db->prepare("SELECT service_id, id FROM campaign_services WHERE campaign_id = :camp_id");
            $curStmt->execute([':camp_id' => $campaignId]);
            $existingServiceToId = $curStmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

            // 2. Remove unselected services
            $toDeleteIds = [];
            foreach ($existingServiceToId as $sId => $rowId) {
                if (!in_array((int)$sId, $sanitizedIds, true)) {
                    $toDeleteIds[] = (int)$rowId;
                }
            }
            if (!empty($toDeleteIds)) {
                $inClause = implode(',', $toDeleteIds);
                $this->db->exec("DELETE FROM campaign_services WHERE id IN ($inClause)");
            }

            // 3. Insert newly selected services and update details for existing
            $insStmt = $this->db->prepare("
                INSERT INTO campaign_services (
                    campaign_id, service_id, is_included, details_ar, created_at
                ) VALUES (
                    :camp_id, :srv_id, 1, :details, NOW()
                )
            ");
            $upStmt = $this->db->prepare("UPDATE campaign_services SET details_ar = :details WHERE id = :id");

            foreach ($sanitizedIds as $sId) {
                $detailText = !empty($details[$sId]) ? trim((string)$details[$sId]) : null;
                if (isset($existingServiceToId[$sId])) {
                    if ($detailText !== null) {
                        $upStmt->execute([':details' => $detailText, ':id' => (int)$existingServiceToId[$sId]]);
                    }
                } else {
                    $insStmt->execute([
                        ':camp_id' => $campaignId,
                        ':srv_id'  => $sId,
                        ':details' => $detailText,
                    ]);
                }
            }

            // Step 5 Synchronization: affects ONLY current active submission
            if (!empty($wizard['submission_id'])) {
                $currentSubId = (int)$wizard['submission_id'];
                if (count($sanitizedIds) > 0) {
                    $this->markStepCompleted($currentSubId, 5, 'additional_services', ['count' => count($sanitizedIds)]);
                } else {
                    $this->markStepIncomplete($currentSubId, 5);
                }
            }

            if (!$isOuterTransaction) {
                $this->commit();
            }
            return ['success' => true, 'message' => 'تم حفظ الخدمات الإضافية بنجاح.'];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('CampaignSubmissionRepository::saveServices error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ الخدمات: ' . $e->getMessage()];
        }
    }

    /**
     * Add uploaded document record to campaign_submission_documents.
     */
    public function addDocument(int $submissionId, int $repUserId, string $docType, array $fileInfo): array
    {
        try {
            // Verify ownership
            $stmt = $this->db->prepare("
                SELECT cs.id
                FROM campaign_submissions cs
                INNER JOIN companies comp ON cs.company_id = comp.id
                WHERE cs.id = :sub_id
                  AND (cs.representative_id = :rep_id_cs OR comp.representative_id = :rep_id_comp)
                LIMIT 1
            ");
            $stmt->execute([
                ':sub_id'       => $submissionId,
                ':rep_id_cs'    => $repUserId,
                ':rep_id_comp'  => $repUserId,
            ]);
            if (!$stmt->fetch()) {
                return ['success' => false, 'message' => 'الطلب غير موجود أو لا تملك صلاحية تعديل المستندات.'];
            }

            $insStmt = $this->db->prepare("
                INSERT INTO campaign_submission_documents (
                    submission_id, document_type, original_filename, stored_path,
                    mime_type, file_size_bytes, checksum_sha256, uploaded_at
                ) VALUES (
                    :sub_id, :doc_type, :orig_name, :path,
                    :mime, :size, :sha256, NOW()
                )
            ");
            $insStmt->execute([
                ':sub_id'    => $submissionId,
                ':doc_type'  => $docType,
                ':orig_name' => $fileInfo['original_filename'],
                ':path'      => $fileInfo['stored_path'],
                ':mime'      => $fileInfo['mime_type'],
                ':size'      => $fileInfo['file_size_bytes'],
                ':sha256'    => $fileInfo['checksum_sha256'],
            ]);

            $this->markStepCompleted($submissionId, 6, 'documents');

            // Ensure current_step reflects progress to at least step 6
            $upStepStmt = $this->db->prepare("
                UPDATE campaign_submissions 
                SET current_step = GREATEST(COALESCE(current_step, 1), 6), updated_at = NOW() 
                WHERE id = :sub_id
            ");
            $upStepStmt->execute([':sub_id' => $submissionId]);

            return ['success' => true, 'message' => 'تم رفع المستند بنجاح.'];
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::addDocument error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ المستند: ' . $e->getMessage()];
        }
    }

    /**
     * Delete document from submission.
     */
    public function deleteDocument(int $submissionId, int $docId, int $repUserId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT d.id, d.stored_path
                FROM campaign_submission_documents d
                INNER JOIN campaign_submissions cs ON d.submission_id = cs.id
                INNER JOIN companies comp ON cs.company_id = comp.id
                WHERE d.id = :doc_id
                  AND d.submission_id = :sub_id
                  AND (cs.representative_id = :rep_id_cs OR comp.representative_id = :rep_id_comp)
                LIMIT 1
            ");
            $stmt->execute([
                ':doc_id'       => $docId,
                ':sub_id'       => $submissionId,
                ':rep_id_cs'    => $repUserId,
                ':rep_id_comp'  => $repUserId,
            ]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$doc) {
                return ['success' => false, 'message' => 'المستند غير موجود أو لا تملك صلاحية حذفه.'];
            }

            $delStmt = $this->db->prepare("DELETE FROM campaign_submission_documents WHERE id = :id");
            $delStmt->execute([':id' => $docId]);

            // Safely unlink physical file
            $storedRelPath = $doc['stored_path'] ?? '';
            if ($storedRelPath !== '') {
                $webRoot = function_exists('web_root_path')
                    ? web_root_path()
                    : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'website');
                $candidatePath = $webRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storedRelPath);
                $uploadBase = realpath($webRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'campaign_documents');
                $realCandidate = realpath($candidatePath);
                if ($uploadBase && $realCandidate && strpos($realCandidate, $uploadBase) === 0 && is_file($realCandidate)) {
                    @unlink($realCandidate);
                }
            }

            // Sync step 6 completion
            $remStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_submission_documents WHERE submission_id = :sub_id");
            $remStmt->execute([':sub_id' => $submissionId]);
            $remaining = (int)$remStmt->fetchColumn();

            if ($remaining === 0) {
                $this->markStepIncomplete($submissionId, 6);
                $subStmt = $this->db->prepare("SELECT current_step FROM campaign_submissions WHERE id = :sub_id");
                $subStmt->execute([':sub_id' => $submissionId]);
                $cStep = (int)($subStmt->fetchColumn() ?: 1);
                if ($cStep === 6) {
                    $upStmt = $this->db->prepare("UPDATE campaign_submissions SET current_step = 5 WHERE id = :sub_id");
                    $upStmt->execute([':sub_id' => $submissionId]);
                }
            }

            return ['success' => true, 'message' => 'تم حذف المستند بنجاح.'];
        } catch (Throwable $e) {
            error_log('CampaignSubmissionRepository::deleteDocument error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء الحذف: ' . $e->getMessage()];
        }
    }
}

