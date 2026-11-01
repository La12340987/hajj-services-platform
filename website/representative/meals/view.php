<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: View Meal Details
 * 
 * View-only inspection of representative-owned meal records.
 * Accessible across all campaign lifecycle states (draft, submitted, under_review, approved, published).
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeMealsRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$mealId = (int)($_GET['id'] ?? 0);
if ($mealId <= 0) {
    header('Location: ' . base_url('website/representative/meals/index.php'));
    exit;
}

$mealsRepo = new RepresentativeMealsRepository();
$meal = $mealsRepo->getMealByIdAndRep($mealId, $repUserId);

if (!$meal) {
    Session::set('meals_flash', [
        'type'       => 'error',
        'message_ar' => 'سجل الوجبة غير موجود أو لا تملك صلاحية الوصول إليه.',
        'message_en' => 'Meal record not found or access denied.',
    ]);
    header('Location: ' . base_url('website/representative/meals/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'meals';
$siteTitle = $isRtl ? 'تفاصيل خدمة الوجبات | بوابة ممثل الحملة' : 'Meal Service Details | Representative Portal';

$campName = $isRtl 
    ? ($meal['campaign_name_ar'] ?: $meal['campaign_name_en']) 
    : ($meal['campaign_name_en'] ?: $meal['campaign_name_ar']);

$mealName = $isRtl 
    ? ($meal['meal_name_ar'] ?: $meal['meal_name_en']) 
    : ($meal['meal_name_en'] ?: $meal['meal_name_ar']);

$mealType = $isRtl 
    ? ($meal['meal_type_name_ar'] ?? '-') 
    : ($meal['meal_type_name_en'] ?? '-');

$status = $meal['submission_status'] ?? $meal['visibility_status'] ?? 'draft';
$badgeClass = match($status) {
    'published'         => 'status-published',
    'approved'          => 'status-published',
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

$categoryLabel = match($meal['meal_category']) {
    'packaged'     => ($isRtl ? 'وجبات مغلفة مجهزة' : 'Packaged Prepared Meals'),
    'fresh_buffet' => ($isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Hot Buffet'),
    'snack_box'    => ($isRtl ? 'صندوق وجبة خفيفة' : 'Snack Box'),
    default        => ($isRtl ? 'أخرى' : 'Other'),
};

$typeBadgeStyle = match($meal['meal_type_code']) {
    'breakfast'   => 'background: rgba(245, 158, 11, 0.12); color: #b45309;',
    'lunch'       => 'background: rgba(59, 130, 246, 0.12); color: #1d4ed8;',
    'dinner'      => 'background: rgba(16, 185, 129, 0.12); color: #047857;',
    default       => 'background: rgba(139, 92, 246, 0.12); color: #6d28d9;',
};

$createdAt = !empty($meal['created_at']) ? date('Y-m-d H:i', strtotime($meal['created_at'])) : '-';
$updatedAt = !empty($meal['updated_at']) ? date('Y-m-d H:i', strtotime($meal['updated_at'])) : '-';

$isEditable = !empty($meal['is_editable']);

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/representative/meals/index.php') ?>"><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= e($mealName) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('utensils', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($mealName) ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'تفاصيل ومواصفات خدمة الوجبات المعتمدة للحملة.' : 'Full specifications and catering details for campaign meal service.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <?php if ($isEditable): ?>
                <a href="<?= base_url('website/representative/meals/edit.php?id=' . $mealId) ?>" class="admin-btn admin-btn-primary">
                    <?= icon('edit-3', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تعديل خدمة الوجبات' : 'Edit Meal Service' ?></span>
                </a>
            <?php endif; ?>
            <a href="<?= base_url('website/representative/meals/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Meals' ?></span>
            </a>
        </div>
    </header>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Left / Main Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Card 1: Meal Specifications -->
            <section class="admin-card" style="padding: 1.75rem;">
                <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('utensils', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مواصفات وتصنيف الوجبة' : 'Meal Specifications & Classification' ?></span>
                </h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'نوع الوجبة' : 'Meal Type' ?>
                        </div>
                        <span class="badge" style="<?= $typeBadgeStyle ?> font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 9999px; font-size: 0.88rem;">
                            <?= e($mealType) ?>
                        </span>
                    </div>

                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'طريقة التقديم' : 'Serving Style' ?>
                        </div>
                        <span class="badge" style="background: var(--admin-emerald-subtle); color: var(--admin-emerald); font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 9999px; font-size: 0.88rem;">
                            <?= e($categoryLabel) ?>
                        </span>
                    </div>

                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'الشمول في سعر الباقة' : 'Package Inclusion' ?>
                        </div>
                        <?php if (!empty($meal['included_in_price'])): ?>
                            <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #047857; font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 9999px; font-size: 0.88rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <?= icon('check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'مشمولة بالكامل' : 'Fully Included' ?></span>
                            </span>
                        <?php else: ?>
                            <span class="badge" style="background: rgba(245, 158, 11, 0.12); color: #b45309; font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 9999px; font-size: 0.88rem;">
                                <?= $isRtl ? 'غير مشمولة / اختيارية' : 'Optional / Not Included' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'اسم الوجبة (عربي)' : 'Meal Name (Arabic)' ?>
                        </div>
                        <div style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= e($meal['meal_name_ar']) ?>
                        </div>
                    </div>

                    <?php if (!empty($meal['meal_name_en']) && $meal['meal_name_en'] !== $meal['meal_name_ar']): ?>
                        <div>
                            <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'اسم الوجبة (إنجليزي)' : 'Meal Name (English)' ?>
                            </div>
                            <div style="font-size: 1.05rem; font-weight: 700; color: var(--admin-text-title);">
                                <?= e($meal['meal_name_en']) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Card 2: Schedule & Dietary Details -->
            <section class="admin-card" style="padding: 1.75rem;">
                <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('clock', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مواعيد التقديم والأنظمة الغذائية' : 'Serving Times & Dietary Options' ?></span>
                </h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem;">
                    <div style="padding: 1.25rem; border-radius: var(--radius-md); background: var(--admin-bg-alt); border: 1px solid var(--admin-border-subtle);">
                        <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); text-transform: uppercase; margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'نافذة وقت التقديم' : 'Serving Time Window' ?>
                        </div>
                        <div style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= !empty($meal['serving_time']) ? e($meal['serving_time']) : ($isRtl ? 'غير محدد' : 'Unspecified') ?>
                        </div>
                    </div>

                    <div style="padding: 1.25rem; border-radius: var(--radius-md); background: var(--admin-bg-alt); border: 1px solid var(--admin-border-subtle);">
                        <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); text-transform: uppercase; margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'أيام التوفر خلال الموسم' : 'Available Days' ?>
                        </div>
                        <div style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= !empty($meal['days_available']) ? e($meal['days_available']) : ($isRtl ? 'طوال الموسم' : 'All season') ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($meal['dietary_notes'])): ?>
                    <div style="margin-top: 1.25rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: rgba(59, 130, 246, 0.06); border: 1px solid rgba(59, 130, 246, 0.2);">
                        <div style="font-size: 0.85rem; font-weight: 700; color: #1d4ed8; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                            <?= icon('check-circle', 'icon-xs') ?>
                            <span><?= $isRtl ? 'الخيارات والأنظمة الغذائية الخاصة المتوفرة:' : 'Special Dietary Options Provided:' ?></span>
                        </div>
                        <div style="font-size: 0.95rem; color: var(--admin-text-main); font-weight: 600;">
                            <?= e($meal['dietary_notes']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Card 3: Service Notes & Menu Details -->
            <?php if (!empty($meal['notes_ar'])): ?>
                <section class="admin-card" style="padding: 1.75rem;">
                    <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('file-text', 'icon-xs') ?>
                        <span><?= $isRtl ? 'ملاحظات وتفاصيل قائمة الطعام' : 'Menu & Service Notes' ?></span>
                    </h2>
                    <div style="font-size: 0.95rem; line-height: 1.7; color: var(--admin-text-main); white-space: pre-line; background: var(--admin-bg-alt); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle);">
                        <?= e($meal['notes_ar']) ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <!-- Right / Sidebar Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Linked Campaign Card -->
            <section class="admin-card" style="padding: 1.5rem;">
                <h3 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('campaigns', 'icon-xs') ?>
                    <span><?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?></span>
                </h3>

                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'اسم الحملة' : 'Campaign Name' ?>
                    </div>
                    <div style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title);">
                        <?= e($campName) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--admin-text-muted); margin-top: 0.2rem;">
                        <?= $isRtl ? 'موسم حج:' : 'Season:' ?> <?= e((string)$meal['season_year']) ?>
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'حالة الحملة' : 'Campaign Status' ?>
                    </div>
                    <span class="status-badge <?= $badgeClass ?>">
                        <?= $badgeLabel ?>
                    </span>
                </div>

                <div style="padding-top: 0.75rem; border-top: 1px solid var(--admin-border-subtle);">
                    <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="admin-btn admin-btn-outline" style="width: 100%; justify-content: center; font-size: 0.85rem;">
                        <?= icon('external-link', 'icon-xs') ?>
                        <span><?= $isRtl ? 'عرض ملف الحملة' : 'View Campaign' ?></span>
                    </a>
                </div>
            </section>

            <!-- Metadata Card -->
            <section class="admin-card" style="padding: 1.5rem;">
                <h3 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('info', 'icon-xs') ?>
                    <span><?= $isRtl ? 'بيانات السجل' : 'Record Metadata' ?></span>
                </h3>

                <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
                    <div style="display: flex; justify-content: space-between; color: var(--admin-text-muted);">
                        <span><?= $isRtl ? 'تاريخ الإنشاء:' : 'Created At:' ?></span>
                        <span style="font-weight: 600; color: var(--admin-text-main);"><?= e($createdAt) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: var(--admin-text-muted);">
                        <span><?= $isRtl ? 'آخر تحديث:' : 'Updated At:' ?></span>
                        <span style="font-weight: 600; color: var(--admin-text-main);"><?= e($updatedAt) ?></span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
