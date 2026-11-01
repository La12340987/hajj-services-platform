<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Documents Management
 * 
 * Secure management of representative-owned campaign submission documents:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership enforcement across all queries & mutations (Zero IDOR)
 * - 4 real KPI cards derived dynamically from campaign_submission_documents
 * - Search, Campaign, and Document Type server-side filters
 * - Single source of truth shared with Campaign Wizard Step 6
 * - Lifecycle-aware actions (mutations allowed only on draft / changes_requested submissions)
 * - Visual design, spacing, layout rhythm, and responsive behavior matching Additional Services 1:1
 * - Light/Dark theme and RTL/LTR support matching Representative Portal shell
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeDocumentsRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'documents';
$siteTitle = $isRtl ? 'إدارة المستندات | بوابة ممثل الحملة' : 'Documents Management | Representative Portal';

$docRepo = new RepresentativeDocumentsRepository();

// Handle Delete POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('doc_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
    } else {
        $docId = (int)($_POST['document_id'] ?? 0);
        $delResult = $docRepo->deleteDocument($docId, $repUserId);
        Session::set('doc_flash', [
            'type'       => $delResult['success'] ? 'success' : 'error',
            'message_ar' => $delResult['message'],
            'message_en' => $delResult['message'],
        ]);
    }
    header('Location: ' . base_url('website/representative/documents/index.php'));
    exit;
}

// Flash feedback message
$flash = Session::get('doc_flash');
if ($flash) {
    Session::remove('doc_flash');
}

// 1. Load Representative Campaigns
$allRepCampaigns = $docRepo->getRepresentativeCampaigns($repUserId, false);
$editableCampaigns = $docRepo->getRepresentativeCampaigns($repUserId, true);

$hasCampaigns = !empty($allRepCampaigns);
$canAddDocuments = !empty($editableCampaigns);

// 2. Resolve Filters & Pagination
$search = trim((string)($_GET['search'] ?? ''));
$filterCampId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
$filterDocType = !empty($_GET['document_type']) && isset(RepresentativeDocumentsRepository::ALLOWED_DOC_TYPES[$_GET['document_type']]) 
    ? (string)$_GET['document_type'] 
    : null;

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$filters = [
    'search'        => $search,
    'campaign_id'   => $filterCampId,
    'document_type' => $filterDocType,
];

$hasActiveFilters = ($search !== '' || !empty($filterCampId) || !empty($filterDocType));

// 3. Retrieve Authentic Real Data
$kpis = $docRepo->getRepresentativeDocumentsKpis($repUserId);
$pagination = $docRepo->getPaginatedDocuments($repUserId, $filters, $perPage, $offset);

$documentRecords = $pagination['items'];
$totalRecords = $pagination['total'];
$totalPages = max(1, (int)ceil($totalRecords / $perPage));

