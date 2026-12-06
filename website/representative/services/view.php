<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: View Additional Service Details
 * 
 * View-only inspection of representative-owned additional service mapping:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership enforcement (IDOR prevention)
 * - Accessible across all campaign lifecycle states
 * - Light/Dark theme and RTL/LTR support matching Representative Portal shell
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 2) . '/includes/media_manager.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeServicesRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$serviceLinkId = (int)($_GET['id'] ?? 0);
if ($serviceLinkId <= 0) {
    header('Location: ' . base_url('website/representative/services/index.php'));
    exit;
}

$servicesRepo = new RepresentativeServicesRepository();
$serviceLink = $servicesRepo->getServiceLinkByIdAndRep($serviceLinkId, $repUserId);

if (!$serviceLink) {
    Session::set('services_flash', [
        'type'       => 'error',
        'message_ar' => 'سجل الخدمة غير موجود أو لا تملك صلاحية الوصول إليه.',
        'message_en' => 'Service record not found or access denied.',
    ]);
    header('Location: ' . base_url('website/representative/services/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'services';
$siteTitle = $isRtl ? 'تفاصيل الخدمة الإضافية | بوابة ممثل الحملة' : 'Additional Service Details | Representative Portal';

$campName = $isRtl 
    ? ($serviceLink['campaign_name_ar'] ?: $serviceLink['campaign_name_en']) 
    : ($serviceLink['campaign_name_en'] ?: $serviceLink['campaign_name_ar']);

$serviceName = $isRtl 
    ? ($serviceLink['service_name_ar'] ?: $serviceLink['service_name_en']) 
    : ($serviceLink['service_name_en'] ?: $serviceLink['service_name_ar']);

$status = $serviceLink['submission_status'] ?? $serviceLink['visibility_status'] ?? 'draft';
$badgeClass = match($status) {
    'published'         => 'status-published',
    'approved'          => 'status-approved',
    'under_review'      => 'status-under-review',
    'submitted'         => 'status-submitted',
    'changes_requested' => 'status-changes-requested',
    'rejected'          => 'status-rejected',
    default             => 'status-draft',
};

$badgeLabel = match($status) {
    'published'         => ($isRtl ? 'منشورة' : 'Published'),
    'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
    'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
    'submitted'         => ($isRtl ? 'مرسلة للمراجعة' : 'Submitted'),
    'changes_requested' => ($isRtl ? 'مطلوب تعديلها' : 'Changes Requested'),
    'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
    default             => ($isRtl ? 'مسودة' : 'Draft'),
};

$categoryLabel = match($serviceLink['service_category']) {
    'guidance'      => ($isRtl ? 'إرشاد وتوجيه' : 'Guidance'),
    'medical'       => ($isRtl ? 'رعاية طبية' : 'Medical'),
    'baggage'       => ($isRtl ? 'مناولة الأمتعة' : 'Baggage'),
    'accessibility' => ($isRtl ? 'مساندة ذوي الإعاقة' : 'Accessibility'),
    'amenities'     => ($isRtl ? 'مرافق وسقيا' : 'Amenities'),
    default         => ($isRtl ? 'خدمات عامة' : 'General'),
};

$detailsText = $isRtl 
    ? ($serviceLink['details_ar'] ?: $serviceLink['details_en']) 
    : ($serviceLink['details_en'] ?: $serviceLink['details_ar']);

$createdDate = !empty($serviceLink['created_at']) 
    ? date('Y-m-d H:i', strtotime($serviceLink['created_at'])) 
    : '-';

$isEditable = !empty($serviceLink['is_editable']);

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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تفاصيل الخدمة' : 'Service Details' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= render_service_svg((string)($serviceLink['service_icon'] ?? 'layers'), 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($serviceName) ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'عرض تفاصيل ارتباط الخدمة الإضافية بالحملة ومواصفات التقديم.' 
                    : 'Inspection of the campaign additional service linkage and inclusion specifications.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/representative/services/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة لسجل الخدمات' : 'Back to Services' ?></span>
            </a>
            <?php if ($isEditable): ?>
                <a href="<?= base_url('website/representative/services/manage.php?campaign_id=' . (int)$serviceLink['campaign_id']) ?>" class="admin-btn admin-btn-primary">
                    <?= icon('settings', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إدارة خدمات الحملة' : 'Manage Campaign Services' ?></span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Details Card -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Main Details -->
        <section class="admin-card" style="padding: 1.75rem; border-radius: var(--radius-lg);">
            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 1rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--admin-border-subtle);">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">
                        <?= render_service_svg((string)($serviceLink['service_icon'] ?? 'layers'), 'icon-sm') ?>
                    </div>
                    <div>
                        <h2 style="font-size: 1.2rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 2px;">
                            <?= e($serviceName) ?>
                        </h2>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); font-family: monospace;">
                            <?= e($serviceLink['service_code']) ?>
                        </span>
                    </div>
                </div>
                <div>
                    <span class="badge" style="background: var(--admin-bg-alt); color: var(--admin-text-title); font-weight: 700; padding: 0.4rem 0.85rem; border-radius: 9999px; border: 1px solid var(--admin-border-subtle);">
                        <?= e($categoryLabel) ?>
                    </span>
                </div>
            </div>

            <!-- Field Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 1.75rem;">
                <!-- Associated Campaign -->
                <div>
                    <span style="display: block; font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'الحملة المرتبطة' : 'Associated Campaign' ?>
                    </span>
                    <strong style="font-size: 0.95rem; color: var(--admin-text-title);">
                        <?= e($campName) ?>
                    </strong>
                    <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-top: 2px;">
                        <?= $isRtl ? 'موسم:' : 'Season:' ?> <?= e((string)$serviceLink['season_year']) ?>
                    </div>
                </div>

                <!-- Inclusion Status -->
                <div>
                    <span style="display: block; font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'حالة الشمول' : 'Inclusion Status' ?>
                    </span>
                    <?php if (!empty($serviceLink['is_included'])): ?>
                        <div style="display: inline-flex; align-items: center; gap: 0.35rem; color: #047857; font-weight: 700; font-size: 0.92rem;">
                            <?= icon('check-circle', 'icon-xs') ?>
                            <span><?= $isRtl ? 'مشمولة ضمن الباقة' : 'Included in Package' ?></span>
                        </div>
                    <?php else: ?>
                        <div style="color: var(--admin-text-muted); font-size: 0.92rem;">
                            <?= $isRtl ? 'خدمة إضافية اختيارية' : 'Optional Service' ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Additional Cost -->
                <div>
                    <span style="display: block; font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'التكلفة الإضافية' : 'Additional Cost' ?>
                    </span>
                    <strong style="font-size: 0.95rem; color: var(--admin-text-title);">
                        <?php if (!empty($serviceLink['additional_cost']) && (float)$serviceLink['additional_cost'] > 0): ?>
                            <?= number_format((float)$serviceLink['additional_cost'], 2) ?> SAR
                        <?php else: ?>
                            <span style="color: #047857;"><?= $isRtl ? 'مجاناً (بدون رسوم إضافية)' : 'Free (No extra cost)' ?></span>
                        <?php endif; ?>
                    </strong>
                </div>

                <!-- Added Timestamp -->
                <div>
                    <span style="display: block; font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'تاريخ الإضافة' : 'Date Added' ?>
                    </span>
                    <span style="font-size: 0.92rem; color: var(--admin-text-main); font-variant-numeric: tabular-nums;">
                        <?= e($createdDate) ?>
                    </span>
                </div>
            </div>

            <!-- Details / Description -->
            <div style="padding: 1.25rem; background: var(--admin-bg-alt); border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle);">
                <span style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--admin-text-title); margin-bottom: 0.5rem;">
                    <?= $isRtl ? 'مواصفات وتفاصيل الخدمة ضمن الحملة:' : 'Service Inclusions & Specifications:' ?>
                </span>
                <?php if (!empty($detailsText)): ?>
                    <p style="margin: 0; font-size: 0.92rem; color: var(--admin-text-main); line-height: 1.6;">
                        <?= nl2br(e($detailsText)) ?>
                    </p>
                <?php else: ?>
                    <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-muted); font-style: italic;">
                        <?= $isRtl ? 'لم يتم إدخال تفاصيل مخصصة، الخدمة مشمولة وفق المعايير العامة للمنصة.' : 'No custom details provided. Service is included per general platform standards.' ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Service Media Section -->
            <?php
            $mediaRepo = new \HajjPlatform\Repositories\MediaRepository();
            $serviceMedia = $mediaRepo->getEntityMedia('campaign_service', $serviceLinkId, 'service');
            $canEditService = in_array($serviceLink['campaign_status'] ?? '', ['draft', 'changes_requested'], true);
            ?>
            <div style="margin-top: 1.5rem;">
                <?= renderMediaManager(
                    'campaign_service',
                    $serviceLinkId,
                    (int)$serviceLink['campaign_id'],
                    'service',
                    $serviceMedia,
                    $canEditService,
                    base_url('website/representative/media/action.php'),
                    'website/representative/services/view.php?id=' . $serviceLinkId,
                    $isRtl ? 'صور الخدمة' : 'Service Images',
                    $isRtl ? 'أضف صورًا خاصة بهذه الخدمة التابعة للحملة.' : 'Add images for this campaign service.',
                    false
                ) ?>
            </div>
        </section>

        <!-- Sidebar Meta / Lifecycle Card -->
        <aside class="admin-card" style="padding: 1.5rem; border-radius: var(--radius-lg);">
            <h3 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle);">
                <?= $isRtl ? 'حالة الحملة والصلاحيات' : 'Campaign Status & Lifecycle' ?>
            </h3>

            <div style="margin-bottom: 1.25rem;">
                <span style="display: block; font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                    <?= $isRtl ? 'حالة الحملة الحالية:' : 'Current Campaign Lifecycle:' ?>
                </span>
                <span class="admin-badge <?= $badgeClass ?>" style="font-size: 0.85rem; padding: 0.4rem 0.85rem;">
                    <?= e($badgeLabel) ?>
                </span>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <span style="display: block; font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                    <?= $isRtl ? 'المنشأة المالكة:' : 'Owning Company:' ?>
                </span>
                <strong style="font-size: 0.9rem; color: var(--admin-text-title);">
                    <?= e($isRtl ? ($serviceLink['company_name_ar'] ?: $serviceLink['company_name_en']) : ($serviceLink['company_name_en'] ?: $serviceLink['company_name_ar'])) ?>
                </strong>
            </div>

            <!-- Transparency / Verification Note -->
            <div style="padding: 0.85rem 1rem; background: var(--admin-bg-alt); border-radius: var(--radius-sm); border: 1px solid var(--admin-border-subtle); margin-top: 1.5rem;">
                <div style="display: flex; align-items: flex-start; gap: 0.5rem;">
                    <div style="color: var(--admin-emerald); margin-top: 2px;">
                        <?= icon('shield-check', 'icon-xs') ?>
                    </div>
                    <p style="margin: 0; font-size: 0.78rem; color: var(--admin-text-muted); line-height: 1.5;">
                        <?= $isRtl 
                            ? 'إضافة الخدمة ضمن الحملة يمثل إقرار المنشأة بتقديمها، ويبقى التدقيق والتحقق الرسمي خاضعاً لمراجعة إدارة المنصة عند اعتماد الحملة.' 
                            : 'Adding this service represents the campaign offering. Official verification remains strictly managed by platform administration.' ?>
                    </p>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
