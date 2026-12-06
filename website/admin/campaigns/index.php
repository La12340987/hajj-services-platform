<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminCampaignRepository.php';
require_once $projectRoot . '/backend/services/AdminCampaignService.php';

use HajjPlatform\Services\AdminCampaignService;
$activeAdminPage = 'campaigns';
$siteTitle = $isRtl ? 'إدارة الحملات | لوحة تحكم حجك' : 'Campaign Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? 'all'));
$verification = trim((string)($_GET['verification'] ?? 'all'));
$category = trim((string)($_GET['category'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'               => $search,
    'visibility_status'    => $status,
    'verification_summary' => $verification,
    'category_id'          => $category,
];

// Fetch authentic campaigns dataset through dedicated service
$campaignService = new AdminCampaignService();
$data = $campaignService->getCampaignManagementData($filters, $page, $perPage);

$counts = $data['counts'] ?? [];
$categories = $data['categories'] ?? [];
$campaigns = $data['campaigns'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 0;

$flash = \HajjPlatform\Core\Session::get('campaign_flash');
if ($flash) {
    \HajjPlatform\Core\Session::remove('campaign_flash');
}

$hasActiveFilters = ($search !== '' || $status !== 'all' || $verification !== 'all' || $category !== 'all');

// Helper to build preserved pagination URLs
function paginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['visibility_status']) && $currentFilters['visibility_status'] !== 'all') $params['status'] = $currentFilters['visibility_status'];
    if (!empty($currentFilters['verification_summary']) && $currentFilters['verification_summary'] !== 'all') $params['verification'] = $currentFilters['verification_summary'];
    if (!empty($currentFilters['category_id']) && $currentFilters['category_id'] !== 'all') $params['category'] = $currentFilters['category_id'];
    return base_url('website/admin/campaigns/index.php?' . http_build_query($params));
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Breadcrumb & Page Header (NO HERO) -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إدارة الحملات' : 'Campaign Management' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('campaigns', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة الحملات' : 'Campaign Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'مراجعة وإدارة حملات الحج وبياناتها وحالات النشر والتحقق المعتمدة.' : 'Review and oversee Hajj campaigns, operational data, publishing and verification statuses.' ?>
            </p>
        </div>

        <!-- Primary Action -->
        <div class="admin-header-actions" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= base_url('website/admin/campaigns/categories.php') ?>" class="admin-btn admin-btn-outline" title="<?= $isRtl ? 'إدارة تصنيفات الحملات' : 'Manage Campaign Categories' ?>">
                <?= icon('tag', 'icon-xs') ?>
                <span><?= $isRtl ? 'تصنيفات الحملات' : 'Campaign Categories' ?></span>
            </a>
            <a href="<?= base_url('website/admin/campaigns/create.php') ?>" class="admin-btn admin-btn-emerald" title="<?= $isRtl ? 'إضافة حملة جديدة' : 'Add Campaign' ?>">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة حملة جديدة' : 'Add Campaign' ?></span>
            </a>
        </div>
    </header>

    <!-- Flash feedback -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. Six KPI Cards (One Row on Large Desktop) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات الحملات' : 'Campaign Key Indicators' ?>">
        <!-- Card 1: Total Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي الحملات' : 'Total Campaigns' ?></span>
            </div>
        </div>

        <!-- Card 2: Published Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['published']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحملات المنشورة' : 'Published' ?></span>
            </div>
        </div>

        <!-- Card 3: Under Review -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['under_review']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'قيد المراجعة' : 'Under Review' ?></span>
            </div>
        </div>

        <!-- Card 4: Rejected Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(239, 68, 68, 0.08); color: #EF4444; border: 1px solid rgba(239, 68, 68, 0.2);">
                <?= icon('x', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['rejected']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المرفوضة' : 'Rejected' ?></span>
            </div>
        </div>

        <!-- Card 5: Archived Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(100, 116, 139, 0.08); color: #64748B; border: 1px solid rgba(100, 116, 139, 0.2);">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['archived']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المؤرشفة' : 'Archived' ?></span>
            </div>
        </div>

        <!-- Card 6: Campaign Representatives -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('users', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['representatives']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'ممثلو الحملات' : 'Representatives' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Search & Filter Toolbar -->
    <section class="admin-filter-panel admin-toolbar-card" aria-label="<?= $isRtl ? 'شريط البحث والتصفية' : 'Search and Filters' ?>">
        <form method="GET" action="<?= base_url('website/admin/campaigns/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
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
                    <!-- Visibility Status -->
                    <select name="status" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'حالة النشر' : 'Publication Status' ?>">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة حالات النشر' : 'All Publication Statuses' ?></option>
                        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>><?= $isRtl ? 'منشورة' : 'Published' ?></option>
                        <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>><?= $isRtl ? 'معتمدة' : 'Approved' ?></option>
                        <option value="under_review" <?= $status === 'under_review' ? 'selected' : '' ?>><?= $isRtl ? 'قيد المراجعة' : 'Under Review' ?></option>
                        <option value="submitted" <?= $status === 'submitted' ? 'selected' : '' ?>><?= $isRtl ? 'مقدمة حديثاً' : 'Submitted' ?></option>
                        <option value="changes_requested" <?= $status === 'changes_requested' ? 'selected' : '' ?>><?= $isRtl ? 'تحتاج تعديلات' : 'Changes Requested' ?></option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>><?= $isRtl ? 'مسودة' : 'Draft' ?></option>
                        <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>><?= $isRtl ? 'مرفوضة' : 'Rejected' ?></option>
                        <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>><?= $isRtl ? 'مؤرشفة' : 'Archived' ?></option>
                    </select>

                    <!-- Verification Status -->
                    <select name="verification" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'مستوى التوثيق' : 'Verification Status' ?>">
                        <option value="all" <?= $verification === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة مستويات التوثيق' : 'All Verification Levels' ?></option>
                        <option value="verified" <?= $verification === 'verified' ? 'selected' : '' ?>><?= $isRtl ? 'موثقة' : 'Verified' ?></option>
                        <option value="partially_verified" <?= $verification === 'partially_verified' ? 'selected' : '' ?>><?= $isRtl ? 'موثقة جزئياً' : 'Partially Verified' ?></option>
                        <option value="unverified" <?= $verification === 'unverified' ? 'selected' : '' ?>><?= $isRtl ? 'غير موثقة' : 'Unverified' ?></option>
                        <option value="disputed" <?= $verification === 'disputed' ? 'selected' : '' ?>><?= $isRtl ? 'محل نزاع' : 'Disputed' ?></option>
                    </select>

                    <!-- Category Dropdown (Real Categories from DB) -->
                    <?php if (!empty($categories)): ?>
                        <select name="category" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الفئة' : 'Category' ?>">
                            <option value="all" <?= $category === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الفئات' : 'All Categories' ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= (string)$category === (string)$cat['id'] ? 'selected' : '' ?>>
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
                            <a href="<?= base_url('website/admin/campaigns/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Campaigns Management Table Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول إدارة الحملات' : 'Campaigns Table' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('campaigns', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة الحملات' : 'Campaigns Directory' ?></h2>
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
                                <th><?= $isRtl ? 'الشركة المنظمة' : 'Company' ?></th>
                                <th><?= $isRtl ? 'الفئة' : 'Category' ?></th>
                                <th><?= $isRtl ? 'مدينة المغادرة' : 'Departure City' ?></th>
                                <th><?= $isRtl ? 'السعر' : 'Price' ?></th>
                                <th><?= $isRtl ? 'رقم التصريح' : 'Permit Number' ?></th>
                                <th><?= $isRtl ? 'حالة النشر' : 'Visibility' ?></th>
                                <th><?= $isRtl ? 'مستوى التحقق' : 'Verification' ?></th>
                                <th><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                                <th><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($campaigns as $camp): ?>
                                <?php 
                                    $campName = $isRtl ? ($camp['campaign_name_ar'] ?: $camp['campaign_name_en']) : ($camp['campaign_name_en'] ?: $camp['campaign_name_ar']);
                                    $compName = $isRtl ? ($camp['company_name_ar'] ?: $camp['company_name_en'] ?: ($isRtl ? 'غير متوفر' : 'Not available')) : ($camp['company_name_en'] ?: $camp['company_name_ar'] ?: ($isRtl ? 'غير متوفر' : 'Not available'));
                                    $catName = $isRtl 
                                        ? (!empty($camp['category_name_ar']) ? $camp['category_name_ar'] : (!empty($camp['category_name_en']) ? $camp['category_name_en'] : ($isRtl ? 'غير متوفر' : 'Not available')))
                                        : (!empty($camp['category_name_en']) ? $camp['category_name_en'] : (!empty($camp['category_name_ar']) ? $camp['category_name_ar'] : ($isRtl ? 'غير متوفر' : 'Not available')));
                                    $cityName = !empty($camp['city']) ? $camp['city'] : ($isRtl ? 'غير متوفر' : 'Not available');
                                    
                                    // Price rule
                                    $hasPrice = !empty($camp['price']) && (float)$camp['price'] > 0;
                                    $priceDisplay = $hasPrice ? number_format((float)$camp['price'], 0) . ' ' . ($isRtl ? 'ر.س' : 'SAR') : ($isRtl ? 'غير متوفر' : 'Not available');
                                    
                                    // Permit rule
                                    $permitDisplay = !empty($camp['permit_number']) ? $camp['permit_number'] : ($isRtl ? 'غير متوفر' : 'Not available');
                                    
                                    $visStatus = $camp['visibility_status'] ?? 'draft';
                                    $verStatus = $camp['verification_summary'] ?? 'unverified';
                                    $updatedDate = !empty($camp['updated_at']) ? date('Y-m-d', strtotime($camp['updated_at'])) : date('Y-m-d', strtotime($camp['created_at']));
                                ?>
                                <tr>
                                    <!-- Campaign Identity Cell -->
                                    <td>
                                        <div class="campaign-identity-cell">
                                            <?php
                                            $adminThumbUrl = $camp['thumbnail_url'] ?? (!empty($camp['featured_image_url']) ? (str_starts_with($camp['featured_image_url'], 'http') ? $camp['featured_image_url'] : asset_url($camp['featured_image_url'])) : null);
                                            ?>
                                            <div class="campaign-avatar-box">
                                                <?php if (!empty($adminThumbUrl)): ?>
                                                    <img src="<?= e($adminThumbUrl) ?>" alt="<?= e($campName) ?>" loading="lazy" onerror="this.parentElement.innerHTML='<?= addslashes(icon('kaaba', 'icon-xs')) ?>'">
                                                <?php else: ?>
                                                    <?= icon('kaaba', 'icon-xs') ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="campaign-title-wrap">
                                                <span class="campaign-name-title"><?= e($campName) ?></span>
                                                <span class="campaign-company-subtitle">ID: #<?= (int)$camp['id'] ?></span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Company -->
                                    <td>
                                        <span style="font-weight: 600; color: var(--admin-text-title);"><?= e($compName) ?></span>
                                        <?php if (!empty($camp['license_number'])): ?>
                                            <div style="font-size: 0.74rem; color: var(--admin-text-muted);">
                                                <?= $isRtl ? 'ترخيص:' : 'Lic:' ?> <?= e($camp['license_number']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Category -->
                                    <td>
                                        <span style="font-size: 0.85rem;"><?= e($catName) ?></span>
                                    </td>

                                    <!-- Departure City -->
                                    <td>
                                        <span style="font-size: 0.85rem;"><?= e($cityName) ?></span>
                                    </td>

                                    <!-- Price -->
                                    <td>
                                        <span style="font-weight: 700; color: var(--admin-text-title); font-variant-numeric: tabular-nums;">
                                            <?= e($priceDisplay) ?>
                                        </span>
                                    </td>

                                    <!-- Permit Number -->
                                    <td>
                                        <span style="font-size: 0.82rem; font-variant-numeric: tabular-nums;">
                                            <?= e($permitDisplay) ?>
                                        </span>
                                    </td>

                                    <!-- Visibility Status Badge -->
                                    <td>
                                        <span class="status-pill status-<?= e($visStatus) ?>">
                                            <?= e($visStatus) ?>
                                        </span>
                                    </td>

                                    <!-- Verification Status Badge -->
                                    <td>
                                        <span class="status-pill status-<?= e($verStatus) ?>">
                                            <?= e($verStatus) ?>
                                        </span>
                                    </td>

                                    <!-- Last Updated -->
                                    <td>
                                        <span style="font-size: 0.8rem; font-variant-numeric: tabular-nums; color: var(--admin-text-muted);">
                                            <?= e($updatedDate) ?>
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td style="text-align: center;">
                                        <div class="admin-table-actions">
                                            <a href="<?= base_url('website/admin/campaigns/review.php?id=' . (int)$camp['id']) ?>" class="admin-action-icon-btn admin-action-review" title="<?= $isRtl ? 'مراجعة وتدقيق الحملة' : 'Review Campaign' ?>" aria-label="<?= $isRtl ? 'مراجعة وتدقيق الحملة' : 'Review Campaign' ?>">
                                                <?= icon('shield-check', 'icon-xs') ?>
                                            </a>
                                            <?php if ($visStatus === 'published'): ?>
                                                <a href="<?= base_url('website/campaigns/details.php?id=' . (int)$camp['id']) ?>" class="admin-action-icon-btn admin-action-view" title="<?= $isRtl ? 'عرض في الموقع العام' : 'View Public' ?>" aria-label="<?= $isRtl ? 'عرض في الموقع العام' : 'View Public' ?>" target="_blank" rel="noopener">
                                                    <?= icon('external-link', 'icon-xs') ?>
                                                </a>
                                            <?php endif; ?>
                                            <button type="button" 
                                                    class="admin-action-icon-btn admin-action-trash" 
                                                    onclick="openDeleteCampaignModal(<?= (int)$camp['id'] ?>, '<?= htmlspecialchars(addslashes($campName), ENT_QUOTES, 'UTF-8') ?>')" 
                                                    title="<?= $isRtl ? 'حذف الحملة نهائيًا' : 'Delete Campaign Permanently' ?>" 
                                                    aria-label="<?= $isRtl ? 'حذف الحملة نهائيًا' : 'Delete Campaign Permanently' ?>">
                                                <?= icon('trash', 'icon-xs') ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Bar -->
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
                            <a href="<?= paginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <!-- Page Numbers -->
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= paginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <a href="<?= paginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Table Area Professional Empty State (Honest Real Data) -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('campaigns', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title"><?= $isRtl ? 'لا توجد حملات مسجلة حتى الآن.' : 'No campaigns registered yet.' ?></h3>
                    <p class="empty-desc">
                        <?= $hasActiveFilters
                            ? ($isRtl ? 'لم يتم العثور على أية حملات تطابق معايير التصفية والبحث الحالية.' : 'No campaigns matched the current search and filter criteria.')
                            : ($isRtl ? 'ستظهر الحملات هنا عند إضافتها أو استلامها من ممثلي الحملات.' : 'Campaigns will appear here once submitted by representatives or created by administrators.')
                        ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <div style="margin-top: 1rem;">
                            <a href="<?= base_url('website/admin/campaigns/index.php') ?>" class="admin-btn admin-btn-outline">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط البحث' : 'Clear Filters' ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Permanent Delete Confirmation Modal -->
<div id="deleteCampaignModal" class="admin-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="admin-modal-dialog">
        <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(220, 38, 38, 0.12); color: #DC2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('trash', 'icon-md') ?>
            </div>
            <div>
                <h3 id="deleteModalTitle" style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--admin-text-title);">
                    <?= $isRtl ? 'تأكيد الحذف النهائي للحملة' : 'Confirm Permanent Campaign Deletion' ?>
                </h3>
                <span id="deleteCampaignTargetTitle" style="font-size: 0.85rem; color: var(--admin-text-muted); font-weight: 600; display: block; margin-top: 0.2rem;"></span>
            </div>
        </div>
        <div style="margin-bottom: 1.5rem;">
            <p style="margin: 0; font-size: 0.9rem; color: var(--admin-text-body); line-height: 1.6;">
                <?= $isRtl 
                    ? 'هل أنت متأكد من حذف هذه الحملة نهائيًا؟ لا يمكن التراجع عن هذا الإجراء وسيتم تنظيف كافة السجلات والخدمات الملحقة بها فوراً.' 
                    : 'Are you sure you want to permanently delete this campaign? This action cannot be undone and will clean all attached records and services immediately.' 
                ?>
            </p>
        </div>
        <form method="POST" action="<?= base_url('website/admin/campaigns/action.php') ?>" id="deleteCampaignForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="delete">
            <input type="hidden" name="campaign_id" id="deleteCampaignId" value="">
            <input type="hidden" name="return_url" value="website/admin/campaigns/index.php">
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end; align-items: center;">
                <button type="button" class="admin-btn admin-btn-outline" onclick="closeDeleteCampaignModal()" style="min-width: 90px; justify-content: center;">
                    <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                </button>
                <button type="submit" class="admin-btn admin-btn-danger" style="min-width: 110px; justify-content: center; background: #DC2626; color: #FFFFFF; border: 1px solid #B91C1C; font-weight: 700;">
                    <?= icon('trash', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حذف نهائي' : 'Permanent Delete' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDeleteCampaignModal(id, title) {
    var idInput = document.getElementById('deleteCampaignId');
    var titleElem = document.getElementById('deleteCampaignTargetTitle');
    var modal = document.getElementById('deleteCampaignModal');
    if (idInput) idInput.value = id;
    if (titleElem) titleElem.textContent = title ? '«' + title + '» (ID: #' + id + ')' : '(ID: #' + id + ')';
    if (modal) modal.style.display = 'flex';
}
function closeDeleteCampaignModal() {
    var modal = document.getElementById('deleteCampaignModal');
    if (modal) modal.style.display = 'none';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDeleteCampaignModal();
});
</script>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
