<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Reviews & Ratings Management
 * Approved Visual Direction: Enterprise dashboard shell, No-Hero, 6 Real KPI Cards, 
 * Feature-Status Awareness, Search/Filters, Reviews Table / Truthful Zero-Data Empty State, Server Pagination.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminReviewService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'reviews';
$siteTitle = $isRtl ? 'إدارة المراجعات والتقييمات | لوحة تحكم حجك' : 'Reviews & Ratings Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$campaignId = trim((string)($_GET['campaign_id'] ?? 'all'));
$status = trim((string)($_GET['status'] ?? 'all'));
$rating = trim((string)($_GET['rating'] ?? 'all'));
$dateRange = trim((string)($_GET['date_range'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'      => $search,
    'campaign_id' => $campaignId,
    'status'      => $status,
    'rating'      => $rating,
    'date_range'  => $dateRange,
];

// Fetch authentic dataset through dedicated service
$reviewService = new AdminReviewService();
$data = $reviewService->getManagementData($filters, $page, $perPage);

$isReviewsEnabled = $data['reviews_enabled'] ?? false;
$counts = $data['counts'] ?? [];
$campaignsList = $data['campaigns'] ?? [];
$reviewRecords = $data['reviews'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 0;

$hasActiveFilters = ($search !== '' || $campaignId !== 'all' || $status !== 'all' || $rating !== 'all' || $dateRange !== 'all');

// Helper to build preserved pagination URLs with active filters
function reviewPaginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['campaign_id']) && $currentFilters['campaign_id'] !== 'all') $params['campaign_id'] = $currentFilters['campaign_id'];
    if (!empty($currentFilters['status']) && $currentFilters['status'] !== 'all') $params['status'] = $currentFilters['status'];
    if (!empty($currentFilters['rating']) && $currentFilters['rating'] !== 'all') $params['rating'] = $currentFilters['rating'];
    if (!empty($currentFilters['date_range']) && $currentFilters['date_range'] !== 'all') $params['date_range'] = $currentFilters['date_range'];
    return base_url('website/admin/reviews/index.php?' . http_build_query($params));
}

// Canonical status definitions
$statusMetadata = AdminReviewService::getStatusMetadata();

// Date range filter options
$dateRangeLabels = [
    'all'    => ['ar' => 'كافة الفترات', 'en' => 'All Time'],
    'today'  => ['ar' => 'اليوم', 'en' => 'Today'],
    '7days'  => ['ar' => 'آخر 7 أيام', 'en' => 'Last 7 Days'],
    '30days' => ['ar' => 'آخر 30 يومًا', 'en' => 'Last 30 Days'],
    'season' => ['ar' => 'موسم 1447هـ / 2026', 'en' => 'Season 2026'],
];

// Check and consume flash messages
$flashMessage = Session::get('review_flash');
if ($flashMessage) {
    Session::remove('review_flash');
}

