<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Accommodation Management
 * Approved Visual Identity: No-Hero, 6 Real KPI Cards, Filters, Accommodation Table / Truthful Empty State
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminAccommodationRepository;
use HajjPlatform\Services\AdminAccommodationService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'accommodation';
$siteTitle = $isRtl ? 'إدارة السكن والإقامة | لوحة تحكم حجك' : 'Accommodation Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$campaignId = trim((string)($_GET['campaign_id'] ?? 'all'));
$locationId = trim((string)($_GET['location_id'] ?? 'all'));
$accommodationType = trim((string)($_GET['type'] ?? 'all'));
$verificationStatus = trim((string)($_GET['verification'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'              => $search,
    'campaign_id'         => $campaignId,
    'location_id'         => $locationId,
    'accommodation_type'  => $accommodationType,
    'verification_status' => $verificationStatus,
];

// Fetch authentic accommodation dataset through dedicated service
$accommodationService = new AdminAccommodationService();
$data = $accommodationService->getAccommodationManagementData($filters, $page, $perPage);

$counts = $data['counts'] ?? [];
$locations = $data['locations'] ?? [];
$campaignsList = $data['campaigns'] ?? [];
$accommodationRecords = $data['accommodation'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 0;

$hasActiveFilters = ($search !== '' || $campaignId !== 'all' || $locationId !== 'all' || $accommodationType !== 'all' || $verificationStatus !== 'all');

// Helper to build preserved pagination URLs with active filters
function accommodationPaginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['campaign_id']) && $currentFilters['campaign_id'] !== 'all') $params['campaign_id'] = $currentFilters['campaign_id'];
    if (!empty($currentFilters['location_id']) && $currentFilters['location_id'] !== 'all') $params['location_id'] = $currentFilters['location_id'];
    if (!empty($currentFilters['accommodation_type']) && $currentFilters['accommodation_type'] !== 'all') $params['type'] = $currentFilters['accommodation_type'];
    if (!empty($currentFilters['verification_status']) && $currentFilters['verification_status'] !== 'all') $params['verification'] = $currentFilters['verification_status'];
    return base_url('website/admin/accommodation/index.php?' . http_build_query($params));
}

// Localized accommodation type mapping
$typeLabels = [
    'hotel'             => ['ar' => 'فندق', 'en' => 'Hotel'],
    'building'          => ['ar' => 'عمارة سكنية', 'en' => 'Building'],
    'tent_camp'         => ['ar' => 'مخيم', 'en' => 'Tent Camp'],
    'hospitality_tower' => ['ar' => 'أبراج ضيافة', 'en' => 'Hospitality Tower'],
    'other'             => ['ar' => 'أخرى', 'en' => 'Other'],
];

