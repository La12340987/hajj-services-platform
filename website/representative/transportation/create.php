<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Add Transportation
 * 
 * Secure standalone creation workflow for representative-owned campaign transportation.
 * Shares underlying repository and validation rules with Campaign Wizard Step 3.
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeTransportRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'transportation';
$siteTitle = $isRtl ? 'إضافة خدمة نقل جديدة | بوابة ممثل الحملة' : 'Add Transportation | Representative Portal';

$transRepo = new RepresentativeTransportRepository();

// Load editable campaigns only (draft, changes_requested)
$editableCampaigns = $transRepo->getRepresentativeCampaigns($repUserId, true);
$transportModes = $transRepo->getTransportModes();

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
    'transport_mode_id' => '',
    'route_type'        => 'city_to_makkah',
    'origin'            => '',
    'destination'       => '',
    'provider_name'     => '',
    'vehicle_type'      => '',
    'schedule_text'     => '',
    'departure_time'    => '',
    'arrival_time'      => '',
    'route_notes'       => '',
    'included_in_price' => '1',
    'extra_cost'        => '',
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl 
            ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' 
            : 'Security token expired. Please try again.';
    } else {
        $formData['campaign_id'] = (int)($_POST['campaign_id'] ?? 0);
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

            $createRes = $transRepo->createTransport($formData['campaign_id'], $repUserId, $repoData);

            if ($createRes['success']) {
                Session::set('trans_flash', [
                    'type'       => 'success',
                    'message_ar' => $createRes['message'],
                    'message_en' => $createRes['message'],
                ]);
                header('Location: ' . base_url('website/representative/transportation/index.php'));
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
                <a href="<?= base_url('website/representative/transportation/index.php') ?>"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إضافة خدمة نقل' : 'Add Transportation' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('plus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إضافة خدمة نقل للحملة' : 'Add Transportation Record' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'أدخل بيانات وسيلة النقل والمسارات ومواعيد الرحلات لربطها بإحدى حملاتك القابلة للتعديل.' 
                    : 'Enter transport modes, routes, and schedule details linked to one of your editable campaigns.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Transportation' ?></span>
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
                    ? 'إضافة بيانات النقل تتطلب وجود مسودة حملة أو حملة طُلب تعديلها. حملاتك الحالية إما قيد المراجعة أو معتمدة ومنشورة.' 
                    : 'Adding transportation requires a draft campaign or a campaign with changes requested. Your current campaigns are either under review or published.' ?>
            </p>
            <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء مسودة حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
                <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="admin-btn admin-btn-outline">
                    <span><?= $isRtl ? 'العودة لسجل النقل' : 'Return to Transportation' ?></span>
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

        <!-- Transportation Form Card -->
        <section class="admin-card" style="padding: 2rem; max-width: 920px; margin: 0 auto;">
            <form method="POST" action="<?= base_url('website/representative/transportation/create.php') ?>" class="admin-form">
                <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                <!-- Section 1: Campaign & Transport Mode -->
                <div style="margin-bottom: 2rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('bus', 'icon-xs') ?>
                        <span><?= $isRtl ? 'ارتباط الحملة ووسيلة النقل' : 'Campaign & Transport Mode' ?></span>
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

                        <!-- Transport Mode Select -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="transport_mode_id">
                                <?= $isRtl ? 'وسيلة النقل المعتمدة *' : 'Transport Mode *' ?>
                            </label>
                            <select name="transport_mode_id" id="transport_mode_id" class="admin-form-select" style="height: 48px; border-radius: var(--radius-md); width: 100%;" required>
                                <option value=""><?= $isRtl ? '-- اختر وسيلة النقل --' : '-- Select Transport Mode --' ?></option>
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
                        <span><?= $isRtl ? 'حفظ خدمة النقل' : 'Save Transportation' ?></span>
                    </button>
                </div>
            </form>
        </section>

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
    <?php endif; ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
