<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Upload & Replace Document
 *
 * Standalone document upload and replacement interface for representative campaigns.
 * Strictly checks campaign ownership and submission editability (draft / changes_requested).
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeDocumentsRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();
$activeRepPage = 'documents';

$docRepo = new RepresentativeDocumentsRepository();
$editableCampaigns = $docRepo->getRepresentativeCampaigns($repUserId, true);

$replaceId = isset($_GET['replace_id']) ? (int)$_GET['replace_id'] : 0;
$replaceDoc = null;
$isReplaceMode = false;

if ($replaceId > 0) {
    $replaceDoc = $docRepo->getDocumentByIdAndRep($replaceId, $repUserId);
    if (!$replaceDoc) {
        Session::set('doc_flash', [
            'type'       => 'error',
            'message_ar' => 'المستند المراد استبداله غير موجود أو ليس لديك صلاحية للوصول إليه.',
            'message_en' => 'The document to replace does not exist or you lack permission.',
        ]);
        header('Location: ' . base_url('website/representative/documents/index.php'));
        exit;
    }
    if (empty($replaceDoc['is_editable'])) {
        Session::set('doc_flash', [
            'type'       => 'error',
            'message_ar' => 'لا يمكن تعديل أو استبدال هذا المستند نظراً لأن تقديم الحملة ليس في حالة قابلة للتعديل.',
            'message_en' => 'Cannot modify this document because the campaign submission is not editable.',
        ]);
        header('Location: ' . base_url('website/representative/documents/index.php'));
        exit;
    }
    $isReplaceMode = true;
}

$siteTitle = $isReplaceMode 
    ? ($isRtl ? 'استبدال المستند | بوابة ممثل الحملة' : 'Replace Document | Representative Portal')
    : ($isRtl ? 'رفع مستند جديد | بوابة ممثل الحملة' : 'Upload Document | Representative Portal');

$preselectedCampaignId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : 0;
if ($isReplaceMode && $replaceDoc) {
    $preselectedCampaignId = (int)$replaceDoc['campaign_id'];
} elseif (!$preselectedCampaignId && !empty($editableCampaigns)) {
    $preselectedCampaignId = (int)$editableCampaigns[0]['id'];
}