// Localized verification status mapping
$verificationLabels = [
    'verified'    => ['ar' => 'موثق', 'en' => 'Verified', 'class' => 'status-published'],
    'submitted'   => ['ar' => 'قيد المراجعة', 'en' => 'Under Review', 'class' => 'status-submitted'],
    'unverified'  => ['ar' => 'غير موثق', 'en' => 'Unverified', 'class' => 'status-draft'],
    'conflicting' => ['ar' => 'محل تعارض', 'en' => 'Conflicting', 'class' => 'status-disputed'],
    'expired'     => ['ar' => 'منتهي الصلاحية', 'en' => 'Expired', 'class' => 'status-archived'],
    'rejected'    => ['ar' => 'مرفوض', 'en' => 'Rejected', 'class' => 'status-rejected'],
];

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Header Bar: Compact Breadcrumb + Page Title + Emerald Action -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة السكن والإقامة' : 'Accommodation Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'مراجعة وإدارة بيانات السكن والإقامة المرتبطة بالحملات والتحقق منها.' : 'Review and manage campaign-linked accommodation records, facilities, and factual verifications.' ?>
            </p>
        </div>

        <!-- Primary Action -->
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/accommodation/create.php') ?>" class="admin-btn admin-btn-emerald" title="<?= $isRtl ? 'إضافة سجل سكن جديد' : 'Add accommodation record' ?>">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة سجل سكن' : 'Add Accommodation Record' ?></span>
            </a>
        </div>
    </header>

    <?php if (isset($_GET['created']) && $_GET['created'] === '1'): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); color: #065f46;">
            <?= icon('check-circle', 'icon-sm') ?>
            <span><?= $isRtl ? 'تمت إضافة سجل السكن بنجاح.' : 'Accommodation record added successfully.' ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. Six Real KPI Cards (One Row on Large Desktop) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات السكن والإقامة' : 'Accommodation Key Indicators' ?>">
        <!-- Card 1: Total Accommodation Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('building', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي سجلات السكن' : 'Total Accommodation' ?></span>
            </div>
        </div>

        <!-- Card 2: Makkah Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('kaaba', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['makkah'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'مكة المكرمة' : 'Makkah' ?></span>
            </div>
        </div>

        <!-- Card 3: Mina Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('tent', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['mina'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'منى' : 'Mina' ?></span>
            </div>
        </div>

        <!-- Card 4: Arafat Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(16, 185, 129, 0.08); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= icon('map-pin', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['arafat'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'عرفات' : 'Arafat' ?></span>
            </div>
        </div>

        <!-- Card 5: Muzdalifah Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(139, 92, 246, 0.08); color: #8B5CF6; border: 1px solid rgba(139, 92, 246, 0.2);">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['muzdalifah'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'مزدلفة' : 'Muzdalifah' ?></span>
            </div>
        </div>

        <!-- Card 6: Verified Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('shield-check', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['verified'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'السجلات الموثقة' : 'Verified Records' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Search & Filter Toolbar -->
    <section class="admin-filter-panel admin-toolbar-card" aria-label="<?= $isRtl ? 'شريط البحث والتصفية' : 'Search and Filters' ?>">
        <form method="GET" action="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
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
                        placeholder="<?= $isRtl ? 'البحث في السكن، الحملات، الشركات...' : 'Search accommodation, campaigns, companies...' ?>"
                        aria-label="<?= $isRtl ? 'البحث في السكن' : 'Search accommodation' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- Filter Dropdowns Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Location Filter (Real locations from DB) -->
                    <select name="location_id" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الموقع' : 'Location' ?>">
                        <option value="all" <?= $locationId === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة المواقع' : 'All Locations' ?></option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= (int)$loc['id'] ?>" <?= (string)$locationId === (string)$loc['id'] ? 'selected' : '' ?>>
                                <?= e($isRtl ? $loc['name_ar'] : $loc['name_en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Accommodation Type Filter -->
                    <select name="type" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'نوع السكن' : 'Accommodation Type' ?>">
                        <option value="all" <?= $accommodationType === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة أنواع السكن' : 'All Accommodation Types' ?></option>
                        <?php foreach ($typeLabels as $val => $lbl): ?>
                            <option value="<?= e($val) ?>" <?= $accommodationType === $val ? 'selected' : '' ?>>
                                <?= e($isRtl ? $lbl['ar'] : $lbl['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Campaign Filter (If campaigns exist) -->
                    <?php if (!empty($campaignsList)): ?>
                        <select name="campaign_id" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الحملة' : 'Campaign' ?>">
                            <option value="all" <?= $campaignId === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الحملات' : 'All Campaigns' ?></option>
                            <?php foreach ($campaignsList as $camp): ?>
                                <option value="<?= (int)$camp['id'] ?>" <?= (string)$campaignId === (string)$camp['id'] ? 'selected' : '' ?>>
                                    <?= e($isRtl ? ($camp['campaign_name_ar'] ?: $camp['campaign_name_en']) : ($camp['campaign_name_en'] ?: $camp['campaign_name_ar'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <!-- Verification Status Filter -->
                    <select name="verification" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'حالة التحقق' : 'Verification Status' ?>">
                        <option value="all" <?= $verificationStatus === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة حالات التحقق' : 'All Verification Statuses' ?></option>
                        <?php foreach ($verificationLabels as $val => $lbl): ?>
                            <option value="<?= e($val) ?>" <?= $verificationStatus === $val ? 'selected' : '' ?>>
                                <?= e($isRtl ? $lbl['ar'] : $lbl['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Action Buttons -->
                    <div class="admin-filter-actions">
                        <button type="submit" class="admin-btn admin-btn-gold admin-filter-submit">
                            <?= icon('filter', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                        </button>

                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Accommodation Management Table Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول إدارة السكن' : 'Accommodation Records Table' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة السكن والإقامة' : 'Accommodation Records' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= number_format($total) ?> <?= $isRtl ? 'سجل' : 'records' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($accommodationRecords)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'المنشأة' : 'Accommodation' ?></th>
                                <th><?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?></th>
                                <th><?= $isRtl ? 'الشركة' : 'Company' ?></th>
                                <th><?= $isRtl ? 'الموقع' : 'Location' ?></th>
                                <th><?= $isRtl ? 'نوع السكن' : 'Type' ?></th>
                                <th><?= $isRtl ? 'سعة الغرفة' : 'Room Capacity' ?></th>
                                <th><?= $isRtl ? 'دورات المياه' : 'Bathrooms' ?></th>
                                <th><?= $isRtl ? 'المسافة' : 'Distance' ?></th>
                                <th><?= $isRtl ? 'حالة التحقق' : 'Verification' ?></th>
                                <th><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                                <th><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($accommodationRecords as $item): ?>
                                <?php 
                                    $campName = $isRtl ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);
                                    $compName = $isRtl ? ($item['company_name_ar'] ?: $item['company_name_en']) : ($item['company_name_en'] ?: $item['company_name_ar']);
                                    $locName = $isRtl ? ($item['location_name_ar'] ?: $item['location_name_en']) : ($item['location_name_en'] ?: $item['location_name_ar']);
                                    
                                    $typeKey = $item['accommodation_type'] ?? 'other';
                                    $typeTitle = $typeLabels[$typeKey][$isRtl ? 'ar' : 'en'] ?? $typeKey;
                                    
                                    $verifKey = $item['verification_status'] ?? 'unverified';
                                    $verifMeta = $verificationLabels[$verifKey] ?? [
                                        'ar' => $verifKey, 
                                        'en' => ucfirst(str_replace('_', ' ', $verifKey)), 
                                        'class' => 'status-draft'
                                    ];

                                    $na = $isRtl ? 'غير متوفر' : 'Not available';
                                    
                                    $roomCap = !empty($item['room_capacity']) 
                                        ? ($isRtl ? number_format((int)$item['room_capacity']) . ' أسرة' : number_format((int)$item['room_capacity']) . ' beds') 
                                        : $na;
                                        
                                    $bathrooms = !empty($item['bathroom_count']) 
                                        ? ($isRtl ? number_format((int)$item['bathroom_count']) . ($item['bathroom_type'] ? ' (' . e($item['bathroom_type']) . ')' : '') : number_format((int)$item['bathroom_count']) . ($item['bathroom_type'] ? ' (' . e($item['bathroom_type']) . ')' : ''))
                                        : (!empty($item['bathroom_type']) ? e($item['bathroom_type']) : $na);
                                        
                                    $distance = !empty($item['distance_from_relevant_site']) ? e($item['distance_from_relevant_site']) : $na;
                                    
                                    $updatedDate = !empty($item['updated_at']) 
                                        ? date('Y-m-d', strtotime((string)$item['updated_at'])) 
                                        : (!empty($item['created_at']) ? date('Y-m-d', strtotime((string)$item['created_at'])) : $na);
                                ?>
                                <tr>
                                    <!-- Accommodation Name -->
                                    <td>
                                        <div class="campaign-identity-cell">
                                            <div class="campaign-avatar-box">
                                                <?= icon($item['location_code'] === 'makkah' ? 'kaaba' : ($item['location_code'] === 'mina' ? 'tent' : 'building'), 'icon-sm') ?>
                                            </div>
                                            <div class="campaign-title-wrap">
                                                <span class="campaign-name-title"><?= e($item['accommodation_name']) ?></span>
                                                <?php if (!empty($item['address'])): ?>
                                                    <span class="campaign-company-subtitle"><?= e($item['address']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Linked Campaign -->
                                    <td>
                                        <div class="campaign-title-wrap">
                                            <span style="font-weight: 600; font-size: 0.88rem; color: var(--admin-text-main);"><?= e($campName ?: $na) ?></span>
                                            <?php if (!empty($item['campaign_permit_number'])): ?>
                                                <span style="font-size: 0.76rem; color: var(--admin-text-muted); font-family: monospace;">#<?= e($item['campaign_permit_number']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Company -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: var(--admin-text-muted);"><?= e($compName ?: $na) ?></span>
                                    </td>

                                    <!-- Location -->
                                    <td>
                                        <span class="status-pill" style="background: var(--admin-bg-muted); color: var(--admin-text-main); font-weight: 600;">
                                            <?= e($locName ?: $na) ?>
                                        </span>
                                    </td>

                                    <!-- Type -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: var(--admin-text-main); font-weight: 500;">
                                            <?= e($typeTitle) ?>
                                        </span>
                                    </td>

                                    <!-- Room Capacity -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: <?= $roomCap === $na ? 'var(--admin-text-muted)' : 'var(--admin-text-main)' ?>;">
                                            <?= e($roomCap) ?>
                                        </span>
                                    </td>

                                    <!-- Bathrooms -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: <?= $bathrooms === $na ? 'var(--admin-text-muted)' : 'var(--admin-text-main)' ?>;">
                                            <?= e($bathrooms) ?>
                                        </span>
                                    </td>

                                    <!-- Distance -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: <?= $distance === $na ? 'var(--admin-text-muted)' : 'var(--admin-text-main)' ?>;">
                                            <?= e($distance) ?>
                                        </span>
                                    </td>

                                    <!-- Verification Status -->
                                    <td>
                                        <span class="status-pill <?= e($verifMeta['class']) ?>">
                                            <?= e($isRtl ? $verifMeta['ar'] : $verifMeta['en']) ?>
                                        </span>
                                    </td>

                                    <!-- Last Updated -->
                                    <td>
                                        <span style="font-size: 0.82rem; color: var(--admin-text-muted); white-space: nowrap;">
                                            <?= e($updatedDate) ?>
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td style="text-align: center;">
                                        <div class="admin-table-actions">
                                            <a href="<?= base_url('website/admin/accommodation/view.php?id=' . (int)$item['id']) ?>" class="admin-action-icon-btn admin-action-view" title="<?= $isRtl ? 'عرض تفاصيل السكن والتحقق' : 'View accommodation details' ?>" aria-label="<?= $isRtl ? 'عرض تفاصيل السكن والتحقق' : 'View accommodation details' ?>">
                                                <?= icon('eye', 'icon-xs') ?>
                                            </a>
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
                                ? 'عرض ' . ((($page - 1) * $perPage) + 1) . ' إلى ' . min($total, $page * $perPage) . ' من إجمالي ' . number_format($total) . ' سجل سكن'
                                : 'Showing ' . ((($page - 1) * $perPage) + 1) . ' to ' . min($total, $page * $perPage) . ' of ' . number_format($total) . ' accommodation records'
                            ?>
                        </div>

                        <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                            <!-- Previous Page -->
                            <a href="<?= accommodationPaginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <!-- Page Numbers -->
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= accommodationPaginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <a href="<?= accommodationPaginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Table Area Truthful Empty State (Approved Second Mockup Behavior) -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('building', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title"><?= $isRtl ? 'لا توجد سجلات سكن حتى الآن.' : 'No accommodation records registered yet.' ?></h3>
                    <p class="empty-desc">
                        <?= $hasActiveFilters
                            ? ($isRtl ? 'لم يتم العثور على أية سجلات سكن تطابق معايير التصفية والبحث الحالية.' : 'No accommodation records matched the current search and filter criteria.')
                            : ($isRtl ? 'ستظهر بيانات السكن هنا عند إضافتها أو استلامها من الحملات.' : 'Accommodation records will appear here once submitted by campaigns or added by administrators.')
                        ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <div style="margin-top: 1rem;">
                            <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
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

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
