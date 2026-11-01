<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Manage Additional Services
 * 
 * Campaign-centered multi-select management of additional services:
 * - Strictly guarded by require_approved_representative()
 * - Server-side ownership & editability enforcement (IDOR protection)
 * - Single source of truth: delegates to CampaignSubmissionRepository::saveServices()
 * - Updates Step 5 completion on current active submission only
 * - Light/Dark theme and RTL/LTR support matching Representative Portal shell
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeServicesRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'services';
$siteTitle = $isRtl ? 'إدارة الخدمات الإضافية | بوابة ممثل الحملة' : 'Manage Additional Services | Representative Portal';

$servicesRepo = new RepresentativeServicesRepository();

// Load representative campaigns
$allRepCampaigns = $servicesRepo->getRepresentativeCampaigns($repUserId, false);
$editableCampaigns = $servicesRepo->getRepresentativeCampaigns($repUserId, true);
$hasCampaigns = !empty($allRepCampaigns);
$hasEditableCampaigns = !empty($editableCampaigns);

// Map of editable campaign IDs for strict server-side validation
$editableCampaignIds = array_map(fn($c) => (int)$c['id'], $editableCampaigns);
$editableLookup = array_flip($editableCampaignIds);

// Handle POST: Save Services
$errorMessage = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('services_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
        header('Location: ' . base_url('website/representative/services/manage.php'));
        exit;
    }

    $targetCampId = (int)($_POST['campaign_id'] ?? 0);

    // Strict Server-Side Ownership & Lifecycle Validation
    if ($targetCampId <= 0 || !isset($editableLookup[$targetCampId])) {
        Session::set('services_flash', [
            'type'       => 'error',
            'message_ar' => 'الحملة المحددة غير موجودة، أو لا تملك صلاحية تعديلها، أو ليست في حالة قابلة للتعديل.',
            'message_en' => 'Selected campaign not found, unauthorized, or not in an editable state.',
        ]);
        header('Location: ' . base_url('website/representative/services/index.php'));
        exit;
    }

    $selectedServices = isset($_POST['services']) && is_array($_POST['services']) ? $_POST['services'] : [];
    $serviceDetails = isset($_POST['service_details']) && is_array($_POST['service_details']) ? $_POST['service_details'] : [];

    $saveResult = $servicesRepo->saveCampaignServices($targetCampId, $repUserId, $selectedServices, $serviceDetails);

    Session::set('services_flash', [
        'type'       => $saveResult['success'] ? 'success' : 'error',
        'message_ar' => $saveResult['message'],
        'message_en' => $saveResult['message'],
    ]);

    if ($saveResult['success']) {
        header('Location: ' . base_url('website/representative/services/index.php?campaign_id=' . $targetCampId));
        exit;
    } else {
        $errorMessage = $saveResult['message'];
    }
}

// Flash feedback message
$flash = Session::get('services_flash');
if ($flash) {
    Session::remove('services_flash');
}

// Resolve selected campaign
$selectedCampId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : 0;
if ($selectedCampId <= 0 || !isset($editableLookup[$selectedCampId])) {
    $selectedCampId = !empty($editableCampaignIds) ? $editableCampaignIds[0] : 0;
}

// Find campaign record
$currentCampaign = null;
foreach ($editableCampaigns as $c) {
    if ((int)$c['id'] === $selectedCampId) {
        $currentCampaign = $c;
        break;
    }
}

// Load real platform services & currently linked services for selected campaign
$platformServices = $servicesRepo->getAllPlatformServices();
$linkedServices = $selectedCampId > 0 ? $servicesRepo->getCampaignServices($selectedCampId, $repUserId) : [];
$linkedLookup = [];
foreach ($linkedServices as $ls) {
    $linkedLookup[(int)$ls['service_id']] = $ls;
}