$errors = [];
$selectedDocType = $isReplaceMode && $replaceDoc ? $replaceDoc['document_type'] : 'hajj_permit_copy';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
    } else {
        $selectedDocType = trim((string)($_POST['document_type'] ?? ''));
        $campaignId = $isReplaceMode && $replaceDoc ? (int)$replaceDoc['campaign_id'] : (int)($_POST['campaign_id'] ?? 0);

        if (!isset(RepresentativeDocumentsRepository::ALLOWED_DOC_TYPES[$selectedDocType])) {
            $errors['document_type'] = $isRtl ? 'يرجى اختيار نوع مستند صالح.' : 'Please select a valid document type.';
        }

        if (!$isReplaceMode) {
            $isCampValid = false;
            foreach ($editableCampaigns as $c) {
                if ((int)$c['id'] === $campaignId) {
                    $isCampValid = true;
                    break;
                }
            }
            if (!$isCampValid) {
                $errors['campaign_id'] = $isRtl ? 'يرجى اختيار حملة تملكها وبحالة قابلة للتعديل.' : 'Please select a valid editable campaign.';
            }

            if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] === UPLOAD_ERR_NO_FILE) {
                $errors['document_file'] = $isRtl ? 'يرجى اختيار ملف المستند للرفع.' : 'Please select a document file to upload.';
            }
        }

        if (empty($errors)) {
            if ($isReplaceMode) {
                $fileToUpload = (isset($_FILES['document_file']) && $_FILES['document_file']['error'] !== UPLOAD_ERR_NO_FILE) 
                    ? $_FILES['document_file'] 
                    : null;
                $res = $docRepo->replaceDocument($replaceId, $repUserId, $selectedDocType, $fileToUpload);
            } else {
                $res = $docRepo->uploadDocument($campaignId, $repUserId, $selectedDocType, $_FILES['document_file']);
            }

            if ($res['success']) {
                Session::set('doc_flash', [
                    'type'       => 'success',
                    'message_ar' => $res['message'],
                    'message_en' => $res['message'],
                ]);
                header('Location: ' . base_url('website/representative/documents/index.php'));
                exit;
            } else {
                $errors['general'] = $res['message'];
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-main-content">
    <div class="admin-container">
        
        <!-- Breadcrumbs -->
        <nav class="admin-breadcrumbs" aria-label="breadcrumb">
            <ol>
                <li><a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'لوحة التحكم' : 'Dashboard' ?></a></li>
                <li><a href="<?= base_url('website/representative/documents/index.php') ?>"><?= $isRtl ? 'المستندات' : 'Documents' ?></a></li>
                <li aria-current="page"><?= $isReplaceMode ? ($isRtl ? 'استبدال مستند' : 'Replace Document') : ($isRtl ? 'رفع مستند جديد' : 'Upload Document') ?></li>
            </ol>
        </nav>

        <!-- Page Header -->
        <div class="admin-page-header">
            <div class="header-title-group">
                <h1 class="admin-page-title">
                    <?= $isReplaceMode ? ($isRtl ? 'استبدال المستند' : 'Replace Document') : ($isRtl ? 'رفع مستند جديد للحملة' : 'Upload New Campaign Document') ?>
                </h1>
                <p class="admin-page-subtitle">
                    <?= $isRtl 
                        ? 'إرفاق المستندات الرسمية والتعاقدية المعتمدة لدعم طلب اعتماد الحملة.' 
                        : 'Attach official permits and verified contracts to support campaign approval.' ?>
                </p>
            </div>
            <div class="header-actions">
                <a href="<?= base_url('website/representative/documents/index.php') ?>" class="btn btn-secondary">
                    <?= icon('arrow-' . ($isRtl ? 'right' : 'left'), 'icon-sm') ?>
                    <span><?= $isRtl ? 'العودة للمستندات' : 'Back to Documents' ?></span>
                </a>
            </div>
        </div>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger" style="margin-bottom: 24px;">
                <?= icon('alert-circle', 'icon-sm') ?>
                <span><?= e($errors['general']) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors['csrf'])): ?>
            <div class="alert alert-danger" style="margin-bottom: 24px;">
                <?= icon('alert-circle', 'icon-sm') ?>
                <span><?= e($errors['csrf']) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$isReplaceMode && empty($editableCampaigns)): ?>
            <div class="admin-card" style="text-align: center; padding: 48px 24px;">
                <div style="font-size: 48px; color: var(--color-warning, #f59e0b); margin-bottom: 16px;">
                    <?= icon('alert-triangle', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 8px;">
                    <?= $isRtl ? 'لا توجد حملات قابلة لتعديل المستندات حالياً' : 'No Editable Campaigns Available' ?>
                </h3>
                <p style="color: var(--color-text-muted, #64748b); max-width: 500px; margin: 0 auto 24px;">
                    <?= $isRtl 
                        ? 'لا يمكن رفع مستندات إلا للحملات التي في حالة (مسودة) أو (مطلوب تعديلات). الحملات المعتمدة أو قيد المراجعة مقفلة تماماً للحفاظ على موثوقية التدقيق.'
                        : 'Documents can only be uploaded to campaigns in Draft or Changes Requested status. Locked campaigns cannot be edited.' ?>
                </p>
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="btn btn-primary">
                    <?= icon('plus', 'icon-sm') ?>
                    <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
            </div>
        <?php else: ?>
            <div class="admin-card" style="max-width: 760px; margin: 0 auto;">
                <form action="" method="POST" enctype="multipart/form-data" class="admin-form">
                    <?= render_csrf_field() ?>

                    <!-- Campaign Selection -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="campaign_id" class="form-label" style="display:block; margin-bottom: 8px; font-weight: 600;">
                            <?= $isRtl ? 'الحملة المستهدفة' : 'Target Campaign' ?> <span style="color: var(--color-danger, #ef4444);">*</span>
                        </label>
                        <?php if ($isReplaceMode && $replaceDoc): ?>
                            <input type="text" class="form-control" readonly disabled
                                value="<?= e($isRtl ? $replaceDoc['campaign_name_ar'] : ($replaceDoc['campaign_name_en'] ?: $replaceDoc['campaign_name_ar'])) ?>"
                                style="background-color: var(--color-bg-subtle, #f8fafc); cursor: not-allowed;">
                            <input type="hidden" name="campaign_id" value="<?= (int)$replaceDoc['campaign_id'] ?>">
                            <small class="form-hint" style="color: var(--color-text-muted, #64748b); display: block; margin-top: 4px;">
                                <?= $isRtl ? 'مرتبط بالحملة المحددة مسبقاً لهذا المستند.' : 'Linked to the document’s existing campaign.' ?>
                            </small>
                        <?php else: ?>
                            <select name="campaign_id" id="campaign_id" class="form-select <?= !empty($errors['campaign_id']) ? 'is-invalid' : '' ?>" required>
                                <?php foreach ($editableCampaigns as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $preselectedCampaignId ? 'selected' : '' ?>>
                                        <?= e($isRtl ? $c['campaign_name_ar'] : ($c['campaign_name_en'] ?: $c['campaign_name_ar'])) ?> 
                                        (<?= $c['submission_status'] === 'draft' ? ($isRtl ? 'مسودة' : 'Draft') : ($isRtl ? 'مطلوب تعديلات' : 'Changes Requested') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($errors['campaign_id'])): ?>
                                <div class="invalid-feedback" style="color: var(--color-danger, #ef4444); font-size: 0.875rem; margin-top: 4px;">
                                    <?= e($errors['campaign_id']) ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Document Type -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="document_type" class="form-label" style="display:block; margin-bottom: 8px; font-weight: 600;">
                            <?= $isRtl ? 'نوع المستند' : 'Document Type' ?> <span style="color: var(--color-danger, #ef4444);">*</span>
                        </label>
                        <select name="document_type" id="document_type" class="form-select <?= !empty($errors['document_type']) ? 'is-invalid' : '' ?>" required>
                            <?php foreach (RepresentativeDocumentsRepository::ALLOWED_DOC_TYPES as $typeKey => $typeNames): ?>
                                <option value="<?= e($typeKey) ?>" <?= $selectedDocType === $typeKey ? 'selected' : '' ?>>
                                    <?= e($isRtl ? $typeNames['ar'] : $typeNames['en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['document_type'])): ?>
                            <div class="invalid-feedback" style="color: var(--color-danger, #ef4444); font-size: 0.875rem; margin-top: 4px;">
                                <?= e($errors['document_type']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- File Upload Input -->
                    <div class="form-group" style="margin-bottom: 24px;">
                        <label for="document_file" class="form-label" style="display:block; margin-bottom: 8px; font-weight: 600;">
                            <?= $isReplaceMode ? ($isRtl ? 'الملف البديل (اختياري إذا أردت تغيير التصنيف فقط)' : 'Replacement File (Optional if changing type only)') : ($isRtl ? 'ملف المستند' : 'Document File') ?>
                            <?= !$isReplaceMode ? '<span style="color: var(--color-danger, #ef4444);">*</span>' : '' ?>
                        </label>
                        
                        <?php if ($isReplaceMode && $replaceDoc): ?>
                            <div style="padding: 12px 16px; background: var(--color-bg-subtle, #f8fafc); border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <?= icon('file-text', 'icon-sm') ?>
                                    <div>
                                        <strong style="display: block; font-size: 0.9rem;"><?= e($replaceDoc['original_filename']) ?></strong>
                                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b);">
                                            <?= round(((int)$replaceDoc['file_size_bytes']) / 1024, 1) ?> KB &bull; <?= e($replaceDoc['mime_type']) ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="badge badge-info" style="font-size: 0.75rem;"><?= $isRtl ? 'الملف الحالي' : 'Current File' ?></span>
                            </div>
                        <?php endif; ?>

                        <input type="file" name="document_file" id="document_file" 
                               class="form-control <?= !empty($errors['document_file']) ? 'is-invalid' : '' ?>" 
                               accept=".pdf,.jpg,.jpeg,.png" <?= !$isReplaceMode ? 'required' : '' ?>>
                        
                        <div style="margin-top: 8px; font-size: 0.825rem; color: var(--color-text-muted, #64748b); line-height: 1.5;">
                            <?= $isRtl 
                                ? 'الصيغ المدعومة: PDF، JPG، PNG. الحد الأقصى لحجم الملف: 5 ميجابايت.' 
                                : 'Supported formats: PDF, JPG, PNG. Maximum file size: 5 MB.' ?>
                        </div>

                        <?php if (!empty($errors['document_file'])): ?>
                            <div class="invalid-feedback" style="color: var(--color-danger, #ef4444); font-size: 0.875rem; margin-top: 4px;">
                                <?= e($errors['document_file']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div class="form-actions" style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding-top: 20px; border-top: 1px solid var(--color-border, #e2e8f0);">
                        <a href="<?= base_url('website/representative/documents/index.php') ?>" class="btn btn-secondary">
                            <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <?= icon('upload-cloud', 'icon-sm') ?>
                            <span><?= $isReplaceMode ? ($isRtl ? 'حفظ التعديلات' : 'Update Document') : ($isRtl ? 'رفع المستند' : 'Upload Document') ?></span>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
?>
