<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: My Campaigns Page
 * Displays representative-owned campaigns, real KPIs, server-side filtering & sorting,
 * lifecycle-aware actions, and truthful empty states inside the approved Representative Portal shell.
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\CampaignSubmissionRepository;
use HajjPlatform\Repositories\RepresentativeDashboardRepository;

// Strictly Protected: Only Approved Campaign Representative
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$subRepo = new CampaignSubmissionRepository();
$repDashboardRepo = new RepresentativeDashboardRepository();

// Handle Representative POST actions (e.g. submit campaign for review)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        Session::set('rep_campaign_flash', [
            'type'    => 'error',
            'message' => $isRtl ? 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح.' : 'Invalid security token or session expired.',
        ]);
        redirect(base_url('website/representative/campaigns/index.php'));
    }

    $action = trim((string)($_POST['action'] ?? ''));
    $submissionId = (int)($_POST['submission_id'] ?? 0);

    // CRITICAL SECURITY INVARIANT:
    // Disallow and reject any attempt by representative to directly set 'published' or bypass admin review
    if (isset($_POST['visibility_status']) || (isset($_POST['status']) && in_array($_POST['status'], ['published', 'approved'], true))) {
        Session::set('rep_campaign_flash', [
            'type'    => 'error',
            'message' => $isRtl ? 'غير مصرح: لا يمكن لممثل الحملة نشر الحملة مباشرة دون موافقة الإدارة.' : 'Unauthorized: Representatives cannot directly publish campaigns.',
        ]);
        redirect(base_url('website/representative/campaigns/index.php'));
    }

    if ($action === 'request_publication') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $result = $subRepo->submitForReview($submissionId, $repUserId, $ip, $ua);

        Session::set('rep_campaign_flash', [
            'type'    => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
        redirect(base_url('website/representative/campaigns/index.php'));
    }

    redirect(base_url('website/representative/campaigns/index.php'));
}

// Retrieve flash feedback
$flash = Session::get('rep_campaign_flash');
Session::remove('rep_campaign_flash');

