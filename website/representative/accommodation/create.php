<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Add Accommodation
 * 
 * Secure standalone creation workflow for representative-owned campaign accommodation.
 * Shares underlying repository and validation rules with Campaign Wizard Step 2.
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeAccommodationRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'accommodation';
$siteTitle = $isRtl ? 'إضافة سكن جديد | بوابة ممثل الحملة' : 'Add Accommodation | Representative Portal';

$accomRepo = new RepresentativeAccommodationRepository();

// Load editable campaigns only (draft, changes_requested)
$editableCampaigns = $accomRepo->getRepresentativeCampaigns($repUserId, true);
$locations = $accomRepo->getHousingLocations();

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
    'campaign_id'                 => $preselectedCampaignId ?: '',
    'housing_location_id'         => '',
    'accommodation_name'          => '',
    'accommodation_type'          => 'hotel',
    'address'                     => '',
    'distance_from_relevant_site' => '',
    'room_type'                   => '',
    'room_capacity'               => '',
    'bathroom_type'               => '',
    'bathroom_count'              => '',
    'air_conditioning'            => '',
    'accessibility_features'      => '',
    'notes_ar'                    => '',
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl 
            ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' 
            : 'Security token expired. Please try again.';
    } else {
        $formData['campaign_id'] = (int)($_POST['campaign_id'] ?? 0);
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

        // Validation: Location
        if ($formData['housing_location_id'] <= 0) {
            $errors['housing_location_id'] = $isRtl ? 'يرجى اختيار موقع السكن.' : 'Please select a housing location.';
        }

        // Validation: Accommodation Name
        if ($formData['accommodation_name'] === '') {
            $errors['accommodation_name'] = $isRtl ? 'اسم مقر الإقامة أو الفندق مطلوب.' : 'Accommodation name is required.';
        }

        if (empty($errors)) {
            $createRes = $accomRepo->createHousing($formData['campaign_id'], $repUserId, $formData);

            if ($createRes['success']) {
                Session::set('accom_flash', [
                    'type'       => 'success',
                    'message_ar' => $createRes['message'],
                    'message_en' => $createRes['message'],
                ]);
                header('Location: ' . base_url('website/representative/accommodation/index.php'));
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
                <a href="<?= base_url('website/representative/accommodation/index.php') ?>"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إضافة سكن' : 'Add Accommodation' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('plus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إضافة بيانات سكن للحملة' : 'Add Accommodation Record' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'أدخل بيانات مقر الإقامة أو المخيم في مكة والمشاعر المقدسة وربطها بإحدى حملاتك القابلة للتعديل.' 
                    : 'Enter accommodation or camp details in Makkah and Holy Sites linked to one of your editable campaigns.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Accommodation' ?></span>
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
                    ? 'إضافة بيانات السكن تتطلب وجود مسودة حملة أو حملة طُلب تعديلها. حملاتك الحالية إما قيد المراجعة أو معتمدة ومنشورة.' 
                    : 'Adding accommodation requires a draft campaign or a campaign with changes requested. Your current campaigns are either under review or published.' ?>
            </p>
            <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء مسودة حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
                <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
                    <span><?= $isRtl ? 'العودة لسجل السكن' : 'Return to Accommodation' ?></span>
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

        <!-- Accommodation Form Card -->
        <section class="admin-card" style="padding: 2rem; max-width: 920px; margin: 0 auto;">
            <form method="POST" action="<?= base_url('website/representative/accommodation/create.php') ?>" class="admin-form">
                <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                <!-- Section 1: Campaign & Location -->
                <div style="margin-bottom: 2rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('map-pin', 'icon-xs') ?>
                        <span><?= $isRtl ? 'ارتباط الحملة وموقع السكن' : 'Campaign & Location Linkage' ?></span>
                    </h3>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                        <!-- Campaign Select -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="campaign_id">
                                <?= $isRtl ? 'الحملة التابعة لها *' : 'Target Campaign *' ?>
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

                        <!-- Housing Location Select -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="housing_location_id">
                                <?= $isRtl ? 'الموقع الجغرافي / المشعر *' : 'Housing Location *' ?>
                            </label>
                            <select name="housing_location_id" id="housing_location_id" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                                <option value=""><?= $isRtl ? '-- اختر الموقع --' : '-- Select Location --' ?></option>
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
                                placeholder="<?= $isRtl ? 'مثال: فندق أبراج الضيافة، مخيم فئة أ' : 'e.g. Al-Deyafa Towers, Mina Camp Category A' ?>" 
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
                                placeholder="<?= $isRtl ? 'مثال: مكة المكرمة - العزيزية الشمالية، طريق الملك فهد' : 'e.g. Makkah - Al Aziziyah, King Fahd Road' ?>"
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
                                placeholder="<?= $isRtl ? 'مثال: 450 متر عن ساحات الحرم' : 'e.g. 450 meters from Haram courtyards' ?>"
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
                                placeholder="<?= $isRtl ? 'مثال: مركزي، سبليت، فريون مطور' : 'e.g. Central, Split, Advanced Freon' ?>"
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
                                placeholder="<?= $isRtl ? 'مثال: غرفة ثنائية، غرفة رباعية، خيمة مطورة' : 'e.g. Double Room, Quad Room' ?>"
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
                                placeholder="<?= $isRtl ? 'مثال: 4' : 'e.g. 4' ?>"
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
                                placeholder="<?= $isRtl ? 'مثال: خاصة داخل الغرفة، مشتركة' : 'e.g. Private En-suite, Shared' ?>"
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
                                placeholder="<?= $isRtl ? 'مثال: 1' : 'e.g. 1' ?>"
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
                                placeholder="<?= $isRtl ? 'مثال: مصاعد مهيأة، مسارات كراسي متحركة، دورات مياه مجهزة' : 'e.g. Wheelchair accessible ramps, elevators' ?>"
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
                                placeholder="<?= $isRtl ? 'أي تفاصيل أخرى ترغب في توضيحها حول مقر الإقامة...' : 'Any further details regarding this accommodation...' ?>"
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
                        <span><?= $isRtl ? 'حفظ بيانات السكن' : 'Save Accommodation' ?></span>
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
