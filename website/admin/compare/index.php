<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Campaign Comparison Readiness Management
 * Approved Visual Identity: No-Hero, 6 Real KPI Cards, Readiness Filters, Matrix Table, Criteria Section, Truthful Empty State
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminComparisonRepository;
use HajjPlatform\Services\AdminComparisonService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'compare';
$siteTitle = $isRtl ? 'إدارة مقارنة الحملات | لوحة تحكم حجك' : 'Campaign Comparison Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$readiness = trim((string)($_GET['readiness'] ?? 'all'));
$visibilityStatus = trim((string)($_GET['status'] ?? 'all'));
$verificationSummary = trim((string)($_GET['verification'] ?? 'all'));
$categoryId = trim((string)($_GET['category'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'               => $search,
    'readiness'            => $readiness,
    'visibility_status'    => $visibilityStatus,
    'verification_summary' => $verificationSummary,
    'category_id'          => $categoryId,
];

// Fetch authentic comparison readiness dataset through dedicated service
$comparisonService = new AdminComparisonService();
$data = $comparisonService->getComparisonManagementData($filters, $page, $perPage);

$counts = $data['counts'] ?? [];
$categories = $data['categories'] ?? [];
$campaigns = $data['campaigns'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 0;

$hasActiveFilters = ($search !== '' || $readiness !== 'all' || $visibilityStatus !== 'all' || $verificationSummary !== 'all' || $categoryId !== 'all');

// Helper to build preserved pagination URLs with active filters
function comparePaginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['readiness']) && $currentFilters['readiness'] !== 'all') $params['readiness'] = $currentFilters['readiness'];
    if (!empty($currentFilters['visibility_status']) && $currentFilters['visibility_status'] !== 'all') $params['status'] = $currentFilters['visibility_status'];
    if (!empty($currentFilters['verification_summary']) && $currentFilters['verification_summary'] !== 'all') $params['verification'] = $currentFilters['verification_summary'];
    if (!empty($currentFilters['category_id']) && $currentFilters['category_id'] !== 'all') $params['category'] = $currentFilters['category_id'];
    return base_url('website/admin/compare/index.php?' . http_build_query($params));
}

// Localized verification status mapping
$verificationLabels = [
    'verified'           => ['ar' => 'موثقة بالكامل', 'en' => 'Fully Verified', 'class' => 'status-published'],
    'partially_verified' => ['ar' => 'موثقة جزئياً', 'en' => 'Partially Verified', 'class' => 'status-partially_verified'],
    'unverified'         => ['ar' => 'غير موثقة', 'en' => 'Unverified', 'class' => 'status-draft'],
    'disputed'           => ['ar' => 'محل نزاع', 'en' => 'Disputed', 'class' => 'status-disputed'],
];

