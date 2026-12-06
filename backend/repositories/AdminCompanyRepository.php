<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminCompanyRepository extends BaseRepository
{
    /**
     * Retrieve real aggregate counts for companies by approval status.
     * Zero fake counts.
     *
     * @return array{total: int, pending: int, approved: int, rejected: int, changes_requested: int}
     */
    public function getCompanyCounts(): array
    {
        try {
            $sql = "
                SELECT 
                    COUNT(*) AS total,
                    SUM(CASE WHEN approval_status IN ('submitted', 'under_review') THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) AS approved,
                    SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
                    SUM(CASE WHEN approval_status = 'changes_requested' THEN 1 ELSE 0 END) AS changes_requested
                FROM companies
            ";
            $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
            return [
                'total'             => (int)($row['total'] ?? 0),
                'pending'           => (int)($row['pending'] ?? 0),
                'approved'          => (int)($row['approved'] ?? 0),
                'rejected'          => (int)($row['rejected'] ?? 0),
                'changes_requested' => (int)($row['changes_requested'] ?? 0),
            ];
        } catch (Throwable $e) {
            error_log('AdminCompanyRepository::getCompanyCounts error: ' . $e->getMessage());
            return [
                'total'             => 0,
                'pending'           => 0,
                'approved'          => 0,
                'rejected'          => 0,
                'changes_requested' => 0,
            ];
        }
    }

    /**
     * Retrieve paginated list of company requests for Admin.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getPaginatedCompanies(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        // Status filter
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'pending') {
                $where[] = "c.approval_status IN ('submitted', 'under_review')";
            } else {
                $where[] = "c.approval_status = :status";
                $params[':status'] = $filters['status'];
            }
        }

        // Search query
        if (!empty($filters['search'])) {
            $where[] = "(c.name_ar LIKE :search OR c.name_en LIKE :search OR c.commercial_registration_number LIKE :search OR c.license_number LIKE :search OR u.full_name LIKE :search OR u.email LIKE :search)";
            $params[':search'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = implode(' AND ', $where);

        try {
            // Count total
            $countSql = "
                SELECT COUNT(*)
                FROM companies c
                LEFT JOIN users u ON c.representative_id = u.id
                WHERE {$whereSql}
            ";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            // Fetch items
            $sql = "
                SELECT c.*,
                       u.full_name AS representative_name,
                       u.email AS representative_email,
                       u.phone AS representative_phone,
                       reviewer.full_name AS reviewer_name
                FROM companies c
                LEFT JOIN users u ON c.representative_id = u.id
                LEFT JOIN users reviewer ON c.reviewed_by = reviewer.id
                WHERE {$whereSql}
                ORDER BY 
                    CASE 
                        WHEN c.approval_status = 'submitted' THEN 1
                        WHEN c.approval_status = 'under_review' THEN 2
                        WHEN c.approval_status = 'changes_requested' THEN 3
                        ELSE 4
                    END,
                    c.submitted_at DESC, 
                    c.created_at DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return [
                'items'       => $items,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int)ceil($total / $perPage),
            ];
        } catch (Throwable $e) {
            error_log('AdminCompanyRepository::getPaginatedCompanies error: ' . $e->getMessage());
            return [
                'items'       => [],
                'total'       => 0,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => 0,
            ];
        }
    }

    /**
     * Retrieve full company profile and review action history for Admin.
     * Strictly omits passwords, tokens, and hashes.
     *
     * @param int $companyId
     * @return array<string, mixed>|null
     */
    public function getCompanyDetailsForAdmin(int $companyId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*,
                       u.full_name AS representative_name,
                       u.email AS representative_email,
                       u.phone AS representative_phone,
                       u.national_id AS representative_national_id,
                       u.approval_status AS representative_approval_status,
                       reviewer.full_name AS reviewer_name,
                       (SELECT COUNT(*) FROM campaigns WHERE company_id = c.id) AS total_campaigns
                FROM companies c
                LEFT JOIN users u ON c.representative_id = u.id
                LEFT JOIN users reviewer ON c.reviewed_by = reviewer.id
                WHERE c.id = :id
                LIMIT 1
            ");
            $stmt->execute([':id' => $companyId]);
            $company = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$company) {
                return null;
            }

            // Fetch review action history from admin_review_actions
            $revStmt = $this->db->prepare("
                SELECT ara.*, admin_u.full_name AS admin_name
                FROM admin_review_actions ara
                LEFT JOIN users admin_u ON ara.admin_user_id = admin_u.id
                WHERE ara.entity_type = 'companies' AND ara.entity_id = :comp_id
                ORDER BY ara.created_at DESC, ara.id DESC
            ");
            $revStmt->execute([':comp_id' => $companyId]);
            $company['review_history'] = $revStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Fetch historical season participations
            require_once __DIR__ . '/CompanySeasonParticipationRepository.php';
            $cspRepo = new CompanySeasonParticipationRepository();
            $company['participations'] = $cspRepo->getByCompanyId($companyId, false);
            $company['season_participations'] = $company['participations'];
            $seasons = array_unique(array_filter(array_column($company['participations'], 'season_year')));
            $company['documented_seasons_count'] = count($seasons);
            $company['documented_seasons'] = array_values($seasons);

            return $company;
        } catch (Throwable $e) {
            error_log('AdminCompanyRepository::getCompanyDetailsForAdmin error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Transition company from 'submitted' to 'under_review' when an Admin opens the review page.
     *
     * @param int $companyId
     * @param int $adminUserId
     * @return bool
     */
    public function startCompanyReview(int $companyId, int $adminUserId): bool
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE companies
                SET approval_status = 'under_review',
                    updated_at = NOW()
                WHERE id = :id AND approval_status = 'submitted'
            ");
            $stmt->execute([':id' => $companyId]);

            if ($stmt->rowCount() > 0) {
                // Record review action
                $actStmt = $this->db->prepare("
                    INSERT INTO admin_review_actions (
                        admin_user_id, entity_type, entity_id, action, created_at
                    ) VALUES (
                        :admin_id, 'companies', :id, 'opened_for_review', NOW()
                    )
                ");
                $actStmt->execute([':admin_id' => $adminUserId, ':id' => $companyId]);

                // Audit log
                $audit = $this->db->prepare("
                    INSERT INTO audit_logs (
                        actor_user_id, action, entity_type, entity_id, new_values, created_at
                    ) VALUES (
                        :actor_id, 'company_review_started', 'companies', :id, :vals, NOW()
                    )
                ");
                $audit->execute([
                    ':actor_id' => $adminUserId,
                    ':id'       => $companyId,
                    ':vals'     => json_encode(['approval_status' => 'under_review'], JSON_UNESCAPED_UNICODE),
                ]);
            }
            return true;
        } catch (Throwable $e) {
            error_log('AdminCompanyRepository::startCompanyReview error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Approve Company Profile.
     * Transitions: submitted/under_review -> approved.
     *
     * IMPORTANT TRUST RULE:
     * Company approval is WORKFLOW APPROVAL only.
     * It does NOT automatically verify individual fields or license numbers for public trust!
     *
     * @param int $companyId
     * @param int $adminUserId
     * @param string|null $adminNotes
     * @return array{success: bool, message: string}
     */
    public function approveCompany(int $companyId, int $adminUserId, ?string $adminNotes = null): array
    {
        $company = $this->getCompanyDetailsForAdmin($companyId);
        if (!$company) {
            return ['success' => false, 'message' => 'المنشأة غير موجودة.'];
        }

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $stmt = $this->db->prepare("
                UPDATE companies
                SET approval_status = 'approved',
                    reviewed_by = :admin_id,
                    reviewed_at = NOW(),
                    admin_notes = :notes,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':admin_id' => $adminUserId,
                ':notes'    => $adminNotes,
                ':id'       => $companyId,
            ]);

            // Review action record
            $actStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'companies', :id, 'approved', :notes, NOW()
                )
            ");
            $actStmt->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
                ':notes'    => $adminNotes,
            ]);

            // Audit log
            $audit = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                ) VALUES (
                    :admin_id, 'company_approved', 'companies', :id, :old_vals, :new_vals, NOW()
                )
            ");
            $audit->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
                ':old_vals' => json_encode(['approval_status' => $company['approval_status']], JSON_UNESCAPED_UNICODE),
                ':new_vals' => json_encode(['approval_status' => 'approved', 'reviewed_by' => $adminUserId], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return ['success' => true, 'message' => 'تم اعتماد المنشأة بنجاح وأصبح بإمكان ممثلها إنشاء الحملات.'];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('AdminCompanyRepository::approveCompany error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء اعتماد المنشأة: ' . $e->getMessage()];
        }
    }

    /**
     * Request changes on Company Profile.
     * Requires representative-visible feedback notes.
     * Transitions: submitted/under_review -> changes_requested.
     *
     * @param int $companyId
     * @param int $adminUserId
     * @param string $feedbackNotes
     * @param string|null $internalAdminNotes
     * @return array{success: bool, message: string}
     */
    public function requestCompanyChanges(
        int $companyId,
        int $adminUserId,
        string $feedbackNotes,
        ?string $internalAdminNotes = null
    ): array {
        $feedbackNotes = trim($feedbackNotes);
        if ($feedbackNotes === '') {
            return ['success' => false, 'message' => 'ملاحظات التعديلات المطلوبة للممثل إلزامية.'];
        }

        $company = $this->getCompanyDetailsForAdmin($companyId);
        if (!$company) {
            return ['success' => false, 'message' => 'المنشأة غير موجودة.'];
        }

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $stmt = $this->db->prepare("
                UPDATE companies
                SET approval_status = 'changes_requested',
                    rejection_reason = :feedback,
                    admin_notes = :notes,
                    reviewed_by = :admin_id,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':feedback' => $feedbackNotes,
                ':notes'    => $internalAdminNotes,
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
            ]);

            // Review action record
            $actStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'companies', :id, 'changes_requested', :notes, NOW()
                )
            ");
            $actStmt->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
                ':notes'    => $feedbackNotes,
            ]);

            // Audit log
            $audit = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                ) VALUES (
                    :admin_id, 'company_changes_requested', 'companies', :id, :old_vals, :new_vals, NOW()
                )
            ");
            $audit->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
                ':old_vals' => json_encode(['approval_status' => $company['approval_status']], JSON_UNESCAPED_UNICODE),
                ':new_vals' => json_encode(['approval_status' => 'changes_requested', 'feedback' => $feedbackNotes], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return ['success' => true, 'message' => 'تم إرسال طلب التعديلات إلى ممثل الحملة بنجاح.'];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('AdminCompanyRepository::requestCompanyChanges error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء طلب التعديلات: ' . $e->getMessage()];
        }
    }

    /**
     * Reject Company Profile.
     * Requires representative-visible rejection reason.
     * Transitions: submitted/under_review -> rejected.
     *
     * @param int $companyId
     * @param int $adminUserId
     * @param string $rejectionReason
     * @param string|null $internalAdminNotes
     * @return array{success: bool, message: string}
     */
    public function rejectCompany(
        int $companyId,
        int $adminUserId,
        string $rejectionReason,
        ?string $internalAdminNotes = null
    ): array {
        $rejectionReason = trim($rejectionReason);
        if ($rejectionReason === '') {
            return ['success' => false, 'message' => 'سبب رفض اعتماد المنشأة إلزامي.'];
        }

        $company = $this->getCompanyDetailsForAdmin($companyId);
        if (!$company) {
            return ['success' => false, 'message' => 'المنشأة غير موجودة.'];
        }

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $stmt = $this->db->prepare("
                UPDATE companies
                SET approval_status = 'rejected',
                    rejection_reason = :reason,
                    admin_notes = :notes,
                    reviewed_by = :admin_id,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':reason'   => $rejectionReason,
                ':notes'    => $internalAdminNotes,
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
            ]);

            // Review action record
            $actStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'companies', :id, 'rejected', :notes, NOW()
                )
            ");
            $actStmt->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
                ':notes'    => $rejectionReason,
            ]);

            // Audit log
            $audit = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                ) VALUES (
                    :admin_id, 'company_rejected', 'companies', :id, :old_vals, :new_vals, NOW()
                )
            ");
            $audit->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
                ':old_vals' => json_encode(['approval_status' => $company['approval_status']], JSON_UNESCAPED_UNICODE),
                ':new_vals' => json_encode(['approval_status' => 'rejected', 'reason' => $rejectionReason], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return ['success' => true, 'message' => 'تم رفض طلب اعتماد المنشأة.'];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('AdminCompanyRepository::rejectCompany error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء رفض المنشأة: ' . $e->getMessage()];
        }
    }

    /**
     * Update complete company profile details by Administrator.
     *
     * @param int $companyId
     * @param array<string, mixed> $data
     * @param int $adminUserId
     * @return array{success: bool, message: string}
     */
    public function updateCompanyByAdmin(int $companyId, array $data, int $adminUserId): array
    {
        $company = $this->getCompanyDetailsForAdmin($companyId);
        if (!$company) {
            return ['success' => false, 'message' => 'المنشأة غير موجودة.'];
        }

        $nameAr = trim((string)($data['name_ar'] ?? $company['name_ar']));
        $nameEn = trim((string)($data['name_en'] ?? $company['name_en']));
        if ($nameAr === '' || $nameEn === '') {
            return ['success' => false, 'message' => 'اسم المنشأة باللغتين العربية والإنجليزية مطلوب.'];
        }

        $descAr = array_key_exists('description_ar', $data) ? trim((string)$data['description_ar']) : $company['description_ar'];
        $descEn = array_key_exists('description_en', $data) ? trim((string)$data['description_en']) : $company['description_en'];
        $historyAr = array_key_exists('history_ar', $data) ? trim((string)$data['history_ar']) : $company['history_ar'];
        $historyEn = array_key_exists('history_en', $data) ? trim((string)$data['history_en']) : $company['history_en'];
        $crNumber = array_key_exists('commercial_registration_number', $data) ? trim((string)$data['commercial_registration_number']) : $company['commercial_registration_number'];
        $licNumber = array_key_exists('license_number', $data) ? trim((string)$data['license_number']) : $company['license_number'];
        $licAuth = array_key_exists('license_issuing_authority', $data) ? trim((string)$data['license_issuing_authority']) : $company['license_issuing_authority'];
        $licStatus = array_key_exists('license_status', $data) && in_array($data['license_status'], ['unverified', 'verified', 'expired', 'suspended', 'cancelled'], true)
            ? (string)$data['license_status']
            : $company['license_status'];
        $licIssue = array_key_exists('license_issue_date', $data) ? (!empty($data['license_issue_date']) ? (string)$data['license_issue_date'] : null) : $company['license_issue_date'];
        $licExpiry = array_key_exists('license_expiry_date', $data) ? (!empty($data['license_expiry_date']) ? (string)$data['license_expiry_date'] : null) : $company['license_expiry_date'];
        $estYear = array_key_exists('establishment_year', $data) ? (!empty($data['establishment_year']) ? (int)$data['establishment_year'] : null) : $company['establishment_year'];
        $estDate = array_key_exists('establishment_date', $data) ? (!empty($data['establishment_date']) ? (string)$data['establishment_date'] : null) : $company['establishment_date'];
        $web = array_key_exists('official_website_url', $data) ? trim((string)$data['official_website_url']) : $company['official_website_url'];
        $appAndroid = array_key_exists('app_store_android_url', $data) ? trim((string)$data['app_store_android_url']) : $company['app_store_android_url'];
        $appIos = array_key_exists('app_store_ios_url', $data) ? trim((string)$data['app_store_ios_url']) : $company['app_store_ios_url'];
        $email = array_key_exists('official_email', $data) ? trim((string)$data['official_email']) : $company['official_email'];
        $phone = array_key_exists('official_phone', $data) ? trim((string)$data['official_phone']) : $company['official_phone'];
        $secPhone = array_key_exists('secondary_phone', $data) ? trim((string)$data['secondary_phone']) : $company['secondary_phone'];
        $city = array_key_exists('headquarters_city', $data) ? trim((string)$data['headquarters_city']) : $company['headquarters_city'];
        $address = array_key_exists('address', $data) ? trim((string)$data['address']) : $company['address'];

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $sql = "
                UPDATE companies
                SET name_ar = :name_ar,
                    name_en = :name_en,
                    description_ar = :desc_ar,
                    description_en = :desc_en,
                    history_ar = :hist_ar,
                    history_en = :hist_en,
                    commercial_registration_number = :cr,
                    license_number = :lic,
                    license_issuing_authority = :lic_auth,
                    license_status = :lic_status,
                    license_issue_date = :lic_issue,
                    license_expiry_date = :lic_expiry,
                    establishment_year = :est_year,
                    establishment_date = :est_date,
                    official_website_url = :web,
                    app_store_android_url = :app_android,
                    app_store_ios_url = :app_ios,
                    official_email = :email,
                    official_phone = :phone,
                    secondary_phone = :sec_phone,
                    headquarters_city = :city,
                    address = :addr,
                    updated_at = NOW()
                WHERE id = :id
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':name_ar'     => $nameAr,
                ':name_en'     => $nameEn,
                ':desc_ar'     => $descAr ?: null,
                ':desc_en'     => $descEn ?: null,
                ':hist_ar'     => $historyAr ?: null,
                ':hist_en'     => $historyEn ?: null,
                ':cr'          => $crNumber ?: null,
                ':lic'         => $licNumber ?: null,
                ':lic_auth'    => $licAuth ?: null,
                ':lic_status'  => $licStatus,
                ':lic_issue'   => $licIssue ?: null,
                ':lic_expiry'  => $licExpiry ?: null,
                ':est_year'    => $estYear,
                ':est_date'    => $estDate ?: null,
                ':web'         => $web ?: null,
                ':app_android' => $appAndroid ?: null,
                ':app_ios'     => $appIos ?: null,
                ':email'       => $email ?: null,
                ':phone'       => $phone ?: null,
                ':sec_phone'   => $secPhone ?: null,
                ':city'        => $city ?: null,
                ':addr'        => $address ?: null,
                ':id'          => $companyId,
            ]);

            // Review action log (valid `admin_review_actions.action` ENUM value; full action recorded in `audit_logs`)
            $actStmt = $this->db->prepare("
                INSERT INTO admin_review_actions (
                    admin_user_id, entity_type, entity_id, action, notes, created_at
                ) VALUES (
                    :admin_id, 'companies', :id, 'opened_for_review', 'تم تحديث البيانات المؤسسية والتاريخية بواسطة الإدارة', NOW()
                )
            ");
            $actStmt->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
            ]);

            // Audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                ) VALUES (
                    :admin_id, 'company_updated_by_admin', 'companies', :id, :old_vals, :new_vals, NOW()
                )
            ");
            $auditStmt->execute([
                ':admin_id' => $adminUserId,
                ':id'       => $companyId,
                ':old_vals' => json_encode([
                    'name_ar'        => $company['name_ar'],
                    'license_number' => $company['license_number'],
                    'license_status' => $company['license_status'],
                ], JSON_UNESCAPED_UNICODE),
                ':new_vals' => json_encode([
                    'name_ar'                   => $nameAr,
                    'license_number'            => $licNumber ?: null,
                    'license_status'            => $licStatus,
                    'license_issuing_authority' => $licAuth ?: null,
                    'license_issue_date'        => $licIssue ?: null,
                    'license_expiry_date'       => $licExpiry ?: null,
                    'establishment_date'        => $estDate ?: null,
                ], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return ['success' => true, 'message' => 'تم تحديث بيانات المنشأة بنجاح.'];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('AdminCompanyRepository::updateCompanyByAdmin error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ التعديلات: ' . $e->getMessage()];
        }
    }
}
