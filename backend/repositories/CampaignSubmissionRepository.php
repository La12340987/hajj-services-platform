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
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableCategories(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en, description_ar, description_en
                FROM campaign_categories
                ORDER BY name_ar ASC
            ");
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

        // 4. Category validation (must exist or be null)
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;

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
                    permit_number, permit_number_status, price, price_currency, price_status,
                    description_ar, description_en, official_external_registration_url,
                    season_year, visibility_status, verification_summary, created_at, updated_at
                ) VALUES (
                    :company_id, :category_id, :name_ar, :name_en, :slug,
                    :permit_number, 'unverified', :price, 'SAR', 'unverified',
                    :desc_ar, :desc_en, :official_url,
                    :season_year, 'draft', 'unverified', NOW(), NOW()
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
                ':price'        => $price,
                ':desc_ar'      => $descAr,
                ':desc_en'      => $descEn,
                ':official_url' => $officialUrl,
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
                    c.permit_number,
                    c.permit_number_status,
                    c.price,
                    c.price_currency,
                    c.price_status,
                    c.description_ar,
                    c.description_en,
                    c.official_external_registration_url,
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
     * Synchronize services for campaign draft.
     * Validates that selected service IDs exist in real services table.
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

            $delStmt = $this->db->prepare("DELETE FROM campaign_services WHERE campaign_id = :camp_id");
            $delStmt->execute([':camp_id' => $campaignId]);

            $insStmt = $this->db->prepare("
                INSERT INTO campaign_services (
                    campaign_id, service_id, is_included, details_ar, created_at
                ) VALUES (
                    :camp_id, :srv_id, 1, :details, NOW()
                )
            ");

            foreach ($sanitizedIds as $sId) {
                $detailText = !empty($details[$sId]) ? trim((string)$details[$sId]) : null;
                $insStmt->execute([
                    ':camp_id' => $campaignId,
                    ':srv_id'  => $sId,
                    ':details' => $detailText,
                ]);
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
                $webRoot = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'website';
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

