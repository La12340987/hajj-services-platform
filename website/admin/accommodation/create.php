<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Accommodation Creation Workflow
 * 
 * Allows Administrators to add new accommodation records directly,
 * linked to canonical campaigns, companies, and housing_locations.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminAccommodationRepository.php';
require_once $projectRoot . '/backend/services/AdminAccommodationService.php';

use HajjPlatform\Repositories\AdminAccommodationRepository;
use HajjPlatform\Services\AdminAccommodationService;

$activeAdminPage = 'accommodation';
$siteTitle = $isRtl ? 'إضافة سجل سكن جديد | لوحة تحكم حجك' : 'Add Accommodation Record | Hajjk Admin';

$adminRepo = new AdminAccommodationRepository();
$adminService = new AdminAccommodationService($adminRepo);

$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$campaigns = $adminRepo->getCampaignsList();
$locations = $adminRepo->getLocations();

$errors = [];
$formData = [
    'campaign_id'                 => '',
    'housing_location_id'         => '',
    'accommodation_name'          => '',
    'accommodation_type'          => 'hotel',
    'address'                     => '',
    'room_type'                   => 'رباعية',
    'room_capacity'               => '4',
    'bathroom_type'               => 'خاص',
    'bathroom_count'              => '1',
    'air_conditioning'            => 'مركزي',
    'accessibility_features'      => '',
    'distance_from_relevant_site' => '',
    'notes_ar'                    => '',
    'notes_en'                    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
    } else {
        $formData['campaign_id'] = trim((string)($_POST['campaign_id'] ?? ''));
        $formData['housing_location_id'] = trim((string)($_POST['housing_location_id'] ?? ''));
        $formData['accommodation_name'] = trim((string)($_POST['accommodation_name'] ?? ''));
        $formData['accommodation_type'] = trim((string)($_POST['accommodation_type'] ?? 'hotel'));
        $formData['address'] = trim((string)($_POST['address'] ?? ''));
        $formData['room_type'] = trim((string)($_POST['room_type'] ?? ''));
        $formData['room_capacity'] = trim((string)($_POST['room_capacity'] ?? ''));
        $formData['bathroom_type'] = trim((string)($_POST['bathroom_type'] ?? ''));
        $formData['bathroom_count'] = trim((string)($_POST['bathroom_count'] ?? ''));
        $formData['air_conditioning'] = trim((string)($_POST['air_conditioning'] ?? ''));
        $formData['accessibility_features'] = trim((string)($_POST['accessibility_features'] ?? ''));
        $formData['distance_from_relevant_site'] = trim((string)($_POST['distance_from_relevant_site'] ?? ''));
        $formData['notes_ar'] = trim((string)($_POST['notes_ar'] ?? ''));
        $formData['notes_en'] = trim((string)($_POST['notes_en'] ?? ''));

        if ($formData['campaign_id'] === '') {
            $errors['campaign_id'] = $isRtl ? 'يجب اختيار الحملة التابع لها السكن.' : 'Campaign selection is required.';
        }
        if ($formData['housing_location_id'] === '') {
            $errors['housing_location_id'] = $isRtl ? 'يجب اختيار موقع السكن.' : 'Housing location is required.';
        }
        if ($formData['accommodation_name'] === '') {
            $errors['accommodation_name'] = $isRtl ? 'اسم الفندق أو المرفق السكني مطلوب.' : 'Accommodation name is required.';
        } elseif (mb_strlen($formData['accommodation_name']) > 200) {
            $errors['accommodation_name'] = $isRtl ? 'اسم السكن يجب ألا يتجاوز 200 حرف.' : 'Name must not exceed 200 chars.';
        }

        if (empty($errors)) {
            $payload = [
                'campaign_id'                 => (int)$formData['campaign_id'],
                'housing_location_id'         => (int)$formData['housing_location_id'],
                'accommodation_name'          => $formData['accommodation_name'],
                'accommodation_type'          => $formData['accommodation_type'],
                'address'                     => $formData['address'],
                'room_type'                   => $formData['room_type'],
                'room_capacity'               => $formData['room_capacity'] !== '' ? (int)$formData['room_capacity'] : null,
                'bathroom_type'               => $formData['bathroom_type'],
                'bathroom_count'              => $formData['bathroom_count'] !== '' ? (int)$formData['bathroom_count'] : null,
                'air_conditioning'            => $formData['air_conditioning'],
                'accessibility_features'      => $formData['accessibility_features'],
                'distance_from_relevant_site' => $formData['distance_from_relevant_site'],
                'notes_ar'                    => $formData['notes_ar'],
                'notes_en'                    => $formData['notes_en'],
            ];

            $res = $adminService->createAccommodation($payload, $_FILES, $adminUserId, $ipAddress, $userAgent);
            if ($res['success']) {
                $destUrl = base_url('website/admin/accommodation/index.php?created=1');
                header('Location: ' . $destUrl);
                exit;
            } else {
                $errors['general'] = $res['message'] ?? ($isRtl ? 'تعذر حفظ سجل السكن.' : 'Failed to save accommodation record.');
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
                <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-breadcrumb-link">
                    <span><?= $isRtl ? 'إدارة السكن والإقامة' : 'Accommodation' ?></span>
                </a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إضافة سجل سكن جديد' : 'New Record' ?></span>
            </nav>
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-md') ?>
                </div>
                <div>
                    <h1 class="admin-page-title"><?= $isRtl ? 'إضافة سجل سكن وإقامة جديد' : 'New Accommodation Record' ?></h1>
                    <p class="admin-page-desc"><?= $isRtl ? 'إدخال بيانات السكن، الفنادق، ومخيمات المشاعر وربطها بالحملة المعتمدة' : 'Register and link hotel or campsite accommodation to an approved campaign' ?></p>
                </div>
            </div>
        </div>
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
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
    <form method="POST" action="<?= base_url('website/admin/accommodation/create.php') ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

        <div class="admin-form-card">
            <div class="admin-form-card-header">
                <div class="admin-form-card-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <div>
                    <h2 class="admin-form-card-title"><?= $isRtl ? 'بيانات السكن والمنشأة المرتبطة' : 'Accommodation & Facility Details' ?></h2>
                    <p class="admin-form-card-subtitle"><?= $isRtl ? 'حدد الحملة التابع لها السكن، الموقع الجغرافي المعتمد، ومواصفات الإقامة الفندقية أو المخيم' : 'Specify campaign, geographic location, and accommodation specifications' ?></p>
                </div>
            </div>

            <div class="admin-form-grid grid-2-cols">
                <!-- Campaign Select (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="campaign_id" class="admin-field-label">
                        <?= $isRtl ? 'الحملة التابع لها السكن' : 'Target Campaign' ?> <span class="required-star">*</span>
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

                <!-- Housing Location -->
                <div class="admin-field">
                    <label for="housing_location_id" class="admin-field-label">
                        <?= $isRtl ? 'موقع السكن' : 'Housing Location' ?> <span class="required-star">*</span>
                    </label>
                    <select id="housing_location_id" name="housing_location_id" class="admin-select <?= isset($errors['housing_location_id']) ? 'is-invalid' : '' ?>" required>
                        <option value=""><?= $isRtl ? '-- اختر الموقع --' : '-- Select Location --' ?></option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= (int)$loc['id'] ?>" <?= (string)$formData['housing_location_id'] === (string)$loc['id'] ? 'selected' : '' ?>>
                                <?= e($isRtl ? $loc['name_ar'] : ($loc['name_en'] ?? $loc['name_ar'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['housing_location_id'])): ?>
                        <div class="admin-field-error"><?= e($errors['housing_location_id']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Accommodation Type -->
                <div class="admin-field">
                    <label for="accommodation_type" class="admin-field-label">
                        <?= $isRtl ? 'نوع السكن' : 'Accommodation Type' ?> <span class="required-star">*</span>
                    </label>
                    <select id="accommodation_type" name="accommodation_type" class="admin-select" required>
                        <option value="hotel" <?= $formData['accommodation_type'] === 'hotel' ? 'selected' : '' ?>><?= $isRtl ? 'فندق مصنف' : 'Classified Hotel' ?></option>
                        <option value="building" <?= $formData['accommodation_type'] === 'building' ? 'selected' : '' ?>><?= $isRtl ? 'عمارة سكنية فندقية' : 'Residential Building' ?></option>
                        <option value="tent_camp" <?= in_array($formData['accommodation_type'], ['tent_camp', 'camp'], true) ? 'selected' : '' ?>><?= $isRtl ? 'مخيم مطور (بالمشاعر)' : 'Upgraded Campsite' ?></option>
                        <option value="hospitality_tower" <?= $formData['accommodation_type'] === 'hospitality_tower' ? 'selected' : '' ?>><?= $isRtl ? 'أبراج الضيافة' : 'Hospitality Towers' ?></option>
                        <option value="other" <?= $formData['accommodation_type'] === 'other' ? 'selected' : '' ?>><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                    </select>
                </div>

                <!-- Facility Name (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="accommodation_name" class="admin-field-label">
                        <?= $isRtl ? 'اسم الفندق أو المخيم أو المرفق' : 'Facility / Hotel Name' ?> <span class="required-star">*</span>
                    </label>
                    <input type="text" id="accommodation_name" name="accommodation_name" value="<?= e($formData['accommodation_name']) ?>" class="admin-input <?= isset($errors['accommodation_name']) ? 'is-invalid' : '' ?>" placeholder="<?= $isRtl ? 'مثال: فندق أبراج مكة / مخيم ضيوف الرحمن فئة (أ) بمشعر منى' : 'e.g. Makkah Towers Hotel / Mina Campsite' ?>" required>
                    <?php if (isset($errors['accommodation_name'])): ?>
                        <div class="admin-field-error"><?= e($errors['accommodation_name']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Room & Spec Group (3 cols) -->
            <div class="admin-form-grid grid-3-cols" style="margin-top: 1.25rem;">
                <!-- Room Type -->
                <div class="admin-field">
                    <label for="room_type" class="admin-field-label">
                        <?= $isRtl ? 'نوع الغرفة' : 'Room Type' ?>
                    </label>
                    <input type="text" id="room_type" name="room_type" value="<?= e($formData['room_type']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: رباعية / ثنائية / مفردة' : 'e.g. Quadruple / Double' ?>">
                </div>

                <!-- Room Capacity -->
                <div class="admin-field">
                    <label for="room_capacity" class="admin-field-label">
                        <?= $isRtl ? 'سعة الغرفة (أفراد)' : 'Capacity (Persons)' ?>
                    </label>
                    <input type="number" min="1" max="50" id="room_capacity" name="room_capacity" value="<?= e($formData['room_capacity']) ?>" class="admin-input">
                </div>

                <!-- Bathroom Type -->
                <div class="admin-field">
                    <label for="bathroom_type" class="admin-field-label">
                        <?= $isRtl ? 'نوع دورة المياه' : 'Bathroom Type' ?>
                    </label>
                    <input type="text" id="bathroom_type" name="bathroom_type" value="<?= e($formData['bathroom_type']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: خاصة داخل الغرفة / مشتركة' : 'e.g. Private / Shared' ?>">
                </div>
            </div>

            <!-- Bathroom Count & AC (2 cols) -->
            <div class="admin-form-grid grid-2-cols" style="margin-top: 1.25rem;">
                <!-- Bathroom Count -->
                <div class="admin-field">
                    <label for="bathroom_count" class="admin-field-label">
                        <?= $isRtl ? 'عدد دورات المياه' : 'Bathroom Count' ?>
                    </label>
                    <input type="number" min="0" max="10" id="bathroom_count" name="bathroom_count" value="<?= e($formData['bathroom_count']) ?>" class="admin-input">
                </div>

                <!-- Air Conditioning -->
                <div class="admin-field">
                    <label for="air_conditioning" class="admin-field-label">
                        <?= $isRtl ? 'نوع التكييف' : 'Air Conditioning' ?>
                    </label>
                    <input type="text" id="air_conditioning" name="air_conditioning" value="<?= e($formData['air_conditioning']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: مركزي / سبليت / صحراوي مطور' : 'e.g. Central / Split' ?>">
                </div>

                <!-- Distance -->
                <div class="admin-field">
                    <label for="distance_from_relevant_site" class="admin-field-label">
                        <?= $isRtl ? 'المسافة عن الحرم أو المشاعر' : 'Distance from Site' ?>
                    </label>
                    <input type="text" id="distance_from_relevant_site" name="distance_from_relevant_site" value="<?= e($formData['distance_from_relevant_site']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: 350 متر عن الحرم المكي / ساحات الجمرات' : 'e.g. 350m from Haram' ?>">
                </div>

                <!-- Address -->
                <div class="admin-field">
                    <label for="address" class="admin-field-label">
                        <?= $isRtl ? 'العنوان التفصيلي' : 'Detailed Address' ?>
                    </label>
                    <input type="text" id="address" name="address" value="<?= e($formData['address']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: مكة المكرمة - أجياد - شارع أجياد العام' : 'e.g. Makkah - Ajyad St.' ?>">
                </div>

                <!-- Accessibility Features (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="accessibility_features" class="admin-field-label">
                        <?= $isRtl ? 'تجهيزات ذوي الاحتياجات الخاصة وكبار السن' : 'Accessibility Features' ?>
                    </label>
                    <input type="text" id="accessibility_features" name="accessibility_features" value="<?= e($formData['accessibility_features']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: منحدرات للكراسي المتحركة، مصاعد واسعة، غرف مجهزة' : 'e.g. Wheelchair ramps, wide elevators' ?>">
                </div>

                <!-- Housing Image Upload Box (Full Width) -->
                <div class="admin-field col-span-full">
                    <label class="admin-field-label"><?= $isRtl ? 'صورة السكن أو المبنى (اختياري)' : 'Accommodation Image (Optional)' ?></label>
                    <div class="admin-upload-box" onclick="document.getElementById('housing_image').click()">
                        <input type="file" id="housing_image" name="housing_image" accept="image/*" style="display: none;" onchange="updateUploadBadge(this, 'housing_image_badge')">
                        <div class="admin-upload-icon">
                            <?= icon('image', 'icon-md') ?>
                        </div>
                        <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صورة السكن أو المبنى' : 'Click to select image' ?></div>
                        <div class="admin-upload-hint"><?= $isRtl ? 'الصيغ المدعومة: JPG, PNG, WEBP (الحد الأقصى: 5 ميجابايت)' : 'Supported: JPG, PNG, WEBP (Max 5MB)' ?></div>
                        <div id="housing_image_badge" class="admin-upload-file-badge" style="display: none;"></div>
                    </div>
                </div>

                <!-- Notes AR (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="notes_ar" class="admin-field-label">
                        <?= $isRtl ? 'ملاحظات وتفاصيل السكن (بالعربية)' : 'Notes (Arabic)' ?>
                    </label>
                    <textarea id="notes_ar" name="notes_ar" rows="3" class="admin-textarea" placeholder="<?= $isRtl ? 'اكتب تفاصيل إضافية حول المرافق والمصاعد والإطلالة...' : 'Additional notes regarding facilities...' ?>"><?= e($formData['notes_ar']) ?></textarea>
                </div>
            </div>

            <!-- Action Footer -->
            <div class="admin-form-actions">
                <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    <span><?= $isRtl ? 'إلغاء والعودة' : 'Cancel' ?></span>
                </a>
                <button type="submit" class="admin-btn admin-btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    <span><?= $isRtl ? 'حفظ سجل السكن' : 'Save Accommodation Record' ?></span>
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
