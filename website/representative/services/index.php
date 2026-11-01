<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Additional Services Management
 * 
 * Secure management of representative-owned campaign additional services:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership enforcement across all queries & mutations (IDOR prevention)
 * - 4 authentic KPI cards derived dynamically from real campaign_services and services tables
 * - Search, Campaign, Service, and Category server-side filters
 * - Real services catalog with lifecycle-aware View, Manage, and Delete actions
 * - Single source of truth shared with Campaign Wizard Step 5
 * - Light/Dark theme and RTL/LTR support matching Representative Portal shell
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeServicesRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'services';
$siteTitle = $isRtl ? 'الخدمات الإضافية | بوابة ممثل الحملة' : 'Additional Services | Representative Portal';

$servicesRepo = new RepresentativeServicesRepository();

// Handle Delete POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('services_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
    } else {
        $serviceLinkId = (int)($_POST['service_link_id'] ?? 0);
        $delResult = $servicesRepo->deleteServiceLink($serviceLinkId, $repUserId);
        Session::set('services_flash', [
            'type'       => $delResult['success'] ? 'success' : 'error',
            'message_ar' => $delResult['message'],
            'message_en' => $delResult['message'],
        ]);
    }
    header('Location: ' . base_url('website/representative/services/index.php'));
    exit;
}

// Flash feedback message
$flash = Session::get('services_flash');
if ($flash) {
    Session::remove('services_flash');
}

// 1. Load Representative Campaigns & Platform Services for Filters
$allRepCampaigns = $servicesRepo->getRepresentativeCampaigns($repUserId, false);
$editableCampaigns = $servicesRepo->getRepresentativeCampaigns($repUserId, true);
$platformServices = $servicesRepo->getAllPlatformServices();

$hasCampaigns = !empty($allRepCampaigns);
$hasEditableCampaigns = !empty($editableCampaigns);
$hasPlatformServices = !empty($platformServices);

// 2. Resolve Filters & Pagination
$search = trim((string)($_GET['search'] ?? ''));
$filterCampId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
$filterServiceId = !empty($_GET['service_id']) ? (int)$_GET['service_id'] : null;
$filterCategory = !empty($_GET['category']) && in_array($_GET['category'], ['guidance', 'medical', 'amenities', 'baggage', 'accessibility', 'general'], true)
    ? (string)$_GET['category'] 
    : null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'      => $search,
    'campaign_id' => $filterCampId,
    'service_id'  => $filterServiceId,
    'category'    => $filterCategory,
];

$hasActiveFilters = ($search !== '' || !empty($filterCampId) || !empty($filterServiceId) || !empty($filterCategory));

// 3. Retrieve Authentic Real Data
$kpis = $servicesRepo->getRepresentativeServicesKpis($repUserId);
$pagination = $servicesRepo->getPaginatedServices($repUserId, $filters, $page, $perPage);

$serviceRecords = $pagination['items'];
$totalRecords = $pagination['total'];
$totalPages = $pagination['total_pages'];

// Helper to preserve filters in pagination URLs
$buildQuery = function(int $targetPage) use ($filters): string {
    $params = array_filter($filters, fn($v) => $v !== null && $v !== '');
    $params['page'] = $targetPage;
    return '?' . http_build_query($params);
};

