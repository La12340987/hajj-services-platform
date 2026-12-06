<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Transportation Creation Workflow
 * 
 * Allows Administrators to add new transportation records directly,
 * linked to canonical campaigns, companies, and transport_modes.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminTransportRepository.php';
require_once $projectRoot . '/backend/services/AdminTransportService.php';

use HajjPlatform\Repositories\AdminTransportRepository;
use HajjPlatform\Services\AdminTransportService;

$activeAdminPage = 'transport';
$siteTitle = $isRtl ? 'إضافة سجل نقل جديد | لوحة تحكم حجك' : 'Add Transport Record | Hajjk Admin';

$adminRepo = new AdminTransportRepository();
$adminService = new AdminTransportService($adminRepo);

$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$campaigns = $adminRepo->getCampaignsList();
$modes = $adminRepo->getTransportModes();

$errors = [];
$formData = [
    'campaign_id'       => '',
    'transport_mode_id' => '',
    'route_type'        => 'city_to_makkah',
    'origin'            => 'جدة',
    'destination'       => 'مكة المكرمة',
    'provider_name'     => '',
    'vehicle_type'      => 'حافلة حديثة VIP',
    'schedule_text'     => '',
    'departure_time'    => '',
    'arrival_time'      => '',
    'route_notes'       => '',
    'included_in_price' => '1',
    'extra_cost'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
    } else {
        $formData['campaign_id'] = trim((string)($_POST['campaign_id'] ?? ''));
        $formData['transport_mode_id'] = trim((string)($_POST['transport_mode_id'] ?? ''));
        $formData['route_type'] = trim((string)($_POST['route_type'] ?? 'city_to_makkah'));
        $formData['origin'] = trim((string)($_POST['origin'] ?? ''));
        $formData['destination'] = trim((string)($_POST['destination'] ?? ''));
        $formData['provider_name'] = trim((string)($_POST['provider_name'] ?? ''));
        $formData['vehicle_type'] = trim((string)($_POST['vehicle_type'] ?? ''));
        $formData['schedule_text'] = trim((string)($_POST['schedule_text'] ?? ''));
        $formData['departure_time'] = trim((string)($_POST['departure_time'] ?? ''));
        $formData['arrival_time'] = trim((string)($_POST['arrival_time'] ?? ''));
        $formData['route_notes'] = trim((string)($_POST['route_notes'] ?? ''));
        $formData['included_in_price'] = !empty($_POST['included_in_price']) ? '1' : '0';
        $formData['extra_cost'] = trim((string)($_POST['extra_cost'] ?? ''));

        if ($formData['campaign_id'] === '') {
            $errors['campaign_id'] = $isRtl ? 'يجب اختيار الحملة التابع لها مسار النقل.' : 'Campaign selection is required.';
        }
        if ($formData['transport_mode_id'] === '') {
            $errors['transport_mode_id'] = $isRtl ? 'يجب اختيار وسيلة النقل.' : 'Transport mode is required.';
        }
        if ($formData['origin'] === '') {
            $errors['origin'] = $isRtl ? 'نقطة الانطلاق / التحرك مطلوبة.' : 'Origin point is required.';
        } elseif (mb_strlen($formData['origin']) > 150) {
            $errors['origin'] = $isRtl ? 'نقطة الانطلاق يجب ألا تتجاوز 150 حرفاً.' : 'Origin must not exceed 150 chars.';
        }
        if ($formData['destination'] === '') {
            $errors['destination'] = $isRtl ? 'نقطة الوصول مطلوبة.' : 'Destination point is required.';
        } elseif (mb_strlen($formData['destination']) > 150) {
            $errors['destination'] = $isRtl ? 'نقطة الوصول يجب ألا تتجاوز 150 حرفاً.' : 'Destination must not exceed 150 chars.';
        }

        if (empty($errors)) {
            $payload = [
                'campaign_id'       => (int)$formData['campaign_id'],
                'transport_mode_id' => (int)$formData['transport_mode_id'],
                'route_type'        => $formData['route_type'],
                'origin'            => $formData['origin'],
                'destination'       => $formData['destination'],
                'provider_name'     => $formData['provider_name'],
                'vehicle_type'      => $formData['vehicle_type'],
                'schedule_text'     => $formData['schedule_text'],
                'departure_time'    => !empty($formData['departure_time']) ? $formData['departure_time'] : null,
                'arrival_time'      => !empty($formData['arrival_time']) ? $formData['arrival_time'] : null,
                'route_notes'       => $formData['route_notes'],
                'included_in_price' => $formData['included_in_price'] === '1' ? 1 : 0,
                'extra_cost'        => $formData['extra_cost'] !== '' ? $formData['extra_cost'] : null,
            ];

            $res = $adminService->createTransport($payload, $_FILES, $adminUserId, $ipAddress, $userAgent);
            if ($res['success']) {
                $destUrl = base_url('website/admin/transport/index.php?created=1');
                header('Location: ' . $destUrl);
                exit;
            } else {
                $errors['general'] = $res['message'] ?? ($isRtl ? 'تعذر حفظ سجل النقل.' : 'Failed to save transport record.');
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
                <a href="<?= base_url('website/admin/transport/index.php') ?>" class="admin-breadcrumb-link">
                    <span><?= $isRtl ? 'إدارة النقل والتنقل' : 'Transportation' ?></span>
                </a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إضافة سجل نقل جديد' : 'New Record' ?></span>
            </nav>
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('bus', 'icon-md') ?>
                </div>
                <div>
                    <h1 class="admin-page-title"><?= $isRtl ? 'إضافة مسار أو وسيلة نقل جديدة' : 'New Transportation Record' ?></h1>
                    <p class="admin-page-desc"><?= $isRtl ? 'إدخال مواصفات النقل والمواصلات الترددية للمشاعر والمدن وربطها بالحملة' : 'Configure shuttle routes, intercity transit, and vehicle specifications for an approved campaign' ?></p>
                </div>
            </div>
        </div>
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/transport/index.php') ?>" class="admin-btn admin-btn-outline">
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
    <form method="POST" action="<?= base_url('website/admin/transport/create.php') ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

        <div class="admin-form-card">
            <div class="admin-form-card-header">
                <div class="admin-form-card-icon">
                    <?= icon('bus', 'icon-sm') ?>
                </div>
                <div>
                    <h2 class="admin-form-card-title"><?= $isRtl ? 'بيانات ومواصفات وسيلة النقل والمسار' : 'Transport & Route Details' ?></h2>
                    <p class="admin-form-card-subtitle"><?= $isRtl ? 'حدد الحملة التابع لها مسار النقل، نوع المسار، ونقاط الانطلاق والوصول والمواصفات المعتمدة' : 'Specify campaign, route type, departure & arrival points, and vehicle specs' ?></p>
                </div>
            </div>

            <div class="admin-form-grid grid-2-cols">
                <!-- Campaign Select (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="campaign_id" class="admin-field-label">
                        <?= $isRtl ? 'الحملة التابع لها مسار النقل' : 'Target Campaign' ?> <span class="required-star">*</span>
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

                <!-- Transport Mode -->
                <div class="admin-field">
                    <label for="transport_mode_id" class="admin-field-label">
                        <?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?> <span class="required-star">*</span>
                    </label>
                    <select id="transport_mode_id" name="transport_mode_id" class="admin-select <?= isset($errors['transport_mode_id']) ? 'is-invalid' : '' ?>" required>
                        <option value=""><?= $isRtl ? '-- اختر وسيلة النقل --' : '-- Select Mode --' ?></option>
                        <?php foreach ($modes as $m): ?>
                            <option value="<?= (int)$m['id'] ?>" <?= (string)$formData['transport_mode_id'] === (string)$m['id'] ? 'selected' : '' ?>>
                                <?= e($isRtl ? $m['name_ar'] : ($m['name_en'] ?? $m['name_ar'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['transport_mode_id'])): ?>
                        <div class="admin-field-error"><?= e($errors['transport_mode_id']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Route Type -->
                <div class="admin-field">
                    <label for="route_type" class="admin-field-label">
                        <?= $isRtl ? 'نوع المسار' : 'Route Type' ?> <span class="required-star">*</span>
                    </label>
                    <select id="route_type" name="route_type" class="admin-select" required>
                        <option value="city_to_makkah" <?= $formData['route_type'] === 'city_to_makkah' ? 'selected' : '' ?>><?= $isRtl ? 'من مدينة الانطلاق إلى مكة المكرمة' : 'City to Makkah' ?></option>
                        <option value="holy_sites_corridor" <?= in_array($formData['route_type'], ['holy_sites_corridor', 'internal_mashair'], true) ? 'selected' : '' ?>><?= $isRtl ? 'مسار المشاعر المقدسة (منى - عرفات - مزدلفة)' : 'Holy Sites Corridor' ?></option>
                        <option value="internal_shuttle" <?= $formData['route_type'] === 'internal_shuttle' ? 'selected' : '' ?>><?= $isRtl ? 'النقل الترددي الداخلي بمكة' : 'Internal Makkah Shuttle' ?></option>
                        <option value="intercity" <?= $formData['route_type'] === 'intercity' ? 'selected' : '' ?>><?= $isRtl ? 'بين المدن (مكة - المدينة)' : 'Intercity (Makkah - Madinah)' ?></option>
                        <option value="airport_transfer" <?= $formData['route_type'] === 'airport_transfer' ? 'selected' : '' ?>><?= $isRtl ? 'استقبال وتوديع المطار' : 'Airport Transfer' ?></option>
                        <option value="other" <?= $formData['route_type'] === 'other' ? 'selected' : '' ?>><?= $isRtl ? 'مسار آخر' : 'Other Route' ?></option>
                    </select>
                </div>

                <!-- Origin -->
                <div class="admin-field">
                    <label for="origin" class="admin-field-label">
                        <?= $isRtl ? 'نقطة الانطلاق' : 'Origin / Departure Point' ?> <span class="required-star">*</span>
                    </label>
                    <input type="text" id="origin" name="origin" value="<?= e($formData['origin']) ?>" class="admin-input <?= isset($errors['origin']) ? 'is-invalid' : '' ?>" placeholder="<?= $isRtl ? 'مثال: مطار الملك عبدالعزيز بجدة / محطة قطار الحرمين' : 'e.g. King Abdulaziz Airport Jeddah' ?>" required>
                    <?php if (isset($errors['origin'])): ?>
                        <div class="admin-field-error"><?= e($errors['origin']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Destination -->
                <div class="admin-field">
                    <label for="destination" class="admin-field-label">
                        <?= $isRtl ? 'نقطة الوصول' : 'Destination Point' ?> <span class="required-star">*</span>
                    </label>
                    <input type="text" id="destination" name="destination" value="<?= e($formData['destination']) ?>" class="admin-input <?= isset($errors['destination']) ? 'is-invalid' : '' ?>" placeholder="<?= $isRtl ? 'مثال: مقر سكن الحجاج بمكة / مخيمات منى' : 'e.g. Makkah Pilgrim Accommodation' ?>" required>
                    <?php if (isset($errors['destination'])): ?>
                        <div class="admin-field-error"><?= e($errors['destination']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Vehicle Type -->
                <div class="admin-field">
                    <label for="vehicle_type" class="admin-field-label">
                        <?= $isRtl ? 'نوع المركبة ومواصفاتها' : 'Vehicle Type & Specs' ?>
                    </label>
                    <input type="text" id="vehicle_type" name="vehicle_type" value="<?= e($formData['vehicle_type']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: حافلة مرسيدس VIP موديل 2024 مزودة بـ WiFi' : 'e.g. Mercedes VIP Bus 2024 with WiFi' ?>">
                </div>

                <!-- Provider Name -->
                <div class="admin-field">
                    <label for="provider_name" class="admin-field-label">
                        <?= $isRtl ? 'الجهة المشغلة أو شركة النقل' : 'Transport Operator' ?>
                    </label>
                    <input type="text" id="provider_name" name="provider_name" value="<?= e($formData['provider_name']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: النقابة العامة للسيارات / شركة سابتكو' : 'e.g. SAPTCO / NAQABA' ?>">
                </div>

                <!-- Schedule Text (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="schedule_text" class="admin-field-label">
                        <?= $isRtl ? 'مواعيد وجداول الرحلات' : 'Schedule Description' ?>
                    </label>
                    <input type="text" id="schedule_text" name="schedule_text" value="<?= e($formData['schedule_text']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: رحلات ترددية منتظمة على مدار الساعة يوم التروية ويوم النحر' : 'e.g. Regular 24/7 shuttle service on Tarwiyah & Nahr days' ?>">
                </div>

                <!-- Departure Time -->
                <div class="admin-field">
                    <label for="departure_time" class="admin-field-label">
                        <?= $isRtl ? 'وقت التحرك المحدد (اختياري)' : 'Scheduled Departure' ?>
                    </label>
                    <input type="text" id="departure_time" name="departure_time" value="<?= e($formData['departure_time']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: 08:00 صباحاً' : 'e.g. 08:00 AM' ?>">
                </div>

                <!-- Arrival Time -->
                <div class="admin-field">
                    <label for="arrival_time" class="admin-field-label">
                        <?= $isRtl ? 'وقت الوصول المتوقع (اختياري)' : 'Estimated Arrival' ?>
                    </label>
                    <input type="text" id="arrival_time" name="arrival_time" value="<?= e($formData['arrival_time']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: 11:30 صباحاً' : 'e.g. 11:30 AM' ?>">
                </div>

                <!-- Included in price & extra cost -->
                <div class="admin-field">
                    <label class="admin-field-label"><?= $isRtl ? 'الشمول في سعر الباقة' : 'Pricing Status' ?></label>
                    <label class="admin-toggle-row" for="included_in_price">
                        <input type="checkbox" id="included_in_price" name="included_in_price" value="1" <?= $formData['included_in_price'] === '1' ? 'checked' : '' ?>>
                        <span class="admin-toggle-label"><?= $isRtl ? 'تكلفة النقل مشمولة في السعر الإجمالي للباقة' : 'Included in overall package price' ?></span>
                    </label>
                </div>

                <div class="admin-field">
                    <label for="extra_cost" class="admin-field-label">
                        <?= $isRtl ? 'رسوم إضافية إن وجدت (ر.س)' : 'Extra Fee (SAR if applicable)' ?>
                    </label>
                    <input type="number" step="0.01" min="0" id="extra_cost" name="extra_cost" value="<?= e($formData['extra_cost']) ?>" class="admin-input" placeholder="0.00">
                </div>

                <!-- Transport Image Upload Box (Full Width) -->
                <div class="admin-field col-span-full">
                    <label class="admin-field-label"><?= $isRtl ? 'صورة وسيلة النقل أو الحافلة (اختياري)' : 'Vehicle Photo (Optional)' ?></label>
                    <div class="admin-upload-box" onclick="document.getElementById('transport_image').click()">
                        <input type="file" id="transport_image" name="transport_image" accept="image/*" style="display: none;" onchange="updateUploadBadge(this, 'transport_image_badge')">
                        <div class="admin-upload-icon">
                            <?= icon('bus', 'icon-md') ?>
                        </div>
                        <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صورة وسيلة النقل' : 'Click to select vehicle photo' ?></div>
                        <div class="admin-upload-hint"><?= $isRtl ? 'الصيغ المدعومة: JPG, PNG, WEBP (الحد الأقصى: 5 ميجابايت)' : 'Supported: JPG, PNG, WEBP (Max 5MB)' ?></div>
                        <div id="transport_image_badge" class="admin-upload-file-badge" style="display: none;"></div>
                    </div>
                </div>

                <!-- Route Notes (Full Width) -->
                <div class="admin-field col-span-full">
                    <label for="route_notes" class="admin-field-label">
                        <?= $isRtl ? 'ملاحظات وتفاصيل إضافية عن المسار' : 'Route Notes' ?>
                    </label>
                    <textarea id="route_notes" name="route_notes" rows="3" class="admin-textarea" placeholder="<?= $isRtl ? 'ملاحظات تنظيمية حول مواقف الحافلات والتجمع ونقاط الصعود...' : 'Operational notes regarding bus stops, assembly points...' ?>"><?= e($formData['route_notes']) ?></textarea>
                </div>
            </div>

            <!-- Action Footer -->
            <div class="admin-form-actions">
                <a href="<?= base_url('website/admin/transport/index.php') ?>" class="admin-btn admin-btn-outline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    <span><?= $isRtl ? 'إلغاء والعودة' : 'Cancel' ?></span>
                </a>
                <button type="submit" class="admin-btn admin-btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    <span><?= $isRtl ? 'حفظ سجل النقل' : 'Save Transport Record' ?></span>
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
