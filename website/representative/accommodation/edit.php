<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Edit Accommodation
 * 
 * Secure edit workflow for representative-owned campaign accommodation.
 * Strictly verifies ownership and campaign editability (draft, changes_requested).
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 2) . '/includes/media_manager.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeAccommodationRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$housingId = (int)($_GET['id'] ?? 0);
if ($housingId <= 0) {
    header('Location: ' . base_url('website/representative/accommodation/index.php'));
    exit;
}

$accomRepo = new RepresentativeAccommodationRepository();
$housing = $accomRepo->getHousingByIdAndRep($housingId, $repUserId);

if (!$housing) {
    Session::set('accom_flash', [
        'type'       => 'error',
        'message_ar' => 'سجل السكن غير موجود أو لا تملك صلاحية الوصول إليه.',
        'message_en' => 'Accommodation record not found or access denied.',
    ]);
    header('Location: ' . base_url('website/representative/accommodation/index.php'));
    exit;
}

if (empty($housing['is_editable'])) {
    Session::set('accom_flash', [
        'type'       => 'error',
        'message_ar' => 'لا يمكن تعديل بيانات السكن لأن الحملة المرتبطة به ليست في حالة قابلة للتعديل.',
        'message_en' => 'Cannot edit accommodation: the associated campaign is not in an editable state.',
    ]);
    header('Location: ' . base_url('website/representative/accommodation/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'accommodation';
$siteTitle = $isRtl ? 'تعديل بيانات السكن | بوابة ممثل الحملة' : 'Edit Accommodation | Representative Portal';

$locations = $accomRepo->getHousingLocations();

$errors = [];
$formData = [
    'housing_location_id'         => (int)$housing['housing_location_id'],
    'accommodation_name'          => $housing['accommodation_name'],
    'accommodation_type'          => $housing['accommodation_type'] ?? 'hotel',
    'address'                     => $housing['address'] ?? '',
    'distance_from_relevant_site' => $housing['distance_from_relevant_site'] ?? '',
    'room_type'                   => $housing['room_type'] ?? '',
    'room_capacity'               => $housing['room_capacity'] ?? '',
    'bathroom_type'               => $housing['bathroom_type'] ?? '',
    'bathroom_count'              => $housing['bathroom_count'] ?? '',
    'air_conditioning'            => $housing['air_conditioning'] ?? '',
    'accessibility_features'      => $housing['accessibility_features'] ?? '',
    'notes_ar'                    => $housing['notes_ar'] ?? '',
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl 
            ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' 
            : 'Security token expired. Please try again.';
    } else {
        $formData['housing_location_id'] = (int)($_POST['housing_location_id'] ?? 0);
        $formData['accommodation_name'] = trim((string)($_POST['accommodation_name'] ?? ''));
        $formData['accommodation_type'] = trim((string)($_POST['accommodation_type'] ?? 'hotel'));
        $formData['address'] = trim((string)($_POST['address'] ?? ''));
        $formData['distance_from_relevant_site'] = trim((string)($_POST['distance_from_relevant_site'] ?? ''));
        $formData['room_type'] = trim((string)($_POST['room_type'] ?? ''));
        $formData['room_capacity'] = trim((string)($_POST['room_capacity'] ?? ''));
        $formData['bathroom_type'] = trim((string)($_POST['bathroom_type'] ?? ''));
        $formData['bathroom_count'] = trim((string)($_POST['bathroom_count'] ?? ''));
        $formData['air_conditioning'] = trim((string)($_POST['air_conditioning'] ?? ''));
        $formData['accessibility_features'] = trim((string)($_POST['accessibility_features'] ?? ''));
        $formData['notes_ar'] = trim((string)($_POST['notes_ar'] ?? ''));

        // Validation: Location
        if ($formData['housing_location_id'] <= 0) {
            $errors['housing_location_id'] = $isRtl ? 'يرجى اختيار موقع السكن.' : 'Please select a housing location.';
        }

        // Validation: Accommodation Name
        if ($formData['accommodation_name'] === '') {
            $errors['accommodation_name'] = $isRtl ? 'اسم مقر الإقامة أو الفندق مطلوب.' : 'Accommodation name is required.';
        }

        if (empty($errors)) {
            $updateRes = $accomRepo->updateHousing($housingId, $repUserId, $formData);

            if ($updateRes['success']) {
                Session::set('accom_flash', [
                    'type'       => 'success',
                    'message_ar' => $updateRes['message'],
                    'message_en' => $updateRes['message'],
                ]);
                header('Location: ' . base_url('website/representative/accommodation/index.php'));
                exit;
            } else {
                $errors['general'] = $updateRes['message'];
            }
        }
    }
}

$campName = $isRtl 
    ? ($housing['campaign_name_ar'] ?: $housing['campaign_name_en']) 
    : ($housing['campaign_name_en'] ?: $housing['campaign_name_ar']);

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/representative/accommodation/index.php') ?>"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تعديل سكن' : 'Edit Accommodation' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('edit', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($housing['accommodation_name']) ?></h1>
                <span class="nav-badge-pill" style="margin-inline-start: 0.5rem; font-size: 0.8rem;">
                    <?= e($campName) ?>
                </span>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'تعديل وتحديث بيانات مقر الإقامة أو المخيم المرتبط بالحملة.' 
                    : 'Edit and update accommodation or camp details associated with this campaign.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Accommodation' ?></span>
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

    <!-- Accommodation Edit Form Card -->
    <section class="admin-card" style="padding: 2rem; max-width: 920px; margin: 0 auto;">
        <form method="POST" action="<?= base_url('website/representative/accommodation/edit.php?id=' . $housingId) ?>" class="admin-form">
            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

            <!-- Section 1: Campaign & Location -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('map-pin', 'icon-xs') ?>
                    <span><?= $isRtl ? 'ارتباط الحملة ونوع السكن' : 'Campaign & Location Linkage' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Campaign (Read-only display) -->
                    <div class="admin-form-group">
                        <label class="admin-form-label">
                            <?= $isRtl ? 'الحملة التابعة لها' : 'Target Campaign' ?>
                        </label>
                        <input 
                            type="text" 
                            value="<?= e($campName) ?> (<?= e((string)$housing['season_year']) ?>)" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%; background: var(--admin-bg-muted); cursor: not-allowed;" 
                            disabled
                        >
                    </div>

                    <!-- Housing Location Select -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="housing_location_id">
                            <?= $isRtl ? 'الموقع الجغرافي / المشعر *' : 'Housing Location *' ?>
                        </label>
                        <select name="housing_location_id" id="housing_location_id" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= (int)$loc['id'] ?>" <?= (int)$formData['housing_location_id'] === (int)$loc['id'] ? 'selected' : '' ?>>
                                    <?= e($isRtl ? $loc['name_ar'] : $loc['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Accommodation Details -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('building', 'icon-xs') ?>
                    <span><?= $isRtl ? 'بيانات مقر الإقامة' : 'Accommodation Specifications' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Accommodation Name -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="accommodation_name">
                            <?= $isRtl ? 'اسم السكن أو الفندق / المخيم *' : 'Accommodation Name / Hotel *' ?>
                        </label>
                        <input 
                            type="text" 
                            name="accommodation_name" 
                            id="accommodation_name" 
                            value="<?= e($formData['accommodation_name']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                            required
                        >
                    </div>

                    <!-- Accommodation Type -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="accommodation_type">
                            <?= $isRtl ? 'نوع مقر الإقامة *' : 'Accommodation Type *' ?>
                        </label>
                        <select name="accommodation_type" id="accommodation_type" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                            <option value="hotel" <?= $formData['accommodation_type'] === 'hotel' ? 'selected' : '' ?>><?= $isRtl ? 'فندق' : 'Hotel' ?></option>
                            <option value="building" <?= $formData['accommodation_type'] === 'building' ? 'selected' : '' ?>><?= $isRtl ? 'عمارة سكنية' : 'Residential Building' ?></option>
                            <option value="tent_camp" <?= $formData['accommodation_type'] === 'tent_camp' ? 'selected' : '' ?>><?= $isRtl ? 'مخيم مشاعر' : 'Camp Tent' ?></option>
                            <option value="hospitality_tower" <?= $formData['accommodation_type'] === 'hospitality_tower' ? 'selected' : '' ?>><?= $isRtl ? 'أبراج ضيافة' : 'Hospitality Tower' ?></option>
                            <option value="other" <?= $formData['accommodation_type'] === 'other' ? 'selected' : '' ?>><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                        </select>
                    </div>

                    <!-- Address -->
                    <div class="admin-form-group" style="grid-column: 1 / -1;">
                        <label class="admin-form-label" for="address">
                            <?= $isRtl ? 'العنوان التفصيلي' : 'Address / District' ?>
                        </label>
                        <input 
                            type="text" 
                            name="address" 
                            id="address" 
                            value="<?= e($formData['address']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                        >
                    </div>

                    <!-- Distance from Relevant Site -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="distance_from_relevant_site">
                            <?= $isRtl ? 'المسافة عن الحرم / الجمرات' : 'Distance from Haram / Jamarat' ?>
                        </label>
                        <input 
                            type="text" 
                            name="distance_from_relevant_site" 
                            id="distance_from_relevant_site" 
                            value="<?= e($formData['distance_from_relevant_site']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                        >
                    </div>

                    <!-- Air Conditioning -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="air_conditioning">
                            <?= $isRtl ? 'نظام التكييف' : 'Air Conditioning' ?>
                        </label>
                        <input 
                            type="text" 
                            name="air_conditioning" 
                            id="air_conditioning" 
                            value="<?= e($formData['air_conditioning']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                        >
                    </div>
                </div>
            </div>

            <!-- Section 3: Room & Facilities -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('layers', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تفاصيل الغرف والمرافق' : 'Room & Capacity Details' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Room Type -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="room_type">
                            <?= $isRtl ? 'نوع الغرفة / الإقامة' : 'Room Type' ?>
                        </label>
                        <input 
                            type="text" 
                            name="room_type" 
                            id="room_type" 
                            value="<?= e($formData['room_type']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                        >
                    </div>

                    <!-- Room Capacity -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="room_capacity">
                            <?= $isRtl ? 'سعة الغرفة (عدد النزلاء)' : 'Room Capacity (Number of Guests)' ?>
                        </label>
                        <input 
                            type="number" 
                            name="room_capacity" 
                            id="room_capacity" 
                            value="<?= e((string)$formData['room_capacity']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                            min="1" 
                            max="100"
                        >
                    </div>

                    <!-- Bathroom Type -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="bathroom_type">
                            <?= $isRtl ? 'نوع دورة المياه' : 'Bathroom Type' ?>
                        </label>
                        <input 
                            type="text" 
                            name="bathroom_type" 
                            id="bathroom_type" 
                            value="<?= e($formData['bathroom_type']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                        >
                    </div>

                    <!-- Bathroom Count -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="bathroom_count">
                            <?= $isRtl ? 'عدد دورات المياه' : 'Bathroom Count' ?>
                        </label>
                        <input 
                            type="number" 
                            name="bathroom_count" 
                            id="bathroom_count" 
                            value="<?= e((string)$formData['bathroom_count']) ?>" 
                            class="admin-form-input" 
                            style="height: 48px; border-radius: var(--radius-md); width: 100%;"
                            min="1" 
                            max="50"
                        >
                    </div>

                    <!-- Accessibility Features -->
                    <div class="admin-form-group" style="grid-column: 1 / -1;">
                        <label class="admin-form-label" for="accessibility_features">
                            <?= $isRtl ? 'خدمات ومرافق ذوي الاحتياجات الخاصة وكبار السن' : 'Accessibility & Special Needs Features' ?>
                        </label>
                        <textarea 
                            name="accessibility_features" 
                            id="accessibility_features" 
                            rows="2" 
                            class="admin-form-textarea" 
                            style="border-radius: var(--radius-md); width: 100%;"
                        ><?= e($formData['accessibility_features']) ?></textarea>
                    </div>

                    <!-- Notes (Arabic) -->
                    <div class="admin-form-group" style="grid-column: 1 / -1;">
                        <label class="admin-form-label" for="notes_ar">
                            <?= $isRtl ? 'ملاحظات إضافية حول السكن' : 'Additional Accommodation Notes' ?>
                        </label>
                        <textarea 
                            name="notes_ar" 
                            id="notes_ar" 
                            rows="3" 
                            class="admin-form-textarea" 
                            style="border-radius: var(--radius-md); width: 100%;"
                        ><?= e($formData['notes_ar']) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Form Action Buttons -->
            <div style="display: flex; gap: 1rem; justify-content: flex-end; align-items: center; padding-top: 1.5rem; border-top: 1px solid var(--admin-border-subtle); flex-wrap: wrap;">
                <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-btn admin-btn-outline" style="height: 48px; padding: 0 1.5rem;">
                    <?= icon('x', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                </a>
                <button type="submit" class="admin-btn admin-btn-primary" style="height: 48px; padding: 0 2rem;">
                    <?= icon('check-circle', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                </button>
            </div>
        </form>
    </section>

    <!-- Housing Media Section -->
    <?php
    $mediaRepo = new \HajjPlatform\Repositories\MediaRepository();
    $housingMedia = $mediaRepo->getEntityMedia('campaign_housing', $housingId, 'housing');
    ?>
    <?= renderMediaManager(
        'campaign_housing',
        $housingId,
        (int)$housing['campaign_id'],
        'housing',
        $housingMedia,
        !empty($housing['is_editable']),
        base_url('website/representative/media/action.php'),
        'website/representative/accommodation/edit.php?id=' . $housingId,
        $isRtl ? 'صور السكن' : 'Accommodation Images',
        $isRtl ? 'أضف صورًا لهذا المقر السكني.' : 'Add images for this accommodation.',
        false
    ) ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
