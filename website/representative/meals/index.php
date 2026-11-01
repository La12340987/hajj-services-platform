<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Meals & Catering Management
 * 
 * Secure management of representative-owned campaign meal records:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership enforcement across all queries & mutations (IDOR prevention)
 * - 4 real KPI cards derived dynamically from campaign_meals (Total, Breakfast, Lunch, Dinner)
 * - Search, Campaign, Meal Type, and Serving Style server-side filters
 * - Real meals catalog with lifecycle-aware View, Edit, and Delete actions
 * - Single source of truth with Campaign Wizard Step 4
 * - Light/Dark theme and RTL/LTR support matching Representative Portal shell
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeMealsRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'meals';
$siteTitle = $isRtl ? 'الوجبات والإعاشة | بوابة ممثل الحملة' : 'Meals & Catering | Representative Portal';

$mealsRepo = new RepresentativeMealsRepository();

// Handle Delete POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('meals_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
    } else {
        $mealId = (int)($_POST['meal_id'] ?? 0);
        $delResult = $mealsRepo->deleteMeal($mealId, $repUserId);
        Session::set('meals_flash', [
            'type'       => $delResult['success'] ? 'success' : 'error',
            'message_ar' => $delResult['message'],
            'message_en' => $delResult['message'],
        ]);
    }
    header('Location: ' . base_url('website/representative/meals/index.php'));
    exit;
}

// Flash feedback message
$flash = Session::get('meals_flash');
if ($flash) {
    Session::remove('meals_flash');
}

// 1. Load Representative Campaigns & Meal Types for Filters
$allRepCampaigns = $mealsRepo->getRepresentativeCampaigns($repUserId, false);
$editableCampaigns = $mealsRepo->getRepresentativeCampaigns($repUserId, true);
$mealTypes = $mealsRepo->getMealTypes();

$hasCampaigns = !empty($allRepCampaigns);
$canAddMeal = !empty($editableCampaigns);

// 2. Resolve Filters & Pagination
$search = trim((string)($_GET['search'] ?? ''));
$filterCampId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
$filterTypeId = !empty($_GET['meal_type_id']) ? (int)$_GET['meal_type_id'] : null;
$filterCategory = !empty($_GET['meal_category']) && in_array($_GET['meal_category'], ['packaged', 'fresh_buffet', 'snack_box', 'other'], true)
    ? (string)$_GET['meal_category'] 
    : null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'        => $search,
    'campaign_id'   => $filterCampId,
    'meal_type_id'  => $filterTypeId,
    'meal_category' => $filterCategory,
];

$hasActiveFilters = ($search !== '' || !empty($filterCampId) || !empty($filterTypeId) || !empty($filterCategory));

// 3. Retrieve Authentic Real Data
$kpis = $mealsRepo->getRepresentativeMealsKpis($repUserId);
$pagination = $mealsRepo->getPaginatedMeals($repUserId, $filters, $page, $perPage);

$mealRecords = $pagination['items'];
$totalRecords = $pagination['total'];
$totalPages = $pagination['total_pages'];