// Retrieve authentic KPIs and available seasons
$kpis = $repDashboardRepo->getRepresentativeCampaignKpis($repUserId);
$availableSeasons = $repDashboardRepo->getRepresentativeAvailableSeasons($repUserId);

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$seasonFilter = trim((string)($_GET['season'] ?? 'all'));
$statusFilter = trim((string)($_GET['status'] ?? 'all'));
$sort = trim((string)($_GET['sort'] ?? 'updated_desc'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$hasActiveFilters = ($search !== '' || $seasonFilter !== 'all' || $statusFilter !== 'all' || $sort !== 'updated_desc');

$filters = [
    'search' => $search,
    'season' => ($seasonFilter !== 'all' && is_numeric($seasonFilter)) ? (int)$seasonFilter : null,
    'status' => $statusFilter,
];

// Fetch paginated representative-owned campaigns
$paginationData = $repDashboardRepo->paginateRepresentativeCampaigns($repUserId, $filters, $sort, $page, $perPage);
$campaigns = $paginationData['items'];
$totalFiltered = $paginationData['total'];
$totalPages = $paginationData['totalPages'];
$currentPage = $paginationData['page'];

// Status mappings for Submission Status
$submissionStatusMap = [
    'draft'             => ['label_ar' => 'مسودة', 'label_en' => 'Draft', 'class' => 'status-draft'],
    'submitted'         => ['label_ar' => 'تم الإرسال', 'label_en' => 'Submitted', 'class' => 'status-submitted'],
    'under_review'      => ['label_ar' => 'قيد المراجعة', 'label_en' => 'Under Review', 'class' => 'status-review'],
    'changes_requested' => ['label_ar' => 'مطلوب تعديلات', 'label_en' => 'Changes Requested', 'class' => 'status-changes'],
    'approved'          => ['label_ar' => 'تمت الموافقة', 'label_en' => 'Approved', 'class' => 'status-approved'],
    'rejected'          => ['label_ar' => 'مرفوضة', 'label_en' => 'Rejected', 'class' => 'status-rejected'],
];

// Status mappings for Publication Status
$publicationStatusMap = [
    'published'         => ['label_ar' => 'منشورة', 'label_en' => 'Published', 'class' => 'status-published'],
    'draft'             => ['label_ar' => 'غير منشورة', 'label_en' => 'Unpublished', 'class' => 'status-draft'],
    'submitted'         => ['label_ar' => 'بانتظار المراجعة', 'label_en' => 'Awaiting Review', 'class' => 'status-review'],
    'under_review'      => ['label_ar' => 'بانتظار المراجعة', 'label_en' => 'Awaiting Review', 'class' => 'status-review'],
    'changes_requested' => ['label_ar' => 'غير منشورة', 'label_en' => 'Unpublished', 'class' => 'status-changes'],
    'rejected'          => ['label_ar' => 'مرفوضة', 'label_en' => 'Rejected', 'class' => 'status-rejected'],
    'archived'          => ['label_ar' => 'مؤرشفة', 'label_en' => 'Archived', 'class' => 'status-archived'],
];

// Page setup: strictly highlight 'campaigns' in Representative Sidebar
$activeRepPage = 'campaigns';
$siteTitle = $isRtl ? 'حملاتي | بوابة ممثل الحملة' : 'My Campaigns | Campaign Representative Portal';

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Header Bar: Breadcrumb + Page Title + Create Campaign CTA -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'حملاتي' : 'My Campaigns' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('campaigns', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'حملاتي' : 'My Campaigns' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'إدارة حملاتك ومتابعة حالة المراجعة والنشر.' : 'Manage your campaigns and track their review and publication status.' ?>
            </p>
        </div>

        <!-- Primary Action: Create New Campaign -->
        <div class="admin-header-action-block">
            <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
            </a>
        </div>
    </header>

    <!-- Feedback Flash Alert -->
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: 10px; background: <?= $flash['type'] === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= $flash['type'] === 'success' ? 'rgba(16, 185, 129, 0.25)' : 'rgba(220, 38, 38, 0.25)' ?>; color: <?= $flash['type'] === 'success' ? '#065F46' : '#991B1B' ?>;">
            <?= icon($flash['type'] === 'success' ? 'check-circle' : 'alert-triangle', 'icon-sm') ?>
            <span style="font-size: 0.92rem; font-weight: 600;"><?= e($flash['message']) ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. Four Balanced Real KPI Cards (One Row on Desktop) -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات الحملات' : 'Campaign Key Indicators' ?>" style="margin-bottom: 1.25rem;">
        <!-- Card 1: Total Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي الحملات' : 'Total Campaigns' ?></span>
            </div>
        </div>

        <!-- Card 2: Drafts -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(100, 116, 139, 0.1); color: #64748B; border: 1px solid rgba(100, 116, 139, 0.2);">
                <?= icon('file-text', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['drafts'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المسودات' : 'Drafts' ?></span>
            </div>
        </div>

        <!-- Card 3: Under Review -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['under_review'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'قيد المراجعة' : 'Under Review' ?></span>
            </div>
        </div>

        <!-- Card 4: Published -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['published'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المنشورة' : 'Published' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Search & Filter Toolbar: [ Wide Search ] [ Season ] [ Status ] [ Sort ] [ Filter Button ] -->
    <section class="admin-toolbar-card" aria-label="<?= $isRtl ? 'شريط البحث والتصفية' : 'Search and Filters' ?>" style="margin-bottom: 1.25rem;">
        <form method="GET" action="<?= base_url('website/representative/campaigns/index.php') ?>" class="toolbar-form" role="search">
            <div class="toolbar-main-row">
                <!-- 3.1 Wide Search -->
                <div class="toolbar-search-box">
                    <span class="toolbar-search-icon">
                        <?= icon('search', 'icon-sm') ?>
                    </span>
                    <input 
                        type="search" 
                        name="search" 
                        class="toolbar-search-input" 
                        value="<?= e($search) ?>" 
                        placeholder="<?= $isRtl ? 'البحث باسم الحملة...' : 'Search by campaign name...' ?>"
                        aria-label="<?= $isRtl ? 'البحث باسم الحملة' : 'Search by campaign name' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- 3.2 Filter Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Season Filter (Derived strictly from real data) -->
                    <select name="season" class="admin-select" aria-label="<?= $isRtl ? 'الموسم' : 'Season' ?>">
                        <option value="all" <?= $seasonFilter === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'جميع المواسم' : 'All Seasons' ?></option>
                        <?php foreach ($availableSeasons as $yr): ?>
                            <option value="<?= (int)$yr ?>" <?= (string)$seasonFilter === (string)$yr ? 'selected' : '' ?>>
                                <?= $isRtl ? 'موسم ' . (int)$yr . 'م' : 'Season ' . (int)$yr ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Status Filter -->
                    <select name="status" class="admin-select" aria-label="<?= $isRtl ? 'الحالة' : 'Status' ?>">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'جميع الحالات' : 'All Statuses' ?></option>
                        <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>><?= $isRtl ? 'مسودة' : 'Draft' ?></option>
                        <option value="under_review" <?= $statusFilter === 'under_review' ? 'selected' : '' ?>><?= $isRtl ? 'قيد المراجعة' : 'Under Review' ?></option>
                        <option value="changes_requested" <?= $statusFilter === 'changes_requested' ? 'selected' : '' ?>><?= $isRtl ? 'مطلوب تعديلات' : 'Changes Requested' ?></option>
                        <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>><?= $isRtl ? 'تمت الموافقة' : 'Approved' ?></option>
                        <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>><?= $isRtl ? 'منشورة' : 'Published' ?></option>
                        <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>><?= $isRtl ? 'مرفوضة' : 'Rejected' ?></option>
                        <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>><?= $isRtl ? 'مؤرشفة' : 'Archived' ?></option>
                    </select>

                    <!-- Sort Control -->
                    <select name="sort" class="admin-select" aria-label="<?= $isRtl ? 'الترتيب' : 'Sort' ?>">
                        <option value="updated_desc" <?= $sort === 'updated_desc' ? 'selected' : '' ?>><?= $isRtl ? 'الأحدث تحديثًا' : 'Latest Updated' ?></option>
                        <option value="updated_asc" <?= $sort === 'updated_asc' ? 'selected' : '' ?>><?= $isRtl ? 'الأقدم تحديثًا' : 'Oldest Updated' ?></option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>><?= $isRtl ? 'الاسم' : 'Name' ?></option>
                    </select>

                    <!-- Filter Button -->
                    <button type="submit" class="admin-btn admin-btn-primary">
                        <?= icon('filter', 'icon-xs') ?>
                        <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                    </button>

                    <!-- Clear Filters Link -->
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="admin-btn admin-btn-outline" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset filters' ?>">
                            <?= icon('refresh', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إلغاء التصفية' : 'Reset' ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Campaign List Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'قائمة الحملات' : 'Campaign List' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('campaigns', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة الحملات' : 'Campaign List' ?></h2>
            </div>
            <div>
                <span class="status-pill status-submitted">
                    <?= number_format($totalFiltered) ?> <?= $isRtl ? 'حملات' : 'campaigns' ?>
                </span>
            </div>
        </div>

        <?php if (($kpis['total'] ?? 0) === 0): ?>
            <!-- Truthful Empty State 1: Representative owns no campaigns yet -->
            <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div class="empty-state-icon" style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-gold-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                    <?= icon('campaigns', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد حملات حتى الآن.' : 'No campaigns yet.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); font-size: 0.95rem; max-width: 520px; margin: 0 auto 1.5rem; line-height: 1.6;">
                    <?= $isRtl ? 'ابدأ بإنشاء حملتك الأولى وإضافة بياناتها ثم إرسالها للمراجعة.' : 'Start by creating your first campaign, adding its details, and submitting it for review.' ?>
                </p>
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء أول حملة' : 'Create First Campaign' ?></span>
                </a>
            </div>

        <?php elseif ($totalFiltered === 0): ?>
            <!-- Truthful Empty State 2: Active filters returned zero results -->
            <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div class="empty-state-icon" style="width: 64px; height: 64px; border-radius: 50%; background: var(--admin-bg-base); border: 1px solid var(--admin-border-subtle); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                    <?= icon('search', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد حملات مطابقة لمعايير البحث.' : 'No campaigns match your search criteria.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); font-size: 0.9rem; margin: 0 0 1.25rem;">
                    <?= $isRtl ? 'يرجى تجربة تعديل كلمات البحث أو تصفية الحالات والمواسم.' : 'Try adjusting your search terms or clearing the selected filters.' ?>
                </p>
                <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('refresh', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                </a>
            </div>

        <?php else: ?>
            <!-- Campaigns Data Table -->
            <div class="admin-table-container">
                <table class="admin-table" aria-label="<?= $isRtl ? 'جدول حملاتي' : 'My Campaigns Table' ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= $isRtl ? 'اسم الحملة' : 'Campaign Name' ?></th>
                            <th scope="col"><?= $isRtl ? 'الموسم' : 'Season' ?></th>
                            <th scope="col"><?= $isRtl ? 'حالة التقديم' : 'Submission Status' ?></th>
                            <th scope="col"><?= $isRtl ? 'حالة النشر' : 'Publication Status' ?></th>
                            <th scope="col"><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                            <th scope="col" style="text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($campaigns as $camp): ?>
                            <?php
                                $campId = (int)($camp['real_campaign_id'] ?? $camp['campaign_id'] ?? 0);
                                $submissionId = (int)$camp['submission_id'];
                                
                                $campName = $isRtl
                                    ? ($camp['campaign_name_ar'] ?: $camp['campaign_name_en'] ?: ('حملة #' . $submissionId))
                                    : ($camp['campaign_name_en'] ?: $camp['campaign_name_ar'] ?: ('Campaign #' . $submissionId));

                                $compName = $isRtl
                                    ? ($camp['company_name_ar'] ?: $camp['company_name_en'] ?: null)
                                    : ($camp['company_name_en'] ?: $camp['company_name_ar'] ?: null);

                                $subStatus = (string)($camp['submission_status'] ?? 'draft');
                                $subMeta = $submissionStatusMap[$subStatus] ?? ['label_ar' => $subStatus, 'label_en' => $subStatus, 'class' => 'status-draft'];

                                $pubStatus = (string)($camp['campaign_visibility'] ?? 'draft');
                                $pubMeta = $publicationStatusMap[$pubStatus] ?? ['label_ar' => 'غير منشورة', 'label_en' => 'Unpublished', 'class' => 'status-draft'];

                                $timestamp = $camp['submission_updated_at'] ?: $camp['campaign_updated_at'] ?: $camp['submission_created_at'];

                                // Workflow permission checks
                                $canEdit = in_array($subStatus, ['draft', 'changes_requested'], true);
                                $canSubmitReview = in_array($subStatus, ['draft', 'changes_requested'], true);
                            ?>
                            <tr>
                                <!-- Campaign Name & Company -->
                                <td>
                                    <div class="campaign-identity-cell">
                                        <div class="campaign-avatar-box">
                                            <?= icon('kaaba', 'icon-sm') ?>
                                        </div>
                                        <div class="campaign-title-wrap">
                                            <span class="campaign-name-title"><?= e($campName) ?></span>
                                            <span class="campaign-company-subtitle">
                                                <?= $compName ? e($compName) : ($isRtl ? 'غير متوفر' : 'Not available') ?>
                                                <?php if (!empty($camp['permit_number'])): ?>
                                                    &bull; <span dir="ltr">#<?= e($camp['permit_number']) ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Season -->
                                <td>
                                    <?php if (!empty($camp['season_year'])): ?>
                                        <span class="status-pill" style="background: var(--admin-bg-base); border: 1px solid var(--admin-border-subtle); color: var(--admin-text-main); font-weight: 700;">
                                            <?= (int)$camp['season_year'] ?>م
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--admin-text-muted); font-size: 0.85rem;">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Submission Status -->
                                <td>
                                    <span class="status-pill <?= e($subMeta['class']) ?>">
                                        <?= e($isRtl ? $subMeta['label_ar'] : $subMeta['label_en']) ?>
                                    </span>
                                    <?php if (!empty($camp['latest_feedback_notes']) && $subStatus === 'changes_requested'): ?>
                                        <div style="font-size: 0.74rem; color: #D97706; margin-top: 0.25rem; max-width: 200px; line-height: 1.3;" title="<?= e($camp['latest_feedback_notes']) ?>">
                                            <?= icon('alert-triangle', 'icon-xs') ?>
                                            <span><?= e(mb_substr($camp['latest_feedback_notes'], 0, 45, 'UTF-8')) ?>...</span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Publication Status (Never displays approved as published unless visibility is published) -->
                                <td>
                                    <span class="status-pill <?= e($pubMeta['class']) ?>">
                                        <?= e($isRtl ? $pubMeta['label_ar'] : $pubMeta['label_en']) ?>
                                    </span>
                                </td>

                                <!-- Last Updated -->
                                <td>
                                    <span style="font-size: 0.85rem; color: var(--admin-text-muted);" dir="ltr">
                                        <?= $timestamp ? date('Y-m-d H:i', strtotime((string)$timestamp)) : '-' ?>
                                    </span>
                                </td>

                                <!-- State-Aware Actions -->
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;">
                                        <!-- 1. View Campaign (Always available) -->
                                        <?php if ($campId > 0): ?>
                                            <a href="<?= base_url('website/campaigns/details.php?id=' . $campId) ?>" class="admin-icon-btn" title="<?= $isRtl ? 'عرض الحملة' : 'View Campaign' ?>" aria-label="<?= $isRtl ? 'عرض الحملة' : 'View Campaign' ?>" target="_blank" rel="noopener">
                                                <?= icon('eye', 'icon-sm') ?>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= base_url('website/representative/index.php#submission-' . $submissionId) ?>" class="admin-icon-btn" title="<?= $isRtl ? 'عرض تفاصيل الطلب' : 'View Submission Details' ?>" aria-label="<?= $isRtl ? 'عرض تفاصيل الطلب' : 'View Submission Details' ?>">
                                                <?= icon('eye', 'icon-sm') ?>
                                            </a>
                                        <?php endif; ?>

                                        <!-- 2. Edit Campaign (Allowed ONLY when draft or changes_requested) -->
                                        <?php if ($canEdit): ?>
                                            <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . ($campId > 0 ? $campId : $submissionId) . '&step=basic') ?>" class="admin-icon-btn" title="<?= $isRtl ? 'تعديل الحملة' : 'Edit Campaign' ?>" aria-label="<?= $isRtl ? 'تعديل الحملة' : 'Edit Campaign' ?>">
                                                <?= icon('edit', 'icon-sm') ?>
                                            </a>
                                        <?php endif; ?>

                                        <!-- 3. Submit for Review (Allowed ONLY when draft or changes_requested) -->
                                        <?php if ($canSubmitReview): ?>
                                            <form method="POST" action="<?= base_url('website/representative/campaigns/index.php') ?>" style="display: inline;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في إرسال الحملة لإدارة المنصة للمراجعة؟' : 'Are you sure you want to submit this campaign for review?' ?>');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="request_publication">
                                                <input type="hidden" name="submission_id" value="<?= $submissionId ?>">
                                                <button type="submit" class="admin-icon-btn" style="color: var(--admin-emerald); background: var(--admin-gold-subtle);" title="<?= $isRtl ? 'إرسال للمراجعة' : 'Submit for Review' ?>" aria-label="<?= $isRtl ? 'إرسال للمراجعة' : 'Submit for Review' ?>">
                                                    <?= icon('send', 'icon-sm') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- 5. Server-Side Pagination Bar -->
            <?php if ($totalPages > 1): ?>
                <div class="admin-pagination-container">
                    <div class="pagination-counter">
                        <?= $isRtl 
                            ? 'عرض ' . number_format(($currentPage - 1) * $perPage + 1) . ' إلى ' . number_format(min($totalFiltered, $currentPage * $perPage)) . ' من إجمالي ' . number_format($totalFiltered) . ' حملة'
                            : 'Showing ' . number_format(($currentPage - 1) * $perPage + 1) . ' to ' . number_format(min($totalFiltered, $currentPage * $perPage)) . ' of ' . number_format($totalFiltered) . ' campaigns'
                        ?>
                    </div>
                    <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                        <!-- Previous Page -->
                        <?php
                            $prevQuery = http_build_query(array_merge($_GET, ['page' => max(1, $currentPage - 1)]));
                            $nextQuery = http_build_query(array_merge($_GET, ['page' => min($totalPages, $currentPage + 1)]));
                        ?>
                        <a href="?<?= $prevQuery ?>" class="pagination-btn <?= $currentPage <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                            <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                        </a>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === 1 || $p === $totalPages || ($p >= $currentPage - 1 && $p <= $currentPage + 1)): ?>
                                <?php $pageQuery = http_build_query(array_merge($_GET, ['page' => $p])); ?>
                                <a href="?<?= $pageQuery ?>" class="pagination-btn <?= $p === $currentPage ? 'is-active' : '' ?>">
                                    <?= $p ?>
                                </a>
                            <?php elseif ($p === $currentPage - 2 || $p === $currentPage + 2): ?>
                                <span style="color: var(--admin-text-muted); padding: 0 0.25rem;">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <!-- Next Page -->
                        <a href="?<?= $nextQuery ?>" class="pagination-btn <?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                            <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                        </a>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
?>
