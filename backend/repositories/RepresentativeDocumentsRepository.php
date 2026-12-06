<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;
use Throwable;
use finfo;

/**
 * RepresentativeDocumentsRepository
 *
 * Handles data access and operations for campaign submission documents
 * owned by approved Campaign Representatives.
 * Single source of truth shared with Campaign Wizard Step 6.
 */
class RepresentativeDocumentsRepository extends BaseRepository
{
    public const ALLOWED_DOC_TYPES = [
        'hajj_permit_copy'        => ['ar' => 'تصريح الحج السنوي', 'en' => 'Hajj Permit Copy'],
        'commercial_registration' => ['ar' => 'السجل التجاري', 'en' => 'Commercial Registration'],
        'housing_contract'        => ['ar' => 'عقد إسكان المشاعر', 'en' => 'Holy Sites Housing Contract'],
        'transport_contract'      => ['ar' => 'عقد النقل المعتمد', 'en' => 'Transportation Contract'],
        'catering_contract'       => ['ar' => 'عقد الإعاشة والنقابة', 'en' => 'Catering Contract'],
        'other'                   => ['ar' => 'مستند إضافي آخر', 'en' => 'Other Supporting Document'],
    ];

    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public const MAX_FILE_SIZE_BYTES = 5242880; // 5 MB

    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } else {
            parent::__construct();
        }
    }

    /**
     * Get Representative Documents KPI metrics
     * 
     * @param int $repId
     * @return array
     */
    public function getRepresentativeDocumentsKpis(int $repId): array
    {
        // 1. Total representative owned campaigns count
        $campStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT c.id) as total_campaigns
            FROM campaigns c
            JOIN companies comp ON c.company_id = comp.id
            WHERE (
                comp.representative_id = :rep_id_comp
                OR EXISTS (
                    SELECT 1
                    FROM campaign_submissions cs
                    WHERE cs.campaign_id = c.id
                      AND cs.representative_id = :rep_id_cs
                )
            )
        ");
        $campStmt->execute([
            ':rep_id_comp' => $repId,
            ':rep_id_cs'   => $repId,
        ]);
        $totalCampaigns = (int)($campStmt->fetch(PDO::FETCH_ASSOC)['total_campaigns'] ?? 0);

        // 2. Documents aggregate stats
        $docStmt = $this->db->prepare("
            SELECT 
                COUNT(csd.id) as total_docs,
                COUNT(DISTINCT cs.campaign_id) as campaigns_with_docs,
                SUM(CASE WHEN csd.document_type IN ('hajj_permit_copy', 'commercial_registration') THEN 1 ELSE 0 END) as official_permits_count
            FROM campaign_submission_documents csd
            JOIN campaign_submissions cs ON csd.submission_id = cs.id
            JOIN campaigns c ON cs.campaign_id = c.id
            JOIN companies comp ON c.company_id = comp.id
            WHERE (
                comp.representative_id = :rep_id_comp
                OR cs.representative_id = :rep_id_cs
            )
        ");
        $docStmt->execute([
            ':rep_id_comp' => $repId,
            ':rep_id_cs'   => $repId,
        ]);
        $docStats = $docStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalDocs = (int)($docStats['total_docs'] ?? 0);
        $campaignsWithDocs = (int)($docStats['campaigns_with_docs'] ?? 0);
        $officialPermitsCount = (int)($docStats['official_permits_count'] ?? 0);
        $campaignsWithoutDocs = max(0, $totalCampaigns - $campaignsWithDocs);

        return [
            'total_docs'             => $totalDocs,
            'campaigns_with_docs'    => $campaignsWithDocs,
            'campaigns_without_docs' => $campaignsWithoutDocs,
            'official_permits_count' => $officialPermitsCount,
            'total_campaigns'        => $totalCampaigns,
        ];
    }

    /**
     * Get paginated documents owned by the representative
     *
     * @param int $repId
     * @param array $filters (campaign_id, document_type, search)
     * @param int $limit
     * @param int $offset
     * @return array ['items' => array, 'total' => int]
     */
    public function getPaginatedDocuments(int $repId, array $filters = [], int $limit = 10, int $offset = 0): array
    {
        $params = [
            ':rep_id_comp' => $repId,
            ':rep_id_cs'   => $repId,
        ];
        $whereClauses = ["(comp.representative_id = :rep_id_comp OR cs.representative_id = :rep_id_cs)"];

        if (!empty($filters['campaign_id']) && is_numeric($filters['campaign_id'])) {
            $whereClauses[] = "c.id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }

        if (!empty($filters['document_type']) && isset(self::ALLOWED_DOC_TYPES[$filters['document_type']])) {
            $whereClauses[] = "csd.document_type = :doc_type";
            $params[':doc_type'] = $filters['document_type'];
        }

        if (!empty($filters['search'])) {
            $whereClauses[] = "(csd.original_filename LIKE :search OR c.campaign_name_ar LIKE :search OR c.campaign_name_en LIKE :search)";
            $params[':search'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = implode(' AND ', $whereClauses);

        // Count total matching
        $countSql = "
            SELECT COUNT(csd.id)
            FROM campaign_submission_documents csd
            JOIN campaign_submissions cs ON csd.submission_id = cs.id
            JOIN campaigns c ON cs.campaign_id = c.id
            JOIN companies comp ON c.company_id = comp.id
            WHERE {$whereSql}
        ";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Fetch paginated rows with campaign info and submission status
        $dataSql = "
            SELECT 
                csd.id,
                csd.submission_id,
                csd.document_type,
                csd.original_filename,
                csd.stored_path,
                csd.mime_type,
                csd.file_size_bytes,
                csd.checksum_sha256,
                csd.uploaded_at,
                c.id as campaign_id,
                c.campaign_name_ar,
                c.campaign_name_en,
                cs.submission_status,
                cs.current_step,
                CASE WHEN cs.submission_status IN ('draft', 'changes_requested') THEN 1 ELSE 0 END AS is_editable
            FROM campaign_submission_documents csd
            JOIN campaign_submissions cs ON csd.submission_id = cs.id
            JOIN campaigns c ON cs.campaign_id = c.id
            JOIN companies comp ON c.company_id = comp.id
            WHERE {$whereSql}
            ORDER BY csd.uploaded_at DESC, csd.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $dataStmt = $this->db->prepare($dataSql);
        foreach ($params as $k => $v) {
            $dataStmt->bindValue($k, $v);
        }
        $dataStmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $dataStmt->execute();

        return [
            'items' => $dataStmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total
        ];
    }

    /**
     * Get all campaigns owned by representative (for filters and upload forms)
     *
     * @param int $repId
     * @param bool $editableOnly If true, only returns campaigns with an active editable submission
     * @return array
     */
    public function getRepresentativeCampaigns(int $repId, bool $editableOnly = false): array
    {
        $where = [
            '(
                comp.representative_id = :rep_id_comp
                OR EXISTS (
                    SELECT 1
                    FROM campaign_submissions cs
                    WHERE cs.campaign_id = c.id
                      AND cs.representative_id = :rep_id_cs
                )
            )'
        ];

        if ($editableOnly) {
            $where[] = "COALESCE(
                (SELECT cs.submission_status FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1),
                c.visibility_status
            ) IN ('draft', 'changes_requested')";
        }

        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT 
                c.id,
                c.campaign_name_ar,
                c.campaign_name_en,
                c.season_year,
                c.visibility_status,
                (
                    SELECT cs.id 
                    FROM campaign_submissions cs 
                    WHERE cs.campaign_id = c.id 
                    ORDER BY cs.id DESC 
                    LIMIT 1
                ) AS submission_id,
                (
                    SELECT cs.submission_status 
                    FROM campaign_submissions cs 
                    WHERE cs.campaign_id = c.id 
                    ORDER BY cs.id DESC 
                    LIMIT 1
                ) AS submission_status
            FROM campaigns c
            JOIN companies comp ON c.company_id = comp.id
            WHERE {$whereSql}
            ORDER BY c.created_at DESC, c.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':rep_id_comp' => $repId,
            ':rep_id_cs'   => $repId,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get a single document record ensuring ownership by representative
     *
     * @param int $docId
     * @param int $repId
     * @return array|null
     */
    public function getDocumentByIdAndRep(int $docId, int $repId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT 
                csd.id,
                csd.submission_id,
                csd.document_type,
                csd.original_filename,
                csd.stored_path,
                csd.mime_type,
                csd.file_size_bytes,
                csd.checksum_sha256,
                csd.uploaded_at,
                c.id as campaign_id,
                c.campaign_name_ar,
                c.campaign_name_en,
                comp.id as company_id,
                comp.name_ar as company_name_ar,
                comp.name_en as company_name_en,
                cs.submission_status,
                cs.current_step,
                CASE WHEN cs.submission_status IN ('draft', 'changes_requested') THEN 1 ELSE 0 END AS is_editable
            FROM campaign_submission_documents csd
            JOIN campaign_submissions cs ON csd.submission_id = cs.id
            JOIN campaigns c ON cs.campaign_id = c.id
            JOIN companies comp ON c.company_id = comp.id
            WHERE csd.id = :doc_id
              AND (comp.representative_id = :rep_id_comp OR cs.representative_id = :rep_id_cs)
            LIMIT 1
        ");
        $stmt->execute([
            ':doc_id'      => $docId,
            ':rep_id_comp' => $repId,
            ':rep_id_cs'   => $repId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Get the active editable submission for a campaign owned by representative
     *
     * @param int $campaignId
     * @param int $repId
     * @return array|null
     */
    public function getEditableSubmission(int $campaignId, int $repId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT cs.id, cs.campaign_id, cs.submission_status, cs.current_step
            FROM campaign_submissions cs
            JOIN campaigns c ON cs.campaign_id = c.id
            JOIN companies comp ON c.company_id = comp.id
            WHERE c.id = :campaign_id
              AND (comp.representative_id = :rep_id_comp OR cs.representative_id = :rep_id_cs)
              AND cs.submission_status IN ('draft', 'changes_requested')
            ORDER BY cs.id DESC
            LIMIT 1
        ");
        $stmt->execute([
            ':campaign_id' => $campaignId,
            ':rep_id_comp' => $repId,
            ':rep_id_cs'   => $repId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Upload a new document attached to a representative-owned editable submission
     *
     * @param int $campaignId
     * @param int $repId
     * @param string $docType
     * @param array $fileData ($_FILES['document'])
     * @return array ['success' => bool, 'message' => string, 'doc_id' => ?int]
     */
    public function uploadDocument(int $campaignId, int $repId, string $docType, array $fileData): array
    {
        // 1. Verify campaign ownership & get active editable submission
        $submission = $this->getEditableSubmission($campaignId, $repId);
        if (!$submission) {
            return [
                'success' => false,
                'message' => 'لا توجد مسودة تقديم نشطة وقابلة للتعديل لهذه الحملة. لا يمكن رفع مستندات لحملة معتمدة أو قيد المراجعة.'
            ];
        }

        $subId = (int)$submission['id'];

        // 2. Validate document type
        if (!isset(self::ALLOWED_DOC_TYPES[$docType])) {
            return ['success' => false, 'message' => 'نوع المستند المحدد غير صالح أو غير معتمد.'];
        }

        // 3. Validate uploaded file
        $fileValidation = $this->validateUploadedFile($fileData);
        if (!$fileValidation['valid']) {
            return ['success' => false, 'message' => $fileValidation['error']];
        }

        // 4. Save file to canonical directory
        $saveResult = $this->storeUploadedFile($fileData, $subId);
        if (!$saveResult['success']) {
            return ['success' => false, 'message' => $saveResult['error']];
        }

        $storedPath = $saveResult['stored_path'];
        $checksum = $saveResult['checksum'];
        $fileSize = $saveResult['file_size'];
        $mimeType = $saveResult['mime_type'];
        $originalFilename = $fileValidation['clean_name'];

        // 5. Insert into campaign_submission_documents
        $isOuterTx = $this->db->inTransaction();
        try {
            if (!$isOuterTx) {
                $this->db->beginTransaction();
            }

            $insertStmt = $this->db->prepare("
                INSERT INTO campaign_submission_documents 
                    (submission_id, document_type, original_filename, stored_path, mime_type, file_size_bytes, checksum_sha256, uploaded_at)
                VALUES 
                    (:sub_id, :doc_type, :filename, :path, :mime, :size, :checksum, NOW())
            ");
            $insertStmt->execute([
                ':sub_id'   => $subId,
                ':doc_type' => $docType,
                ':filename' => $originalFilename,
                ':path'     => $storedPath,
                ':mime'     => $mimeType,
                ':size'     => $fileSize,
                ':checksum' => $checksum,
            ]);

            $docId = (int)$this->db->lastInsertId();

            // 6. Synchronize Wizard Step 6 progress
            $this->syncWizardStep6($subId);

            if (!$isOuterTx) {
                $this->db->commit();
            }

            return [
                'success' => true,
                'message' => 'تم رفع المستند بنجاح وحفظه في سجل التقديم.',
                'doc_id'  => $docId
            ];
        } catch (Throwable $e) {
            if (!$isOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            // Remove stored file if DB insertion failed
            $this->unlinkStoredFile($storedPath);
            error_log("RepresentativeDocumentsRepository::uploadDocument failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ بيانات المستند في قاعدة البيانات.'];
        }
    }

    /**
     * Replace an existing document file and/or metadata
     *
     * @param int $docId
     * @param int $repId
     * @param string $docType
     * @param array|null $newFileData (Optional $_FILES['document'] if new file provided)
     * @return array ['success' => bool, 'message' => string]
     */
    public function replaceDocument(int $docId, int $repId, string $docType, ?array $newFileData = null): array
    {
        $existingDoc = $this->getDocumentByIdAndRep($docId, $repId);
        if (!$existingDoc) {
            return ['success' => false, 'message' => 'المستند غير موجود أو ليس لديك صلاحية لتعديله.'];
        }

        if (empty($existingDoc['is_editable'])) {
            return [
                'success' => false,
                'message' => 'لا يمكن تعديل هذا المستند نظراً لأن تقديم الحملة المرتبط به غير قابل للتعديل حالياً (' . htmlspecialchars($existingDoc['submission_status']) . ').'
            ];
        }

        if (!isset(self::ALLOWED_DOC_TYPES[$docType])) {
            return ['success' => false, 'message' => 'نوع المستند المحدد غير صالح.'];
        }

        $subId = (int)$existingDoc['submission_id'];
        $oldStoredPath = $existingDoc['stored_path'];

        $updateFile = ($newFileData !== null && isset($newFileData['error']) && $newFileData['error'] !== UPLOAD_ERR_NO_FILE);
        $newStoredPath = null;

        $isOuterTx = $this->db->inTransaction();
        try {
            if (!$isOuterTx) {
                $this->db->beginTransaction();
            }

            if ($updateFile) {
                $fileValidation = $this->validateUploadedFile($newFileData);
                if (!$fileValidation['valid']) {
                    return ['success' => false, 'message' => $fileValidation['error']];
                }

                $saveResult = $this->storeUploadedFile($newFileData, $subId);
                if (!$saveResult['success']) {
                    return ['success' => false, 'message' => $saveResult['error']];
                }

                $newStoredPath = $saveResult['stored_path'];

                $upStmt = $this->db->prepare("
                    UPDATE campaign_submission_documents 
                    SET document_type = :doc_type,
                        original_filename = :filename,
                        stored_path = :stored_path,
                        mime_type = :mime_type,
                        file_size_bytes = :file_size,
                        checksum_sha256 = :checksum,
                        uploaded_at = NOW()
                    WHERE id = :doc_id
                ");
                $upStmt->execute([
                    ':doc_type'    => $docType,
                    ':filename'    => $fileValidation['clean_name'],
                    ':stored_path' => $newStoredPath,
                    ':mime_type'   => $saveResult['mime_type'],
                    ':file_size'   => $saveResult['file_size'],
                    ':checksum'    => $saveResult['checksum'],
                    ':doc_id'      => $docId,
                ]);
            } else {
                $upStmt = $this->db->prepare("
                    UPDATE campaign_submission_documents 
                    SET document_type = :doc_type
                    WHERE id = :doc_id
                ");
                $upStmt->execute([
                    ':doc_type' => $docType,
                    ':doc_id'   => $docId,
                ]);
            }

            // Sync wizard progress
            $this->syncWizardStep6($subId);

            if (!$isOuterTx) {
                $this->db->commit();
            }

            // Unlink old file if new file was saved
            if ($updateFile && $newStoredPath && $oldStoredPath !== $newStoredPath) {
                $this->unlinkStoredFile($oldStoredPath);
            }

            return ['success' => true, 'message' => 'تم تحديث بيانات المستند بنجاح.'];
        } catch (Throwable $e) {
            if (!$isOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($newStoredPath) {
                $this->unlinkStoredFile($newStoredPath);
            }
            error_log("RepresentativeDocumentsRepository::replaceDocument failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء تحديث المستند: ' . $e->getMessage()];
        }
    }

    /**
     * Delete a document ensuring representative ownership and submission editability
     *
     * @param int $docId
     * @param int $repId
     * @return array ['success' => bool, 'message' => string]
     */
    public function deleteDocument(int $docId, int $repId): array
    {
        $existingDoc = $this->getDocumentByIdAndRep($docId, $repId);
        if (!$existingDoc) {
            return ['success' => false, 'message' => 'المستند غير موجود أو لا تملك صلاحية حذفه.'];
        }

        if (empty($existingDoc['is_editable'])) {
            return [
                'success' => false,
                'message' => 'لا يمكن حذف هذا المستند نظراً لأن طلب التقديم قيد المراجعة أو معتمد بالفعل.'
            ];
        }

        $subId = (int)$existingDoc['submission_id'];
        $storedPath = $existingDoc['stored_path'];

        $isOuterTx = $this->db->inTransaction();
        try {
            if (!$isOuterTx) {
                $this->db->beginTransaction();
            }

            $delStmt = $this->db->prepare("DELETE FROM campaign_submission_documents WHERE id = :doc_id");
            $delStmt->execute([':doc_id' => $docId]);

            // Sync wizard progress
            $this->syncWizardStep6($subId);

            if (!$isOuterTx) {
                $this->db->commit();
            }

            // Safely unlink physical file
            $this->unlinkStoredFile($storedPath);

            return ['success' => true, 'message' => 'تم حذف المستند بنجاح وتحديث حالة التقديم.'];
        } catch (Throwable $e) {
            if (!$isOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("RepresentativeDocumentsRepository::deleteDocument failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حذف المستند.'];
        }
    }

    /**
     * Synchronize Campaign Wizard Step 6 completion based on remaining documents
     *
     * @param int $submissionId
     * @return void
     */
    public function syncWizardStep6(int $submissionId): void
    {
        $countStmt = $this->db->prepare("
            SELECT COUNT(*) FROM campaign_submission_documents WHERE submission_id = :sub_id
        ");
        $countStmt->execute([':sub_id' => $submissionId]);
        $count = (int)$countStmt->fetchColumn();

        // Check current step of submission
        $subStmt = $this->db->prepare("SELECT current_step FROM campaign_submissions WHERE id = :sub_id");
        $subStmt->execute([':sub_id' => $submissionId]);
        $currentStep = (int)($subStmt->fetchColumn() ?: 1);

        if ($count > 0) {
            // If current step is less than 6, advance to 6 or keep higher
            $newStep = max($currentStep, 6);
            $upStmt = $this->db->prepare("UPDATE campaign_submissions SET current_step = :step, updated_at = NOW() WHERE id = :sub_id");
            $upStmt->execute([':step' => $newStep, ':sub_id' => $submissionId]);

            // Mark step 6 completed in campaign_submission_steps
            $stepStmt = $this->db->prepare("
                INSERT INTO campaign_submission_steps (
                    submission_id, step_number, step_name, is_completed, step_data, completed_at, created_at, updated_at
                ) VALUES (
                    :sub_id, 6, 'documents', 1, :data, NOW(), NOW(), NOW()
                )
                ON DUPLICATE KEY UPDATE
                    is_completed = 1,
                    step_data = :data_update,
                    completed_at = NOW(),
                    updated_at = NOW()
            ");
            $jsonData = json_encode(['documents_count' => $count], JSON_UNESCAPED_UNICODE);
            $stepStmt->execute([
                ':sub_id'      => $submissionId,
                ':data'        => $jsonData,
                ':data_update' => $jsonData,
            ]);
        } else {
            // No documents left. If step was 6, drop back to 5
            if ($currentStep == 6) {
                $upStmt = $this->db->prepare("UPDATE campaign_submissions SET current_step = 5, updated_at = NOW() WHERE id = :sub_id");
                $upStmt->execute([':sub_id' => $submissionId]);
            }

            // Mark step 6 incomplete
            $stepStmt = $this->db->prepare("
                UPDATE campaign_submission_steps
                SET is_completed = 0, updated_at = NOW()
                WHERE submission_id = :sub_id AND step_number = 6
            ");
            $stepStmt->execute([':sub_id' => $submissionId]);
        }
    }

    /**
     * Validate uploaded $_FILES entry
     */
    private function validateUploadedFile(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['valid' => false, 'error' => 'معاملات رفع الملف غير صالحة.'];
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['valid' => false, 'error' => 'حجم الملف يتجاوز الحد الأقصى المسموح به (5 ميجابايت).'];
            case UPLOAD_ERR_NO_FILE:
                return ['valid' => false, 'error' => 'يرجى اختيار ملف لرفعه.'];
            default:
                return ['valid' => false, 'error' => 'حدث خطأ أثناء نقل الملف المرفوع (رمز: ' . $file['error'] . ').'];
        }

        if ($file['size'] > self::MAX_FILE_SIZE_BYTES) {
            return ['valid' => false, 'error' => 'حجم الملف يتجاوز 5 ميجابايت. الحد الأقصى هو 5 ميجابايت.'];
        }

        $origName = basename($file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return ['valid' => false, 'error' => 'صيغة الملف غير مدعومة. الصيغ المسموحة هي: PDF, JPG, PNG فقط.'];
        }

        // Verify real MIME type using finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file['tmp_name']);
        if (!in_array($realMime, self::ALLOWED_MIME_TYPES, true)) {
            return ['valid' => false, 'error' => 'نوع محتوى الملف غير مسموح به (' . htmlspecialchars($realMime) . ').'];
        }

        // Clean original name (strip dangerous characters)
        $cleanName = preg_replace('/[^\p{L}\p{N}_\-\. ]/u', '', $origName);
        if (empty($cleanName)) {
            $cleanName = 'document.' . $ext;
        }

        return [
            'valid'      => true,
            'clean_name' => $cleanName,
            'ext'        => $ext,
            'mime'       => $realMime,
        ];
    }

    /**
     * Store uploaded file into website/uploads/campaign_documents/
     */
    private function storeUploadedFile(array $file, int $submissionId): array
    {
        $uploadBaseDir = function_exists('web_root_path')
            ? web_root_path('uploads/campaign_documents')
            : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'website' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'campaign_documents');

        if (!is_dir($uploadBaseDir)) {
            if (!mkdir($uploadBaseDir, 0755, true) && !is_dir($uploadBaseDir)) {
                return ['success' => false, 'error' => 'تعذر إنشاء مجلد حفظ المستندات.'];
            }
        }

        $origName = basename($file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $randomName = 'sub_' . $submissionId . '_' . bin2hex(random_bytes(10)) . '.' . $ext;
        $destPath = $uploadBaseDir . DIRECTORY_SEPARATOR . $randomName;

        $moved = false;
        if (is_uploaded_file($file['tmp_name'])) {
            $moved = move_uploaded_file($file['tmp_name'], $destPath);
        } else {
            $moved = copy($file['tmp_name'], $destPath);
        }

        if (!$moved) {
            return ['success' => false, 'error' => 'تعذر حفظ الملف على الخادم.'];
        }

        $checksum = hash_file('sha256', $destPath);
        $fileSize = filesize($destPath);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($destPath);

        // Canonical relative path stored in DB
        $storedRelPath = 'uploads/campaign_documents/' . $randomName;

        return [
            'success'     => true,
            'stored_path' => $storedRelPath,
            'checksum'    => $checksum,
            'file_size'   => $fileSize,
            'mime_type'   => $realMime,
        ];
    }

    /**
     * Safely delete physical file on disk
     */
    private function unlinkStoredFile(string $storedPath): void
    {
        $webRoot = function_exists('web_root_path')
            ? web_root_path()
            : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'website');
        $fullPath = $webRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storedPath);

        if (file_exists($fullPath) && is_file($fullPath)) {
            // Additional safety: verify it is inside uploads/campaign_documents
            $realUploads = realpath($webRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'campaign_documents');
            $realFile = realpath($fullPath);
            if ($realUploads && $realFile && strpos($realFile, $realUploads) === 0) {
                @unlink($realFile);
            }
        }
    }

    /**
     * Resolve absolute file path for a stored_path safely
     */
    public static function resolveSafeAbsolutePath(string $storedPath): ?string
    {
        $webRoot = function_exists('web_root_path')
            ? web_root_path()
            : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'website');
        $uploadDir = realpath($webRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'campaign_documents');
        if (!$uploadDir) {
            return null;
        }

        $candidatePath = $webRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storedPath);
        $realCandidate = realpath($candidatePath);

        if ($realCandidate && strpos($realCandidate, $uploadDir) === 0 && is_file($realCandidate)) {
            return $realCandidate;
        }

        return null;
    }
}