// Helper to preserve filters in pagination URLs
$buildQuery = function(int $targetPage) use ($filters): string {
    $params = array_filter($filters, fn($v) => $v !== null && $v !== '');
    $params['page'] = $targetPage;
    return '?' . http_build_query($params);
};

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Breadcrumb & Compact Page Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('utensils', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة خدمات الوجبات والإعاشة المرتبطة بحملاتك طوال رحلة الحج.' 
                    : 'Manage meal and catering services linked to your campaigns throughout the Hajj journey.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <?php if ($canAddMeal): ?>
                <a href="<?= base_url('website/representative/meals/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة خدمة وجبات' : 'Add Meal Service' ?></span>
                </a>
            <?php else: ?>
                <button type="button" class="admin-btn admin-btn-primary" disabled style="opacity: 0.6; cursor: not-allowed;" title="<?= $isRtl ? 'لا توجد حملة قابلة للتعديل حالياً لإضافة خدمات الوجبات.' : 'No editable campaigns currently available to add meal services.' ?>">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة خدمة وجبات' : 'Add Meal Service' ?></span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Helper Notice when representative has campaigns but none are currently editable -->
    <?php if ($hasCampaigns && !$canAddMeal): ?>
        <div class="wizard-trust-notice" style="margin-bottom: 1.25rem;">
            <div class="wizard-trust-icon">
                <?= icon('info', 'icon-sm') ?>
            </div>
            <p class="wizard-trust-text">
                <strong><?= $isRtl ? 'تنبيه بشأن الصلاحيات:' : 'Lifecycle Notice:' ?></strong>
                <?= $isRtl 
                    ? 'لا توجد حملة قابلة للتعديل حالياً لإضافة خدمات الوجبات. التعديل والإضافة متاحان فقط للحملات في حالة (مسودة) أو (مطلوب تعديلات).' 
                    : 'No editable campaigns currently available to add meal services. Modifications are restricted to drafts or campaigns with requested changes.' ?>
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
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات الوجبات والإعاشة' : 'Meals & Catering Metrics' ?>">
        <!-- Card 1: Total Meal Services -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('utensils', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي خدمات الوجبات' : 'Total Meal Services' ?></span>
            </div>
        </div>

        <!-- Card 2: Breakfast (breakfast) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['breakfast'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الإفطار' : 'Breakfast' ?></span>
            </div>
        </div>

        <!-- Card 3: Lunch (lunch) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['lunch'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الغداء' : 'Lunch' ?></span>
            </div>
        </div>

        <!-- Card 4: Dinner (dinner) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('tag', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['dinner'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'العشاء' : 'Dinner' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Compact Filter Toolbar -->
    <section class="admin-card" style="margin-bottom: 1.5rem; padding: 1.25rem;">
        <form method="GET" action="<?= base_url('website/representative/meals/index.php') ?>" class="admin-filter-toolbar" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
            <!-- Wide Search -->
            <div style="flex: 2; min-width: 240px;">
                <label class="admin-form-label" for="search"><?= $isRtl ? 'البحث' : 'Search' ?></label>
                <div class="input-with-icon" style="position: relative;">
                    <input type="text" name="search" id="search" class="admin-form-input" 
                           placeholder="<?= $isRtl ? 'البحث باسم الحملة أو تفاصيل الوجبة...' : 'Search by campaign or meal details...' ?>" 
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

            <!-- Meal Type Dropdown -->
            <div style="flex: 1.2; min-width: 170px;">
                <label class="admin-form-label" for="meal_type_id"><?= $isRtl ? 'نوع الوجبة' : 'Meal Type' ?></label>
                <select name="meal_type_id" id="meal_type_id" class="admin-form-select" style="width: 100%; height: 48px; border-radius: var(--radius-md);">
                    <option value=""><?= $isRtl ? 'جميع الأنواع' : 'All Meal Types' ?></option>
                    <?php foreach ($mealTypes as $mt): ?>
                        <option value="<?= (int)$mt['id'] ?>" <?= $filterTypeId === (int)$mt['id'] ? 'selected' : '' ?>>
                            <?= e($isRtl ? $mt['name_ar'] : $mt['name_en']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Serving Style / Category Dropdown -->
            <div style="flex: 1.2; min-width: 170px;">
                <label class="admin-form-label" for="meal_category"><?= $isRtl ? 'طريقة التقديم' : 'Serving Style' ?></label>
                <select name="meal_category" id="meal_category" class="admin-form-select" style="width: 100%; height: 48px; border-radius: var(--radius-md);">
                    <option value="all"><?= $isRtl ? 'جميع طرق التقديم' : 'All Serving Styles' ?></option>
                    <option value="fresh_buffet" <?= $filterCategory === 'fresh_buffet' ? 'selected' : '' ?>>
                        <?= $isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Buffet' ?>
                    </option>
                    <option value="packaged" <?= $filterCategory === 'packaged' ? 'selected' : '' ?>>
                        <?= $isRtl ? 'وجبات مغلفة' : 'Packaged Meals' ?>
                    </option>
                    <option value="snack_box" <?= $filterCategory === 'snack_box' ? 'selected' : '' ?>>
                        <?= $isRtl ? 'صندوق وجبة خفيفة' : 'Snack Box' ?>
                    </option>
                    <option value="other" <?= $filterCategory === 'other' ? 'selected' : '' ?>>
                        <?= $isRtl ? 'أخرى' : 'Other' ?>
                    </option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="submit" class="admin-btn admin-btn-primary" style="height: 48px; min-width: 100px;">
                    <?= icon('search', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                </button>

                <?php if ($hasActiveFilters): ?>
                    <a href="<?= base_url('website/representative/meals/index.php') ?>" class="admin-btn admin-btn-outline" style="height: 48px;" title="<?= $isRtl ? 'مسح التصفية' : 'Reset Filters' ?>">
                        <?= icon('refresh-cw', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- 4. Primary Card: Meals & Catering Records -->
    <section class="admin-card">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--admin-border-subtle);">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald);">
                    <?= icon('utensils', 'icon-xs') ?>
                </div>
                <div>
                    <h2 class="admin-card-title" style="margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                        <?= $isRtl ? 'سجل الوجبات والإعاشة' : 'Meals & Catering Records' ?>
                    </h2>
                </div>
            </div>
            <div>
                <span class="badge" style="background: var(--admin-bg-alt); color: var(--admin-text-main); font-weight: 700; border: 1px solid var(--admin-border-subtle); padding: 0.35rem 0.75rem; border-radius: 9999px;">
                    <?= number_format($totalRecords) ?> <?= $isRtl ? 'سجل' : 'records' ?>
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
                    <?= $isRtl ? 'لا توجد حملات متاحة لإضافة خدمات الوجبات.' : 'No campaigns available to add meals.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); max-width: 460px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'أنشئ حملة أولاً ثم أضف خدمات الوجبات والإعاشة المرتبطة بها.' 
                        : 'Create a campaign first, then add the meal and catering services attached to it.' ?>
                </p>
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء مسودة حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
            </div>

        <?php elseif (empty($mealRecords) && $hasActiveFilters): ?>
            <!-- Empty State: Filter Returned No Match -->
            <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--admin-bg-alt); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                    <?= icon('search', 'icon-md') ?>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد خدمات وجبات مطابقة لمعايير البحث.' : 'No meal records match the selected filters.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); margin: 0 auto 1.25rem; font-size: 0.9rem;">
                    <?= $isRtl ? 'جرّب تعديل كلمات البحث أو اختيار نوع وجبة أو حملة مختلفة.' : 'Try adjusting search terms or selecting a different campaign/meal type.' ?>
                </p>
                <a href="<?= base_url('website/representative/meals/index.php') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('refresh-cw', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                </a>
            </div>

        <?php elseif (empty($mealRecords)): ?>
            <!-- Empty State: Campaigns exist but zero meals added yet -->
            <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <?= icon('utensils', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لم تتم إضافة خدمات وجبات لحملاتك حتى الآن.' : 'No meal services added to your campaigns yet.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); max-width: 480px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'أضف مواصفات الوجبات (إفطار، غداء، عشاء) وطرق التقديم لربطها بالحملات ورفع تصنيف الجودة والخدمات.' 
                        : 'Add meal specifications (breakfast, lunch, dinner) and serving styles to link them to your campaigns.' ?>
                </p>
                <?php if ($canAddMeal): ?>
                    <a href="<?= base_url('website/representative/meals/create.php') ?>" class="admin-btn admin-btn-primary">
                        <?= icon('plus', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إضافة خدمة وجبات' : 'Add Meal Service' ?></span>
                    </a>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- Data Table: Meals & Catering -->
            <div class="admin-table-responsive" style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col" style="min-width: 170px;"><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                            <th scope="col" style="min-width: 120px;"><?= $isRtl ? 'نوع الوجبة' : 'Meal Type' ?></th>
                            <th scope="col" style="min-width: 170px;"><?= $isRtl ? 'اسم / وصف الوجبة' : 'Meal Name / Description' ?></th>
                            <th scope="col" style="min-width: 140px;"><?= $isRtl ? 'طريقة التقديم' : 'Serving Style' ?></th>
                            <th scope="col" style="min-width: 160px;"><?= $isRtl ? 'التوقيت / التفاصيل' : 'Timing / Details' ?></th>
                            <th scope="col" style="min-width: 110px;"><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                            <th scope="col" style="min-width: 110px; text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mealRecords as $record): ?>
                            <?php 
                                $campName = $isRtl 
                                    ? ($record['campaign_name_ar'] ?: $record['campaign_name_en']) 
                                    : ($record['campaign_name_en'] ?: $record['campaign_name_ar']);
                                
                                $mealName = $isRtl 
                                    ? ($record['meal_name_ar'] ?: $record['meal_name_en']) 
                                    : ($record['meal_name_en'] ?: $record['meal_name_ar']);

                                $mealType = $isRtl 
                                    ? ($record['meal_type_name_ar'] ?? '-') 
                                    : ($record['meal_type_name_en'] ?? '-');

                                $categoryLabel = match($record['meal_category']) {
                                    'packaged'     => ($isRtl ? 'وجبات مغلفة' : 'Packaged'),
                                    'fresh_buffet' => ($isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Buffet'),
                                    'snack_box'    => ($isRtl ? 'صندوق وجبة خفيفة' : 'Snack Box'),
                                    default        => ($isRtl ? 'أخرى' : 'Other'),
                                };

                                $categoryBadgeStyle = match($record['meal_category']) {
                                    'fresh_buffet' => 'background: rgba(16, 185, 129, 0.12); color: #047857;',
                                    'packaged'     => 'background: rgba(59, 130, 246, 0.12); color: #1d4ed8;',
                                    'snack_box'    => 'background: rgba(245, 158, 11, 0.12); color: #b45309;',
                                    default        => 'background: var(--admin-bg-alt); color: var(--admin-text-muted);',
                                };

                                $typeBadgeStyle = match($record['meal_type_code']) {
                                    'breakfast'   => 'background: rgba(245, 158, 11, 0.12); color: #b45309;',
                                    'lunch'       => 'background: rgba(59, 130, 246, 0.12); color: #1d4ed8;',
                                    'dinner'      => 'background: rgba(16, 185, 129, 0.12); color: #047857;',
                                    default       => 'background: rgba(139, 92, 246, 0.12); color: #6d28d9;',
                                };

                                $timingText = !empty($record['serving_time']) ? $record['serving_time'] : ($isRtl ? 'غير متوفر' : 'Not available');
                                $dietText = !empty($record['dietary_notes']) ? $record['dietary_notes'] : null;

                                $updatedDate = !empty($record['updated_at']) 
                                    ? date('Y-m-d', strtotime($record['updated_at'])) 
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

                                <!-- Meal Type -->
                                <td>
                                    <span class="badge" style="<?= $typeBadgeStyle ?> font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 9999px; font-size: 0.82rem;">
                                        <?= e($mealType) ?>
                                    </span>
                                </td>

                                <!-- Meal Name / Description -->
                                <td>
                                    <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem;">
                                        <?= e($mealName) ?>
                                    </div>
                                    <?php if (!empty($record['included_in_price'])): ?>
                                        <div style="font-size: 0.78rem; color: #047857; margin-top: 2px; display: flex; align-items: center; gap: 0.25rem;">
                                            <?= icon('check', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'مشمول في السعر' : 'Included in price' ?></span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Serving Style -->
                                <td>
                                    <span class="badge" style="<?= $categoryBadgeStyle ?> font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 9999px; font-size: 0.82rem;">
                                        <?= e($categoryLabel) ?>
                                    </span>
                                </td>

                                <!-- Timing / Details -->
                                <td>
                                    <div style="font-size: 0.88rem; color: var(--admin-text-main); font-weight: 600;">
                                        <?= e($timingText) ?>
                                    </div>
                                    <?php if ($dietText): ?>
                                        <div style="font-size: 0.78rem; color: var(--admin-text-muted); margin-top: 2px;" title="<?= e($dietText) ?>">
                                            <?= e(mb_strimwidth($dietText, 0, 32, '...')) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Last Updated -->
                                <td>
                                    <span style="font-size: 0.85rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                        <?= e($updatedDate) ?>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center;">
                                        <!-- View -->
                                        <a href="<?= base_url('website/representative/meals/view.php?id=' . (int)$record['id']) ?>" 
                                           class="admin-btn admin-btn-outline" 
                                           style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                           title="<?= $isRtl ? 'عرض خدمة الوجبات' : 'View Meal Service' ?>"
                                           aria-label="<?= $isRtl ? 'عرض خدمة الوجبات' : 'View Meal Service' ?>">
                                            <?= icon('eye', 'icon-xs') ?>
                                        </a>

                                        <!-- Edit (Lifecycle-aware: editable campaigns only) -->
                                        <?php if ($isEditable): ?>
                                            <a href="<?= base_url('website/representative/meals/edit.php?id=' . (int)$record['id']) ?>" 
                                               class="admin-btn admin-btn-outline" 
                                               style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm);" 
                                               title="<?= $isRtl ? 'تعديل خدمة الوجبات' : 'Edit Meal Service' ?>"
                                               aria-label="<?= $isRtl ? 'تعديل خدمة الوجبات' : 'Edit Meal Service' ?>">
                                                <?= icon('edit-3', 'icon-xs') ?>
                                            </a>

                                            <!-- Delete Button triggering modal -->
                                            <button type="button" 
                                                    class="admin-btn admin-btn-outline btn-delete-meal" 
                                                    data-id="<?= (int)$record['id'] ?>" 
                                                    data-name="<?= e($mealName) ?>"
                                                    style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); color: #dc2626; border-color: rgba(220, 38, 38, 0.25);" 
                                                    title="<?= $isRtl ? 'حذف خدمة الوجبات' : 'Delete Meal Service' ?>"
                                                    aria-label="<?= $isRtl ? 'حذف خدمة الوجبات' : 'Delete Meal Service' ?>">
                                                <?= icon('trash-2', 'icon-xs') ?>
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
                            <a href="<?= base_url('website/representative/meals/index.php' . $buildQuery($page - 1)) ?>" class="admin-btn admin-btn-outline" style="padding: 0.4rem 0.75rem; height: 36px;">
                                <?= $isRtl ? 'السابق' : 'Previous' ?>
                            </a>
                        <?php endif; ?>

                        <!-- Page Numbers -->
                        <?php 
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            for ($p = $startPage; $p <= $endPage; $p++): 
                        ?>
                            <a href="<?= base_url('website/representative/meals/index.php' . $buildQuery($p)) ?>" 
                               class="admin-btn <?= $p === $page ? 'admin-btn-primary' : 'admin-btn-outline' ?>" 
                               style="width: 36px; height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center;">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>

                        <!-- Next Page -->
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= base_url('website/representative/meals/index.php' . $buildQuery($page + 1)) ?>" class="admin-btn admin-btn-outline" style="padding: 0.4rem 0.75rem; height: 36px;">
                                <?= $isRtl ? 'التالي' : 'Next' ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </section>
</div>

<!-- Deletion Confirmation Modal -->
<div id="deleteModal" class="admin-modal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.5); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="admin-modal-content" style="background: var(--admin-card-bg); max-width: 440px; width: 100%; border-radius: var(--radius-lg); padding: 2rem; border: 1px solid var(--admin-border-subtle); box-shadow: var(--shadow-xl); text-align: center;">
        <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(220, 38, 38, 0.12); color: #dc2626; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
            <?= icon('trash-2', 'icon-md') ?>
        </div>
        <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
            <?= $isRtl ? 'تأكيد حذف خدمة الوجبات' : 'Confirm Meal Deletion' ?>
        </h3>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem; margin: 0 0 1.5rem; line-height: 1.5;">
            <?= $isRtl 
                ? 'هل أنت متأكد من رغبتك في حذف خدمة الوجبات: ' 
                : 'Are you sure you want to delete meal service: ' ?>
            <strong id="deleteMealName" style="color: var(--admin-text-title);"></strong>؟
        </p>

        <form method="POST" action="<?= base_url('website/representative/meals/index.php') ?>" id="deleteMealForm">
            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="meal_id" id="deleteMealId" value="">

            <div style="display: flex; gap: 0.75rem; justify-content: center;">
                <button type="button" class="admin-btn admin-btn-outline" id="btnCancelDelete" style="min-width: 100px;">
                    <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                </button>
                <button type="submit" class="admin-btn" style="min-width: 120px; background: #dc2626; color: #fff; border: 1px solid #dc2626;">
                    <?= icon('trash-2', 'icon-xs') ?>
                    <span><?= $isRtl ? 'نعم، احذف' : 'Yes, Delete' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('deleteModal');
    var mealIdInput = document.getElementById('deleteMealId');
    var mealNameEl = document.getElementById('deleteMealName');
    var cancelBtn = document.getElementById('btnCancelDelete');

    document.querySelectorAll('.btn-delete-meal').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name');
            mealIdInput.value = id;
            mealNameEl.textContent = name;
            modal.style.display = 'flex';
        });
    });

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }

    window.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