// Helper for professional service icon rendering
function render_service_svg(string $iconCode, string $class = 'icon-sm'): string {
    return match($iconCode) {
        'book-open', 'book' => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>',
        'activity'          => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
        'package'           => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
        'heart'             => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
        'droplet'           => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>',
        'wifi'              => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>',
        default             => icon('layers', $class),
    };
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Breadcrumb & Compact Page Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('layers', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة الخدمات الإضافية المتاحة ضمن حملاتك وتحسين تجربة الحجاج.' 
                    : 'Manage additional services available within your campaigns and enhance the pilgrim experience.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <?php if ($hasEditableCampaigns): ?>
                <a href="<?= base_url('website/representative/services/manage.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('settings', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إدارة الخدمات' : 'Manage Services' ?></span>
                </a>
            <?php else: ?>
                <button type="button" class="admin-btn admin-btn-primary" disabled style="opacity: 0.6; cursor: not-allowed;" title="<?= $isRtl ? 'لا توجد حملة قابلة للتعديل حالياً لإدارة الخدمات الإضافية.' : 'No editable campaigns currently available to manage additional services.' ?>">
                    <?= icon('settings', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إدارة الخدمات' : 'Manage Services' ?></span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Helper Notice when representative has campaigns but none are currently editable -->
    <?php if ($hasCampaigns && !$hasEditableCampaigns): ?>
        <div class="wizard-trust-notice" style="margin-bottom: 1.25rem;">
            <div class="wizard-trust-icon">
                <?= icon('info', 'icon-sm') ?>
            </div>
            <p class="wizard-trust-text">
                <strong><?= $isRtl ? 'تنبيه بشأن الصلاحيات:' : 'Lifecycle Notice:' ?></strong>
                <?= $isRtl 
                    ? 'لا توجد حملة قابلة للتعديل حالياً لإدارة الخدمات الإضافية.' 
                    : 'No editable campaign currently available to manage additional services.' ?>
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

    <!-- 2. Four Balanced Real KPI Cards (One Row on Desktop) -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات الخدمات الإضافية' : 'Additional Services Metrics' ?>">
        <!-- Card 1: Added Services (إجمالي الخدمات المضافة) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي الخدمات المضافة' : 'Added Services' ?></span>
            </div>
        </div>

        <!-- Card 2: Campaigns with Services (الحملات التي تتضمن خدمات) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('check', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['campaigns_with_services'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحملات التي تتضمن خدمات' : 'Campaigns with Services' ?></span>
            </div>
        </div>

        <!-- Card 3: Available Services in Platform (الخدمات المتاحة بالنظام) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('database', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['available_services'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الخدمات المتاحة بالنظام' : 'Available Services' ?></span>
            </div>
        </div>

        <!-- Card 4: Campaigns without Services (الحملات بدون خدمات) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-purple">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['campaigns_without_services'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحملات بدون خدمات' : 'Campaigns without Services' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Compact Filter Toolbar -->
    <section class="admin-card" style="margin-bottom: 1.5rem; padding: 1.25rem;">
        <form method="GET" action="<?= base_url('website/representative/services/index.php') ?>" class="admin-filter-toolbar" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
            <!-- Wide Search -->
            <div style="flex: 2; min-width: 240px;">
                <label class="admin-form-label" for="search"><?= $isRtl ? 'البحث' : 'Search' ?></label>
                <div class="input-with-icon" style="position: relative;">
                    <input type="text" name="search" id="search" class="admin-form-input" 
                           placeholder="<?= $isRtl ? 'البحث باسم الحملة أو الخدمة...' : 'Search by campaign or service...' ?>" 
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

            <!-- Service Dropdown (Real services from database) -->
            <div style="flex: 1.5; min-width: 190px;">
                <label class="admin-form-label" for="service_id"><?= $isRtl ? 'الخدمة' : 'Service' ?></label>
                <select name="service_id" id="service_id" class="admin-form-select" style="width: 100%; height: 48px; border-radius: var(--radius-md);">
                    <option value=""><?= $isRtl ? 'جميع الخدمات' : 'All Services' ?></option>
                    <?php foreach ($platformServices as $srv): ?>
                        <option value="<?= (int)$srv['id'] ?>" <?= $filterServiceId === (int)$srv['id'] ? 'selected' : '' ?>>
                            <?= e($isRtl ? $srv['name_ar'] : $srv['name_en']) ?>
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
                    <a href="<?= base_url('website/representative/services/index.php') ?>" class="admin-btn admin-btn-outline" style="height: 48px;" title="<?= $isRtl ? 'مسح التصفية' : 'Reset Filters' ?>">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- 4. Primary Card: Additional Services Records -->
    <section class="admin-card">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--admin-border-subtle);">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald);">
                    <?= icon('layers', 'icon-xs') ?>
                </div>
                <div>
                    <h2 class="admin-card-title" style="margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                        <?= $isRtl ? 'سجل الخدمات الإضافية' : 'Additional Services Records' ?>
                    </h2>
                </div>
            </div>
            <div>
                <span class="badge" style="background: var(--admin-bg-alt); color: var(--admin-text-main); font-weight: 700; border: 1px solid var(--admin-border-subtle); padding: 0.35rem 0.75rem; border-radius: 9999px;">
                    <?= number_format($totalRecords) ?> <?= $isRtl ? 'سجل' : 'records' ?>
                </span>
            </div>
        </div>

        <?php if (!$hasPlatformServices): ?>
            <!-- Empty State: Global services table has 0 records -->
            <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-bg-alt); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <?= icon('database', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد خدمات إضافية معرفة في النظام حالياً.' : 'No additional services currently defined in the system.' ?>
                </h3>
            </div>

        <?php elseif (!$hasCampaigns): ?>
            <!-- Empty State: Representative owns ZERO campaigns -->
            <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <?= icon('campaigns', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد حملات متاحة لإضافة الخدمات الإضافية.' : 'No campaigns available to add additional services.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); max-width: 460px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'أنشئ حملة أولاً ثم أضف الخدمات المتاحة ضمنها.' 
                        : 'Create a campaign first, then add the available services within it.' ?>
                </p>
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
            </div>

        <?php elseif (empty($serviceRecords) && $hasActiveFilters): ?>
            <!-- Empty State: Filter Returned No Match -->
            <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--admin-bg-alt); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                    <?= icon('search', 'icon-md') ?>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد خدمات مطابقة لمعايير البحث.' : 'No services match the selected search criteria.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); margin: 0 auto 1.25rem; font-size: 0.9rem;">
                    <?= $isRtl ? 'جرّب تعديل كلمات البحث أو اختيار حملة أو خدمة مختلفة.' : 'Try adjusting search keywords or selecting a different campaign or service.' ?>
                </p>
                <a href="<?= base_url('website/representative/services/index.php') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('refresh', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                </a>
            </div>

        <?php elseif (empty($serviceRecords)): ?>
            <!-- Empty State: Campaigns exist but zero services linked yet -->
            <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <?= icon('layers', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لم تتم إضافة خدمات إضافية لحملاتك حتى الآن.' : 'No additional services added to your campaigns yet.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); max-width: 480px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'أضف الخدمات الإضافية المعتمدة (إرشاد ديني، رعاية طبية، مناولة أمتعة، سقيا، إنترنت) لحملاتك لتعزيز تجربة الحجاج.' 
                        : 'Add approved additional services to your campaigns to elevate pilgrim satisfaction and campaign quality.' ?>
                </p>
                <?php if ($hasEditableCampaigns): ?>
                    <a href="<?= base_url('website/representative/services/manage.php') ?>" class="admin-btn admin-btn-primary">
                        <?= icon('settings', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إدارة الخدمات' : 'Manage Services' ?></span>
                    </a>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- Data Table: Additional Services -->
            <div class="admin-table-responsive" style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col" style="min-width: 170px;"><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                            <th scope="col" style="min-width: 180px;"><?= $isRtl ? 'الخدمة' : 'Service' ?></th>
                            <th scope="col" style="min-width: 170px;"><?= $isRtl ? 'التفاصيل' : 'Details' ?></th>
                            <th scope="col" style="min-width: 120px;"><?= $isRtl ? 'حالة الحملة' : 'Campaign Status' ?></th>
                            <th scope="col" style="min-width: 110px;"><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                            <th scope="col" style="min-width: 110px; text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($serviceRecords as $record): ?>
                            <?php 
                                $campName = $isRtl 
                                    ? ($record['campaign_name_ar'] ?: $record['campaign_name_en']) 
                                    : ($record['campaign_name_en'] ?: $record['campaign_name_ar']);
                                
                                $serviceName = $isRtl 
                                    ? ($record['service_name_ar'] ?: $record['service_name_en']) 
                                    : ($record['service_name_en'] ?: $record['service_name_ar']);

                                $categoryLabel = match($record['service_category']) {
                                    'guidance'      => ($isRtl ? 'إرشاد وتوجيه' : 'Guidance'),
                                    'medical'       => ($isRtl ? 'رعاية طبية' : 'Medical'),
                                    'baggage'       => ($isRtl ? 'مناولة الأمتعة' : 'Baggage'),
                                    'accessibility' => ($isRtl ? 'مساندة ذوي الإعاقة' : 'Accessibility'),
                                    'amenities'     => ($isRtl ? 'مرافق وسقيا' : 'Amenities'),
                                    default         => ($isRtl ? 'خدمات عامة' : 'General'),
                                };

                                $categoryBadgeStyle = match($record['service_category']) {
                                    'guidance'      => 'background: rgba(16, 185, 129, 0.12); color: #047857;',
                                    'medical'       => 'background: rgba(220, 38, 38, 0.12); color: #b91c1c;',
                                    'baggage'       => 'background: rgba(245, 158, 11, 0.12); color: #b45309;',
                                    'accessibility' => 'background: rgba(139, 92, 246, 0.12); color: #6d28d9;',
                                    'amenities'     => 'background: rgba(59, 130, 246, 0.12); color: #1d4ed8;',
                                    default         => 'background: var(--admin-bg-alt); color: var(--admin-text-muted);',
                                };

                                $status = $record['submission_status'] ?? $record['visibility_status'] ?? 'draft';
                                $badgeClass = match($status) {
                                    'published'         => 'status-published',
                                    'approved'          => 'status-approved',
                                    'under_review'      => 'status-under-review',
                                    'submitted'         => 'status-submitted',
                                    'changes_requested' => 'status-changes-requested',
                                    'rejected'          => 'status-rejected',
                                    default             => 'status-draft',
                                };

                                $badgeLabel = match($status) {
                                    'published'         => ($isRtl ? 'منشورة' : 'Published'),
                                    'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
                                    'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
                                    'submitted'         => ($isRtl ? 'مرسلة للمراجعة' : 'Submitted'),
                                    'changes_requested' => ($isRtl ? 'مطلوب تعديلها' : 'Changes Requested'),
                                    'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
                                    default             => ($isRtl ? 'مسودة' : 'Draft'),
                                };

                                $detailsText = $isRtl 
                                    ? ($record['details_ar'] ?: $record['details_en']) 
                                    : ($record['details_en'] ?: $record['details_ar']);

                                $updatedDate = !empty($record['created_at']) 
                                    ? date('Y-m-d', strtotime($record['created_at'])) 
                                    : '-';

                                $isEditable = !empty($record['is_editable']);
                            ?>
                            <tr>
                                <!-- Campaign -->
                                <td>
                                    <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem;">
                                        <?= e($campName) ?>
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-top: 2px;">
                                        <?= $isRtl ? 'موسم:' : 'Season:' ?> <?= e((string)$record['season_year']) ?>
                                    </div>
                                </td>

                                <!-- Service -->
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                                        <div style="display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald); flex-shrink: 0;">
                                            <?= render_service_svg((string)($record['service_icon'] ?? 'layers'), 'icon-xs') ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.93rem;">
                                                <?= e($serviceName) ?>
                                            </div>
                                            <span class="badge" style="<?= $categoryBadgeStyle ?> font-weight: 600; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.72rem; display: inline-block; margin-top: 3px;">
                                                <?= e($categoryLabel) ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Details -->
                                <td>
                                    <?php if (!empty($detailsText)): ?>
                                        <div style="font-size: 0.88rem; color: var(--admin-text-main); line-height: 1.4;" title="<?= e($detailsText) ?>">
                                            <?= e(mb_strimwidth($detailsText, 0, 45, '...')) ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                            <?= $isRtl ? 'مشمولة ضمن باقة الحملة' : 'Included in campaign package' ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($record['additional_cost']) && (float)$record['additional_cost'] > 0): ?>
                                        <div style="font-size: 0.78rem; color: #b45309; font-weight: 600; margin-top: 3px;">
                                            <?= $isRtl ? 'رسوم إضافية:' : 'Extra cost:' ?> <?= number_format((float)$record['additional_cost'], 2) ?> SAR
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Campaign Status Badge -->
                                <td>
                                    <span class="admin-badge <?= $badgeClass ?>" style="font-size: 0.78rem;">
                                        <?= e($badgeLabel) ?>
                                    </span>
                                </td>

                                <!-- Last Updated (Real timestamp) -->
                                <td>
                                    <span style="font-size: 0.85rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                        <?= e($updatedDate) ?>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center;">
                                        <!-- View -->
                                        <a href="<?= base_url('website/representative/services/view.php?id=' . (int)$record['id']) ?>" 
                                           class="admin-btn admin-btn-outline" 
                                           style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                           title="<?= $isRtl ? 'عرض تفاصيل الخدمة' : 'View Service Details' ?>"
                                           aria-label="<?= $isRtl ? 'عرض تفاصيل الخدمة' : 'View Service Details' ?>">
                                            <?= icon('eye', 'icon-xs') ?>
                                        </a>

                                        <!-- Manage (Editable campaigns only) -->
                                        <?php if ($isEditable): ?>
                                            <a href="<?= base_url('website/representative/services/manage.php?campaign_id=' . (int)$record['campaign_id']) ?>" 
                                               class="admin-btn admin-btn-outline" 
                                               style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                               title="<?= $isRtl ? 'إدارة خدمات الحملة' : 'Manage Campaign Services' ?>"
                                               aria-label="<?= $isRtl ? 'إدارة خدمات الحملة' : 'Manage Campaign Services' ?>">
                                                <?= icon('settings', 'icon-xs') ?>
                                            </a>

                                            <!-- Delete Button triggering modal -->
                                            <button type="button" 
                                                    class="admin-btn admin-btn-outline btn-delete-service" 
                                                    data-id="<?= (int)$record['id'] ?>" 
                                                    data-name="<?= e($serviceName) ?>"
                                                    data-campaign="<?= e($campName) ?>"
                                                    style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); color: #dc2626; border-color: rgba(220, 38, 38, 0.25);" 
                                                    title="<?= $isRtl ? 'حذف الخدمة الإضافية' : 'Remove Service' ?>"
                                                    aria-label="<?= $isRtl ? 'حذف الخدمة الإضافية' : 'Remove Service' ?>">
                                                <?= icon('trash', 'icon-xs') ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Server-Side Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="admin-pagination-container" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-top: 1px solid var(--admin-border-subtle); flex-wrap: wrap; gap: 1rem;">
                    <div style="font-size: 0.88rem; color: var(--admin-text-muted);">
                        <?= $isRtl 
                            ? "الصفحة {$page} من {$totalPages} (إجمالي {$totalRecords} خدمة)" 
                            : "Page {$page} of {$totalPages} (Total {$totalRecords} services)" ?>
                    </div>

                    <div style="display: flex; gap: 0.35rem; align-items: center;">
                        <!-- Previous Page -->
                        <?php if ($page > 1): ?>
                            <a href="<?= base_url('website/representative/services/index.php' . $buildQuery($page - 1)) ?>" class="admin-btn admin-btn-outline" style="height: 36px; padding: 0 0.75rem;">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                                <span><?= $isRtl ? 'السابق' : 'Previous' ?></span>
                            </a>
                        <?php endif; ?>

                        <!-- Page Indicator -->
                        <span style="padding: 0 0.5rem; font-size: 0.85rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $page ?> / <?= $totalPages ?>
                        </span>

                        <!-- Next Page -->
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= base_url('website/representative/services/index.php' . $buildQuery($page + 1)) ?>" class="admin-btn admin-btn-outline" style="height: 36px; padding: 0 0.75rem;">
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

<!-- Accessible Deletion Confirmation Modal -->
<div id="deleteModal" class="admin-modal" style="display: none; position: fixed; inset: 0; z-index: 1000; background: rgba(0, 0, 0, 0.5); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1rem;">
    <div class="admin-modal-card" style="background: var(--admin-card-bg); border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-lg); max-width: 480px; width: 100%; padding: 1.75rem; box-shadow: var(--shadow-xl);">
        <div style="display: flex; align-items: flex-start; gap: 1rem; margin-bottom: 1.25rem;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: rgba(220, 38, 38, 0.12); color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('alert-triangle', 'icon-sm') ?>
            </div>
            <div>
                <h3 style="margin: 0 0 0.25rem; font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title);">
                    <?= $isRtl ? 'تأكيد إزالة الخدمة الإضافية' : 'Confirm Service Removal' ?>
                </h3>
                <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.88rem; line-height: 1.5;">
                    <?= $isRtl 
                        ? 'هل أنت متأكد من رغبتك في إزالة هذه الخدمة الإضافية من الحملة؟ سيتم تحديث حالة الخطوة الخامسة في المسودة تلقائياً.' 
                        : 'Are you sure you want to remove this service from the campaign? Step 5 in the draft submission will be automatically synchronized.' ?>
                </p>
            </div>
        </div>

        <div style="background: var(--admin-bg-alt); padding: 0.85rem 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; font-size: 0.88rem;">
            <div style="font-weight: 700; color: var(--admin-text-title);" id="deleteServiceName"></div>
            <div style="color: var(--admin-text-muted); font-size: 0.8rem; margin-top: 2px;" id="deleteCampaignName"></div>
        </div>

        <form method="POST" action="<?= base_url('website/representative/services/index.php') ?>" style="display: flex; gap: 0.75rem; justify-content: flex-end;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="service_link_id" id="deleteServiceLinkId" value="0">

            <button type="button" class="admin-btn admin-btn-outline" id="btnCancelDelete">
                <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
            </button>
            <button type="submit" class="admin-btn" style="background: #dc2626; color: #fff; border-color: #dc2626;">
                <?= icon('trash', 'icon-xs') ?>
                <span><?= $isRtl ? 'تأكيد الحذف' : 'Confirm Removal' ?></span>
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('deleteModal');
    var deleteIdInput = document.getElementById('deleteServiceLinkId');
    var deleteNameSpan = document.getElementById('deleteServiceName');
    var deleteCampSpan = document.getElementById('deleteCampaignName');
    var btnCancel = document.getElementById('btnCancelDelete');

    document.querySelectorAll('.btn-delete-service').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name');
            var camp = this.getAttribute('data-campaign');

            deleteIdInput.value = id;
            deleteNameSpan.textContent = name;
            deleteCampSpan.textContent = camp;
            modal.style.display = 'flex';
        });
    });

    if (btnCancel) {
        btnCancel.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }

    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
