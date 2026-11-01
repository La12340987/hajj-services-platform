<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: View Document Details
 *
 * Detailed metadata inspection for representative-owned submission documents:
 * - Real document properties (original filename, MIME type, size, SHA-256 checksum)
 * - Associated campaign and submission lifecycle status
 * - Secure download and preview links
 * - Lifecycle-aware actions (replace, delete when editable)
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeDocumentsRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$docId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($docId <= 0) {
    header('Location: ' . base_url('website/representative/documents/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();
$activeRepPage = 'documents';
$siteTitle = $isRtl ? 'تفاصيل المستند | بوابة ممثل الحملة' : 'Document Details | Representative Portal';

$docRepo = new RepresentativeDocumentsRepository();
$document = $docRepo->getDocumentByIdAndRep($docId, $repUserId);

if (!$document) {
    Session::set('doc_flash', [
        'type'       => 'error',
        'message_ar' => 'المستند غير موجود أو ليس لديك صلاحية للاطلاع عليه.',
        'message_en' => 'The document does not exist or you lack permission to view it.',
    ]);
    header('Location: ' . base_url('website/representative/documents/index.php'));
    exit;
}

// Handle Delete POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('doc_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
    } else {
        $delResult = $docRepo->deleteDocument($docId, $repUserId);
        Session::set('doc_flash', [
            'type'       => $delResult['success'] ? 'success' : 'error',
            'message_ar' => $delResult['message'],
            'message_en' => $delResult['message'],
        ]);
        if ($delResult['success']) {
            header('Location: ' . base_url('website/representative/documents/index.php'));
            exit;
        }
    }
}

$docTypeInfo = RepresentativeDocumentsRepository::ALLOWED_DOC_TYPES[$document['document_type']] ?? [
    'ar' => $document['document_type'],
    'en' => $document['document_type']
];

$fileSizeKb = round(((int)$document['file_size_bytes']) / 1024, 1);
$fileSizeMb = round(((int)$document['file_size_bytes']) / (1024 * 1024), 2);
$sizeDisplay = $fileSizeMb >= 1.0 ? "{$fileSizeMb} MB" : "{$fileSizeKb} KB";

$isImage = in_array($document['mime_type'], ['image/jpeg', 'image/png'], true);
$isPdf = $document['mime_type'] === 'application/pdf';

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-main-content">
    <div class="admin-container">

        <!-- Breadcrumbs -->
        <nav class="admin-breadcrumbs" aria-label="breadcrumb">
            <ol>
                <li><a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'لوحة التحكم' : 'Dashboard' ?></a></li>
                <li><a href="<?= base_url('website/representative/documents/index.php') ?>"><?= $isRtl ? 'المستندات' : 'Documents' ?></a></li>
                <li aria-current="page"><?= e($document['original_filename']) ?></li>
            </ol>
        </nav>

        <!-- Page Header -->
        <div class="admin-page-header">
            <div class="header-title-group">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
                    <h1 class="admin-page-title" style="margin-bottom: 0;">
                        <?= e($document['original_filename']) ?>
                    </h1>
                    <span class="badge badge-primary">
                        <?= e($isRtl ? $docTypeInfo['ar'] : $docTypeInfo['en']) ?>
                    </span>
                </div>
                <p class="admin-page-subtitle">
                    <?= $isRtl ? 'تفاصيل وبيانات التحقق الخاصة بالمستند المرفوع لدعم طلب الحملة.' : 'Verification metadata and properties for the campaign supporting document.' ?>
                </p>
            </div>
            <div class="header-actions" style="display: flex; gap: 10px;">
                <a href="<?= base_url('website/representative/documents/download.php?id=' . (int)$document['id']) ?>" class="btn btn-secondary">
                    <?= icon('download', 'icon-sm') ?>
                    <span><?= $isRtl ? 'تحميل الملف' : 'Download File' ?></span>
                </a>
                <?php if ($isPdf || $isImage): ?>
                    <a href="<?= base_url('website/representative/documents/download.php?id=' . (int)$document['id'] . '&preview=1') ?>" target="_blank" class="btn btn-secondary">
                        <?= icon('external-link', 'icon-sm') ?>
                        <span><?= $isRtl ? 'معاينة في نافذة جديدة' : 'Preview' ?></span>
                    </a>
                <?php endif; ?>
                <?php if (!empty($document['is_editable'])): ?>
                    <a href="<?= base_url('website/representative/documents/upload.php?replace_id=' . (int)$document['id']) ?>" class="btn btn-primary">
                        <?= icon('edit-3', 'icon-sm') ?>
                        <span><?= $isRtl ? 'استبدال / تعديل' : 'Replace / Edit' ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
            
            <!-- Main Details Card -->
            <div class="admin-card">
                <h3 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid var(--color-border, #e2e8f0); display: flex; align-items: center; gap: 8px;">
                    <?= icon('info', 'icon-sm') ?>
                    <span><?= $isRtl ? 'المعلومات الفنية والبيانات الوصفية' : 'Technical & Metadata Information' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                    <div>
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'اسم الملف الأصلي' : 'Original Filename' ?>
                        </span>
                        <strong style="word-break: break-all;"><?= e($document['original_filename']) ?></strong>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'نوع المستند' : 'Document Type' ?>
                        </span>
                        <span><?= e($isRtl ? $docTypeInfo['ar'] : $docTypeInfo['en']) ?></span>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'نوع المحتوى (MIME Type)' : 'Content MIME Type' ?>
                        </span>
                        <code style="background: var(--color-bg-subtle, #f1f5f9); padding: 2px 6px; border-radius: 4px; font-size: 0.85rem;">
                            <?= e($document['mime_type']) ?>
                        </code>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'حجم الملف' : 'File Size' ?>
                        </span>
                        <span><?= e($sizeDisplay) ?> (<?= number_format((int)$document['file_size_bytes']) ?> بايت)</span>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'تاريخ الرفع' : 'Upload Date' ?>
                        </span>
                        <span><?= e($document['uploaded_at']) ?></span>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'خطوة المعالج المرتبطة' : 'Wizard Step' ?>
                        </span>
                        <span class="badge badge-secondary"><?= $isRtl ? 'الخطوة 6: المستندات الداعمة' : 'Step 6: Documents' ?></span>
                    </div>
                </div>

                <!-- Checksum Section -->
                <div style="background: var(--color-bg-subtle, #f8fafc); border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; padding: 16px; margin-bottom: 24px;">
                    <span style="font-size: 0.85rem; font-weight: 600; color: var(--color-text-dark, #1e293b); display: block; margin-bottom: 6px;">
                        <?= icon('shield-check', 'icon-sm') ?>
                        <?= $isRtl ? 'بصمة التحقق الرقمية (SHA-256 Checksum):' : 'Digital Integrity Fingerprint (SHA-256 Checksum):' ?>
                    </span>
                    <code style="word-break: break-all; font-size: 0.85rem; color: var(--color-primary-dark, #065f46); display: block;">
                        <?= e($document['checksum_sha256'] ?: 'غير مسجل') ?>
                    </code>
                    <small style="color: var(--color-text-muted, #64748b); display: block; margin-top: 6px; font-size: 0.775rem;">
                        <?= $isRtl ? 'تضمن هذه البصمة عدم تعديل محتوى الملف منذ لحظة رفعه على المنصة.' : 'Guarantees the file content has not been altered since upload.' ?>
                    </small>
                </div>

                <!-- Inline Image Preview if Image -->
                <?php if ($isImage): ?>
                    <div>
                        <h4 style="font-size: 0.95rem; font-weight: 600; margin-bottom: 12px;"><?= $isRtl ? 'معاينة المستند المصوّر' : 'Image Preview' ?></h4>
                        <div style="text-align: center; background: var(--color-bg-subtle, #f8fafc); border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; padding: 16px;">
                            <img src="<?= base_url('website/representative/documents/download.php?id=' . (int)$document['id'] . '&preview=1') ?>" 
                                 alt="<?= e($document['original_filename']) ?>" 
                                 style="max-width: 100%; max-height: 480px; object-fit: contain; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <!-- Campaign & Submission Context Card -->
            <div>
                <div class="admin-card" style="margin-bottom: 24px;">
                    <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--color-border, #e2e8f0); display: flex; align-items: center; gap: 8px;">
                        <?= icon('briefcase', 'icon-sm') ?>
                        <span><?= $isRtl ? 'حالة التقديم والحملة' : 'Campaign & Submission Status' ?></span>
                    </h3>

                    <div style="margin-bottom: 16px;">
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?>
                        </span>
                        <strong style="font-size: 1rem; color: var(--color-text-dark, #1e293b);">
                            <?= e($isRtl ? $document['campaign_name_ar'] : ($document['campaign_name_en'] ?: $document['campaign_name_ar'])) ?>
                        </strong>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'الشركة المصرحة' : 'Company' ?>
                        </span>
                        <span><?= e($isRtl ? $document['company_name_ar'] : ($document['company_name_en'] ?: $document['company_name_ar'])) ?></span>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <span style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'حالة تقديم الحملة' : 'Submission Status' ?>
                        </span>
                        <?php
                        $subStatus = $document['submission_status'];
                        $statusBadgeClass = 'badge-secondary';
                        $statusLabel = $subStatus;
                        switch ($subStatus) {
                            case 'draft':
                                $statusBadgeClass = 'badge-warning';
                                $statusLabel = $isRtl ? 'مسودة' : 'Draft';
                                break;
                            case 'submitted':
                            case 'under_review':
                                $statusBadgeClass = 'badge-info';
                                $statusLabel = $isRtl ? 'قيد المراجعة' : 'Under Review';
                                break;
                            case 'changes_requested':
                                $statusBadgeClass = 'badge-danger';
                                $statusLabel = $isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
                                break;
                            case 'approved':
                                $statusBadgeClass = 'badge-success';
                                $statusLabel = $isRtl ? 'معتمد' : 'Approved';
                                break;
                        }
                        ?>
                        <span class="badge <?= $statusBadgeClass ?>"><?= e($statusLabel) ?></span>
                    </div>

                    <div style="padding-top: 12px; border-top: 1px solid var(--color-border, #e2e8f0);">
                        <?php if (!empty($document['is_editable'])): ?>
                            <div style="display: flex; align-items: center; gap: 8px; color: var(--color-success, #10b981); font-size: 0.85rem; font-weight: 600;">
                                <?= icon('check', 'icon-sm') ?>
                                <span><?= $isRtl ? 'المستند قابل للتعديل والاستبدال' : 'Document is editable' ?></span>
                            </div>
                        <?php else: ?>
                            <div style="display: flex; align-items: flex-start; gap: 8px; color: var(--color-text-muted, #64748b); font-size: 0.825rem; line-height: 1.4;">
                                <?= icon('lock', 'icon-sm') ?>
                                <span><?= $isRtl ? 'المستند مقفل وغير قابل للتعديل لأن طلب التقديم قيد المراجعة أو معتمد بالفعل.' : 'Document is locked because the submission is approved or under review.' ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Danger Zone / Delete Card -->
                <?php if (!empty($document['is_editable'])): ?>
                    <div class="admin-card" style="border: 1px solid rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.02);">
                        <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--color-danger, #ef4444); margin-bottom: 8px;">
                            <?= icon('trash-2', 'icon-sm') ?>
                            <?= $isRtl ? 'إلغاء المستند وحذفه' : 'Delete Document' ?>
                        </h4>
                        <p style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); margin-bottom: 16px;">
                            <?= $isRtl 
                                ? 'سيتم حذف الملف نهائياً من سجلات التقديم وإعادة تقييم اكتمال الخطوة 6 للحملة.' 
                                : 'The document file will be permanently deleted and Step 6 status will be re-evaluated.' ?>
                        </p>
                        <form action="" method="POST" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا المستند نهائياً؟' : 'Are you sure you want to permanently delete this document?' ?>');">
                            <?= render_csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-outline-danger" style="width: 100%;">
                                <?= icon('trash-2', 'icon-sm') ?>
                                <span><?= $isRtl ? 'حذف المستند نهائياً' : 'Delete Document' ?></span>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

            </div>

        </div>

    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
?>
