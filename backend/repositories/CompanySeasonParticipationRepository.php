<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;
use finfo;

class CompanySeasonParticipationRepository extends BaseRepository
{
    public const ALLOWED_VERIFICATION_STATUSES = [
        'unverified',
        'partially_verified',
        'verified',
        'disputed',
    ];

    public const ALLOWED_REVIEW_STATUSES = [
        'draft',
        'submitted',
        'under_review',
        'changes_requested',
        'approved',
        'rejected',
    ];

    public const EDITABLE_REVIEW_STATUSES = [
        'draft',
        'changes_requested',
    ];

    public const ALLOWED_DOC_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public const ALLOWED_DOC_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public const MAX_DOC_BYTES = 5242880; // 5 MB

    /**
     * Retrieve all historical season participation records for a given company.
     *
     * @param int $companyId
     * @param bool $onlyVerified When true, strictly returns verified rows with private fields stripped.
     * @return array<int, array<string, mixed>>
     */
    public function getByCompanyId(int $companyId, bool $onlyVerified = false): array
    {
        try {
            $sql = "
                SELECT csp.*,
                       c.campaign_name_ar,
                       c.campaign_name_en,
                       cat.name_ar AS category_name_ar,
                       cat.name_en AS category_name_en,
                       sr.reference_url,
                       sr.document_reference,
                       ds.name AS data_source_name,
                       ds.organization AS data_source_org,
                       sub_u.full_name AS submitted_by_name,
                       rev_u.full_name AS reviewed_by_name
                FROM company_season_participations csp
                LEFT JOIN campaigns c ON csp.campaign_id = c.id
                LEFT JOIN campaign_categories cat ON csp.category_id = cat.id
                LEFT JOIN source_references sr ON csp.source_reference_id = sr.id
                LEFT JOIN data_sources ds ON sr.data_source_id = ds.id
                LEFT JOIN users sub_u ON csp.submitted_by = sub_u.id
                LEFT JOIN users rev_u ON csp.reviewed_by = rev_u.id
                WHERE csp.company_id = :company_id
            ";

            if ($onlyVerified) {
                $sql .= " AND csp.verification_status = 'verified'";
            }

            $sql .= " ORDER BY csp.season_year DESC, csp.id ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':company_id' => $companyId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $rows = array_map(fn(array $row) => $this->normalizeRow($row, $onlyVerified), $rows);

            return $rows;
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::getByCompanyId error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Alias for getByCompanyId() preserving backward compatibility.
     *
     * @param int $companyId
     * @param bool $onlyVerified
     * @return array<int, array<string, mixed>>
     */
    public function findByCompany(int $companyId, bool $onlyVerified = false): array
    {
        return $this->getByCompanyId($companyId, $onlyVerified);
    }

    /**
     * Find a single participation record by primary ID.
     */
    public function findById(int $id): ?array
    {
        try {
            $sql = "
                SELECT csp.*,
                       c.campaign_name_ar,
                       c.campaign_name_en,
                       cat.name_ar AS category_name_ar,
                       cat.name_en AS category_name_en,
                       comp.name_ar AS company_name_ar,
                       comp.name_en AS company_name_en,
                       sr.reference_url,
                       sr.document_reference,
                       ds.name AS data_source_name,
                       sub_u.full_name AS submitted_by_name,
                       rev_u.full_name AS reviewed_by_name
                FROM company_season_participations csp
                INNER JOIN companies comp ON csp.company_id = comp.id
                LEFT JOIN campaigns c ON csp.campaign_id = c.id
                LEFT JOIN campaign_categories cat ON csp.category_id = cat.id
                LEFT JOIN source_references sr ON csp.source_reference_id = sr.id
                LEFT JOIN data_sources ds ON sr.data_source_id = ds.id
                LEFT JOIN users sub_u ON csp.submitted_by = sub_u.id
                LEFT JOIN users rev_u ON csp.reviewed_by = rev_u.id
                WHERE csp.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $this->normalizeRow($row, false) : null;
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new historical participation entry with strict FK and duplicate validation.
     */
    public function create(array $data, ?int $actorUserId = null): array
    {
        $companyId = (int)($data['company_id'] ?? 0);
        $seasonYear = (int)($data['season_year'] ?? 0);
        $campaignId = !empty($data['campaign_id']) ? (int)$data['campaign_id'] : null;
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;

        if ($companyId <= 0 || $seasonYear < 1950 || $seasonYear > 2100) {
            return [
                'success' => false,
                'message' => 'بيانات المنشأة أو سنة موسم الحج غير صالحة (يجب إدخال سنة ميلادية صحيحة).',
            ];
        }

        // Validate canonical company exists
        $compStmt = $this->db->prepare("SELECT id FROM companies WHERE id = :id LIMIT 1");
        $compStmt->execute([':id' => $companyId]);
        if (!$compStmt->fetchColumn()) {
            return [
                'success' => false,
                'message' => 'المنشأة المحددة غير موجودة.',
            ];
        }

        // Validate canonical campaign belongs to the same company
        if ($campaignId !== null) {
            $campStmt = $this->db->prepare("SELECT company_id FROM campaigns WHERE id = :id LIMIT 1");
            $campStmt->execute([':id' => $campaignId]);
            $campOwner = $campStmt->fetchColumn();
            if (!$campOwner || (int)$campOwner !== $companyId) {
                return [
                    'success' => false,
                    'message' => 'الحملة المرتبطة غير صالحة أو لا تتبع لهذه المنشأة.',
                ];
            }
        }

        // Validate canonical category exists
        if ($categoryId !== null) {
            $catStmt = $this->db->prepare("SELECT id FROM campaign_categories WHERE id = :id LIMIT 1");
            $catStmt->execute([':id' => $categoryId]);
            if (!$catStmt->fetchColumn()) {
                return [
                    'success' => false,
                    'message' => 'تصنيف الحملة المختار غير صالح.',
                ];
            }
        }

        // Check duplicates using normalized keys (handles NULLs strictly)
        if ($this->hasDuplicate($companyId, $seasonYear, $campaignId, $categoryId, null)) {
            return [
                'success' => false,
                'message' => 'سجل المشاركة لهذا الموسم والحملة والفئة مسجل مسبقاً للمنشأة.',
            ];
        }

        $hijriYear = !empty($data['hijri_year']) ? (int)$data['hijri_year'] : ($seasonYear - 579);
        $packageCount = isset($data['package_count']) && $data['package_count'] !== '' && is_numeric($data['package_count'])
            ? (int)$data['package_count']
            : null;
        $permitNumber = !empty($data['permit_number']) ? trim((string)$data['permit_number']) : null;

        $descArRaw = $data['description_ar'] ?? $data['historical_notes_ar'] ?? null;
        $descEnRaw = $data['description_en'] ?? $data['historical_notes_en'] ?? null;
        $descAr = ($descArRaw !== null && trim((string)$descArRaw) !== '') ? trim((string)$descArRaw) : null;
        $descEn = ($descEnRaw !== null && trim((string)$descEnRaw) !== '') ? trim((string)$descEnRaw) : null;

        $verifStatus = in_array($data['verification_status'] ?? '', self::ALLOWED_VERIFICATION_STATUSES, true)
            ? (string)$data['verification_status']
            : 'unverified';

        $reviewStatus = in_array($data['review_status'] ?? '', self::ALLOWED_REVIEW_STATUSES, true)
            ? (string)$data['review_status']
            : ($verifStatus === 'verified' ? 'approved' : 'draft');

        $sourceRefId = !empty($data['source_reference_id']) ? (int)$data['source_reference_id'] : null;
        $supportingRefRaw = $data['supporting_reference'] ?? $data['source_document_reference'] ?? null;
        $supportingRef = ($supportingRefRaw !== null && trim((string)$supportingRefRaw) !== '')
            ? mb_substr(trim((string)$supportingRefRaw), 0, 500)
            : null;

        $submittedBy = !empty($data['submitted_by']) ? (int)$data['submitted_by'] : ($reviewStatus === 'submitted' ? $actorUserId : null);
        $submittedAt = ($reviewStatus === 'submitted') ? date('Y-m-d H:i:s') : null;
        $reviewedBy = !empty($data['reviewed_by']) ? (int)$data['reviewed_by'] : ($verifStatus === 'verified' ? $actorUserId : null);
        $reviewedAt = ($verifStatus === 'verified') ? date('Y-m-d H:i:s') : null;
        $adminFeedback = !empty($data['admin_feedback']) ? trim((string)$data['admin_feedback']) : null;

        try {
            $stmt = $this->db->prepare("
                INSERT INTO company_season_participations (
                    company_id, season_year, hijri_year, campaign_id, category_id,
                    package_count, permit_number, description_ar, description_en,
                    verification_status, review_status, source_reference_id,
                    supporting_reference, admin_feedback,
                    submitted_by, reviewed_by, submitted_at, reviewed_at,
                    created_at, updated_at
                ) VALUES (
                    :comp_id, :season, :hijri, :camp_id, :cat_id,
                    :pkg_cnt, :permit, :desc_ar, :desc_en,
                    :verif, :rev_status, :src_ref,
                    :supp_ref, :feedback,
                    :sub_by, :rev_by, :sub_at, :rev_at,
                    NOW(), NOW()
                )
            ");
            $stmt->execute([
                ':comp_id'    => $companyId,
                ':season'     => $seasonYear,
                ':hijri'      => $hijriYear,
                ':camp_id'    => $campaignId,
                ':cat_id'     => $categoryId,
                ':pkg_cnt'    => $packageCount,
                ':permit'     => $permitNumber,
                ':desc_ar'    => $descAr,
                ':desc_en'    => $descEn,
                ':verif'      => $verifStatus,
                ':rev_status' => $reviewStatus,
                ':src_ref'    => $sourceRefId,
                ':supp_ref'   => $supportingRef,
                ':feedback'   => $adminFeedback,
                ':sub_by'     => $submittedBy,
                ':rev_by'     => $reviewedBy,
                ':sub_at'     => $submittedAt,
                ':rev_at'     => $reviewedAt,
            ]);

            $id = (int)$this->db->lastInsertId();
            $this->logAudit($actorUserId ?? $submittedBy, 'participation_created', $id, null, [
                'company_id'          => $companyId,
                'season_year'         => $seasonYear,
                'campaign_id'         => $campaignId,
                'category_id'         => $categoryId,
                'verification_status' => $verifStatus,
                'review_status'       => $reviewStatus,
            ]);

            return [
                'success' => true,
                'message' => 'تمت إضافة سجل المشاركة الموسمية بنجاح.',
                'id'      => $id,
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::create error: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'uq_company_season_camp_cat_norm')
                ? 'سجل المشاركة لهذا الموسم والحملة والفئة مسجل مسبقاً للمنشأة.'
                : 'حدث خطأ أثناء حفظ سجل المشاركة الموسمية.';
            return [
                'success' => false,
                'message' => $msg,
            ];
        }
    }

    /**
     * Update an existing participation entry.
     */
    public function update(int $id, array $data, ?int $actorUserId = null): array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'سجل المشاركة غير موجود.',
            ];
        }

        $companyId = (int)$existing['company_id'];
        $seasonYear = !empty($data['season_year']) ? (int)$data['season_year'] : (int)$existing['season_year'];
        if ($seasonYear < 1950 || $seasonYear > 2100) {
            return [
                'success' => false,
                'message' => 'سنة موسم الحج غير صالحة.',
            ];
        }

        $campaignId = array_key_exists('campaign_id', $data)
            ? (!empty($data['campaign_id']) ? (int)$data['campaign_id'] : null)
            : ($existing['campaign_id'] !== null ? (int)$existing['campaign_id'] : null);

        $categoryId = array_key_exists('category_id', $data)
            ? (!empty($data['category_id']) ? (int)$data['category_id'] : null)
            : ($existing['category_id'] !== null ? (int)$existing['category_id'] : null);

        if ($campaignId !== null) {
            $campStmt = $this->db->prepare("SELECT company_id FROM campaigns WHERE id = :id LIMIT 1");
            $campStmt->execute([':id' => $campaignId]);
            $campOwner = $campStmt->fetchColumn();
            if (!$campOwner || (int)$campOwner !== $companyId) {
                return [
                    'success' => false,
                    'message' => 'الحملة المرتبطة غير صالحة أو لا تتبع لهذه المنشأة.',
                ];
            }
        }

        if ($categoryId !== null) {
            $catStmt = $this->db->prepare("SELECT id FROM campaign_categories WHERE id = :id LIMIT 1");
            $catStmt->execute([':id' => $categoryId]);
            if (!$catStmt->fetchColumn()) {
                return [
                    'success' => false,
                    'message' => 'تصنيف الحملة المختار غير صالح.',
                ];
            }
        }

        if ($this->hasDuplicate($companyId, $seasonYear, $campaignId, $categoryId, $id)) {
            return [
                'success' => false,
                'message' => 'سجل مشاركة آخر بنفس البيانات مسجل مسبقاً لهذه المنشأة.',
            ];
        }

        $hijriYear = array_key_exists('hijri_year', $data)
            ? (!empty($data['hijri_year']) ? (int)$data['hijri_year'] : ($seasonYear - 579))
            : ($existing['hijri_year'] !== null ? (int)$existing['hijri_year'] : ($seasonYear - 579));

        $packageCount = array_key_exists('package_count', $data)
            ? (is_numeric($data['package_count']) ? (int)$data['package_count'] : null)
            : ($existing['package_count'] !== null ? (int)$existing['package_count'] : null);

        $permitNumber = array_key_exists('permit_number', $data)
            ? (!empty($data['permit_number']) ? trim((string)$data['permit_number']) : null)
            : $existing['permit_number'];

        $descArKey = array_key_exists('description_ar', $data) ? 'description_ar' : (array_key_exists('historical_notes_ar', $data) ? 'historical_notes_ar' : null);
        $descAr = $descArKey !== null
            ? (!empty($data[$descArKey]) ? trim((string)$data[$descArKey]) : null)
            : $existing['description_ar'];

        $descEnKey = array_key_exists('description_en', $data) ? 'description_en' : (array_key_exists('historical_notes_en', $data) ? 'historical_notes_en' : null);
        $descEn = $descEnKey !== null
            ? (!empty($data[$descEnKey]) ? trim((string)$data[$descEnKey]) : null)
            : $existing['description_en'];

        $suppKey = array_key_exists('supporting_reference', $data) ? 'supporting_reference' : (array_key_exists('source_document_reference', $data) ? 'source_document_reference' : null);
        $supportingRef = $suppKey !== null
            ? (!empty($data[$suppKey]) ? mb_substr(trim((string)$data[$suppKey]), 0, 500) : null)
            : $existing['supporting_reference'];

        $verifStatus = array_key_exists('verification_status', $data) && in_array($data['verification_status'], self::ALLOWED_VERIFICATION_STATUSES, true)
            ? (string)$data['verification_status']
            : (string)$existing['verification_status'];

        $reviewStatus = array_key_exists('review_status', $data) && in_array($data['review_status'], self::ALLOWED_REVIEW_STATUSES, true)
            ? (string)$data['review_status']
            : (string)($existing['review_status'] ?? 'draft');

        $sourceRefId = array_key_exists('source_reference_id', $data)
            ? (!empty($data['source_reference_id']) ? (int)$data['source_reference_id'] : null)
            : ($existing['source_reference_id'] !== null ? (int)$existing['source_reference_id'] : null);

        try {
            $stmt = $this->db->prepare("
                UPDATE company_season_participations
                SET season_year = :season,
                    hijri_year = :hijri,
                    campaign_id = :camp_id,
                    category_id = :cat_id,
                    package_count = :pkg_cnt,
                    permit_number = :permit,
                    description_ar = :desc_ar,
                    description_en = :desc_en,
                    verification_status = :verif,
                    review_status = :rev_status,
                    source_reference_id = :src_ref,
                    supporting_reference = :supp_ref,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':season'     => $seasonYear,
                ':hijri'      => $hijriYear,
                ':camp_id'    => $campaignId,
                ':cat_id'     => $categoryId,
                ':pkg_cnt'    => $packageCount,
                ':permit'     => $permitNumber,
                ':desc_ar'    => $descAr,
                ':desc_en'    => $descEn,
                ':verif'      => $verifStatus,
                ':rev_status' => $reviewStatus,
                ':src_ref'    => $sourceRefId,
                ':supp_ref'   => $supportingRef,
                ':id'         => $id,
            ]);

            $this->logAudit($actorUserId, 'participation_updated', $id, [
                'season_year'         => $existing['season_year'],
                'category_id'         => $existing['category_id'],
                'verification_status' => $existing['verification_status'],
                'review_status'       => $existing['review_status'],
            ], [
                'season_year'         => $seasonYear,
                'category_id'         => $categoryId,
                'verification_status' => $verifStatus,
                'review_status'       => $reviewStatus,
            ]);

            return [
                'success' => true,
                'message' => 'تم تحديث سجل المشاركة بنجاح.',
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::update error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث سجل المشاركة.',
            ];
        }
    }

    /**
     * Representative submits a draft or changes_requested participation record for administrative review.
     * Strictly prevents self-verification.
     */
    public function submitForReview(int $id, int $companyId, int $repUserId): array
    {
        $existing = $this->findById($id);
        if (!$existing || (int)$existing['company_id'] !== $companyId) {
            return [
                'success' => false,
                'message' => 'سجل المشاركة غير موجود أو لا تملك صلاحية تقديمه.',
            ];
        }

        $currentReview = (string)($existing['review_status'] ?? 'draft');
        if (($existing['verification_status'] ?? '') === 'verified' || !in_array($currentReview, self::EDITABLE_REVIEW_STATUSES, true)) {
            return [
                'success' => false,
                'message' => 'لا يمكن إرسال هذا السجل للمراجعة في حالته الحالية.',
            ];
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE company_season_participations
                SET review_status = 'submitted',
                    verification_status = 'unverified',
                    submitted_by = :rep_id,
                    submitted_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id AND company_id = :comp_id
            ");
            $stmt->execute([
                ':rep_id'  => $repUserId,
                ':id'      => $id,
                ':comp_id' => $companyId,
            ]);

            $this->logAudit($repUserId, 'participation_submitted', $id, [
                'review_status' => $currentReview,
            ], [
                'review_status'       => 'submitted',
                'verification_status' => 'unverified',
            ]);

            return [
                'success' => true,
                'message' => 'تم إرسال سجل المشاركة للمراجعة الإدارية بنجاح.',
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::submitForReview error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'تعذر إرسال السجل للمراجعة.',
            ];
        }
    }

    /**
     * Admin approves and verifies a participation record.
     */
    public function verify(int $id, int $adminUserId, ?string $feedback = null): array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'سجل المشاركة غير موجود.',
            ];
        }

        $feedbackClean = ($feedback !== null && trim($feedback) !== '') ? trim($feedback) : null;

        try {
            $stmt = $this->db->prepare("
                UPDATE company_season_participations
                SET verification_status = 'verified',
                    review_status = 'approved',
                    admin_feedback = :feedback,
                    reviewed_by = :admin_id,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':feedback' => $feedbackClean,
                ':admin_id' => $adminUserId,
                ':id'       => $id,
            ]);

            $this->logAdminReviewAction($adminUserId, $id, 'approved', $feedbackClean ?? 'تم توثيق سجل المشاركة الموسمية');
            $this->logAudit($adminUserId, 'participation_verified', $id, [
                'verification_status' => $existing['verification_status'],
                'review_status'       => $existing['review_status'],
            ], [
                'verification_status' => 'verified',
                'review_status'       => 'approved',
                'reviewed_by'         => $adminUserId,
            ]);

            return [
                'success' => true,
                'message' => 'تم توثيق واعتماد سجل المشاركة الموسمية بنجاح.',
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::verify error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء توثيق سجل المشاركة.',
            ];
        }
    }

    /**
     * Admin requests modifications on a participation submission with visible feedback.
     */
    public function requestChanges(int $id, int $adminUserId, string $feedback): array
    {
        $feedback = trim($feedback);
        if ($feedback === '') {
            return [
                'success' => false,
                'message' => 'يرجى إدخال ملاحظات التعديل المطلوبة.',
            ];
        }

        $existing = $this->findById($id);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'سجل المشاركة غير موجود.',
            ];
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE company_season_participations
                SET verification_status = 'unverified',
                    review_status = 'changes_requested',
                    admin_feedback = :feedback,
                    reviewed_by = :admin_id,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':feedback' => $feedback,
                ':admin_id' => $adminUserId,
                ':id'       => $id,
            ]);

            $this->logAdminReviewAction($adminUserId, $id, 'changes_requested', $feedback);
            $this->logAudit($adminUserId, 'participation_changes_requested', $id, [
                'verification_status' => $existing['verification_status'],
                'review_status'       => $existing['review_status'],
            ], [
                'verification_status' => 'unverified',
                'review_status'       => 'changes_requested',
                'admin_feedback'      => $feedback,
            ]);

            return [
                'success' => true,
                'message' => 'تم إرسال طلب التعديلات إلى ممثل المنشأة.',
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::requestChanges error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء طلب التعديلات.',
            ];
        }
    }

    /**
     * Admin rejects a participation submission with visible feedback.
     */
    public function reject(int $id, int $adminUserId, string $feedback): array
    {
        $feedback = trim($feedback);
        if ($feedback === '') {
            return [
                'success' => false,
                'message' => 'يرجى توضيح سبب رفض سجل المشاركة.',
            ];
        }

        $existing = $this->findById($id);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'سجل المشاركة غير موجود.',
            ];
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE company_season_participations
                SET verification_status = 'disputed',
                    review_status = 'rejected',
                    admin_feedback = :feedback,
                    reviewed_by = :admin_id,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':feedback' => $feedback,
                ':admin_id' => $adminUserId,
                ':id'       => $id,
            ]);

            $this->logAdminReviewAction($adminUserId, $id, 'rejected', $feedback);
            $this->logAudit($adminUserId, 'participation_rejected', $id, [
                'verification_status' => $existing['verification_status'],
                'review_status'       => $existing['review_status'],
            ], [
                'verification_status' => 'disputed',
                'review_status'       => 'rejected',
                'admin_feedback'      => $feedback,
            ]);

            return [
                'success' => true,
                'message' => 'تم رفض سجل المشاركة الموسمية.',
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::reject error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء رفض سجل المشاركة.',
            ];
        }
    }

    /**
     * Attach a private supporting proof document (PDF/JPG/PNG, max 5MB) to an editable participation record.
     * Stored outside public webroot; never exposed in public API responses.
     */
    public function attachDocument(int $id, int $companyId, int $repUserId, array $file): array
    {
        $existing = $this->findById($id);
        if (!$existing || (int)$existing['company_id'] !== $companyId) {
            return ['success' => false, 'message' => 'سجل المشاركة غير موجود أو غير مصرح بتعديله.'];
        }

        if (($existing['verification_status'] ?? '') === 'verified' ||
            !in_array((string)($existing['review_status'] ?? 'draft'), self::EDITABLE_REVIEW_STATUSES, true)) {
            return ['success' => false, 'message' => 'لا يمكن إرفاق مستند لسجل غير قابل للتعديل حالياً.'];
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'تعذر رفع المستند. يرجى المحاولة مرة أخرى.'];
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $size = (int)($file['size'] ?? 0);

        if ($size <= 0 || $size > self::MAX_DOC_BYTES) {
            return ['success' => false, 'message' => 'حجم المستند يجب ألا يتجاوز 5 ميجابايت.'];
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_DOC_EXTENSIONS, true)) {
            return ['success' => false, 'message' => 'صيغة المستند غير مدعومة (PDF, JPG, PNG فقط).'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName) ?: '';
        if (!in_array($mime, self::ALLOWED_DOC_MIMES, true)) {
            return ['success' => false, 'message' => 'نوع الملف الفعلي غير مطابق للصيغ المسموحة.'];
        }

        $storageRoot = dirname(__DIR__) . '/storage/private_documents/participations/' . $companyId;
        if (!is_dir($storageRoot) && !mkdir($storageRoot, 0750, true) && !is_dir($storageRoot)) {
            return ['success' => false, 'message' => 'تعذر إنشاء مجلد التخزين الآمن للمستند.'];
        }

        $safeFilename = sprintf('csp_%d_%s.%s', $id, bin2hex(random_bytes(8)), $ext);
        $destPath = $storageRoot . '/' . $safeFilename;
        $moved = is_uploaded_file($tmpName) ? move_uploaded_file($tmpName, $destPath) : copy($tmpName, $destPath);
        if (!$moved) {
            return ['success' => false, 'message' => 'تعذر حفظ المستند على الخادم.'];
        }

        $relativePath = 'participations/' . $companyId . '/' . $safeFilename;

        try {
            $stmt = $this->db->prepare("
                UPDATE company_season_participations
                SET document_path = :doc_path,
                    updated_at = NOW()
                WHERE id = :id AND company_id = :comp_id
            ");
            $stmt->execute([
                ':doc_path' => $relativePath,
                ':id'       => $id,
                ':comp_id'  => $companyId,
            ]);

            $this->logAudit($repUserId, 'participation_document_uploaded', $id, null, [
                'document_path' => $relativePath,
                'mime'          => $mime,
            ]);

            return [
                'success'       => true,
                'message'       => 'تم رفع المستند الداعم وحفظه بشكل آمن.',
                'document_path' => $relativePath,
            ];
        } catch (Throwable $e) {
            @unlink($destPath);
            error_log('CompanySeasonParticipationRepository::attachDocument error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء ربط المستند بالسجل.'];
        }
    }

    /**
     * Remove an attached supporting document from an editable participation record
     * belonging to the representative's company.
     */
    public function removeDocument(int $id, int $companyId, int $repUserId): array
    {
        $existing = $this->findById($id);
        if (!$existing || (int)$existing['company_id'] !== $companyId) {
            return ['success' => false, 'code' => 404, 'message' => 'سجل المشاركة غير موجود أو لا ينتمي لمنشأتك.'];
        }

        if (empty($existing['can_edit'])) {
            return ['success' => false, 'code' => 422, 'message' => 'لا يمكن إزالة المستند بعد تقديم السجل للمراجعة أو توثيقه.'];
        }

        if (empty($existing['document_path'])) {
            return ['success' => false, 'code' => 404, 'message' => __('historical.participations_document_not_found')];
        }

        try {
            $oldRelPath = (string)$existing['document_path'];
            $stmt = $this->db->prepare("
                UPDATE company_season_participations
                SET document_path = NULL,
                    updated_at = NOW()
                WHERE id = :id AND company_id = :comp_id
            ");
            $stmt->execute([':id' => $id, ':comp_id' => $companyId]);

            $resolved = $this->resolveSafePhysicalPath($oldRelPath, $companyId);
            if ($resolved !== null && is_file($resolved)) {
                @unlink($resolved);
            }

            $this->logAudit($repUserId, 'participation_document_removed', $id, [
                'had_document' => true,
            ], [
                'had_document' => false,
            ]);

            return [
                'success' => true,
                'code'    => 200,
                'message' => 'تمت إزالة المستند الداعم بنجاح.',
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::removeDocument error: ' . $e->getMessage());
            return ['success' => false, 'code' => 500, 'message' => 'حدث خطأ أثناء إزالة المستند الداعم.'];
        }
    }

    /**
     * Resolve and authorize access to a private historical participation document.
     * Enforces:
     * - Authentication & role authorization (admin OR approved owner representative)
     * - Strict cross-company IDOR prevention
     * - Canonical realpath containment inside backend/storage/private_documents/participations/{companyId}/
     * - Safe MIME verification (PDF, JPEG, PNG only)
     * - Audit logging of document access without exposing filesystem paths
     *
     * @return array<string, mixed>
     */
    public function resolveAuthorizedDocument(int $participationId, ?array $actorUser, bool $logAccess = true): array
    {
        if (!$actorUser || empty($actorUser['id'])) {
            return ['success' => false, 'code' => 401, 'message' => __('errors.unauthorized')];
        }

        $actorId = (int)$actorUser['id'];
        $role = strtolower(trim((string)($actorUser['role_code'] ?? $actorUser['role'] ?? '')));

        $record = $this->findById($participationId);
        if (!$record) {
            return ['success' => false, 'code' => 404, 'message' => __('historical.participations_document_not_found')];
        }

        $recordCompanyId = (int)$record['company_id'];

        if ($role === 'admin') {
            // Authorized administrator
        } elseif ($role === 'campaign_representative') {
            $approvalStatus = (string)($actorUser['approval_status'] ?? '');
            if ($approvalStatus !== 'approved') {
                return ['success' => false, 'code' => 403, 'message' => __('historical.participations_document_forbidden')];
            }
            $ownerStmt = $this->db->prepare("SELECT id FROM companies WHERE id = :cid AND representative_id = :uid LIMIT 1");
            $ownerStmt->execute([':cid' => $recordCompanyId, ':uid' => $actorId]);
            if ($ownerStmt->fetchColumn() === false) {
                return ['success' => false, 'code' => 403, 'message' => __('historical.participations_document_forbidden')];
            }
        } else {
            return ['success' => false, 'code' => 403, 'message' => __('historical.participations_document_forbidden')];
        }

        $storedRelPath = trim((string)($record['document_path'] ?? ''));
        if ($storedRelPath === '') {
            return ['success' => false, 'code' => 404, 'message' => __('historical.participations_document_not_found')];
        }

        $resolvedPath = $this->resolveSafePhysicalPath($storedRelPath, $recordCompanyId);
        if ($resolvedPath === null || !is_file($resolvedPath) || !is_readable($resolvedPath)) {
            return ['success' => false, 'code' => 404, 'message' => __('historical.participations_document_not_found')];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($resolvedPath) ?: '';
        if (!in_array($mime, self::ALLOWED_DOC_MIMES, true)) {
            return ['success' => false, 'code' => 415, 'message' => __('historical.participations_document_invalid_type')];
        }

        $extMap = [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
        ];
        $safeExt = $extMap[$mime] ?? 'bin';
        $seasonYear = (int)($record['season_year'] ?? 0);
        $safeFilename = sprintf('participation_%d_%d.%s', $seasonYear, $participationId, $safeExt);

        if ($logAccess) {
            $this->logAudit($actorId, 'participation_document_accessed', $participationId, null, [
                'company_id' => $recordCompanyId,
                'role'       => $role,
                'mime'       => $mime,
            ]);
        }

        return [
            'success'  => true,
            'code'     => 200,
            'path'     => $resolvedPath,
            'mime'     => $mime,
            'filename' => $safeFilename,
            'size'     => (int)filesize($resolvedPath),
        ];
    }

    /**
     * Strictly resolves a stored relative document_path and guarantees it stays inside:
     * backend/storage/private_documents/participations/{expectedCompanyId}/
     * Returns null on any path traversal attempt or missing file.
     */
    public function resolveSafePhysicalPath(string $storedRelPath, int $expectedCompanyId): ?string
    {
        if ($storedRelPath === '' || str_contains($storedRelPath, "\0") || str_contains($storedRelPath, '..') || str_contains($storedRelPath, '\\')) {
            return null;
        }

        $normalizedRel = ltrim($storedRelPath, '/');
        $expectedPrefix = 'participations/' . $expectedCompanyId . '/';
        if (!str_starts_with($normalizedRel, $expectedPrefix)) {
            return null;
        }

        $privateRoot = dirname(__DIR__) . '/storage/private_documents';
        $allowedDir = realpath($privateRoot . '/participations/' . $expectedCompanyId);
        if ($allowedDir === false || !is_dir($allowedDir)) {
            return null;
        }

        $candidate = realpath($privateRoot . '/' . $normalizedRel);
        if ($candidate === false || !is_file($candidate)) {
            return null;
        }

        $allowedPrefix = rtrim($allowedDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($candidate, $allowedPrefix)) {
            return null;
        }

        return $candidate;
    }

    /**
     * Delete a participation record and clean up any private document.
     */
    public function delete(int $id, ?int $actorUserId = null): array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'سجل المشاركة غير موجود.',
            ];
        }

        try {
            $stmt = $this->db->prepare("DELETE FROM company_season_participations WHERE id = :id");
            $stmt->execute([':id' => $id]);

            if (!empty($existing['document_path'])) {
                $fullPath = dirname(__DIR__) . '/storage/private_documents/' . ltrim((string)$existing['document_path'], '/');
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }

            $this->logAudit($actorUserId, 'participation_deleted', $id, [
                'company_id'          => $existing['company_id'],
                'season_year'         => $existing['season_year'],
                'verification_status' => $existing['verification_status'],
            ], null);

            return [
                'success' => true,
                'message' => 'تم حذف سجل المشاركة الموسمية بنجاح.',
            ];
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::delete error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف سجل المشاركة.',
            ];
        }
    }

    /**
     * Return all distinct documented verified seasons across participations and verified published campaigns.
     *
     * @return array<int, int>
     */
    public function getDistinctSeasons(): array
    {
        try {
            $sql = "
                SELECT DISTINCT season_year FROM (
                    SELECT season_year FROM company_season_participations WHERE verification_status = 'verified'
                    UNION
                    SELECT c.season_year FROM campaigns c
                    WHERE c.visibility_status = 'published'
                      AND EXISTS (
                          SELECT 1 FROM verification_records vr
                          WHERE vr.entity_type IN ('campaign', 'campaigns')
                            AND vr.entity_id = c.id
                            AND vr.status = 'verified'
                            AND vr.is_current = 1
                      )
                ) combined
                ORDER BY season_year DESC
            ";
            return array_map('intval', $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::getDistinctSeasons error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Check whether a participation tuple already exists (NULL-safe across campaign_id and category_id).
     */
    private function hasDuplicate(int $companyId, int $seasonYear, ?int $campaignId, ?int $categoryId, ?int $excludeId): bool
    {
        $sql = "
            SELECT COUNT(*) FROM company_season_participations
            WHERE company_id = :comp_id
              AND season_year = :season
              AND campaign_key = :camp_key
              AND category_key = :cat_key
        ";
        $params = [
            ':comp_id'  => $companyId,
            ':season'   => $seasonYear,
            ':camp_key' => $campaignId ?? 0,
            ':cat_key'  => $categoryId ?? 0,
        ];
        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Normalize output row to expose canonical fields plus backward-compatible keys,
     * while stripping private fields when preparing public DTOs.
     */
    private function normalizeRow(array $row, bool $isPublic): array
    {
        $row['id'] = (int)$row['id'];
        $row['company_id'] = (int)$row['company_id'];
        $row['season_year'] = (int)$row['season_year'];
        $row['hijri_year'] = $row['hijri_year'] !== null ? (int)$row['hijri_year'] : ($row['season_year'] - 579);
        $row['campaign_id'] = $row['campaign_id'] !== null ? (int)$row['campaign_id'] : null;
        $row['category_id'] = $row['category_id'] !== null ? (int)$row['category_id'] : null;
        $row['package_count'] = $row['package_count'] !== null ? (int)$row['package_count'] : null;

        // Provide canonical description_ar/en + legacy historical_notes_ar/en aliases for existing templates/clients
        $row['historical_notes_ar'] = $row['description_ar'] ?? null;
        $row['historical_notes_en'] = $row['description_en'] ?? null;

        $reviewStatus = (string)($row['review_status'] ?? 'draft');
        $verifStatus = (string)($row['verification_status'] ?? 'unverified');
        $row['can_edit'] = ($verifStatus !== 'verified') && in_array($reviewStatus, self::EDITABLE_REVIEW_STATUSES, true);
        $row['can_submit'] = $row['can_edit'];
        $row['can_delete'] = ($verifStatus !== 'verified') && in_array($reviewStatus, ['draft', 'changes_requested', 'rejected'], true);
        $row['has_document'] = !empty($row['document_path']);

        if ($isPublic) {
            unset(
                $row['document_path'],
                $row['admin_feedback'],
                $row['submitted_by'],
                $row['submitted_by_name'],
                $row['reviewed_by'],
                $row['reviewed_by_name'],
                $row['submitted_at'],
                $row['review_status'],
                $row['can_edit'],
                $row['can_submit'],
                $row['can_delete'],
                $row['has_document'],
                $row['campaign_key'],
                $row['category_key']
            );
        } else {
            unset($row['campaign_key'], $row['category_key']);
        }

        return $row;
    }

    private function logAdminReviewAction(int $adminUserId, int $entityId, string $action, ?string $notes = null): void
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'company_season_participations', :entity_id, :action, :notes, NOW()
                )
            ");
            $stmt->execute([
                ':admin_id'  => $adminUserId,
                ':entity_id' => $entityId,
                ':action'    => $action,
                ':notes'     => $notes,
            ]);
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::logAdminReviewAction error: ' . $e->getMessage());
        }
    }

    private function logAudit(?int $actorUserId, string $action, int $entityId, ?array $oldValues, ?array $newValues): void
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                ) VALUES (
                    :actor_id, :action, 'company_season_participations', :entity_id, :old_vals, :new_vals, NOW()
                )
            ");
            $stmt->execute([
                ':actor_id'  => $actorUserId,
                ':action'    => $action,
                ':entity_id' => $entityId,
                ':old_vals'  => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                ':new_vals'  => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (Throwable $e) {
            error_log('CompanySeasonParticipationRepository::logAudit error: ' . $e->getMessage());
        }
    }
}