// Service icon helper
function render_service_svg(string $iconCode, string $class = 'icon-sm'): string {
    return match($iconCode) {
        'book-open', 'book' => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>',
        'activity'          => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
        'package'           => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
        'heart'             => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
        'droplet'           => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>',
        'wifi'              => '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>',
        default             => icon('layers', $class),
    };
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
                <a href="<?= base_url('website/representative/services/index.php') ?>"><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إدارة الخدمات' : 'Manage Services' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('settings', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة الخدمات الإضافية للحملة' : 'Manage Campaign Additional Services' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'اختر الخدمات المتاحة لحملتك وحدد التفاصيل المشمولة لربطها بالحملة ومزامنة الخطوة الخامسة.' 
                    : 'Select available services for your campaign and provide optional details to link them and synchronize Step 5.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/services/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة لسجل الخدمات' : 'Back to Services' ?></span>
            </a>
        </div>
    </header>

    <!-- Feedback Alerts -->
    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-error" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.2rem; border-radius: 12px; background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.3); color: #991b1b;">
            <?= icon('alert-triangle', 'icon-sm') ?>
            <span><?= e($errorMessage) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.2rem; border-radius: 12px; background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$hasCampaigns): ?>
        <!-- Empty State: Zero campaigns -->
        <section class="admin-card">
            <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <?= icon('campaigns', 'icon-lg') ?>
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                    <?= $isRtl ? 'لا توجد حملات متاحة لإضافة الخدمات الإضافية.' : 'No campaigns available to add additional services.' ?>
                </h3>
                <p style="color: var(--admin-text-muted); max-width: 460px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'أنشئ حملة أولاً ثم أضف الخدمات المتاحة ضمنها.' 
                        : 'Create a campaign first, then add the available services within it.' ?>
                </p>
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
                </a>
            </div>
        </section>

    <?php elseif (!$hasEditableCampaigns): ?>
        <!-- Blocking Notice: No editable campaigns -->
        <section class="admin-card" style="padding: 2.5rem 1.5rem; text-align: center;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--admin-bg-alt); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                <?= icon('lock', 'icon-md') ?>
            </div>
            <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                <?= $isRtl ? 'لا توجد حملة قابلة للتعديل حالياً لإدارة الخدمات الإضافية.' : 'No editable campaign currently available to manage additional services.' ?>
            </h3>
            <p style="color: var(--admin-text-muted); max-width: 480px; margin: 0 auto 1.5rem; font-size: 0.92rem; line-height: 1.6;">
                <?= $isRtl 
                    ? 'إدارة الخدمات متاحة فقط للحملات في حالة (مسودة) أو (مطلوب تعديلها). الحملات المرسلة أو المعتمدة لا يمكن تعديل خدماتها مباشرة.' 
                    : 'Service management is restricted to campaigns in Draft or Changes Requested status. Submitted or Approved campaigns cannot be modified directly.' ?>
            </p>
            <a href="<?= base_url('website/representative/services/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة لسجل الخدمات' : 'Back to Services Records' ?></span>
            </a>
        </section>

    <?php else: ?>
        <!-- Management Form -->
        <section class="admin-card" style="padding: 1.75rem; border-radius: var(--radius-lg); margin-bottom: 2rem;">
            <!-- Campaign Switcher Header -->
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding-bottom: 1.25rem; margin-bottom: 1.75rem; border-bottom: 1px solid var(--admin-border-subtle);">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 40px; height: 40px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">
                        <?= icon('campaigns', 'icon-xs') ?>
                    </div>
                    <div>
                        <span style="font-size: 0.78rem; font-weight: 700; color: var(--admin-text-muted); text-transform: uppercase; letter-spacing: 0.5px;">
                            <?= $isRtl ? 'الحملة المستهدفة' : 'Target Campaign' ?>
                        </span>
                        <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 2px 0 0;">
                            <?= e($isRtl ? ($currentCampaign['campaign_name_ar'] ?: $currentCampaign['campaign_name_en']) : ($currentCampaign['campaign_name_en'] ?: $currentCampaign['campaign_name_ar'])) ?>
                        </h2>
                    </div>
                </div>

                <!-- Campaign Selector for Representative -->
                <?php if (count($editableCampaigns) > 1): ?>
                    <div style="min-width: 220px;">
                        <label class="admin-form-label" for="campaignSwitch" style="font-size: 0.8rem; margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'تبديل الحملة القابلة للتعديل:' : 'Switch Editable Campaign:' ?>
                        </label>
                        <select id="campaignSwitch" class="admin-form-select" style="height: 40px; font-size: 0.88rem;" onchange="window.location.href = '<?= base_url('website/representative/services/manage.php?campaign_id=') ?>' + this.value;">
                            <?php foreach ($editableCampaigns as $ec): ?>
                                <?php 
                                    $ecName = $isRtl 
                                        ? ($ec['campaign_name_ar'] ?: $ec['campaign_name_en']) 
                                        : ($ec['campaign_name_en'] ?: $ec['campaign_name_ar']);
                                ?>
                                <option value="<?= (int)$ec['id'] ?>" <?= (int)$ec['id'] === $selectedCampId ? 'selected' : '' ?>>
                                    <?= e($ecName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Form -->
            <form method="POST" action="<?= base_url('website/representative/services/manage.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="campaign_id" value="<?= (int)$selectedCampId ?>">

                <div style="margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                        <?= $isRtl ? 'الخدمات المعتمدة في منصة حجك' : 'Approved Services in Hajjk Platform' ?>
                    </h3>
                    <p style="color: var(--admin-text-muted); font-size: 0.88rem; margin: 0 0 1.25rem;">
                        <?= $isRtl 
                            ? 'حدد الخدمات التي تتضمنها حملتك مع إمكانية كتابة تفاصيل إضافية لكل خدمة.' 
                            : 'Check the services included in your campaign and provide optional details for each.' ?>
                    </p>
                </div>

                <!-- Multi-select Cards Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
                    <?php foreach ($platformServices as $srv): ?>
                        <?php 
                            $srvId = (int)$srv['id'];
                            $isChecked = isset($linkedLookup[$srvId]);
                            $existingDetails = $isChecked ? ($linkedLookup[$srvId]['details_ar'] ?? '') : '';

                            $categoryLabel = match($srv['category']) {
                                'guidance'      => ($isRtl ? 'إرشاد وتوجيه' : 'Guidance'),
                                'medical'       => ($isRtl ? 'رعاية طبية' : 'Medical'),
                                'baggage'       => ($isRtl ? 'مناولة الأمتعة' : 'Baggage'),
                                'accessibility' => ($isRtl ? 'مساندة ذوي الإعاقة' : 'Accessibility'),
                                'amenities'     => ($isRtl ? 'مرافق وسقيا' : 'Amenities'),
                                default         => ($isRtl ? 'خدمات عامة' : 'General'),
                            };
                        ?>
                        <div class="service-select-card <?= $isChecked ? 'is-selected' : '' ?>" 
                             style="border: 1.5px solid <?= $isChecked ? 'var(--admin-emerald)' : 'var(--admin-border-subtle)' ?>; background: <?= $isChecked ? 'rgba(16, 185, 129, 0.04)' : 'var(--admin-card-bg)' ?>; border-radius: var(--radius-md); padding: 1.25rem; transition: all var(--admin-transition);">
                            <label style="display: flex; align-items: flex-start; gap: 0.85rem; cursor: pointer; user-select: none;">
                                <input 
                                    type="checkbox" 
                                    name="services[]" 
                                    value="<?= $srvId ?>" 
                                    class="service-checkbox"
                                    <?= $isChecked ? 'checked' : '' ?>
                                    style="width: 19px; height: 19px; margin-top: 3px; accent-color: var(--admin-emerald); cursor: pointer;"
                                    onchange="toggleServiceCard(this)"
                                >
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                                        <div style="color: var(--admin-emerald);">
                                            <?= render_service_svg((string)($srv['icon'] ?? 'layers'), 'icon-xs') ?>
                                        </div>
                                        <strong style="font-size: 0.95rem; color: var(--admin-text-title);">
                                            <?= e($isRtl ? $srv['name_ar'] : $srv['name_en']) ?>
                                        </strong>
                                    </div>
                                    <span class="badge" style="background: var(--admin-bg-alt); color: var(--admin-text-muted); font-size: 0.72rem; padding: 0.2rem 0.55rem; border-radius: 9999px;">
                                        <?= e($categoryLabel) ?>
                                    </span>
                                </div>
                            </label>

                            <!-- Optional Details Input -->
                            <div class="service-details-wrap" style="margin-top: 1rem; padding-top: 0.85rem; border-top: 1px dashed var(--admin-border-subtle); display: <?= $isChecked ? 'block' : 'none' ?>;">
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'تفاصيل الخدمة ضمن الحملة (اختياري):' : 'Service Details (Optional):' ?>
                                </label>
                                <input 
                                    type="text" 
                                    name="service_details[<?= $srvId ?>]" 
                                    class="admin-form-input" 
                                    value="<?= e($existingDetails) ?>" 
                                    placeholder="<?= $isRtl ? 'مثال: مشمولة مجاناً لجميع الحجاج، توفير مياه زمزم...' : 'e.g. Complimentary for all pilgrims, Zamzam water provided...' ?>"
                                    style="width: 100%; height: 38px; font-size: 0.85rem;"
                                >
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Form Submit Actions -->
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 1rem; padding-top: 1.5rem; border-top: 1px solid var(--admin-border-subtle);">
                    <a href="<?= base_url('website/representative/services/index.php') ?>" class="admin-btn admin-btn-outline">
                        <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                    </a>
                    <button type="submit" class="admin-btn admin-btn-primary" style="min-width: 150px;">
                        <?= icon('check', 'icon-xs') ?>
                        <span><?= $isRtl ? 'حفظ الخدمات' : 'Save Services' ?></span>
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</div>

<script>
function toggleServiceCard(checkbox) {
    var card = checkbox.closest('.service-select-card');
    var detailsWrap = card.querySelector('.service-details-wrap');
    if (checkbox.checked) {
        card.classList.add('is-selected');
        card.style.borderColor = 'var(--admin-emerald)';
        card.style.background = 'rgba(16, 185, 129, 0.04)';
        if (detailsWrap) {
            detailsWrap.style.display = 'block';
        }
    } else {
        card.classList.remove('is-selected');
        card.style.borderColor = 'var(--admin-border-subtle)';
        card.style.background = 'var(--admin-card-bg)';
        if (detailsWrap) {
            detailsWrap.style.display = 'none';
        }
    }
}
</script>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
