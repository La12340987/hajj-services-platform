<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Transportation Management
 * Approved Visual Identity: No-Hero, 6 Real KPI Cards, Filters, Transportation Table / Truthful Empty State
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminTransportRepository;
use HajjPlatform\Services\AdminTransportService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'transport';
$siteTitle = $isRtl ? 'إدارة النقل والتنقل | لوحة تحكم حجك' : 'Transportation Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$campaignId = trim((string)($_GET['campaign_id'] ?? 'all'));
$modeId = trim((string)($_GET['mode_id'] ?? 'all'));
$routeType = trim((string)($_GET['route_type'] ?? 'all'));
$location = trim((string)($_GET['location'] ?? 'all'));
$verificationStatus = trim((string)($_GET['verification'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'              => $search,
    'campaign_id'         => $campaignId,
    'mode_id'             => $modeId,
    'route_type'          => $routeType,
    'location'            => $location,
    'verification_status' => $verificationStatus,
];

// Fetch authentic transport dataset through dedicated service
$transportService = new AdminTransportService();
$data = $transportService->getTransportManagementData($filters, $page, $perPage);

$counts = $data['counts'] ?? [];
$modes = $data['modes'] ?? [];
$campaignsList = $data['campaigns'] ?? [];
$transportRecords = $data['transport'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 0;

$hasActiveFilters = ($search !== '' || $campaignId !== 'all' || $modeId !== 'all' || $routeType !== 'all' || $location !== 'all' || $verificationStatus !== 'all');

// Helper to build preserved pagination URLs with active filters
function transportPaginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['campaign_id']) && $currentFilters['campaign_id'] !== 'all') $params['campaign_id'] = $currentFilters['campaign_id'];
    if (!empty($currentFilters['mode_id']) && $currentFilters['mode_id'] !== 'all') $params['mode_id'] = $currentFilters['mode_id'];
    if (!empty($currentFilters['route_type']) && $currentFilters['route_type'] !== 'all') $params['route_type'] = $currentFilters['route_type'];
    if (!empty($currentFilters['location']) && $currentFilters['location'] !== 'all') $params['location'] = $currentFilters['location'];
    if (!empty($currentFilters['verification_status']) && $currentFilters['verification_status'] !== 'all') $params['verification'] = $currentFilters['verification_status'];
    return base_url('website/admin/transport/index.php?' . http_build_query($params));
}

