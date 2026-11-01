<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Add Meal Service
 * 
 * Secure standalone creation workflow for representative-owned campaign meals.
 * Shares underlying repository and validation rules with Campaign Wizard Step 4.
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeMealsRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'meals';
$siteTitle = $isRtl ? 'إضافة خدمة وجبات جديدة | بوابة ممثل الحملة' : 'Add Meal Service | Representative Portal';

$mealsRepo = new RepresentativeMealsRepository();

// Load editable campaigns only (draft, changes_requested)
$editableCampaigns = $mealsRepo->getRepresentativeCampaigns($repUserId, true);
$mealTypes = $mealsRepo->getMealTypes();

$preselectedCampaignId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : 0;
// Verify that preselected campaign exists in representative's editable campaigns
$isValidPreselected = false;
foreach ($editableCampaigns as $c) {
    if ((int)$c['id'] === $preselectedCampaignId) {
        $isValidPreselected = true;
        break;
    }
}
if (!$isValidPreselected && !empty($editableCampaigns)) {
    $preselectedCampaignId = (int)$editableCampaigns[0]['id'];
}

$errors = [];
$formData = [
    'campaign_id'       => $preselectedCampaignId ?: '',
    'meal_type_id'      => '',
    'meal_category'     => 'fresh_buffet',
    'meal_name_ar'      => '',
    'meal_name_en'      => '',
    'serving_time'      => '',
    'days_available'    => '',
    'dietary_notes'     => '',
    'included_in_price' => '1',
    'notes_ar'          => '',
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl 
            ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' 
            : 'Security token expired. Please try again.';
    } else {
        $formData['campaign_id'] = (int)($_POST['campaign_id'] ?? 0);
        $formData['meal_type_id'] = (int)($_POST['meal_type_id'] ?? 0);
        $formData['meal_category'] = trim((string)($_POST['meal_category'] ?? 'fresh_buffet'));
        $formData['meal_name_ar'] = trim((string)($_POST['meal_name_ar'] ?? ''));
        $formData['meal_name_en'] = trim((string)($_POST['meal_name_en'] ?? ''));
        $formData['serving_time'] = trim((string)($_POST['serving_time'] ?? ''));
        $formData['days_available'] = trim((string)($_POST['days_available'] ?? ''));
        $formData['dietary_notes'] = trim((string)($_POST['dietary_notes'] ?? ''));
        $formData['included_in_price'] = isset($_POST['included_in_price']) ? '1' : '0';
        $formData['notes_ar'] = trim((string)($_POST['notes_ar'] ?? ''));

        // Validation: Campaign
        $isCampValid = false;
        foreach ($editableCampaigns as $c) {
            if ((int)$c['id'] === $formData['campaign_id']) {
                $isCampValid = true;
                break;
            }
        }
        if (!$isCampValid) {
            $errors['campaign_id'] = $isRtl ? 'يرجى اختيار حملة صالحة وقابلة للتعديل.' : 'Please select a valid editable campaign.';
        }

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

            $createRes = $mealsRepo->createMeal($formData['campaign_id'], $repUserId, $repoData);

            if ($createRes['success']) {
                Session::set('meals_flash', [
                    'type'       => 'success',
                    'message_ar' => $createRes['message'],
                    'message_en' => $createRes['message'],
                ]);
                header('Location: ' . base_url('website/representative/meals/index.php'));
                exit;
            } else {
                $errors['general'] = $createRes['message'];
            }
        }
    }
}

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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إضافة خدمة وجبات' : 'Add Meal Service' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('plus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إضافة خدمة وجبات للحملة' : 'Add Meal Service' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'أدخل بيانات مواصفات الوجبات وطرق التقديم لربطها بإحدى حملاتك القابلة للتعديل.' 
                    : 'Enter meal specifications and serving styles linked to one of your editable campaigns.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/meals/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Meals' ?></span>
            </a>
        </div>
    </header>

    <?php if (empty($editableCampaigns)): ?>
        <!-- Blocking State: No editable campaign -->
        <section class="admin-card" style="padding: 3rem 1.5rem; text-align: center; max-width: 640px; margin: 1.5rem auto;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--admin-gold-subtle); color: var(--admin-gold-dark); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                <?= icon('shield-alert', 'icon-lg') ?>
            </div>
            <h2 style="font-size: 1.2rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.75rem;">
                <?= $isRtl ? 'لا توجد حملة قابلة للتعديل حالياً' : 'No Editable Campaign Available' ?>
            </h2>
            <p style="color: var(--admin-text-muted); font-size: 0.95rem; line-height: 1.6; margin: 0 0 1.5rem;">
                <?= $isRtl 
                    ? 'إضافة بيانات الوجبات تتطلب وجود مسودة حملة أو حملة طُلب تعديلها. حملاتك الحالية إما قيد المراجعة أو معتمدة ومنشورة.' 
                    : 'Adding meal services requires a draft campaign or a campaign with changes requested. Your current campaigns are either under review or published.' ?>
            </p>
            <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء مسودة حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
                <a href="<?= base_url('website/representative/meals/index.php') ?>" class="admin-btn admin-btn-outline">
                    <span><?= $isRtl ? 'العودة لسجل الوجبات' : 'Return to Meals' ?></span>
                </a>
            </div>
        </section>
    <?php else: ?>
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

        <!-- Meals Form Card -->
        <section class="admin-card" style="padding: 2rem; max-width: 920px; margin: 0 auto;">
            <form method="POST" action="<?= base_url('website/representative/meals/create.php') ?>" class="admin-form">
                <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                <!-- Section 1: Campaign Linkage -->
                <div style="margin-bottom: 2rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('campaigns', 'icon-xs') ?>
                        <span><?= $isRtl ? 'الحملة التابعة لها' : 'Target Campaign' ?></span>
                    </h3>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="campaign_id">
                            <?= $isRtl ? 'اختر الحملة المستهدفة *' : 'Select Target Campaign *' ?>
                        </label>
                        <select name="campaign_id" id="campaign_id" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                            <?php foreach ($editableCampaigns as $camp): ?>
                                <?php 
                                    $cName = $isRtl 
                                        ? ($camp['campaign_name_ar'] ?: $camp['campaign_name_en']) 
                                        : ($camp['campaign_name_en'] ?: $camp['campaign_name_ar']);
                                ?>
                                <option value="<?= (int)$camp['id'] ?>" <?= (int)$formData['campaign_id'] === (int)$camp['id'] ? 'selected' : '' ?>>
                                    <?= e($cName) ?> (<?= e((string)$camp['season_year']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                                <option value=""><?= $isRtl ? '-- اختر نوع الوجبة --' : '-- Select Meal Type --' ?></option>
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
                        <span><?= $isRtl ? 'حفظ خدمة الوجبات' : 'Save Meal Service' ?></span>
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
