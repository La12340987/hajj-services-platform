<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Meals & Catering Creation Workflow
 * 
 * Allows Administrators to add new meals and catering records directly,
 * linked to canonical campaigns, companies, and meal_types.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminMealRepository.php';
require_once $projectRoot . '/backend/services/AdminMealService.php';

use HajjPlatform\Repositories\AdminMealRepository;
use HajjPlatform\Services\AdminMealService;

$activeAdminPage = 'meals';
$siteTitle = $isRtl ? 'إضافة سجل إعاشة جديد | لوحة تحكم حجك' : 'Add Catering Record | Hajjk Admin';

$adminRepo = new AdminMealRepository();
$adminService = new AdminMealService($adminRepo);

$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$campaigns = $adminRepo->getCampaignsList();
$mealTypes = $adminRepo->getMealTypes();

$errors = [];
$formData = [
    'campaign_id'       => '',
    'meal_type_id'      => '',
    'meal_category'     => 'fresh_buffet',
    'meal_name_ar'      => 'بوفيه مفتوح متكامل',
    'meal_name_en'      => 'Full Open Buffet',
    'serving_time'      => 'يومياً (إفطار، غداء، عشاء)',
    'days_available'    => 'طوال أيام المناسك والمشاعر',
    'dietary_notes'     => '',
    'included_in_price' => '1',
    'notes_ar'          => '',
    'notes_en'          => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
    } else {
        $formData['campaign_id'] = trim((string)($_POST['campaign_id'] ?? ''));
        $formData['meal_type_id'] = trim((string)($_POST['meal_type_id'] ?? ''));
        $formData['meal_category'] = trim((string)($_POST['meal_category'] ?? 'fresh_buffet'));
        $formData['meal_name_ar'] = trim((string)($_POST['meal_name_ar'] ?? ''));
        $formData['meal_name_en'] = trim((string)($_POST['meal_name_en'] ?? ''));
        $formData['serving_time'] = trim((string)($_POST['serving_time'] ?? ''));
        $formData['days_available'] = trim((string)($_POST['days_available'] ?? ''));
        $formData['dietary_notes'] = trim((string)($_POST['dietary_notes'] ?? ''));
        $formData['included_in_price'] = !empty($_POST['included_in_price']) ? '1' : '0';
        $formData['notes_ar'] = trim((string)($_POST['notes_ar'] ?? ''));
        $formData['notes_en'] = trim((string)($_POST['notes_en'] ?? ''));

        if ($formData['campaign_id'] === '') {
            $errors['campaign_id'] = $isRtl ? 'يجب اختيار الحملة التابع لها سجل الإعاشة.' : 'Campaign selection is required.';
        }
        if ($formData['meal_type_id'] === '') {
            $errors['meal_type_id'] = $isRtl ? 'يجب اختيار نوع الوجبة.' : 'Meal type is required.';
        }
        if ($formData['meal_name_ar'] === '') {
            $errors['meal_name_ar'] = $isRtl ? 'عنوان باقة / وجبة الإعاشة (بالعربية) مطلوب.' : 'Arabic meal title is required.';
        } elseif (mb_strlen($formData['meal_name_ar']) > 150) {
            $errors['meal_name_ar'] = $isRtl ? 'عنوان الوجبة يجب ألا يتجاوز 150 حرفاً.' : 'Title must not exceed 150 chars.';
        }

        if (empty($errors)) {
            $payload = [
                'campaign_id'       => (int)$formData['campaign_id'],
                'meal_type_id'      => (int)$formData['meal_type_id'],
                'meal_category'     => $formData['meal_category'],
                'meal_name_ar'      => $formData['meal_name_ar'],
                'meal_name_en'      => $formData['meal_name_en'] !== '' ? $formData['meal_name_en'] : $formData['meal_name_ar'],
                'serving_time'      => $formData['serving_time'],
                'days_available'    => $formData['days_available'],
                'dietary_notes'     => $formData['dietary_notes'],
                'included_in_price' => $formData['included_in_price'] === '1' ? 1 : 0,
                'notes_ar'          => $formData['notes_ar'],
                'notes_en'          => $formData['notes_en'],
            ];

            $res = $adminService->createMeal($payload, $_FILES, $adminUserId, $ipAddress, $userAgent);
            if ($res['success']) {
                $destUrl = base_url('website/admin/meals/index.php?created=1');
                header('Location: ' . $destUrl);
                exit;
            } else {
                $errors['general'] = $res['message'] ?? ($isRtl ? 'تعذر حفظ سجل الإعاشة.' : 'Failed to save catering record.');
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container admin-form-page">
    <!-- Header Row -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>" class="admin-breadcrumb-link">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    <span><?= $isRtl ? 'لوحة التحكم' : 'Dashboard' ?></span>
                </a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/meals/index.php') ?>" class="admin-breadcrumb-link">
                    <span><?= $isRtl ? 'إدارة الوجبات والإعاشة' : 'Catering' ?></span>
                </a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إضافة سجل إعاشة جديد' : 'New Record' ?></span>
            </nav>
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('coffee', 'icon-md') ?>
                </div>
                <div>
                    <h1 class="admin-page-title"><?= $isRtl ? 'إضافة وجبة أو باقة إعاشة جديدة' : 'New Catering Record' ?></h1>
                    <p class="admin-page-desc"><?= $isRtl ? 'إدخال مواصفات الوجبات، البوفيه المفتوح، ومواعيد التقديم وربطها بالحملة المعتمدة' : 'Configure meal plans, open buffet schedules, and dietary options for an approved campaign' ?></p>
                </div>
            </div>
        </div>
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/meals/index.php') ?>" class="admin-btn admin-btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to list' ?></span>
            </a>
        </div>
    </header>

    <!-- Error Alerts -->
    <?php if (!empty($errors)): ?>
        <div class="admin-alert-banner danger" style="padding: 1rem 1.25rem; border-radius: 12px; background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B;">
            <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                <div style="color: #DC2626; margin-top: 2px;"><?= icon('alert-triangle', 'icon-sm') ?></div>
                <div>
                    <strong><?= $isRtl ? 'يرجى مراجعة الأخطاء التالية:' : 'Please fix the following errors:' ?></strong>
                    <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0;">
                        <?php foreach ($errors as $eMsg): ?>
                            <li><?= e($eMsg) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Form -->
    <form method="POST" action="<?= base_url('website/admin/meals/create.php') ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

        <div class="admin-form-card">
            <div class="admin-form-card-header">
                <div class="admin-form-card-icon">
                    <?= icon('coffee', 'icon-sm') ?>
                </div>
                <div>
                    <h2 class="admin-form-card-title"><?= $isRtl ? 'بيانات ومواصفات باقة الإعاشة والوجبات' : 'Meal Plan & Catering Details' ?></h2>
                    <p class="admin-form-card-subtitle"><?= $isRtl ? 'حدد الحملة التابع لها سجل الإعاشة، نوع الوجبة، نمط التقديم، ومواعيد الخدمة والاشتراطات الغذائية' : 'Specify campaign, meal type, catering category, schedule, and dietary notes' ?></p>
                </div>
            </div>

            <div class="admin-form-grid grid-2-cols">
                <!-- Campaign Select (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="campaign_id" class="admin-field-label">
                        <?= $isRtl ? 'الحملة التابع لها سجل الإعاشة' : 'Target Campaign' ?> <span class="required-star">*</span>
                    </label>
                    <select id="campaign_id" name="campaign_id" class="admin-select <?= isset($errors['campaign_id']) ? 'is-invalid' : '' ?>" required>
                        <option value=""><?= $isRtl ? '-- اختر الحملة المرخصة --' : '-- Select Approved Campaign --' ?></option>
                        <?php foreach ($campaigns as $camp): ?>
                            <option value="<?= (int)$camp['id'] ?>" <?= (string)$formData['campaign_id'] === (string)$camp['id'] ? 'selected' : '' ?>>
                                <?= e($camp['campaign_name_ar']) ?> <?= !empty($camp['company_name']) ? '— (' . ($isRtl ? 'المنشأة: ' : 'Company: ') . e($camp['company_name']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['campaign_id'])): ?>
                        <div class="admin-field-error"><?= e($errors['campaign_id']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Meal Type -->
                <div class="admin-field">
                    <label for="meal_type_id" class="admin-field-label">
                        <?= $isRtl ? 'نوع الوجبة' : 'Meal Type' ?> <span class="required-star">*</span>
                    </label>
                    <select id="meal_type_id" name="meal_type_id" class="admin-select <?= isset($errors['meal_type_id']) ? 'is-invalid' : '' ?>" required>
                        <option value=""><?= $isRtl ? '-- اختر نوع الوجبة --' : '-- Select Meal Type --' ?></option>
                        <?php foreach ($mealTypes as $mt): ?>
                            <option value="<?= (int)$mt['id'] ?>" <?= (string)$formData['meal_type_id'] === (string)$mt['id'] ? 'selected' : '' ?>>
                                <?= e($isRtl ? $mt['name_ar'] : ($mt['name_en'] ?? $mt['name_ar'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['meal_type_id'])): ?>
                        <div class="admin-field-error"><?= e($errors['meal_type_id']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Meal Category / Presentation -->
                <div class="admin-field">
                    <label for="meal_category" class="admin-field-label">
                        <?= $isRtl ? 'نمط وطريقة التقديم' : 'Presentation Style' ?> <span class="required-star">*</span>
                    </label>
                    <select id="meal_category" name="meal_category" class="admin-select" required>
                        <option value="fresh_buffet" <?= $formData['meal_category'] === 'fresh_buffet' ? 'selected' : '' ?>><?= $isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Open Buffet' ?></option>
                        <option value="packaged" <?= $formData['meal_category'] === 'packaged' ? 'selected' : '' ?>><?= $isRtl ? 'وجبات مسبقة التجهيز ومعقمة' : 'Packaged Pre-cooked Meals' ?></option>
                        <option value="snack_box" <?= $formData['meal_category'] === 'snack_box' ? 'selected' : '' ?>><?= $isRtl ? 'وجبات جافة وسناك خفيف' : 'Snack Boxes & Light Meals' ?></option>
                        <option value="other" <?= $formData['meal_category'] === 'other' ? 'selected' : '' ?>><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                    </select>
                </div>

                <!-- Meal Name AR -->
                <div class="admin-field">
                    <label for="meal_name_ar" class="admin-field-label">
                        <?= $isRtl ? 'عنوان وجبة / باقة الإعاشة (بالعربية)' : 'Meal Title (Arabic)' ?> <span class="required-star">*</span>
                    </label>
                    <input type="text" id="meal_name_ar" name="meal_name_ar" value="<?= e($formData['meal_name_ar']) ?>" class="admin-input <?= isset($errors['meal_name_ar']) ? 'is-invalid' : '' ?>" placeholder="<?= $isRtl ? 'مثال: بوفيه مفتوح متكامل يشمل الوجبات الساخنة' : 'e.g. Full Open Buffet Package' ?>" required>
                    <?php if (isset($errors['meal_name_ar'])): ?>
                        <div class="admin-field-error"><?= e($errors['meal_name_ar']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Meal Name EN -->
                <div class="admin-field">
                    <label for="meal_name_en" class="admin-field-label">
                        <?= $isRtl ? 'عنوان الوجبة (بالإنجليزية - اختياري)' : 'Meal Title (English)' ?>
                    </label>
                    <input type="text" id="meal_name_en" name="meal_name_en" value="<?= e($formData['meal_name_en']) ?>" class="admin-input" placeholder="e.g. Full Open Buffet Package" style="direction: ltr; text-align: left;">
                </div>

                <!-- Serving Time -->
                <div class="admin-field">
                    <label for="serving_time" class="admin-field-label">
                        <?= $isRtl ? 'مواعيد وجداول التقديم' : 'Serving Times' ?>
                    </label>
                    <input type="text" id="serving_time" name="serving_time" value="<?= e($formData['serving_time']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: يومياً (إفطار: 6-9 ص، غداء: 1-4 م، عشاء: 8-11 م)' : 'e.g. Daily: Breakfast 6-9 AM, Lunch 1-4 PM, Dinner 8-11 PM' ?>">
                </div>

                <!-- Days Available -->
                <div class="admin-field">
                    <label for="days_available" class="admin-field-label">
                        <?= $isRtl ? 'أيام التوفر والتقديم' : 'Available Days' ?>
                    </label>
                    <input type="text" id="days_available" name="days_available" value="<?= e($formData['days_available']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: طوال أيام المناسك والمشاعر المقدسة (8 - 13 ذو الحجة)' : 'e.g. During Hajj Ritual Days (8-13 Dhul Hijjah)' ?>">
                </div>

                <!-- Dietary Notes (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="dietary_notes" class="admin-field-label">
                        <?= $isRtl ? 'الخيارات والملاحظات الغذائية (حميات خاصة، حساسية، مرضى السكري)' : 'Dietary Options & Allergens' ?>
                    </label>
                    <input type="text" id="dietary_notes" name="dietary_notes" value="<?= e($formData['dietary_notes']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: تتوفر خيارات خالية من الغلوتين، حميات قليلة الملح، ووجبات مخصصة لمرضى السكري' : 'e.g. Gluten-free, low-sodium, diabetic-friendly options' ?>">
                </div>

                <!-- Included in price (Full Width) -->
                <div class="admin-field col-span-full">
                    <label class="admin-field-label"><?= $isRtl ? 'الشمول في سعر الباقة' : 'Pricing Status' ?></label>
                    <label class="admin-toggle-row" for="included_in_price">
                        <input type="checkbox" id="included_in_price" name="included_in_price" value="1" <?= $formData['included_in_price'] === '1' ? 'checked' : '' ?>>
                        <span class="admin-toggle-label"><?= $isRtl ? 'تكلفة الوجبات والإعاشة مشمولة في السعر الإجمالي للباقة' : 'Catering is included in the total package price' ?></span>
                    </label>
                </div>

                <!-- Meal Image Upload Box (Full Width) -->
                <div class="admin-field col-span-full">
                    <label class="admin-field-label"><?= $isRtl ? 'صورة تقديم الوجبة أو البوفيه (اختياري)' : 'Meal / Buffet Photo (Optional)' ?></label>
                    <div class="admin-upload-box" onclick="document.getElementById('meal_image').click()">
                        <input type="file" id="meal_image" name="meal_image" accept="image/*" style="display: none;" onchange="updateUploadBadge(this, 'meal_image_badge')">
                        <div class="admin-upload-icon">
                            <?= icon('coffee', 'icon-md') ?>
                        </div>
                        <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صورة الوجبة أو البوفيه' : 'Click to select catering image' ?></div>
                        <div class="admin-upload-hint"><?= $isRtl ? 'الصيغ المدعومة: JPG, PNG, WEBP (الحد الأقصى: 5 ميجابايت)' : 'Supported: JPG, PNG, WEBP (Max 5MB)' ?></div>
                        <div id="meal_image_badge" class="admin-upload-file-badge" style="display: none;"></div>
                    </div>
                </div>

                <!-- Notes AR (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="notes_ar" class="admin-field-label">
                        <?= $isRtl ? 'ملاحظات وتفاصيل إضافية عن خدمات الإعاشة' : 'Catering Notes (Arabic)' ?>
                    </label>
                    <textarea id="notes_ar" name="notes_ar" rows="3" class="admin-textarea" placeholder="<?= $isRtl ? 'ملاحظات حول المشروبات الساخنة والباردة، العصائر، الفواكه الطازجة...' : 'Additional notes regarding cold/hot beverages, fruit, safety standards...' ?>"><?= e($formData['notes_ar']) ?></textarea>
                </div>
            </div>

            <!-- Action Footer -->
            <div class="admin-form-actions">
                <a href="<?= base_url('website/admin/meals/index.php') ?>" class="admin-btn admin-btn-outline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    <span><?= $isRtl ? 'إلغاء والعودة' : 'Cancel' ?></span>
                </a>
                <button type="submit" class="admin-btn admin-btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    <span><?= $isRtl ? 'حفظ سجل الإعاشة' : 'Save Catering Record' ?></span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function updateUploadBadge(input, badgeId) {
    const badge = document.getElementById(badgeId);
    if (!badge) return;
    if (input.files && input.files.length > 0) {
        badge.textContent = input.files[0].name;
        badge.style.display = 'inline-flex';
    } else {
        badge.style.display = 'none';
    }
}
</script>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
