<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class CompanyRepository extends BaseRepository
{
    /**
     * Retrieve the company profile owned by the authenticated representative.
     * Guaranteed server-side ownership.
     *
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getCompanyByRepresentativeId(int $repUserId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*, 
                       u.full_name AS representative_name, 
                       u.email AS representative_email, 
                       u.phone AS representative_phone,
                       reviewer.full_name AS reviewer_name
                FROM companies c
                INNER JOIN users u ON c.representative_id = u.id
                LEFT JOIN users reviewer ON c.reviewed_by = reviewer.id
                WHERE c.representative_id = :rep_id
                LIMIT 1
            ");
            $stmt->execute([':rep_id' => $repUserId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('CompanyRepository::getCompanyByRepresentativeId error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new Company in 'draft' lifecycle status for an approved representative.
     * Strictly enforces:
     * - One active company per representative
     * - representative_id derived server-side
     * - approval_status = 'draft' (NEVER approved)
     * - license_status = 'unverified'
     *
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string, company_id?: int}
     */
    public function createDraftCompany(int $repUserId, array $data): array
    {
        // 1. Enforce single company per representative rule
        $existing = $this->getCompanyByRepresentativeId($repUserId);
        if ($existing) {
            return [
                'success' => false,
                'message' => 'لديك منشأة مسجلة مسبقاً. يمكنك تعديل بياناتها مباشرة.',
            ];
        }

        // 2. Normalize and validate required fields
        $nameAr = trim((string)($data['name_ar'] ?? ''));
        $nameEn = trim((string)($data['name_en'] ?? ''));
        if ($nameAr === '' || $nameEn === '') {
            return [
                'success' => false,
                'message' => 'اسم المنشأة باللغتين العربية والإنجليزية مطلوب.',
            ];
        }

        $crNumber = !empty($data['commercial_registration_number']) ? trim((string)$data['commercial_registration_number']) : null;
        $licenseNumber = !empty($data['license_number']) ? trim((string)$data['license_number']) : null;
        $estYear = !empty($data['establishment_year']) ? (int)$data['establishment_year'] : null;
        $website = !empty($data['official_website_url']) ? trim((string)$data['official_website_url']) : null;
        $email = !empty($data['official_email']) ? trim((string)$data['official_email']) : null;
        $phone = !empty($data['official_phone']) ? trim((string)$data['official_phone']) : null;
        $city = !empty($data['headquarters_city']) ? trim((string)$data['headquarters_city']) : null;
        $address = !empty($data['address']) ? trim((string)$data['address']) : null;

        $establishmentDate = !empty($data['establishment_date']) ? trim((string)$data['establishment_date']) : null;
        $descAr = !empty($data['description_ar']) ? trim((string)$data['description_ar']) : null;
        $descEn = !empty($data['description_en']) ? trim((string)$data['description_en']) : null;
        $historyAr = !empty($data['history_ar']) ? trim((string)$data['history_ar']) : null;
        $historyEn = !empty($data['history_en']) ? trim((string)$data['history_en']) : null;
        $licenseAuthority = !empty($data['license_issuing_authority']) ? trim((string)$data['license_issuing_authority']) : null;
        $licenseIssueDate = !empty($data['license_issue_date']) ? trim((string)$data['license_issue_date']) : null;
        $licenseExpiryDate = !empty($data['license_expiry_date']) ? trim((string)$data['license_expiry_date']) : null;
        $secondaryPhone = !empty($data['secondary_phone']) ? trim((string)$data['secondary_phone']) : null;
        $appAndroid = !empty($data['app_store_android_url']) ? trim((string)$data['app_store_android_url']) : null;
        $appIos = !empty($data['app_store_ios_url']) ? trim((string)$data['app_store_ios_url']) : null;

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $sql = "
                INSERT INTO companies (
                    representative_id, name_ar, name_en, description_ar, description_en,
                    history_ar, history_en, commercial_registration_number,
                    license_number, license_issuing_authority, license_status, license_issue_date, license_expiry_date,
                    establishment_year, establishment_date, official_website_url, app_store_android_url, app_store_ios_url,
                    official_email, official_phone, secondary_phone, headquarters_city, address,
                    is_active, approval_status, created_at, updated_at
                ) VALUES (
                    :rep_id, :name_ar, :name_en, :desc_ar, :desc_en,
                    :hist_ar, :hist_en, :cr,
                    :lic, :lic_auth, 'unverified', :lic_issue, :lic_expiry,
                    :est_year, :est_date, :web, :app_android, :app_ios,
                    :email, :phone, :sec_phone, :city, :addr,
                    1, 'draft', NOW(), NOW()
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':rep_id'      => $repUserId,
                ':name_ar'     => $nameAr,
                ':name_en'     => $nameEn,
                ':desc_ar'     => $descAr,
                ':desc_en'     => $descEn,
                ':hist_ar'     => $historyAr,
                ':hist_en'     => $historyEn,
                ':cr'          => $crNumber,
                ':lic'         => $licenseNumber,
                ':lic_auth'    => $licenseAuthority,
                ':lic_issue'   => $licenseIssueDate,
                ':lic_expiry'  => $licenseExpiryDate,
                ':est_year'    => $estYear,
                ':est_date'    => $establishmentDate,
                ':web'         => $website,
                ':app_android' => $appAndroid,
                ':app_ios'     => $appIos,
                ':email'       => $email,
                ':phone'       => $phone,
                ':sec_phone'   => $secondaryPhone,
                ':city'        => $city,
                ':addr'        => $address,
            ]);
            $companyId = (int)$this->db->lastInsertId();

            // Audit log
            $audit = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, new_values, created_at
                ) VALUES (
                    :actor_id, 'company_draft_created', 'companies', :entity_id, :new_values, NOW()
                )
            ");
            $audit->execute([
                ':actor_id'   => $repUserId,
                ':entity_id'  => $companyId,
                ':new_values' => json_encode(['company_id' => $companyId, 'status' => 'draft', 'name_ar' => $nameAr], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return [
                'success'    => true,
                'message'    => 'تم حفظ بيانات المنشأة كمسودة بنجاح.',
                'company_id' => $companyId,
            ];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('CompanyRepository::createDraftCompany error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حفظ بيانات المنشأة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Update existing Company profile owned by representative.
     * Allowed only when in 'draft' or 'changes_requested' status.
     *
     * @param int $companyId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateCompany(int $companyId, int $repUserId, array $data): array
    {
        $company = $this->getCompanyByRepresentativeId($repUserId);
        if (!$company || (int)$company['id'] !== $companyId) {
            return [
                'success' => false,
                'message' => 'المنشأة غير موجودة أو لا تملك صلاحية تعديلها.',
            ];
        }

        $status = $company['approval_status'] ?? 'draft';
        if (!in_array($status, ['draft', 'changes_requested'], true)) {
            return [
                'success' => false,
                'message' => 'لا يمكن تعديل بيانات المنشأة أثناء مراجعتها من قبل الإدارة.',
            ];
        }

        $nameAr = trim((string)($data['name_ar'] ?? ''));
        $nameEn = trim((string)($data['name_en'] ?? ''));
        if ($nameAr === '' || $nameEn === '') {
            return [
                'success' => false,
                'message' => 'اسم المنشأة باللغتين العربية والإنجليزية مطلوب.',
            ];
        }

        $crNumber = !empty($data['commercial_registration_number']) ? trim((string)$data['commercial_registration_number']) : null;
        $licenseNumber = !empty($data['license_number']) ? trim((string)$data['license_number']) : null;
        $estYear = !empty($data['establishment_year']) ? (int)$data['establishment_year'] : null;
        $website = !empty($data['official_website_url']) ? trim((string)$data['official_website_url']) : null;
        $email = !empty($data['official_email']) ? trim((string)$data['official_email']) : null;
        $phone = !empty($data['official_phone']) ? trim((string)$data['official_phone']) : null;
        $city = !empty($data['headquarters_city']) ? trim((string)$data['headquarters_city']) : null;
        $address = !empty($data['address']) ? trim((string)$data['address']) : null;

        $establishmentDate = !empty($data['establishment_date']) ? trim((string)$data['establishment_date']) : null;
        $descAr = !empty($data['description_ar']) ? trim((string)$data['description_ar']) : null;
        $descEn = !empty($data['description_en']) ? trim((string)$data['description_en']) : null;
        $historyAr = !empty($data['history_ar']) ? trim((string)$data['history_ar']) : null;
        $historyEn = !empty($data['history_en']) ? trim((string)$data['history_en']) : null;
        $licenseAuthority = !empty($data['license_issuing_authority']) ? trim((string)$data['license_issuing_authority']) : null;
        $licenseIssueDate = !empty($data['license_issue_date']) ? trim((string)$data['license_issue_date']) : null;
        $licenseExpiryDate = !empty($data['license_expiry_date']) ? trim((string)$data['license_expiry_date']) : null;
        $secondaryPhone = !empty($data['secondary_phone']) ? trim((string)$data['secondary_phone']) : null;
        $appAndroid = !empty($data['app_store_android_url']) ? trim((string)$data['app_store_android_url']) : null;
        $appIos = !empty($data['app_store_ios_url']) ? trim((string)$data['app_store_ios_url']) : null;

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
                WHERE id = :id AND representative_id = :rep_id
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':name_ar'     => $nameAr,
                ':name_en'     => $nameEn,
                ':desc_ar'     => $descAr,
                ':desc_en'     => $descEn,
                ':hist_ar'     => $historyAr,
                ':hist_en'     => $historyEn,
                ':cr'          => $crNumber,
                ':lic'         => $licenseNumber,
                ':lic_auth'    => $licenseAuthority,
                ':lic_issue'   => $licenseIssueDate,
                ':lic_expiry'  => $licenseExpiryDate,
                ':est_year'    => $estYear,
                ':est_date'    => $establishmentDate,
                ':web'         => $website,
                ':app_android' => $appAndroid,
                ':app_ios'     => $appIos,
                ':email'       => $email,
                ':phone'       => $phone,
                ':sec_phone'   => $secondaryPhone,
                ':city'        => $city,
                ':addr'        => $address,
                ':id'          => $companyId,
                ':rep_id'      => $repUserId,
            ]);

            // Audit log
            $audit = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, new_values, created_at
                ) VALUES (
                    :actor_id, 'company_profile_updated', 'companies', :entity_id, :new_values, NOW()
                )
            ");
            $audit->execute([
                ':actor_id'   => $repUserId,
                ':entity_id'  => $companyId,
                ':new_values' => json_encode(['company_id' => $companyId, 'status' => $status], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return [
                'success' => true,
                'message' => 'تم تحديث بيانات المنشأة بنجاح.',
            ];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('CompanyRepository::updateCompany error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث بيانات المنشأة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Submit company profile for Admin review.
     * Transitions: draft -> submitted OR changes_requested -> submitted.
     *
     * @param int $companyId
     * @param int $repUserId
     * @return array{success: bool, message: string}
     */
    public function submitCompanyForReview(int $companyId, int $repUserId): array
    {
        $company = $this->getCompanyByRepresentativeId($repUserId);
        if (!$company || (int)$company['id'] !== $companyId) {
            return [
                'success' => false,
                'message' => 'المنشأة غير موجودة أو لا تملك صلاحية إدارتها.',
            ];
        }

        $currentStatus = $company['approval_status'] ?? 'draft';
        if (!in_array($currentStatus, ['draft', 'changes_requested'], true)) {
            return [
                'success' => false,
                'message' => 'لا يمكن إرسال المنشأة للمراجعة لأنها في حالة: ' . $currentStatus,
            ];
        }

        $nameAr = trim((string)($company['name_ar'] ?? ''));
        if ($nameAr === '') {
            return [
                'success' => false,
                'message' => 'اسم المنشأة باللغة العربية مطلوب قبل الإرسال للمراجعة.',
            ];
        }

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $sql = "
                UPDATE companies
                SET approval_status = 'submitted',
                    submitted_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id AND representative_id = :rep_id
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id'     => $companyId,
                ':rep_id' => $repUserId,
            ]);

            // Audit log
            $audit = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                ) VALUES (
                    :actor_id, 'company_submitted_for_review', 'companies', :entity_id, :old_values, :new_values, NOW()
                )
            ");
            $audit->execute([
                ':actor_id'   => $repUserId,
                ':entity_id'  => $companyId,
                ':old_values' => json_encode(['approval_status' => $currentStatus], JSON_UNESCAPED_UNICODE),
                ':new_values' => json_encode(['approval_status' => 'submitted'], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            // Real Event-Driven Notification for Admins
            try {
                require_once __DIR__ . '/NotificationRepository.php';
                $notifRepo = new NotificationRepository();
                $notifRepo->notifyAdmins(
                    'company_submitted',
                    'طلب اعتماد منشأة جديد: ' . $nameAr,
                    'قام ممثل المنشأة بإرسال بيانات المنشأة (' . $nameAr . ') للاعتماد والمراجعة.',
                    'website/admin/companies/view.php?id=' . $companyId,
                    'companies',
                    $companyId,
                    $repUserId
                );
            } catch (Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }

            return [
                'success' => true,
                'message' => 'تم إرسال بيانات المنشأة إلى إدارة المنصة للمراجعة والاعتماد بنجاح.',
            ];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('CompanyRepository::submitCompanyForReview error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء إرسال المنشأة للمراجعة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Retrieve complete company profile including historical participations.
     *
     * @param int $companyId
     * @param bool $onlyVerified
     * @return array<string, mixed>|null
     */
    public function getCompanyDetailsWithHistory(int $companyId, bool $onlyVerified = false): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*, 
                       u.full_name AS representative_name, 
                       u.email AS representative_email, 
                       u.phone AS representative_phone,
                       reviewer.full_name AS reviewer_name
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

            require_once __DIR__ . '/CompanySeasonParticipationRepository.php';
            $cspRepo = new CompanySeasonParticipationRepository();
            $company['participations'] = $cspRepo->getByCompanyId($companyId, $onlyVerified);

            // Calculate documented participation seasons count
            $seasons = array_unique(array_filter(array_column($company['participations'], 'season_year')));
            $company['documented_seasons_count'] = count($seasons);
            $company['documented_seasons'] = array_values($seasons);

            return $company;
        } catch (Throwable $e) {
            error_log('CompanyRepository::getCompanyDetailsWithHistory error: ' . $e->getMessage());
            return null;
        }
    }
}
