<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Edit Transportation
 * 
 * Secure edit workflow for representative-owned campaign transportation.
 * Strictly verifies ownership and campaign editability (draft, changes_requested).
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 2) . '/includes/media_manager.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeTransportRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$transportId = (int)($_GET['id'] ?? 0);
if ($transportId <= 0) {
    header('Location: ' . base_url('website/representative/transportation/index.php'));
    exit;
}

$transRepo = new RepresentativeTransportRepository();
$transport = $transRepo->getTransportByIdAndRep($transportId, $repUserId);

if (!$transport) {
    Session::set('trans_flash', [
        'type'       => 'error',
        'message_ar' => 'سجل النقل غير موجود أو لا تملك صلاحية الوصول إليه.',
        'message_en' => 'Transportation record not found or access denied.',
    ]);
    header('Location: ' . base_url('website/representative/transportation/index.php'));
    exit;
}

if (empty($transport['is_editable'])) {
    Session::set('trans_flash', [
        'type'       => 'error',
        'message_ar' => 'لا يمكن تعديل خدمة النقل لأن الحملة المرتبطة بها ليست في حالة قابلة للتعديل.',
        'message_en' => 'Cannot edit transportation: the associated campaign is not in an editable state.',
    ]);
    header('Location: ' . base_url('website/representative/transportation/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'transportation';
$siteTitle = $isRtl ? 'تعديل خدمة النقل | بوابة ممثل الحملة' : 'Edit Transportation | Representative Portal';

$transportModes = $transRepo->getTransportModes();

$errors = [];
$formData = [
    'transport_mode_id' => (int)$transport['transport_mode_id'],
    'route_type'        => (string)$transport['route_type'],
    'origin'            => (string)$transport['origin'],
    'destination'       => (string)$transport['destination'],
    'provider_name'     => (string)($transport['provider_name'] ?? ''),
    'vehicle_type'      => (string)($transport['vehicle_type'] ?? ''),
    'schedule_text'     => (string)($transport['schedule_text'] ?? ''),
    'departure_time'    => (string)($transport['departure_time'] ?? ''),
    'arrival_time'      => (string)($transport['arrival_time'] ?? ''),
    'route_notes'       => (string)($transport['route_notes'] ?? ''),
    'included_in_price' => !empty($transport['included_in_price']) ? '1' : '0',
    'extra_cost'        => $transport['extra_cost'] !== null ? (string)$transport['extra_cost'] : '',
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl 
            ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' 
            : 'Security token expired. Please try again.';
    } else {
        $formData['transport_mode_id'] = (int)($_POST['transport_mode_id'] ?? 0);
        $formData['route_type'] = trim((string)($_POST['route_type'] ?? 'city_to_makkah'));
        $formData['origin'] = trim((string)($_POST['origin'] ?? ''));
        $formData['destination'] = trim((string)($_POST['destination'] ?? ''));
        $formData['provider_name'] = trim((string)($_POST['provider_name'] ?? ''));
        $formData['vehicle_type'] = trim((string)($_POST['vehicle_type'] ?? ''));
        $formData['schedule_text'] = trim((string)($_POST['schedule_text'] ?? ''));
        $formData['departure_time'] = trim((string)($_POST['departure_time'] ?? ''));
        $formData['arrival_time'] = trim((string)($_POST['arrival_time'] ?? ''));
        $formData['route_notes'] = trim((string)($_POST['route_notes'] ?? ''));
        $formData['included_in_price'] = isset($_POST['included_in_price']) ? '1' : '0';
        $formData['extra_cost'] = trim((string)($_POST['extra_cost'] ?? ''));

        // Validation: Transport Mode
        if ($formData['transport_mode_id'] <= 0) {
            $errors['transport_mode_id'] = $isRtl ? 'يرجى اختيار وسيلة النقل.' : 'Please select a transport mode.';
        }

        // Validation: Route Type
        $allowedRouteTypes = ['city_to_makkah', 'holy_sites_corridor', 'internal_shuttle', 'other'];
        if (!in_array($formData['route_type'], $allowedRouteTypes, true)) {
            $errors['route_type'] = $isRtl ? 'نوع المسار المحدد غير صالح.' : 'Invalid route type.';
        }

        // Validation: Origin & Destination
        if ($formData['origin'] === '') {
            $errors['origin'] = $isRtl ? 'نقطة الانطلاق / المغادرة مطلوبة.' : 'Origin / departure city is required.';
        }
        if ($formData['destination'] === '') {
            $errors['destination'] = $isRtl ? 'وجهة الوصول مطلوبة.' : 'Destination is required.';
        }

        // Validation: Extra Cost if not included
        if ($formData['included_in_price'] === '0') {
            if ($formData['extra_cost'] === '' || !is_numeric($formData['extra_cost']) || (float)$formData['extra_cost'] < 0) {
                $errors['extra_cost'] = $isRtl ? 'يرجى إدخال التكلفة الإضافية بشكل صحيح.' : 'Please enter a valid extra cost.';
            }
        }

        if (empty($errors)) {
            $repoData = [
                'transport_mode_id' => $formData['transport_mode_id'],
                'route_type'        => $formData['route_type'],
                'origin'            => $formData['origin'],
                'destination'       => $formData['destination'],
                'provider_name'     => $formData['provider_name'],
                'vehicle_type'      => $formData['vehicle_type'],
                'schedule_text'     => $formData['schedule_text'],
                'departure_time'    => $formData['departure_time'] ?: null,
                'arrival_time'      => $formData['arrival_time'] ?: null,
                'route_notes'       => $formData['route_notes'],
                'included_in_price' => $formData['included_in_price'] === '1',
                'extra_cost'        => $formData['included_in_price'] === '0' ? $formData['extra_cost'] : null,
            ];

            $updateRes = $transRepo->updateTransport($transportId, $repUserId, $repoData);

            if ($updateRes['success']) {
                Session::set('trans_flash', [
                    'type'       => 'success',
                    'message_ar' => $updateRes['message'],
                    'message_en' => $updateRes['message'],
                ]);
                header('Location: ' . base_url('website/representative/transportation/index.php'));
                exit;
            } else {
                $errors['general'] = $updateRes['message'];
            }
        }
    }
}

$campName = $isRtl 
    ? ($transport['campaign_name_ar'] ?: $transport['campaign_name_en']) 
    : ($transport['campaign_name_en'] ?: $transport['campaign_name_ar']);

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/representative/transportation/index.php') ?>"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تعديل خدمة النقل' : 'Edit Transportation' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('edit-3', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'تعديل خدمة النقل' : 'Edit Transportation' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'تعديل تفاصيل النقل والمسارات المرتبطة بالحملة: ' . e($campName) 
                    : 'Modify transport details and route linked to campaign: ' . e($campName) ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/transportation/view.php?id=' . $transportId) ?>" class="admin-btn admin-btn-outline">
                <?= icon('eye', 'icon-xs') ?>
                <span><?= $isRtl ? 'عرض التفاصيل' : 'View Details' ?></span>
            </a>
            <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Transportation' ?></span>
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

    <!-- Transportation Edit Form Card -->
    <section class="admin-card" style="padding: 2rem; max-width: 920px; margin: 0 auto;">
        <form method="POST" action="<?= base_url('website/representative/transportation/edit.php?id=' . $transportId) ?>" class="admin-form">
            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

            <!-- Section 1: Linked Campaign & Transport Mode -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('bus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'الحملة ووسيلة النقل' : 'Campaign & Transport Mode' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Campaign (Read-only on edit) -->
                    <div class="admin-form-group">
                        <label class="admin-form-label">
                            <?= $isRtl ? 'الحملة التابعة لها' : 'Target Campaign' ?>
                        </label>
                        <input type="text" class="admin-form-input" 
                               value="<?= e($campName) ?> (<?= e((string)$transport['season_year']) ?>)" 
                               disabled 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%; background: var(--admin-bg-alt); color: var(--admin-text-muted); cursor: not-allowed;">
                    </div>

                    <!-- Transport Mode Select -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="transport_mode_id">
                            <?= $isRtl ? 'وسيلة النقل المعتمدة *' : 'Transport Mode *' ?>
                        </label>
                        <select name="transport_mode_id" id="transport_mode_id" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                            <?php foreach ($transportModes as $tm): ?>
                                <option value="<?= (int)$tm['id'] ?>" <?= (int)$formData['transport_mode_id'] === (int)$tm['id'] ? 'selected' : '' ?>>
                                    <?= e($isRtl ? $tm['name_ar'] : $tm['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Route & Destination -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('map-pin', 'icon-xs') ?>
                    <span><?= $isRtl ? 'بيانات المسار والانطلاق' : 'Route & Waypoints' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <!-- Route Type -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="route_type">
                            <?= $isRtl ? 'تصنيف المسار *' : 'Route Classification *' ?>
                        </label>
                        <select name="route_type" id="route_type" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                            <option value="city_to_makkah" <?= $formData['route_type'] === 'city_to_makkah' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'من مدينة الانطلاق إلى مكة المكرمة' : 'From Departure City to Makkah' ?>
                            </option>
                            <option value="holy_sites_corridor" <?= $formData['route_type'] === 'holy_sites_corridor' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'بين المشاعر المقدسة (منى - عرفات - مزدلفة)' : 'Holy Sites Corridor (Mina - Arafat - Muzdalifah)' ?>
                            </option>
                            <option value="internal_shuttle" <?= $formData['route_type'] === 'internal_shuttle' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'ترددي داخلي (الحرم - الفندق / المخيم)' : 'Internal Shuttle (Haram - Hotel/Camp)' ?>
                            </option>
                            <option value="other" <?= $formData['route_type'] === 'other' ? 'selected' : '' ?>>
                                <?= $isRtl ? 'مسار أو خدمة أخرى' : 'Other Route' ?>
                            </option>
                        </select>
                    </div>

                    <!-- Provider Name -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="provider_name">
                            <?= $isRtl ? 'اسم الناقل / الشركة المشغلة' : 'Transport Provider / Operator' ?>
                        </label>
                        <input type="text" name="provider_name" id="provider_name" class="admin-form-input" 
                               value="<?= e($formData['provider_name']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: شركة نقابة السيارات، قطار الحرمين' : 'e.g. Saudi Railways, SAPTCO' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Origin -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="origin">
                            <?= $isRtl ? 'نقطة / مدينة الانطلاق *' : 'Origin / Departure City *' ?>
                        </label>
                        <input type="text" name="origin" id="origin" class="admin-form-input" 
                               value="<?= e($formData['origin']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: مطار الملك خالد بالرياض، أو محطة قطار المدينة' : 'e.g. Riyadh, Medina Train Station' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                    </div>

                    <!-- Destination -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="destination">
                            <?= $isRtl ? 'وجهة الوصول *' : 'Destination *' ?>
                        </label>
                        <input type="text" name="destination" id="destination" class="admin-form-input" 
                               value="<?= e($formData['destination']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: مكة المكرمة - العزيزية، أو مخيم منى' : 'e.g. Makkah - Aziziyah, Mina Camp' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                    </div>
                </div>
            </div>

            <!-- Section 3: Vehicle Specs & Schedule -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('clock', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مواصفات المركبة والمواعيد' : 'Vehicle Specifications & Schedule' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <!-- Vehicle Type -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="vehicle_type">
                            <?= $isRtl ? 'نوع وطراز المركبة' : 'Vehicle Model / Type' ?>
                        </label>
                        <input type="text" name="vehicle_type" id="vehicle_type" class="admin-form-input" 
                               value="<?= e($formData['vehicle_type']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: حافلة مرسيدس VIP موديل 2024، 45 راكب' : 'e.g. Mercedes VIP Bus 2024, 45 Seats' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>

                    <!-- Schedule Text -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="schedule_text">
                            <?= $isRtl ? 'جدول ومواعيد الرحلات' : 'Schedule Description' ?>
                        </label>
                        <input type="text" name="schedule_text" id="schedule_text" class="admin-form-input" 
                               value="<?= e($formData['schedule_text']) ?>" 
                               placeholder="<?= $isRtl ? 'مثال: انطلاق يوم 8 ذو الحجة الساعة 7 صباحاً' : 'e.g. Departure 8 Dhul Hijjah at 7:00 AM' ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <!-- Departure Time -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="departure_time">
                            <?= $isRtl ? 'وقت المغادرة التقديري' : 'Estimated Departure Time' ?>
                        </label>
                        <input type="time" name="departure_time" id="departure_time" class="admin-form-input" 
                               value="<?= e($formData['departure_time']) ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>

                    <!-- Arrival Time -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="arrival_time">
                            <?= $isRtl ? 'وقت الوصول التقديري' : 'Estimated Arrival Time' ?>
                        </label>
                        <input type="time" name="arrival_time" id="arrival_time" class="admin-form-input" 
                               value="<?= e($formData['arrival_time']) ?>" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>
                </div>
            </div>

            <!-- Section 4: Cost & Inclusions -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('tag', 'icon-xs') ?>
                    <span><?= $isRtl ? 'التكلفة والشمول في باقة الحملة' : 'Pricing & Package Inclusions' ?></span>
                </h3>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; align-items: center;">
                    <!-- Included in price checkbox -->
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label style="display: flex; align-items: center; gap: 0.75rem; cursor: pointer; font-weight: 700; color: var(--admin-text-title); padding: 0.75rem 1rem; border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); background: var(--admin-card-bg);">
                            <input type="checkbox" name="included_in_price" id="included_in_price" value="1" <?= $formData['included_in_price'] === '1' ? 'checked' : '' ?> style="width: 20px; height: 20px; accent-color: var(--primary);">
                            <span><?= $isRtl ? 'الخدمة مشمولة ضمن سعر الباقة الإجمالي' : 'Included in Total Package Price' ?></span>
                        </label>
                    </div>

                    <!-- Extra Cost (if not included) -->
                    <div class="admin-form-group" id="extra_cost_group" style="<?= $formData['included_in_price'] === '1' ? 'display: none;' : '' ?>">
                        <label class="admin-form-label" for="extra_cost">
                            <?= $isRtl ? 'التكلفة الإضافية (ر.س)' : 'Extra Cost (SAR)' ?>
                        </label>
                        <input type="number" step="0.01" min="0" name="extra_cost" id="extra_cost" class="admin-form-input" 
                               value="<?= e($formData['extra_cost']) ?>" 
                               placeholder="0.00" 
                               style="height: 48px; border-radius: var(--radius-md); width: 100%;">
                    </div>
                </div>
            </div>

            <!-- Section 5: Notes & Route Details -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('file-text', 'icon-xs') ?>
                    <span><?= $isRtl ? 'ملاحظات وتفاصيل إضافية' : 'Additional Route Notes' ?></span>
                </h3>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="route_notes">
                        <?= $isRtl ? 'تفاصيل المسار والخدمات المرافقة' : 'Route Details & Onboard Services' ?>
                    </label>
                    <textarea name="route_notes" id="route_notes" class="admin-form-textarea" rows="4" 
                              placeholder="<?= $isRtl ? 'مثال: تتوفر وجبات خفيفة ومشروبات، شاشات عرض، مقاعد مريحة مخصصة لكبار السن...' : 'e.g. Snacks and beverages provided, senior-friendly seating, Wi-Fi...' ?>" 
                              style="border-radius: var(--radius-md); width: 100%;"><?= e($formData['route_notes']) ?></textarea>
                </div>
            </div>

            <!-- Actions -->
            <div style="display: flex; gap: 1rem; justify-content: flex-end; padding-top: 1.5rem; border-top: 1px solid var(--admin-border-subtle);">
                <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="admin-btn admin-btn-outline" style="min-width: 120px;">
                    <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                </a>
                <button type="submit" class="admin-btn admin-btn-primary" style="min-width: 160px;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                </button>
            </div>
        </form>
    </section>

    <!-- Transportation Media Section -->
    <?php
    $mediaRepo = new \HajjPlatform\Repositories\MediaRepository();
    $transMedia = $mediaRepo->getEntityMedia('campaign_transportation', $transportId, 'transportation');
    ?>
    <?= renderMediaManager(
        'campaign_transportation',
        $transportId,
        (int)$transport['campaign_id'],
        'transportation',
        $transMedia,
        !empty($transport['is_editable']),
        base_url('website/representative/media/action.php'),
        'website/representative/transportation/edit.php?id=' . $transportId,
        $isRtl ? 'صور وسيلة النقل' : 'Transportation Images',
        $isRtl ? 'أضف صورًا لوسيلة النقل الخاصة بهذا المسار.' : 'Add images for the transportation service on this route.',
        false
    ) ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var includedCheckbox = document.getElementById('included_in_price');
        var costGroup = document.getElementById('extra_cost_group');
        if (includedCheckbox && costGroup) {
            includedCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    costGroup.style.display = 'none';
                } else {
                    costGroup.style.display = 'block';
                }
            });
        }
    });
    </script>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