// Pass pending count to sidebar context if present
if (!empty($counts['pending'])) {
    $counts['pending_reviews'] = (int)$counts['pending'];
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Header Bar: Compact Breadcrumb + Page Title + Context -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'المراجعات والتقييمات' : 'Reviews & Ratings' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('message-square', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة المراجعات والتقييمات' : 'Reviews & Ratings Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'مراجعة وإدارة تقييمات ومراجعات المستخدمين المرتبطة بحملات الحج.' : 'Review and manage user ratings and reviews associated with Hajj campaigns.' ?>
            </p>
        </div>
    </header>

    <!-- Flash Message Notification -->
    <?php if (!empty($flashMessage)): ?>
        <div class="admin-flash-banner <?= ($flashMessage['type'] ?? '') === 'error' ? 'flash-error' : 'flash-success' ?>" role="status" aria-live="polite">
            <div class="flash-icon">
                <?= icon(($flashMessage['type'] ?? '') === 'error' ? 'alert-triangle' : 'check-circle', 'icon-sm') ?>
            </div>
            <div class="flash-text">
                <?= e($isRtl ? ($flashMessage['message_ar'] ?? '') : ($flashMessage['message_en'] ?? '')) ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. System Status Notice: Real-time Feature Flag Awareness -->
    <?php if (!$isReviewsEnabled): ?>
        <section class="admin-system-notice-card" aria-label="<?= $isRtl ? 'إشعار حالة النظام' : 'System Status Notice' ?>">
            <div class="system-notice-icon">
                <?= icon('info', 'icon-md') ?>
            </div>
            <div class="system-notice-content">
                <div class="system-notice-headline">
                    <span class="system-notice-title"><?= $isRtl ? 'نظام المراجعات العامة غير مفعّل حاليًا.' : 'Public review system is currently disabled.' ?></span>
                    <span class="status-pill status-archived"><?= $isRtl ? 'إعداد المنظومة: معطّل (0)' : 'Setting: Disabled (0)' ?></span>
                </div>
                <p class="system-notice-desc">
                    <?= $isRtl 
                        ? 'يمكن إدارة السجلات الموجودة من لوحة الإدارة، لكن لن تظهر المراجعات والتقييمات للعامة حتى يتم تفعيل الميزة من إعدادات المنظومة.' 
                        : 'Existing records can be managed from the admin panel, but reviews and ratings will not appear publicly until the feature is enabled in system settings.' 
                    ?>
                </p>
            </div>
        </section>
    <?php else: ?>
        <section class="admin-system-notice-card system-notice-active" aria-label="<?= $isRtl ? 'إشعار حالة النظام' : 'System Status Notice' ?>">
            <div class="system-notice-icon" style="color: var(--admin-emerald); background: rgba(24, 71, 52, 0.08); border-color: rgba(24, 71, 52, 0.2);">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="system-notice-content">
                <div class="system-notice-headline">
                    <span class="system-notice-title"><?= $isRtl ? 'نظام المراجعات العامة مفعّل.' : 'Public review system is active.' ?></span>
                    <span class="status-pill status-published"><?= $isRtl ? 'إعداد المنظومة: مفعّل (1)' : 'Setting: Active (1)' ?></span>
                </div>
                <p class="system-notice-desc">
                    <?= $isRtl 
                        ? 'المراجعات المعتمدة تظهر في صفحات تفاصيل الحملات للعامة. يتم تدقيق وضبط المحتوى عبر هذه الشاشة.' 
                        : 'Approved reviews appear publicly on campaign pages. All submissions are moderated from this dashboard.' 
                    ?>
                </p>
            </div>
        </section>
    <?php endif; ?>

    <!-- 3. Six Real KPI Cards (One Row on Desktop, Honest Stored Data Only) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات المراجعات والتقييمات' : 'Reviews Key Indicators' ?>">
        <!-- Card 1: Total Reviews -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('message-square', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['total'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي المراجعات' : 'Total Reviews' ?></span>
            </div>
        </div>

        <!-- Card 2: Pending Moderation -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['pending'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'بانتظار المراجعة' : 'Pending Moderation' ?></span>
            </div>
        </div>

        <!-- Card 3: Approved Reviews -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(16, 185, 129, 0.08); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['approved'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المعتمدة' : 'Approved' ?></span>
            </div>
        </div>

        <!-- Card 4: Rejected Reviews -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(220, 38, 38, 0.08); color: #DC2626; border: 1px solid rgba(220, 38, 38, 0.2);">
                <?= icon('x', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['rejected'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المرفوضة' : 'Rejected' ?></span>
            </div>
        </div>

        <!-- Card 5: Archived / Suspended Reviews -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(100, 116, 139, 0.08); color: #64748B; border: 1px solid rgba(100, 116, 139, 0.2);">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['archived'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المؤرشفة / المعلقة' : 'Archived / Hidden' ?></span>
            </div>
        </div>

        <!-- Card 6: Average Overall Rating (Truthful: Only if real records exist) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('star', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count">
                    <?php if ($counts['avg_rating'] !== null): ?>
                        <?= number_format((float)$counts['avg_rating'], 1) ?> <span style="font-size: 0.9rem; font-weight: 500; color: var(--admin-text-muted);">/ 5</span>
                    <?php else: ?>
                        <span style="font-size: 1.1rem; color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'غير متوفر' : 'N/A' ?></span>
                    <?php endif; ?>
                </span>
                <span class="metric-label"><?= $isRtl ? 'متوسط التقييم العام' : 'Average Rating' ?></span>
            </div>
        </div>
    </section>

    <!-- 4. Search & Filter Toolbar -->
    <section class="admin-filter-panel admin-toolbar-card" aria-label="<?= $isRtl ? 'شريط البحث والتصفية' : 'Search and Filters' ?>">
        <form method="GET" action="<?= base_url('website/admin/reviews/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
            <div class="admin-filter-grid toolbar-main-row">
                <!-- Wide Search Input -->
                <div class="admin-filter-search toolbar-search-box">
                    <span class="admin-filter-search-icon toolbar-search-icon">
                        <?= icon('search', 'icon-sm') ?>
                    </span>
                    <input 
                        type="search" 
                        name="search" 
                        class="admin-filter-search-input toolbar-search-input" 
                        value="<?= e($search) ?>" 
                        placeholder="<?= $isRtl ? 'البحث في المراجعات، المستخدمين، الحملات...' : 'Search reviews, users, campaigns...' ?>"
                        aria-label="<?= $isRtl ? 'البحث في المراجعات' : 'Search reviews' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- Filter Dropdowns Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Campaign Filter -->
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

                    <!-- Review Status Filter -->
                    <select name="status" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'حالة المراجعة' : 'Review Status' ?>">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الحالات' : 'All Statuses' ?></option>
                        <?php foreach ($statusMetadata as $sKey => $sMeta): ?>
                            <option value="<?= e($sKey) ?>" <?= $status === $sKey ? 'selected' : '' ?>>
                                <?= e($isRtl ? $sMeta['ar'] : $sMeta['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Rating Filter -->
                    <select name="rating" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'التقييم' : 'Rating' ?>">
                        <option value="all" <?= $rating === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة التقييمات' : 'All Ratings' ?></option>
                        <option value="5" <?= $rating === '5' ? 'selected' : '' ?>>5 <?= $isRtl ? 'نجوم (ممتاز)' : 'Stars (Excellent)' ?></option>
                        <option value="4" <?= $rating === '4' ? 'selected' : '' ?>>4 <?= $isRtl ? 'نجوم (جيد جداً)' : 'Stars (Very Good)' ?></option>
                        <option value="3" <?= $rating === '3' ? 'selected' : '' ?>>3 <?= $isRtl ? 'نجوم (متوسط)' : 'Stars (Average)' ?></option>
                        <option value="2" <?= $rating === '2' ? 'selected' : '' ?>>2 <?= $isRtl ? 'نجمتان (مقبول)' : 'Stars (Fair)' ?></option>
                        <option value="1" <?= $rating === '1' ? 'selected' : '' ?>>1 <?= $isRtl ? 'نجمة (ضعيف)' : 'Star (Poor)' ?></option>
                    </select>

                    <!-- Date Range Filter -->
                    <select name="date_range" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الفترة' : 'Date Range' ?>">
                        <?php foreach ($dateRangeLabels as $drKey => $drLbl): ?>
                            <option value="<?= e($drKey) ?>" <?= $dateRange === $drKey ? 'selected' : '' ?>>
                                <?= e($isRtl ? $drLbl['ar'] : $drLbl['en']) ?>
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
                            <a href="<?= base_url('website/admin/reviews/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 5. Reviews Table / Truthful Empty State Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول إدارة المراجعات والتقييمات' : 'Reviews & Ratings Table' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('message-square', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة المراجعات والتقييمات' : 'Reviews & Ratings' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= number_format($total) ?> <?= $isRtl ? 'مراجعة' : 'reviews' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($reviewRecords)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'المستخدم' : 'User' ?></th>
                                <th><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                                <th><?= $isRtl ? 'التقييم' : 'Rating' ?></th>
                                <th><?= $isRtl ? 'المراجعة' : 'Review' ?></th>
                                <th><?= $isRtl ? 'الحالة' : 'Status' ?></th>
                                <th><?= $isRtl ? 'تاريخ المراجعة' : 'Created Date' ?></th>
                                <th><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                                <th><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviewRecords as $item): ?>
                                <?php
                                    $userName = $item['user_name'] ?? ($isRtl ? 'مستخدم المنظومة' : 'Platform User');
                                    $userRole = $isRtl ? ($item['user_role_name_ar'] ?? 'حاج / زائر') : ($item['user_role_name_en'] ?? 'Pilgrim / Visitor');
                                    $userInitial = mb_substr($userName, 0, 1, 'UTF-8');
                                    
                                    $campName = $isRtl ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);
                                    $compName = $isRtl ? ($item['company_name_ar'] ?: $item['company_name_en']) : ($item['company_name_en'] ?: $item['company_name_ar']);
                                    
                                    $ratingVal = (int)($item['rating'] ?? 0);
                                    
                                    $revStatus = $item['status'] ?? 'pending_moderation';
                                    $statusMeta = $statusMetadata[$revStatus] ?? [
                                        'ar' => $revStatus,
                                        'en' => ucfirst(str_replace('_', ' ', $revStatus)),
                                        'class' => 'status-draft',
                                    ];

                                    $reviewTitle = trim((string)($item['review_title'] ?? ''));
                                    $reviewText = trim((string)($item['review_text'] ?? ''));
                                    $excerpt = mb_substr($reviewText, 0, 120, 'UTF-8');
                                    if (mb_strlen($reviewText, 'UTF-8') > 120) {
                                        $excerpt .= '...';
                                    }

                                    $createdDate = !empty($item['created_at']) ? date('Y-m-d', strtotime((string)$item['created_at'])) : '—';
                                    $updatedDate = !empty($item['updated_at']) ? date('Y-m-d', strtotime((string)$item['updated_at'])) : $createdDate;
                                    
                                    $currentUri = current_admin_uri();
                                ?>
                                <tr>
                                    <!-- User Column (Display Name + Initial + Role, NO Verified Pilgrim Claim) -->
                                    <td>
                                        <div class="review-user-cell">
                                            <div class="review-avatar-box" aria-hidden="true">
                                                <?= e($userInitial) ?>
                                            </div>
                                            <div class="review-user-info">
                                                <span class="review-user-name"><?= e($userName) ?></span>
                                                <span class="review-user-role"><?= e($userRole) ?></span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Campaign Column -->
                                    <td>
                                        <div class="campaign-title-wrap">
                                            <span style="font-weight: 600; font-size: 0.88rem; color: var(--admin-text-main);"><?= e($campName ?: '—') ?></span>
                                            <?php if (!empty($compName)): ?>
                                                <span style="font-size: 0.78rem; color: var(--admin-text-muted);"><?= e($compName) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($item['campaign_permit_number'])): ?>
                                                <span style="font-size: 0.75rem; color: var(--admin-text-muted); font-family: monospace;">#<?= e($item['campaign_permit_number']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Rating Column (Clean SVG Stars + Numeric) -->
                                    <td>
                                        <?php if ($ratingVal >= 1 && $ratingVal <= 5): ?>
                                            <div class="review-stars-cell" title="<?= $ratingVal ?> / 5">
                                                <div class="review-stars-group">
                                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                                        <span class="star-icon <?= $s <= $ratingVal ? 'is-filled' : 'is-empty' ?>">
                                                            <?= icon('star', 'icon-xs') ?>
                                                        </span>
                                                    <?php endfor; ?>
                                                </div>
                                                <span class="review-rating-num"><?= $ratingVal ?>/5</span>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size: 0.82rem; color: var(--admin-text-muted);">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Review Excerpt Column -->
                                    <td>
                                        <div class="review-text-cell">
                                            <?php if ($reviewTitle !== ''): ?>
                                                <span class="review-excerpt-title"><?= e($reviewTitle) ?></span>
                                            <?php endif; ?>
                                            <p class="review-excerpt-body"><?= e($excerpt) ?></p>
                                        </div>
                                    </td>

                                    <!-- Status Badge -->
                                    <td>
                                        <span class="status-pill <?= e($statusMeta['class']) ?>">
                                            <?= e($isRtl ? $statusMeta['ar'] : $statusMeta['en']) ?>
                                        </span>
                                    </td>

                                    <!-- Created Date -->
                                    <td>
                                        <span style="font-size: 0.82rem; color: var(--admin-text-muted); white-space: nowrap;">
                                            <?= e($createdDate) ?>
                                        </span>
                                    </td>

                                    <!-- Last Updated / Moderation Info -->
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 0.15rem;">
                                            <span style="font-size: 0.82rem; color: var(--admin-text-main); white-space: nowrap;">
                                                <?= e($updatedDate) ?>
                                            </span>
                                            <?php if (!empty($item['moderator_name'])): ?>
                                                <span style="font-size: 0.72rem; color: var(--admin-text-muted);">
                                                    <?= $isRtl ? 'المشرف: ' : 'Mod: ' ?><?= e($item['moderator_name']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Actions Column -->
                                    <td style="text-align: center;">
                                        <div class="admin-table-actions">
                                            <!-- View Details -->
                                            <a href="<?= base_url('website/admin/reviews/view.php?id=' . (int)$item['id']) ?>" class="admin-action-icon-btn admin-action-view" title="<?= $isRtl ? 'معاينة المراجعة الكاملة والتدقيق' : 'View full review' ?>" aria-label="<?= $isRtl ? 'معاينة المراجعة الكاملة والتدقيق' : 'View full review' ?>">
                                                <?= icon('eye', 'icon-xs') ?>
                                            </a>

                                            <!-- Moderation Quick Transition Buttons (Strict POST + CSRF) -->
                                            <?php if ($revStatus === 'pending_moderation'): ?>
                                                <!-- Approve Form -->
                                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline; margin: 0;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                                    <input type="hidden" name="target_status" value="approved">
                                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                                    <button type="submit" class="admin-action-icon-btn admin-action-approve" title="<?= $isRtl ? 'اعتماد ونشر المراجعة' : 'Approve review' ?>" aria-label="<?= $isRtl ? 'اعتماد ونشر المراجعة' : 'Approve review' ?>">
                                                        <?= icon('check', 'icon-xs') ?>
                                                    </button>
                                                </form>

                                                <!-- Reject Form -->
                                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline; margin: 0;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                                    <input type="hidden" name="target_status" value="rejected">
                                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                                    <button type="submit" class="admin-action-icon-btn admin-action-reject" title="<?= $isRtl ? 'رفض المراجعة' : 'Reject review' ?>" aria-label="<?= $isRtl ? 'رفض المراجعة' : 'Reject review' ?>">
                                                        <?= icon('x', 'icon-xs') ?>
                                                    </button>
                                                </form>

                                            <?php elseif ($revStatus === 'approved'): ?>
                                                <!-- Archive / Hide Form -->
                                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline; margin: 0;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                                    <input type="hidden" name="target_status" value="archived">
                                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                                    <button type="submit" class="admin-action-icon-btn admin-action-archive" title="<?= $isRtl ? 'أرشفة وإخفاء المراجعة' : 'Archive review' ?>" aria-label="<?= $isRtl ? 'أرشفة وإخفاء المراجعة' : 'Archive review' ?>">
                                                        <?= icon('layers', 'icon-xs') ?>
                                                    </button>
                                                </form>

                                            <?php else: ?>
                                                <!-- Reset to Pending Form -->
                                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline; margin: 0;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                                    <input type="hidden" name="target_status" value="pending_moderation">
                                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                                    <button type="submit" class="admin-action-icon-btn admin-action-view" title="<?= $isRtl ? 'إعادة لقيد المراجعة' : 'Reset to pending' ?>" aria-label="<?= $isRtl ? 'إعادة لقيد المراجعة' : 'Reset to pending' ?>">
                                                        <?= icon('refresh', 'icon-xs') ?>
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

                <!-- Server-Side Pagination Bar -->
                <?php if ($totalPages > 1): ?>
                    <div class="admin-pagination-container">
                        <div class="pagination-counter">
                            <?= $isRtl 
                                ? 'عرض ' . ((($page - 1) * $perPage) + 1) . ' إلى ' . min($total, $page * $perPage) . ' من إجمالي ' . number_format($total) . ' مراجعة'
                                : 'Showing ' . ((($page - 1) * $perPage) + 1) . ' to ' . min($total, $page * $perPage) . ' of ' . number_format($total) . ' reviews'
                            ?>
                        </div>

                        <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                            <!-- Previous Page -->
                            <a href="<?= reviewPaginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <!-- Page Numbers -->
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= reviewPaginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <a href="<?= reviewPaginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Truthful Zero-Data Empty State -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('message-square', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title"><?= $isRtl ? 'لا توجد مراجعات أو تقييمات حتى الآن.' : 'No reviews or ratings yet.' ?></h3>
                    <p class="empty-desc">
                        <?= $hasActiveFilters
                            ? ($isRtl ? 'لم يتم العثور على أية مراجعات تطابق معايير التصفية والبحث الحالية.' : 'No reviews matched the current search and filter criteria.')
                            : ($isRtl ? 'ستظهر هنا مراجعات المستخدمين عند توفر سجلات فعلية في النظام.' : 'User reviews will appear here once authentic records exist in the system.')
                        ?>
                    </p>
                    <?php if (!$isReviewsEnabled && !$hasActiveFilters): ?>
                        <div class="empty-notice-badge">
                            <?= icon('info', 'icon-xs') ?>
                            <span><?= $isRtl ? 'ميزة المراجعات العامة غير مفعّلة حاليًا.' : 'Public reviews feature is currently disabled.' ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($hasActiveFilters): ?>
                        <div style="margin-top: 1rem;">
                            <a href="<?= base_url('website/admin/reviews/index.php') ?>" class="admin-btn admin-btn-outline">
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