// Localized publication status mapping
$visibilityLabels = [
    'published'         => ['ar' => 'منشورة', 'en' => 'Published', 'class' => 'status-published'],
    'under_review'      => ['ar' => 'قيد المراجعة', 'en' => 'Under Review', 'class' => 'status-submitted'],
    'submitted'         => ['ar' => 'مقدمة حديثاً', 'en' => 'Submitted', 'class' => 'status-submitted'],
    'draft'             => ['ar' => 'مسودة', 'en' => 'Draft', 'class' => 'status-draft'],
    'changes_requested' => ['ar' => 'مطلوب تعديلات', 'en' => 'Changes Requested', 'class' => 'status-submitted'],
    'approved'          => ['ar' => 'معتمدة للنشر', 'en' => 'Approved', 'class' => 'status-published'],
    'rejected'          => ['ar' => 'مرفوضة', 'en' => 'Rejected', 'class' => 'status-rejected'],
    'archived'          => ['ar' => 'مؤرشفة', 'en' => 'Archived', 'class' => 'status-archived'],
];

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Header Bar: Compact Breadcrumb + Page Title + Utility Preview Link -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'مقارنة الحملات' : 'Campaign Comparison' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('scale', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة مقارنة الحملات' : 'Campaign Comparison Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'مراجعة جاهزية بيانات الحملات للمقارنة والتحقق من اكتمال عناصر المقارنة.' : 'Review campaign comparison readiness and verify the completeness of comparison data.' ?>
            </p>
        </div>

        <!-- Utility Action: Preview Public Comparison Engine -->
        <div class="admin-header-actions">
            <a href="<?= base_url('website/compare/index.php') ?>" class="admin-btn admin-btn-outline" target="_blank" title="<?= $isRtl ? 'معاينة شاشة المقارنة العامة في تبويب جديد' : 'View public comparison page in new tab' ?>">
                <?= icon('external-link', 'icon-xs') ?>
                <span><?= $isRtl ? 'معاينة صفحة المقارنة العامة' : 'View Public Comparison' ?></span>
            </a>
        </div>
    </header>

    <!-- 2. Six Real KPI Cards (One Row on Large Desktop) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات جاهزية المقارنة' : 'Comparison Key Indicators' ?>">
        <!-- Card 1: Total Published Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total_published'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي الحملات المنشورة' : 'Published Campaigns' ?></span>
            </div>
        </div>

        <!-- Card 2: Ready for Comparison -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['ready'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحملات الجاهزة للمقارنة' : 'Ready for Comparison' ?></span>
            </div>
        </div>

        <!-- Card 3: Missing Comparison Data -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('alert-triangle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['missing_data'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحملات ناقصة البيانات' : 'Missing Comparison Data' ?></span>
            </div>
        </div>

        <!-- Card 4: Campaigns with Housing -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('building', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['with_housing'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'حملات لديها بيانات سكن' : 'With Housing Data' ?></span>
            </div>
        </div>

        <!-- Card 5: Campaigns with Transport -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(139, 92, 246, 0.08); color: #8B5CF6; border: 1px solid rgba(139, 92, 246, 0.2);">
                <?= icon('bus', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['with_transport'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'حملات لديها بيانات نقل' : 'With Transport Data' ?></span>
            </div>
        </div>

        <!-- Card 6: Campaigns with Meals -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(16, 185, 129, 0.08); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= icon('utensils', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['with_meals'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'حملات لديها بيانات إعاشة' : 'With Meals Data' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Search & Filter Toolbar -->
    <section class="admin-filter-panel admin-toolbar-card" aria-label="<?= $isRtl ? 'شريط البحث والتصفية' : 'Search and Filters' ?>">
        <form method="GET" action="<?= base_url('website/admin/compare/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
            <div class="admin-filter-grid toolbar-main-row">
                <!-- Search Input -->
                <div class="admin-filter-search toolbar-search-box">
                    <span class="admin-filter-search-icon toolbar-search-icon">
                        <?= icon('search', 'icon-sm') ?>
                    </span>
                    <input 
                        type="search" 
                        name="search" 
                        class="admin-filter-search-input toolbar-search-input" 
                        value="<?= e($search) ?>" 
                        placeholder="<?= $isRtl ? 'البحث في الحملات، الشركات، رقم التصريح...' : 'Search campaigns, companies, permit number...' ?>"
                        aria-label="<?= $isRtl ? 'البحث في الحملات' : 'Search campaigns' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- Filter Dropdowns Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Comparison Readiness Filter -->
                    <select name="readiness" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'جاهزية المقارنة' : 'Comparison Readiness' ?>">
                        <option value="all" <?= $readiness === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة حالات الجاهزية' : 'All Readiness Statuses' ?></option>
                        <option value="ready" <?= $readiness === 'ready' ? 'selected' : '' ?>><?= $isRtl ? 'جاهزة للمقارنة (5/5)' : 'Ready for Comparison (5/5)' ?></option>
                        <option value="missing_data" <?= $readiness === 'missing_data' ? 'selected' : '' ?>><?= $isRtl ? 'بيانات ناقصة (2-4)' : 'Missing Data (2-4)' ?></option>
                        <option value="not_eligible" <?= $readiness === 'not_eligible' ? 'selected' : '' ?>><?= $isRtl ? 'غير مؤهلة للمقارنة' : 'Not Eligible' ?></option>
                    </select>

                    <!-- Publication Status Filter -->
                    <select name="status" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'حالة النشر' : 'Publication Status' ?>">
                        <option value="all" <?= $visibilityStatus === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة حالات النشر' : 'All Publication Statuses' ?></option>
                        <option value="published" <?= $visibilityStatus === 'published' ? 'selected' : '' ?>><?= $isRtl ? 'منشورة' : 'Published' ?></option>
                        <option value="under_review" <?= $visibilityStatus === 'under_review' ? 'selected' : '' ?>><?= $isRtl ? 'قيد المراجعة' : 'Under Review' ?></option>
                        <option value="submitted" <?= $visibilityStatus === 'submitted' ? 'selected' : '' ?>><?= $isRtl ? 'مقدمة حديثاً' : 'Submitted' ?></option>
                        <option value="draft" <?= $visibilityStatus === 'draft' ? 'selected' : '' ?>><?= $isRtl ? 'مسودة' : 'Draft' ?></option>
                        <option value="rejected" <?= $visibilityStatus === 'rejected' ? 'selected' : '' ?>><?= $isRtl ? 'مرفوضة' : 'Rejected' ?></option>
                        <option value="archived" <?= $visibilityStatus === 'archived' ? 'selected' : '' ?>><?= $isRtl ? 'مؤرشفة' : 'Archived' ?></option>
                    </select>

                    <!-- Verification Status Filter -->
                    <select name="verification" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'مستوى التوثيق' : 'Verification Status' ?>">
                        <option value="all" <?= $verificationSummary === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة مستويات التوثيق' : 'All Verification Levels' ?></option>
                        <option value="verified" <?= $verificationSummary === 'verified' ? 'selected' : '' ?>><?= $isRtl ? 'موثقة بالكامل' : 'Fully Verified' ?></option>
                        <option value="partially_verified" <?= $verificationSummary === 'partially_verified' ? 'selected' : '' ?>><?= $isRtl ? 'موثقة جزئياً' : 'Partially Verified' ?></option>
                        <option value="unverified" <?= $verificationSummary === 'unverified' ? 'selected' : '' ?>><?= $isRtl ? 'غير موثقة' : 'Unverified' ?></option>
                        <option value="disputed" <?= $verificationSummary === 'disputed' ? 'selected' : '' ?>><?= $isRtl ? 'محل نزاع' : 'Disputed' ?></option>
                    </select>

                    <!-- Category Filter -->
                    <?php if (!empty($categories)): ?>
                        <select name="category" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الفئة' : 'Category' ?>">
                            <option value="all" <?= $categoryId === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الفئات' : 'All Categories' ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= (string)$categoryId === (string)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e($isRtl ? $cat['name_ar'] : $cat['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="admin-filter-actions">
                        <button type="submit" class="admin-btn admin-btn-gold admin-filter-submit">
                            <?= icon('filter', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                        </button>

                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= base_url('website/admin/compare/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Comparison Readiness Table Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول جاهزية مقارنة الحملات' : 'Campaign Comparison Readiness Table' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('scale', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'جاهزية مقارنة الحملات' : 'Campaign Comparison Readiness' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= number_format($total) ?> <?= $isRtl ? 'حملة' : 'campaigns' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($campaigns)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                                <th><?= $isRtl ? 'الشركة' : 'Company' ?></th>
                                <th><?= $isRtl ? 'حالة النشر' : 'Publication' ?></th>
                                <th><?= $isRtl ? 'السعر' : 'Price' ?></th>
                                <th><?= $isRtl ? 'السكن' : 'Housing' ?></th>
                                <th><?= $isRtl ? 'النقل' : 'Transport' ?></th>
                                <th><?= $isRtl ? 'الوجبات' : 'Meals' ?></th>
                                <th><?= $isRtl ? 'الخدمات' : 'Services' ?></th>
                                <th><?= $isRtl ? 'جاهزية المقارنة' : 'Readiness' ?></th>
                                <th><?= $isRtl ? 'مستوى التوثيق' : 'Verification' ?></th>
                                <th><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($campaigns as $camp): ?>
                                <?php 
                                    $campName = $isRtl ? ($camp['campaign_name_ar'] ?: $camp['campaign_name_en']) : ($camp['campaign_name_en'] ?: $camp['campaign_name_ar']);
                                    $compName = $isRtl ? ($camp['company_name_ar'] ?: $camp['company_name_en']) : ($camp['company_name_en'] ?: $camp['company_name_ar']);

                                    $visKey = $camp['visibility_status'] ?? 'draft';
                                    $visMeta = $visibilityLabels[$visKey] ?? [
                                        'ar' => $visKey, 
                                        'en' => ucfirst(str_replace('_', ' ', $visKey)), 
                                        'class' => 'status-draft'
                                    ];

                                    $verifKey = $camp['verification_summary'] ?? 'unverified';
                                    $verifMeta = $verificationLabels[$verifKey] ?? [
                                        'ar' => $verifKey, 
                                        'en' => ucfirst(str_replace('_', ' ', $verifKey)), 
                                        'class' => 'status-draft'
                                    ];

                                    $dims = $camp['dimensions'] ?? [];
                                    $priceDim = $dims['price'] ?? [];
                                    $housingDim = $dims['housing'] ?? [];
                                    $transportDim = $dims['transport'] ?? [];
                                    $mealsDim = $dims['meals'] ?? [];
                                    $servicesDim = $dims['services'] ?? [];

                                    $na = $isRtl ? 'غير متوفر' : 'Not available';
                                    $isPublished = ($camp['visibility_status'] === 'published');
                                ?>
                                <tr>
                                    <!-- Campaign Identity -->
                                    <td>
                                        <div class="campaign-identity-cell">
                                            <div class="campaign-avatar-box">
                                                <?= icon('campaigns', 'icon-sm') ?>
                                            </div>
                                            <div class="campaign-title-wrap">
                                                <span class="campaign-name-title"><?= e($campName) ?></span>
                                                <?php if (!empty($camp['permit_number'])): ?>
                                                    <span class="campaign-company-subtitle" style="font-family: monospace;">#<?= e($camp['permit_number']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Company -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: var(--admin-text-muted);"><?= e($compName ?: $na) ?></span>
                                    </td>

                                    <!-- Publication Status -->
                                    <td>
                                        <span class="status-pill <?= e($visMeta['class']) ?>">
                                            <?= e($isRtl ? $visMeta['ar'] : $visMeta['en']) ?>
                                        </span>
                                    </td>

                                    <!-- Dimension 1: Price -->
                                    <td>
                                        <?php if ($priceDim['is_available']): ?>
                                            <div style="display: flex; flex-direction: column; line-height: 1.25;">
                                                <span style="font-weight: 700; color: var(--admin-emerald); font-size: 0.88rem;">
                                                    <?= number_format((float)$priceDim['value']) ?> <?= e($priceDim['currency']) ?>
                                                </span>
                                                <?php if ($priceDim['status'] !== 'verified'): ?>
                                                    <span style="font-size: 0.72rem; color: var(--admin-gold-dark); font-weight: 600;">
                                                        <?= $isRtl ? 'غير موثق' : 'Unverified' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--admin-text-muted); font-size: 0.82rem;">— <?= e($na) ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Dimension 2: Housing -->
                                    <td>
                                        <?php if ($housingDim['is_available']): ?>
                                            <span class="status-pill status-published" title="<?= number_format($housingDim['count']) ?> <?= $isRtl ? 'سجلات سكن' : 'housing records' ?>">
                                                <?= icon('check', 'icon-xs') ?>
                                                <span><?= number_format($housingDim['count']) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--admin-text-muted); font-size: 0.82rem;">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Dimension 3: Transportation -->
                                    <td>
                                        <?php if ($transportDim['is_available']): ?>
                                            <span class="status-pill status-published" title="<?= number_format($transportDim['count']) ?> <?= $isRtl ? 'مسارات نقل' : 'transport routes' ?>">
                                                <?= icon('check', 'icon-xs') ?>
                                                <span><?= number_format($transportDim['count']) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--admin-text-muted); font-size: 0.82rem;">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Dimension 4: Meals -->
                                    <td>
                                        <?php if ($mealsDim['is_available']): ?>
                                            <span class="status-pill status-published" title="<?= number_format($mealsDim['count']) ?> <?= $isRtl ? 'سجلات إعاشة' : 'meals records' ?>">
                                                <?= icon('check', 'icon-xs') ?>
                                                <span><?= number_format($mealsDim['count']) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--admin-text-muted); font-size: 0.82rem;">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Dimension 5: Services -->
                                    <td>
                                        <?php if ($servicesDim['is_available']): ?>
                                            <span class="status-pill status-published" title="<?= number_format($servicesDim['count']) ?> <?= $isRtl ? 'خدمات مشمولة' : 'services included' ?>">
                                                <?= icon('check', 'icon-xs') ?>
                                                <span><?= number_format($servicesDim['count']) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--admin-text-muted); font-size: 0.82rem;">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Computed Comparison Readiness -->
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                            <span class="status-pill <?= e($camp['readiness_badge_class']) ?>" style="font-weight: 700;">
                                                <?= e($isRtl ? $camp['readiness_label_ar'] : $camp['readiness_label_en']) ?>
                                            </span>
                                            <span style="font-size: 0.72rem; color: var(--admin-text-muted); font-weight: 600;">
                                                <?= $isRtl ? 'اكتمال العناصر:' : 'Completeness:' ?> <?= (int)$camp['completeness_score'] ?>% (<?= (int)$camp['available_dimensions_count'] ?>/5)
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Verification State (Separated from readiness) -->
                                    <td>
                                        <span class="status-pill <?= e($verifMeta['class']) ?>">
                                            <?= e($isRtl ? $verifMeta['ar'] : $verifMeta['en']) ?>
                                        </span>
                                    </td>

                                    <!-- Row Actions -->
                                    <td style="text-align: center;">
                                        <div class="admin-table-actions">
                                            <a href="<?= base_url('website/admin/campaigns/index.php?search=' . urlencode($camp['permit_number'] ?: $camp['campaign_name_ar'])) ?>" class="admin-action-icon-btn admin-action-view" title="<?= $isRtl ? 'عرض الحملة في إدارة الحملات' : 'View in Campaign Management' ?>" aria-label="<?= $isRtl ? 'عرض الحملة في إدارة الحملات' : 'View in Campaign Management' ?>">
                                                <?= icon('eye', 'icon-xs') ?>
                                            </a>
                                            <?php if ($isPublished): ?>
                                                <a href="<?= base_url('website/compare/index.php?ids=' . (int)$camp['id']) ?>" class="admin-action-icon-btn admin-action-review" target="_blank" rel="noopener" title="<?= $isRtl ? 'معاينة في أداة المقارنة العامة' : 'Preview in Public Compare' ?>" aria-label="<?= $isRtl ? 'معاينة في أداة المقارنة العامة' : 'Preview in Public Compare' ?>">
                                                    <?= icon('scale', 'icon-xs') ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Server-Side Pagination Bar -->
                <?php if ($totalPages > 1): ?>
                    <div class="admin-pagination-container">
                        <div class="pagination-counter">
                            <?= $isRtl 
                                ? 'عرض ' . ((($page - 1) * $perPage) + 1) . ' إلى ' . min($total, $page * $perPage) . ' من إجمالي ' . number_format($total) . ' حملة'
                                : 'Showing ' . ((($page - 1) * $perPage) + 1) . ' to ' . min($total, $page * $perPage) . ' of ' . number_format($total) . ' campaigns'
                            ?>
                        </div>

                        <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                            <!-- Previous Page -->
                            <a href="<?= comparePaginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <!-- Page Numbers -->
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= comparePaginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <a href="<?= comparePaginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Table Area Truthful Empty State -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('scale', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title"><?= $isRtl ? 'لا توجد حملات كافية للمقارنة حتى الآن.' : 'No campaigns ready for comparison yet.' ?></h3>
                    <p class="empty-desc">
                        <?= $hasActiveFilters
                            ? ($isRtl ? 'لم يتم العثور على أية حملات تطابق معايير التصفية والبحث الحالية.' : 'No campaigns matched the current search and filter criteria.')
                            : ($isRtl ? 'ستظهر هنا جاهزية الحملات للمقارنة بعد توفر البيانات المطلوبة ومراجعتها.' : 'Campaign comparison readiness will appear here once required data dimensions are provided and reviewed.')
                        ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <div style="margin-top: 1rem;">
                            <a href="<?= base_url('website/admin/compare/index.php') ?>" class="admin-btn admin-btn-outline">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط البحث' : 'Clear Filters' ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 5. Comparison Criteria Summary (Operational Guidance) -->
    <section class="admin-card" style="margin-top: 1.5rem;" aria-label="<?= $isRtl ? 'معايير المقارنة' : 'Comparison Criteria' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('info', 'icon-sm') ?>
                </div>
                <h3 class="card-heading"><?= $isRtl ? 'معايير المقارنة المعتمدة' : 'Official Comparison Criteria' ?></h3>
            </div>
            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                <?= $isRtl ? '5 أبعاد مقارنة هيكلية' : '5 Structural Comparison Dimensions' ?>
            </span>
        </div>
        <div class="admin-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                <!-- Criterion 1: Price -->
                <div style="background: var(--admin-bg-muted); padding: 1rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                        <span style="font-weight: 700; color: var(--admin-emerald); font-size: 0.95rem;">1. <?= $isRtl ? 'السعر' : 'Price' ?></span>
                    </div>
                    <p style="margin: 0; font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.45;">
                        <?= $isRtl ? 'توفر السعر المالي الأساسي بالريال السعودي.' : 'Presence of baseline program price in SAR.' ?>
                    </p>
                </div>

                <!-- Criterion 2: Housing -->
                <div style="background: var(--admin-bg-muted); padding: 1rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                        <span style="font-weight: 700; color: var(--admin-emerald); font-size: 0.95rem;">2. <?= $isRtl ? 'السكن' : 'Accommodation' ?></span>
                    </div>
                    <p style="margin: 0; font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.45;">
                        <?= $isRtl ? 'ربط منشأة فندقية أو مخيمات معتمدة بالمشاعر.' : 'Linked hotel facilities or holy sites camps.' ?>
                    </p>
                </div>

                <!-- Criterion 3: Transport -->
                <div style="background: var(--admin-bg-muted); padding: 1rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                        <span style="font-weight: 700; color: var(--admin-emerald); font-size: 0.95rem;">3. <?= $isRtl ? 'النقل' : 'Transportation' ?></span>
                    </div>
                    <p style="margin: 0; font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.45;">
                        <?= $isRtl ? 'تحديد وسائل النقل ومسارات التنقل للحجاج.' : 'Specified transport modes and travel corridors.' ?>
                    </p>
                </div>

                <!-- Criterion 4: Meals -->
                <div style="background: var(--admin-bg-muted); padding: 1rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                        <span style="font-weight: 700; color: var(--admin-emerald); font-size: 0.95rem;">4. <?= $isRtl ? 'الوجبات' : 'Meals' ?></span>
                    </div>
                    <p style="margin: 0; font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.45;">
                        <?= $isRtl ? 'تحديد أوقات ونمط تقديم الإعاشة المشمولة.' : 'Identified catering patterns and serving timings.' ?>
                    </p>
                </div>

                <!-- Criterion 5: Services -->
                <div style="background: var(--admin-bg-muted); padding: 1rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                        <span style="font-weight: 700; color: var(--admin-emerald); font-size: 0.95rem;">5. <?= $isRtl ? 'الخدمات' : 'Services' ?></span>
                    </div>
                    <p style="margin: 0; font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.45;">
                        <?= $isRtl ? 'إدراج الخدمات المساندة والإرشادية المتاحة.' : 'Associated guidance, medical, and support amenities.' ?>
                    </p>
                </div>
            </div>

            <!-- Informational Trust Guard Note -->
            <div style="padding: 0.85rem 1rem; background: var(--admin-gold-subtle); border-radius: 8px; border: 1px solid var(--admin-border-gold); font-size: 0.82rem; color: var(--admin-text-main); display: flex; align-items: flex-start; gap: 0.65rem;">
                <span style="color: var(--admin-gold-dark); flex-shrink: 0; margin-top: 1px;">
                    <?= icon('shield-check', 'icon-xs') ?>
                </span>
                <span style="line-height: 1.5;">
                    <?= $isRtl 
                        ? 'ملاحظة موثوقية: توفر الأبعاد أعلاه يعكس الجاهزية الهيكلية لعرض الحملة في أداة المقارنة العامة، ولا يعني ذلك اعتبار البيانات موثقة تلقائياً. يخضع التوثيق المعتمد لإجراءات التحقق المستندية المستقلة.'
                        : 'Trust Notice: Availability of the dimensions above indicates structural readiness for display in public comparison; it does NOT automatically imply verified status. Factual verification remains strictly governed by independent verification provenance.'
                    ?>
                </span>
            </div>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