// Helper to preserve filters in pagination URLs
function docPaginationUrl(int $pageNum, array $filters): string {
    $params = array_filter($filters, fn($v) => $v !== null && $v !== '');
    $params['page'] = $pageNum;
    return '?' . http_build_query($params);
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Breadcrumb & Compact Page Header (Aligned 1:1 with Additional Services) -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'المستندات' : 'Documents' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('file-text', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة المستندات' : 'Documents Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إرفاق وإدارة الوثائق والتصاريح والعقود المعتمدة لحملاتك المسجلة لمطابقتها مع اشتراطات وزارة الحج.' 
                    : 'Upload and manage official permits, housing/transport contracts, and supporting documents for your campaigns.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <?php if ($canAddDocuments): ?>
                <a href="<?= base_url('website/representative/documents/upload.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('upload-cloud', 'icon-xs') ?>
                    <span><?= $isRtl ? 'رفع مستند جديد' : 'Upload Document' ?></span>
                </a>
            <?php else: ?>
                <button type="button" class="admin-btn admin-btn-primary" disabled style="opacity: 0.6; cursor: not-allowed;" title="<?= $isRtl ? 'لا توجد حملات في حالة مسودة أو مطلوب تعديلها لإضافة مستندات.' : 'No editable campaigns available to add documents.' ?>">
                    <?= icon('upload-cloud', 'icon-xs') ?>
                    <span><?= $isRtl ? 'رفع مستند جديد' : 'Upload Document' ?></span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Helper Notice when representative has campaigns but none are currently editable -->
    <?php if ($hasCampaigns && !$canAddDocuments): ?>
        <div class="wizard-trust-notice" style="margin-bottom: 1.25rem;">
            <div class="wizard-trust-icon">
                <?= icon('info', 'icon-sm') ?>
            </div>
            <p class="wizard-trust-text">
                <strong><?= $isRtl ? 'تنبيه بشأن الصلاحيات:' : 'Lifecycle Notice:' ?></strong>
                <?= $isRtl 
                    ? 'جميع حملاتك حالياً قيد المراجعة أو معتمدة رسمياً. رفع وتعديل المستندات متاح فقط للحملات في حالة (مسودة) أو (مطلوب تعديلات).' 
                    : 'All your campaigns are currently approved or under review. Uploading and modifying documents is restricted to drafts or campaigns with requested changes.' ?>
            </p>
        </div>
    <?php endif; ?>

    <!-- Flash feedback message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.2rem; border-radius: 12px; background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. Four Balanced Real KPI Cards (One Row on Desktop, 2x2 Tablet, Stacked Mobile) -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات المستندات' : 'Documents Metrics' ?>">
        <!-- Card 1: Total Documents -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('file-text', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['total_docs'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي المستندات' : 'Total Documents' ?></span>
            </div>
        </div>

        <!-- Card 2: Campaigns with Documents -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('check', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['campaigns_with_docs'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'حملات بمستندات' : 'Campaigns with Docs' ?></span>
            </div>
        </div>

        <!-- Card 3: Campaigns Awaiting Documents -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-purple">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['campaigns_without_docs'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'حملات بانتظار مستندات' : 'Awaiting Documents' ?></span>
            </div>
        </div>

        <!-- Card 4: Official Permits & Registrations -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('shield-check', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['official_permits_count'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'تصاريح وسجلات رسمية' : 'Permits & Registrations' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Compact Filter Toolbar (Matching Services Pattern 1:1) -->
    <section class="admin-card" style="margin-bottom: 1.5rem; padding: 1.25rem;">
        <form method="GET" action="<?= base_url('website/representative/documents/index.php') ?>" class="admin-filter-toolbar" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
            <!-- Wide Search -->
            <div style="flex: 2; min-width: 240px;">
                <label class="admin-form-label" for="search"><?= $isRtl ? 'البحث' : 'Search' ?></label>
                <div class="input-with-icon" style="position: relative;">
                    <input type="text" name="search" id="search" class="admin-form-input" 
                           placeholder="<?= $isRtl ? 'البحث باسم الملف أو الحملة...' : 'Search by filename or campaign...' ?>" 
                           value="<?= e($search) ?>" 
                           style="width: 100%; height: 48px; border-radius: var(--radius-md); padding-inline-start: 2.75rem;">
                    <div style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 1rem; color: var(--admin-text-muted); pointer-events: none;">
                        <?= icon('search', 'icon-xs') ?>
                    </div>
                </div>
            </div>

            <!-- Campaign Dropdown -->
            <div style="flex: 1.5; min-width: 190px;">
                <label class="admin-form-label" for="campaign_id"><?= $isRtl ? 'الحملة' : 'Campaign' ?></label>
                <select name="campaign_id" id="campaign_id" class="admin-form-select" style="width: 100%; height: 48px; border-radius: var(--radius-md);">
                    <option value=""><?= $isRtl ? 'جميع الحملات' : 'All Campaigns' ?></option>
                    <?php foreach ($allRepCampaigns as $c): ?>
                        <?php 
                            $cName = $isRtl 
                                ? ($c['campaign_name_ar'] ?: $c['campaign_name_en']) 
                                : ($c['campaign_name_en'] ?: $c['campaign_name_ar']);
                        ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $filterCampId === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($cName) ?> (<?= e((string)$c['season_year']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Document Type Dropdown -->
            <div style="flex: 1.5; min-width: 190px;">
                <label class="admin-form-label" for="document_type"><?= $isRtl ? 'نوع المستند' : 'Document Type' ?></label>
                <select name="document_type" id="document_type" class="admin-form-select" style="width: 100%; height: 48px; border-radius: var(--radius-md);">
                    <option value=""><?= $isRtl ? 'جميع أنواع المستندات' : 'All Document Types' ?></option>
                    <?php foreach (RepresentativeDocumentsRepository::ALLOWED_DOC_TYPES as $typeKey => $typeNames): ?>
                        <option value="<?= e($typeKey) ?>" <?= $filterDocType === $typeKey ? 'selected' : '' ?>>
                            <?= e($isRtl ? $typeNames['ar'] : $typeNames['en']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="submit" class="admin-btn admin-btn-primary" style="height: 48px; min-width: 100px;">
                    <?= icon('search', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                </button>

                <?php if ($hasActiveFilters): ?>
                    <a href="<?= base_url('website/representative/documents/index.php') ?>" class="admin-btn admin-btn-outline" style="height: 48px;" title="<?= $isRtl ? 'مسح التصفية' : 'Reset Filters' ?>">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- 4. Primary Card: Document Records (Matching Services Header & Structure 1:1) -->
    <section class="admin-card">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--admin-border-subtle);">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald);">
                    <?= icon('file-text', 'icon-xs') ?>
                </div>
                <div>
                    <h2 class="admin-card-title" style="margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                        <?= $isRtl ? 'سجل الوثائق والمستندات' : 'Document Records' ?>
                    </h2>
                </div>
            </div>
            <div>
                <span class="badge" style="background: var(--admin-bg-alt); color: var(--admin-text-main); font-weight: 700; border: 1px solid var(--admin-border-subtle); padding: 0.35rem 0.75rem; border-radius: 9999px;">
                    <?= number_format($totalRecords) ?> <?= $isRtl ? 'مستند' : 'documents' ?>
                </span>
            </div>
        </div>

        <?php if (!$hasCampaigns): ?>
            <!-- Empty State: Representative owns ZERO campaigns -->
            <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <?= icon('campaigns', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد حملات متاحة لرفع المستندات.' : 'No campaigns available to upload documents.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); max-width: 460px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'أنشئ حملة أولاً ثم أرفق المستندات الداعمة لها.' 
                        : 'Create a campaign first, then attach supporting documents to it.' ?>
                </p>
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
            </div>

        <?php elseif (empty($documentRecords) && $hasActiveFilters): ?>
            <!-- Empty State: Filter Returned No Match -->
            <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--admin-bg-alt); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                    <?= icon('search', 'icon-md') ?>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد مستندات مطابقة لمعايير البحث.' : 'No documents match the selected search criteria.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); margin: 0 auto 1.25rem; font-size: 0.9rem;">
                    <?= $isRtl ? 'جرّب تعديل كلمات البحث أو اختيار حملة أو نوع مستند مختلف.' : 'Try adjusting search keywords or selecting a different campaign or document type.' ?>
                </p>
                <a href="<?= base_url('website/representative/documents/index.php') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('refresh', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                </a>
            </div>

        <?php elseif (empty($documentRecords)): ?>
            <!-- Empty State: Campaigns exist but zero documents uploaded yet (Truthful & Balanced Proportions) -->
            <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <?= icon('file-text', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لم يتم رفع أي مستندات حتى الآن.' : 'No documents have been uploaded yet.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); max-width: 480px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'أضف المستندات الداعمة لحملتك قبل إرسالها للمراجعة.' 
                        : 'Add the supporting documents for your campaign before submitting it for review.' ?>
                </p>
                <?php if ($canAddDocuments): ?>
                    <a href="<?= base_url('website/representative/documents/upload.php') ?>" class="admin-btn admin-btn-primary">
                        <?= icon('upload-cloud', 'icon-xs') ?>
                        <span><?= $isRtl ? 'رفع مستند جديد' : 'Upload Document' ?></span>
                    </a>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- Data Table: Documents Records -->
            <div class="admin-table-responsive" style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col" style="min-width: 170px;"><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                            <th scope="col" style="min-width: 220px;"><?= $isRtl ? 'المستند والصيغة' : 'Document & Format' ?></th>
                            <th scope="col" style="min-width: 160px;"><?= $isRtl ? 'نوع المستند' : 'Document Type' ?></th>
                            <th scope="col" style="min-width: 100px;"><?= $isRtl ? 'الحجم' : 'Size' ?></th>
                            <th scope="col" style="min-width: 130px;"><?= $isRtl ? 'تاريخ الرفع' : 'Uploaded At' ?></th>
                            <th scope="col" style="min-width: 140px; text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documentRecords as $doc): ?>
                            <?php
                            $campName = $isRtl 
                                ? ($doc['campaign_name_ar'] ?: $doc['campaign_name_en']) 
                                : ($doc['campaign_name_en'] ?: $doc['campaign_name_ar']);

                            $typeInfo = RepresentativeDocumentsRepository::ALLOWED_DOC_TYPES[$doc['document_type']] ?? [
                                'ar' => $doc['document_type'],
                                'en' => $doc['document_type']
                            ];
                            $sizeKb = round(((int)$doc['file_size_bytes']) / 1024, 1);
                            $sizeMb = round(((int)$doc['file_size_bytes']) / (1024 * 1024), 2);
                            $displaySize = $sizeMb >= 1.0 ? "{$sizeMb} MB" : "{$sizeKb} KB";

                            $ext = strtolower(pathinfo($doc['original_filename'], PATHINFO_EXTENSION));
                            $isImage = in_array($doc['mime_type'], ['image/jpeg', 'image/png'], true);
                            $isPdf = $doc['mime_type'] === 'application/pdf';

                            $subStatus = $doc['submission_status'];
                            $badgeClass = 'status-pending';
                            $statusLabel = $subStatus;
                            if ($subStatus === 'draft') {
                                $badgeClass = 'status-draft';
                                $statusLabel = $isRtl ? 'مسودة' : 'Draft';
                            } elseif ($subStatus === 'approved') {
                                $badgeClass = 'status-approved';
                                $statusLabel = $isRtl ? 'معتمد' : 'Approved';
                            } elseif ($subStatus === 'changes_requested') {
                                $badgeClass = 'status-rejected';
                                $statusLabel = $isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
                            } elseif (in_array($subStatus, ['submitted', 'under_review'], true)) {
                                $badgeClass = 'status-submitted';
                                $statusLabel = $isRtl ? 'قيد المراجعة' : 'Under Review';
                            }
                            ?>
                            <tr>
                                <!-- Campaign -->
                                <td>
                                    <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem;">
                                        <?= e($campName) ?>
                                    </div>
                                    <div style="margin-top: 2px;">
                                        <span class="status-pill <?= $badgeClass ?>" style="font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 9999px;">
                                            <?= e($statusLabel) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Document Name & Format -->
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                                        <div style="display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: var(--radius-sm); background: <?= $isPdf ? 'rgba(239, 68, 68, 0.1); color: #dc2626;' : 'var(--admin-emerald-subtle); color: var(--admin-emerald);' ?> flex-shrink: 0; font-weight: 800; font-size: 0.75rem;">
                                            <?= strtoupper(e($ext ?: 'DOC')) ?>
                                        </div>
                                        <div>
                                            <a href="<?= base_url('website/representative/documents/view.php?id=' . (int)$doc['id']) ?>" 
                                               style="font-weight: 700; color: var(--admin-text-title); font-size: 0.93rem; text-decoration: none;"
                                               title="<?= e($doc['original_filename']) ?>">
                                                <?= e($doc['original_filename']) ?>
                                            </a>
                                        </div>
                                    </div>
                                </td>

                                <!-- Document Type Badge -->
                                <td>
                                    <span class="badge" style="background: var(--admin-bg-alt); color: var(--admin-text-main); font-weight: 600; padding: 0.2rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; border: 1px solid var(--admin-border-subtle); display: inline-block;">
                                        <?= e($isRtl ? $typeInfo['ar'] : $typeInfo['en']) ?>
                                    </span>
                                </td>

                                <!-- Size -->
                                <td>
                                    <span style="font-size: 0.85rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                        <?= e($displaySize) ?>
                                    </span>
                                </td>

                                <!-- Uploaded At -->
                                <td>
                                    <span style="font-size: 0.85rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                        <?= date('Y-m-d H:i', strtotime($doc['uploaded_at'])) ?>
                                    </span>
                                </td>

                                <!-- Actions Toolbar -->
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center;">
                                        
                                        <!-- View Details -->
                                        <a href="<?= base_url('website/representative/documents/view.php?id=' . (int)$doc['id']) ?>" 
                                           class="admin-btn admin-btn-outline" 
                                           style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                           title="<?= $isRtl ? 'عرض تفاصيل المستند' : 'View Document Details' ?>"
                                           aria-label="<?= $isRtl ? 'عرض تفاصيل المستند' : 'View Document Details' ?>">
                                            <?= icon('eye', 'icon-xs') ?>
                                        </a>

                                        <!-- Download File -->
                                        <a href="<?= base_url('website/representative/documents/download.php?id=' . (int)$doc['id']) ?>" 
                                           class="admin-btn admin-btn-outline" 
                                           style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                           title="<?= $isRtl ? 'تحميل الملف' : 'Download File' ?>"
                                           aria-label="<?= $isRtl ? 'تحميل الملف' : 'Download File' ?>">
                                            <?= icon('download', 'icon-xs') ?>
                                        </a>

                                        <!-- Preview in Tab (PDF or Image) -->
                                        <?php if ($isPdf || $isImage): ?>
                                            <a href="<?= base_url('website/representative/documents/download.php?id=' . (int)$doc['id'] . '&preview=1') ?>" 
                                               target="_blank" 
                                               class="admin-btn admin-btn-outline" 
                                               style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                               title="<?= $isRtl ? 'معاينة سريعة' : 'Preview' ?>"
                                               aria-label="<?= $isRtl ? 'معاينة سريعة' : 'Preview' ?>">
                                                <?= icon('external-link', 'icon-xs') ?>
                                            </a>
                                        <?php endif; ?>

                                        <!-- Replace & Delete (Editable Submissions Only) -->
                                        <?php if (!empty($doc['is_editable'])): ?>
                                            <a href="<?= base_url('website/representative/documents/upload.php?replace_id=' . (int)$doc['id']) ?>" 
                                               class="admin-btn admin-btn-outline" 
                                               style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                               title="<?= $isRtl ? 'استبدال / تعديل' : 'Replace / Edit' ?>"
                                               aria-label="<?= $isRtl ? 'استبدال / تعديل' : 'Replace / Edit' ?>">
                                                <?= icon('edit-3', 'icon-xs') ?>
                                            </a>

                                            <form action="" method="POST" style="display: inline;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا المستند؟' : 'Are you sure you want to delete this document?' ?>');">
                                                <?= render_csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="document_id" value="<?= (int)$doc['id'] ?>">
                                                <button type="submit" 
                                                        class="admin-btn admin-btn-outline" 
                                                        style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); color: #dc2626; border-color: rgba(220, 38, 38, 0.25);" 
                                                        title="<?= $isRtl ? 'حذف المستند' : 'Delete Document' ?>"
                                                        aria-label="<?= $isRtl ? 'حذف المستند' : 'Delete Document' ?>">
                                                    <?= icon('trash-2', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="admin-btn admin-btn-outline" 
                                                  style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); opacity: 0.45; cursor: not-allowed;" 
                                                  title="<?= $isRtl ? 'مقفل (طلب التقديم قيد المراجعة أو معتمد)' : 'Locked (Submission under review or approved)' ?>">
                                                <?= icon('lock', 'icon-xs') ?>
                                            </span>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Server-Side Pagination (Aligned 1:1 with Additional Services) -->
            <?php if ($totalPages > 1): ?>
                <div class="admin-pagination-container" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-top: 1px solid var(--admin-border-subtle); flex-wrap: wrap; gap: 1rem;">
                    <div style="font-size: 0.88rem; color: var(--admin-text-muted);">
                        <?= $isRtl 
                            ? "الصفحة {$page} من {$totalPages} (إجمالي {$totalRecords} مستند)" 
                            : "Page {$page} of {$totalPages} (Total {$totalRecords} documents)" ?>
                    </div>

                    <div style="display: flex; gap: 0.35rem; align-items: center;">
                        <!-- Previous Page -->
                        <?php if ($page > 1): ?>
                            <a href="<?= docPaginationUrl($page - 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 36px; padding: 0 0.75rem;">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                                <span><?= $isRtl ? 'السابق' : 'Previous' ?></span>
                            </a>
                        <?php endif; ?>

                        <!-- Page Numbers -->
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                                <a href="<?= docPaginationUrl($p, $filters) ?>" 
                                   class="admin-btn <?= $p === $page ? 'admin-btn-primary' : 'admin-btn-outline' ?>" 
                                   style="width: 36px; height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 0.88rem; <?= $p === $page ? 'font-weight: 700;' : '' ?>">
                                    <?= $p ?>
                                </a>
                            <?php elseif (abs($p - $page) === 3): ?>
                                <span style="padding: 0 0.35rem; color: var(--admin-text-muted);">&hellip;</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <!-- Next Page -->
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= docPaginationUrl($page + 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 36px; padding: 0 0.75rem;">
                                <span><?= $isRtl ? 'التالي' : 'Next' ?></span>
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </section>

</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
?>
