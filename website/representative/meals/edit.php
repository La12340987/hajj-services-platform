<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Edit Meal Service
 * 
 * Secure edit workflow for representative-owned campaign meals.
 * Strictly verifies ownership and campaign editability (draft, changes_requested).
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 2) . '/includes/media_manager.php';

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

if (empty($meal['is_editable'])) {
    Session::set('meals_flash', [
        'type'       => 'error',
        'message_ar' => 'لا يمكن تعديل خدمة الوجبات لأن الحملة المرتبطة بها ليست في حالة قابلة للتعديل.',
        'message_en' => 'Cannot edit meal: the associated campaign is not in an editable state.',
    ]);
    header('Location: ' . base_url('website/representative/meals/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'meals';
$siteTitle = $isRtl ? 'تعديل خدمة الوجبات | بوابة ممثل الحملة' : 'Edit Meal Service | Representative Portal';

$mealTypes = $mealsRepo->getMealTypes();

$errors = [];
$formData = [
    'meal_type_id'      => (int)$meal['meal_type_id'],
    'meal_category'     => (string)$meal['meal_category'],
    'meal_name_ar'      => (string)$meal['meal_name_ar'],
    'meal_name_en'      => (string)($meal['meal_name_en'] ?? ''),
    'serving_time'      => (string)($meal['serving_time'] ?? ''),
    'days_available'    => (string)($meal['days_available'] ?? ''),
    'dietary_notes'     => (string)($meal['dietary_notes'] ?? ''),
    'included_in_price' => !empty($meal['included_in_price']) ? '1' : '0',
    'notes_ar'          => (string)($meal['notes_ar'] ?? ''),
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl 
            ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' 
            : 'Security token expired. Please try again.';
    } else {
        $formData['meal_type_id'] = (int)($_POST['meal_type_id'] ?? 0);
        $formData['meal_category'] = trim((string)($_POST['meal_category'] ?? 'fresh_buffet'));
        $formData['meal_name_ar'] = trim((string)($_POST['meal_name_ar'] ?? ''));
        $formData['meal_name_en'] = trim((string)($_POST['meal_name_en'] ?? ''));
        $formData['serving_time'] = trim((string)($_POST['serving_time'] ?? ''));
        $formData['days_available'] = trim((string)($_POST['days_available'] ?? ''));
        $formData['dietary_notes'] = trim((string)($_POST['dietary_notes'] ?? ''));
        $formData['included_in_price'] = isset($_POST['included_in_price']) ? '1' : '0';
        $formData['notes_ar'] = trim((string)($_POST['notes_ar'] ?? ''));

        // Validation: Meal Type
        if ($formData['meal_type_id'] <= 0) {
            $errors['meal_type_id'] = $isRtl ? 'يرجى اختيار نوع الوجبة.' : 'Please select a meal type.';
        }

        // Validation: Meal Category
        $allowedCats = ['packaged', 'fresh_buffet', 'snack_box', 'other'];
        if (!in_array($formData['meal_category'], $allowedCats, true)) {
            $errors['meal_category'] = $isRtl ? 'طريقة التقديم المحددة غير صالحة.' : 'Invalid serving style.';
        }

        // Validation: Meal Name
        if ($formData['meal_name_ar'] === '') {
            $errors['meal_name_ar'] = $isRtl ? 'اسم أو وصف الوجبة بالعربية مطلوب.' : 'Meal name in Arabic is required.';
        }

        if (empty($errors)) {
            $repoData = [
                'meal_type_id'      => $formData['meal_type_id'],
                'meal_category'     => $formData['meal_category'],
                'meal_name_ar'      => $formData['meal_name_ar'],
                'meal_name_en'      => $formData['meal_name_en'] !== '' ? $formData['meal_name_en'] : $formData['meal_name_ar'],
                'serving_time'      => $formData['serving_time'] ?: null,
                'days_available'    => $formData['days_available'] ?: null,
                'dietary_notes'     => $formData['dietary_notes'] ?: null,
                'included_in_price' => $formData['included_in_price'] === '1',
                'notes_ar'          => $formData['notes_ar'] ?: null,
            ];

            $updateRes = $mealsRepo->updateMeal($mealId, $repUserId, $repoData);

            if ($updateRes['success']) {
                Session::set('meals_flash', [
                    'type'       => 'success',
                    'message_ar' => $updateRes['message'],
                    'message_en' => $updateRes['message'],
                ]);
                header('Location: ' . base_url('website/representative/meals/index.php'));
                exit;
            } else {
                $errors['general'] = $updateRes['message'];
            }
        }
    }
}

$campName = $isRtl 
    ? ($meal['campaign_name_ar'] ?: $meal['campaign_name_en']) 
    : ($meal['campaign_name_en'] ?: $meal['campaign_name_ar']);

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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تعديل خدمة الوجبات' : 'Edit Meal Service' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('edit-3', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'تعديل خدمة الوجبات' : 'Edit Meal Service' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'تعديل مواصفات الوجبات وتفاصيل التقديم للحملة: ' . e($campName) 
                    : 'Modify meal specifications and serving details for campaign: ' . e($campName) ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/meals/view.php?id=' . $mealId) ?>" class="admin-btn admin-btn-outline">
                <?= icon('eye', 'icon-xs') ?>
                <span><?= $isRtl ? 'عرض التفاصيل' : 'View Details' ?></span>
            </a>
            <a href="<?= base_url('website/representative/meals/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Meals' ?></span>
            </a>
        </div>
    </header>

    <!-- Form Errors Banner -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="margin-bottom: 1.5rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.25); color: #991b1b;">
            <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; margin-bottom: 0.35rem;">
                <?= icon('alert-circle', 'icon-xs') ?>
                <span><?= $isRtl ? 'يرجى تصحيح الأخطاء التالية:' : 'Please correct the following errors:' ?></span>
            </div>
            <ul style="margin: 0; padding-inline-start: 1.25rem; font-size: 0.88rem; line-height: 1.5;">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Meals Edit Form Card -->
    <section class="admin-card" style="padding: 2rem; max-width: 920px; margin: 0 auto;">
        <form method="POST" action="<?= base_url('website/representative/meals/edit.php?id=' . $mealId) ?>" class="admin-form">
            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

            <!-- Section 1: Linked Campaign -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('campaigns', 'icon-xs') ?>
                    <span><?= $isRtl ? 'الحملة التابعة لها' : 'Target Campaign' ?></span>
                </h3>

                <div class="admin-form-group">
                    <label class="admin-form-label">
                        <?= $isRtl ? 'الحملة المرتبطة' : 'Associated Campaign' ?>
                    </label>
                    <input type="text" class="admin-form-input" 
                           value="<?= e($campName) ?> (<?= e((string)$meal['season_year']) ?>)" 
                           disabled 
                           style="height: 48px; border-radius: var(--radius-md); width: 100%; background: var(--admin-bg-alt); color: var(--admin-text-muted); cursor: not-allowed;">
                </div>
            </div>

            <!-- Section 2: Meal Classification & Name -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('utensils', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تصنيف الوجبة والاسم' : 'Meal Classification & Title' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <!-- Meal Type Select -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="meal_type_id">
                            <?= $isRtl ? 'نوع الوجبة *' : 'Meal Type *' ?>
                        </label>
                        <select name="meal_type_id" id="meal_type_id" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                            <?php foreach ($mealTypes as $mt): ?>
                                <option value="<?= (int)$mt['id'] ?>" <?= (int)$formData['meal_type_id'] === (int)$mt['id'] ? 'selected' : '' ?>>
                                    <?= e($isRtl ? $mt['name_ar'] : $mt['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Serving Style / Category -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="meal_category">
                            <?= $isRtl ? 'طريقة التقديم *' : 'Serving Style *' ?>
                        </label>
                        <select name="meal_category" id="meal_category" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                            <option value="fresh_buffet" <?= $formData['meal_category'] === 'fresh_buffet' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Buffet' ?>
                            </option>
                            <option value="packaged" <?= $formData['meal_category'] === 'packaged' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'وجبات مغلفة مجهزة' : 'Packaged Prepared Meals' ?>
                            </option>
                            <option value="snack_box" <?= $formData['meal_category'] === 'snack_box' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'صندوق وجبة خفيفة' : 'Snack Box' ?>
                            </option>
                            <option value="other" <?= $formData['meal_category'] === 'other' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'أخرى' : 'Other' ?>
                            </option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Meal Name Arabic -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="meal_name_ar">
                            <?= $isRtl ? 'اسم / وصف الوجبة بالعربية *' : 'Meal Name / Description (Arabic) *' ?>
                        </label>
                        <input type="text" name="meal_name_ar" id="meal_name_ar" class="admin-form-input" 
                               value="<?= e($formData['meal_name_ar']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: بوفيه إفطار ساخن منوع مع مشروبات طازجة' : 'e.g. Hot buffet breakfast with beverages' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                    </div>

                    <!-- Meal Name English -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="meal_name_en">
                            <?= $isRtl ? 'اسم الوجبة بالإنجليزية (اختياري)' : 'Meal Name (English - Optional)' ?>
                        </label>
                        <input type="text" name="meal_name_en" id="meal_name_en" class="admin-form-input" 
                               value="<?= e($formData['meal_name_en']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: Hot Breakfast Buffet' : 'e.g. Hot Breakfast Buffet' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>
                </div>
            </div>

            <!-- Section 3: Timing & Availability -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('clock', 'icon-xs') ?>
                    <span><?= $isRtl ? 'أوقات وأيام التقديم' : 'Serving Times & Availability' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Serving Time -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="serving_time">
                            <?= $isRtl ? 'توقيت تقديم الوجبة' : 'Serving Time Window' ?>
                        </label>
                        <input type="text" name="serving_time" id="serving_time" class="admin-form-input" 
                               value="<?= e($formData['serving_time']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: 06:00 - 09:00 صباحاً' : 'e.g. 06:00 AM - 09:00 AM' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>

                    <!-- Days Available -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="days_available">
                            <?= $isRtl ? 'أيام التوفر خلال الموسم' : 'Available Days during Season' ?>
                        </label>
                        <input type="text" name="days_available" id="days_available" class="admin-form-input" 
                               value="<?= e($formData['days_available']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: طوال أيام التشريق ومخيم منى' : 'e.g. All Tashreeq days in Mina' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>
                </div>
            </div>

            <!-- Section 4: Dietary Specs & Inclusions -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('tag', 'icon-xs') ?>
                    <span><?= $isRtl ? 'المواصفات الغذائية والشمول' : 'Dietary Options & Inclusions' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; align-items: center; margin-bottom: 1.25rem;">
                    <!-- Included in price checkbox -->
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label style="display: flex; align-items: center; gap: 0.75rem; cursor: pointer; font-weight: 700; color: var(--admin-text-title); padding: 0.75rem 1rem; border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); background: var(--admin-card-bg);">
                            <input type="checkbox" name="included_in_price" id="included_in_price" value="1" <?= $formData['included_in_price'] === '1' ? 'checked' : '' ?> style="width: 20px; height: 20px; accent-color: var(--primary);">
                            <span><?= $isRtl ? 'الوجبة مشمولة ضمن سعر الباقة الإجمالي' : 'Included in Total Package Price' ?></span>
                        </label>
                    </div>

                    <!-- Dietary Notes -->
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label class="admin-form-label" for="dietary_notes">
                            <?= $isRtl ? 'خيارات وأنظمة غذائية خاصة' : 'Dietary Options / Special Diets' ?>
                        </label>
                        <input type="text" name="dietary_notes" id="dietary_notes" class="admin-form-input" 
                               value="<?= e($formData['dietary_notes']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: وجبات لمرضى السكري، خالي من الغلوتين' : 'e.g. Diabetic options, Gluten-free' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>
                </div>
            </div>

            <!-- Section 5: Additional Notes -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('file-text', 'icon-xs') ?>
                    <span><?= $isRtl ? 'ملاحظات وتفاصيل إضافية' : 'Additional Service Notes' ?></span>
                </h3>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="notes_ar">
                        <?= $isRtl ? 'ملاحظات الخدمة وقائمة الطعام' : 'Service Notes & Menu Details' ?>
                    </label>
                    <textarea name="notes_ar" id="notes_ar" class="admin-form-textarea" rows="4" 
                              placeholder="<?= $isRtl ? 'مثال: يتوفر ركن خاص للمشروبات الساخنة والباردة على مدار الساعة...' : 'e.g. 24/7 hot and cold beverages corner available...' ?>" 
                              style="border-radius: var(--radius-md); width: 100%;"><?= e($formData['notes_ar']) ?></textarea>
                </div>
            </div>

            <!-- Actions -->
            <div style="display: flex; gap: 1rem; justify-content: flex-end; padding-top: 1.5rem; border-top: 1px solid var(--admin-border-subtle);">
                <a href="<?= base_url('website/representative/meals/index.php') ?>" class="admin-btn admin-btn-outline" style="min-width: 120px;">
                    <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                </a>
                <button type="submit" class="admin-btn admin-btn-primary" style="min-width: 160px;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                </button>
            </div>
        </form>
    </section>

    <!-- Meal Media Section -->
    <?php
    $mediaRepo = new \HajjPlatform\Repositories\MediaRepository();
    $mealMedia = $mediaRepo->getEntityMedia('campaign_meal', $mealId, 'meal');
    ?>
    <?= renderMediaManager(
        'campaign_meal',
        $mealId,
        (int)$meal['campaign_id'],
        'meal',
        $mealMedia,
        !empty($meal['is_editable']),
        base_url('website/representative/media/action.php'),
        'website/representative/meals/edit.php?id=' . $mealId,
        $isRtl ? 'صور خدمة الإعاشة والوجبات' : 'Meal Images',
        $isRtl ? 'أضف صورًا لخدمة الوجبات والإعاشة المرفقة بهذه الباقة.' : 'Add images for the meal and catering service for this package.',
        false
    ) ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