// Localized route type mapping
$routeTypeLabels = [
    'city_to_makkah'      => ['ar' => 'من المدينة إلى مكة', 'en' => 'City to Makkah'],
    'holy_sites_corridor' => ['ar' => 'مسار المشاعر المقدسة', 'en' => 'Holy Sites Corridor'],
    'internal_shuttle'    => ['ar' => 'نقل ترددي داخلي', 'en' => 'Internal Shuttle'],
    'other'               => ['ar' => 'مسار آخر', 'en' => 'Other Route'],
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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('bus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة النقل والتنقل' : 'Transportation Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'مراجعة بيانات النقل والتنقل المرتبطة بالحملات والتحقق منها.' : 'Review and verify campaign-linked transportation and mobility records.' ?>
            </p>
        </div>

        <!-- Primary Action -->
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/transport/create.php') ?>" class="admin-btn admin-btn-emerald" title="<?= $isRtl ? 'إضافة سجل نقل جديد' : 'Add transport record' ?>">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة سجل نقل' : 'Add Transport Record' ?></span>
            </a>
        </div>
    </header>

    <?php if (isset($_GET['created']) && $_GET['created'] === '1'): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); color: #065f46;">
            <?= icon('check-circle', 'icon-sm') ?>
            <span><?= $isRtl ? 'تمت إضافة سجل النقل بنجاح.' : 'Transport record added successfully.' ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. Six Real KPI Cards (One Row on Large Desktop) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات النقل والتنقل' : 'Transportation Key Indicators' ?>">
        <!-- Card 1: Total Transport Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('bus', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي سجلات النقل' : 'Total Transport Records' ?></span>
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
        <form method="GET" action="<?= base_url('website/admin/transport/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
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
                        placeholder="<?= $isRtl ? 'البحث في المسارات، الحملات، الشركات، مزودي النقل...' : 'Search routes, campaigns, companies, providers...' ?>"
                        aria-label="<?= $isRtl ? 'البحث في النقل' : 'Search transport' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- Filter Dropdowns Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Canonical Location Filter -->
                    <select name="location" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الموقع والمشاعر' : 'Location & Sites' ?>">
                        <option value="all" <?= $location === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة المشاعر والمواقع' : 'All Sites & Locations' ?></option>
                        <option value="makkah" <?= $location === 'makkah' ? 'selected' : '' ?>><?= $isRtl ? 'مكة المكرمة' : 'Makkah' ?></option>
                        <option value="mina" <?= $location === 'mina' ? 'selected' : '' ?>><?= $isRtl ? 'منى' : 'Mina' ?></option>
                        <option value="arafat" <?= $location === 'arafat' ? 'selected' : '' ?>><?= $isRtl ? 'عرفات' : 'Arafat' ?></option>
                        <option value="muzdalifah" <?= $location === 'muzdalifah' ? 'selected' : '' ?>><?= $isRtl ? 'مزدلفة' : 'Muzdalifah' ?></option>
                    </select>

                    <!-- Transport Mode Filter (Real DB Modes) -->
                    <select name="mode_id" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?>">
                        <option value="all" <?= $modeId === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة وسائل النقل' : 'All Transport Modes' ?></option>
                        <?php foreach ($modes as $m): ?>
                            <option value="<?= (int)$m['id'] ?>" <?= (string)$modeId === (string)$m['id'] ? 'selected' : '' ?>>
                                <?= e($isRtl ? $m['name_ar'] : $m['name_en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Route Type Filter -->
                    <select name="route_type" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'نوع المسار' : 'Route Type' ?>">
                        <option value="all" <?= $routeType === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة أنواع المسارات' : 'All Route Types' ?></option>
                        <?php foreach ($routeTypeLabels as $rtKey => $rtLabel): ?>
                            <option value="<?= e($rtKey) ?>" <?= $routeType === $rtKey ? 'selected' : '' ?>>
                                <?= e($isRtl ? $rtLabel['ar'] : $rtLabel['en']) ?>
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
                            <a href="<?= base_url('website/admin/transport/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Transportation Records Table Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول إدارة النقل' : 'Transportation Records Table' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('bus', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة النقل والتنقل' : 'Transportation Records' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= number_format($total) ?> <?= $isRtl ? 'سجل' : 'records' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($transportRecords)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'مسار النقل' : 'Route' ?></th>
                                <th><?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?></th>
                                <th><?= $isRtl ? 'الشركة' : 'Company' ?></th>
                                <th><?= $isRtl ? 'وسيلة النقل' : 'Mode' ?></th>
                                <th><?= $isRtl ? 'نوع المسار' : 'Route Type' ?></th>
                                <th><?= $isRtl ? 'مزود الخدمة' : 'Provider' ?></th>
                                <th><?= $isRtl ? 'المواعيد' : 'Schedule' ?></th>
                                <th><?= $isRtl ? 'مشمول في السعر' : 'Included' ?></th>
                                <th><?= $isRtl ? 'حالة التحقق' : 'Verification' ?></th>
                                <th><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                                <th><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transportRecords as $item): ?>
                                <?php 
                                    $campName = $isRtl ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);
                                    $compName = $isRtl ? ($item['company_name_ar'] ?: $item['company_name_en']) : ($item['company_name_en'] ?: $item['company_name_ar']);
                                    $modeName = $isRtl ? ($item['mode_name_ar'] ?: $item['mode_name_en']) : ($item['mode_name_en'] ?: $item['mode_name_ar']);
                                    
                                    $rtKey = $item['route_type'] ?? 'other';
                                    $rtTitle = $routeTypeLabels[$rtKey][$isRtl ? 'ar' : 'en'] ?? $rtKey;

                                    $verifKey = $item['verification_status'] ?? 'unverified';
                                    $verifMeta = $verificationLabels[$verifKey] ?? [
                                        'ar' => $verifKey, 
                                        'en' => ucfirst(str_replace('_', ' ', $verifKey)), 
                                        'class' => 'status-draft'
                                    ];

                                    $na = $isRtl ? 'غير متوفر' : 'Not available';
                                    
                                    $provider = !empty($item['provider_name']) ? e($item['provider_name']) : $na;
                                    
                                    $schedule = !empty($item['schedule_text']) 
                                        ? e($item['schedule_text']) 
                                        : (!empty($item['departure_time']) ? date('H:i', strtotime((string)$item['departure_time'])) : $na);
                                        
                                    $included = ((int)($item['included_in_price'] ?? 1) === 1)
                                        ? ($isRtl ? 'نعم (مشمول)' : 'Yes (Included)')
                                        : (!empty($item['extra_cost']) ? number_format((float)$item['extra_cost'], 2) . ' SAR' : ($isRtl ? 'برسوم إضافية' : 'Extra fee'));

                                    $updatedDate = !empty($item['updated_at']) 
                                        ? date('Y-m-d', strtotime((string)$item['updated_at'])) 
                                        : (!empty($item['created_at']) ? date('Y-m-d', strtotime((string)$item['created_at'])) : $na);
                                ?>
                                <tr>
                                    <!-- Route: Origin → Destination -->
                                    <td>
                                        <div class="campaign-identity-cell">
                                            <div class="campaign-avatar-box">
                                                <?= icon($item['mode_code'] === 'train' ? 'train' : 'bus', 'icon-sm') ?>
                                            </div>
                                            <div class="campaign-title-wrap">
                                                <span class="campaign-name-title">
                                                    <?= e($item['origin']) ?> <?= $isRtl ? '←' : '→' ?> <?= e($item['destination']) ?>
                                                </span>
                                                <?php if (!empty($item['vehicle_type'])): ?>
                                                    <span class="campaign-company-subtitle"><?= e($item['vehicle_type']) ?></span>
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

                                    <!-- Transport Mode -->
                                    <td>
                                        <span class="status-pill" style="background: var(--admin-bg-muted); color: var(--admin-text-main); font-weight: 600;">
                                            <?= e($modeName ?: $na) ?>
                                        </span>
                                    </td>

                                    <!-- Route Type -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: var(--admin-text-main); font-weight: 500;">
                                            <?= e($rtTitle) ?>
                                        </span>
                                    </td>

                                    <!-- Provider -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: <?= $provider === $na ? 'var(--admin-text-muted)' : 'var(--admin-text-main)' ?>;">
                                            <?= e($provider) ?>
                                        </span>
                                    </td>

                                    <!-- Schedule -->
                                    <td>
                                        <span style="font-size: 0.85rem; color: <?= $schedule === $na ? 'var(--admin-text-muted)' : 'var(--admin-text-main)' ?>;">
                                            <?= e($schedule) ?>
                                        </span>
                                    </td>

                                    <!-- Included In Price -->
                                    <td>
                                        <span style="font-size: 0.85rem; font-weight: 500; color: <?= ((int)($item['included_in_price'] ?? 1) === 1) ? 'var(--admin-emerald)' : 'var(--admin-gold-dark)' ?>;">
                                            <?= e($included) ?>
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
                                            <a href="<?= base_url('website/admin/transport/view.php?id=' . (int)$item['id']) ?>" class="admin-action-icon-btn admin-action-view" title="<?= $isRtl ? 'عرض تفاصيل وسيلة النقل والتحقق' : 'View transport details' ?>" aria-label="<?= $isRtl ? 'عرض تفاصيل وسيلة النقل والتحقق' : 'View transport details' ?>">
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
                                ? 'عرض ' . ((($page - 1) * $perPage) + 1) . ' إلى ' . min($total, $page * $perPage) . ' من إجمالي ' . number_format($total) . ' سجل نقل'
                                : 'Showing ' . ((($page - 1) * $perPage) + 1) . ' to ' . min($total, $page * $perPage) . ' of ' . number_format($total) . ' transportation records'
                            ?>
                        </div>

                        <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                            <!-- Previous Page -->
                            <a href="<?= transportPaginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <!-- Page Numbers -->
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= transportPaginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <a href="<?= transportPaginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Table Area Truthful Empty State -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('bus', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title"><?= $isRtl ? 'لا توجد سجلات نقل حتى الآن.' : 'No transportation records registered yet.' ?></h3>
                    <p class="empty-desc">
                        <?= $hasActiveFilters
                            ? ($isRtl ? 'لم يتم العثور على أية سجلات نقل تطابق معايير التصفية والبحث الحالية.' : 'No transportation records matched the current search and filter criteria.')
                            : ($isRtl ? 'ستظهر هنا بيانات النقل والتنقل عند إضافتها أو استلامها من الحملات.' : 'Transportation records will appear here once submitted by campaigns or added by administrators.')
                        ?>
                    </p>
                    <div style="margin-top: 1rem; display: flex; align-items: center; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
                        <a href="<?= base_url('website/admin/transport/create.php') ?>" class="admin-btn admin-btn-emerald">
                            <?= icon('plus', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إضافة سجل نقل' : 'Add Transport Record' ?></span>
                        </a>
                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= base_url('website/admin/transport/index.php') ?>" class="admin-btn admin-btn-outline">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط البحث' : 'Clear Filters' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
