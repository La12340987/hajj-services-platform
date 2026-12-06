<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Campaign Submission Review & Publication Workflow
 * Admin audits campaign data, logistics, documents, and verification state.
 * Only Admin decision can transition a campaign to 'approved' or 'published'.
 * Field-level trust remains independent via canonical verification_records.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminCampaignRepository.php';
require_once dirname(__DIR__, 2) . '/includes/media_manager.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminCampaignRepository;

$activeAdminPage = 'campaigns';
$siteTitle = $isRtl ? 'مراجعة ونشر الحملة | لوحة تحكم حجك' : 'Campaign Review & Publication | Hajjk Admin';

$campaignId = (int)($_GET['id'] ?? 0);
if ($campaignId <= 0) {
    redirect(base_url('website/admin/campaigns/index.php'));
}

$adminCampaignRepo = new AdminCampaignRepository();
$reviewData = $adminCampaignRepo->findReviewDetails($campaignId);

if (!$reviewData) {
    redirect(base_url('website/admin/campaigns/index.php'));
}

$camp = $reviewData['campaign'];
$housing = $reviewData['housing'];
$transport = $reviewData['transport'];
$meals = $reviewData['meals'];
$services = $reviewData['services'];
$verifications = $reviewData['verifications'];
$documents = $reviewData['documents'];
$reviewHistory = $reviewData['review_history'];

// If campaign was submitted, auto-advance to under_review safely
$visStatus = $camp['visibility_status'] ?? 'draft';
if ($visStatus === 'submitted') {
    $adminCampaignRepo->startReview($campaignId, (int)($user['id'] ?? 0));
    $visStatus = 'under_review';
    $camp['visibility_status'] = 'under_review';
    $camp['submission_status'] = 'under_review';

    // Real Event-Driven Notification for Representative
    if (!empty($camp['representative_id'])) {
        try {
            require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
            $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
            $notifRepo->notifyUser(
                (int)$camp['representative_id'],
                'campaign_review_started',
                'بدء مراجعة الحملة: ' . ($camp['campaign_name_ar'] ?? ''),
                'بدأ فريق إدارة المنصة بمراجعة وتدقيق بيانات الحملة الخاصة بكم.',
                'website/representative/campaigns/index.php',
                'campaigns',
                $campaignId,
                (int)($user['id'] ?? 0)
            );
        } catch (\Throwable $ne) {
            error_log('Notification error: ' . $ne->getMessage());
        }
    }
}

$mediaRepo = new \HajjPlatform\Repositories\MediaRepository();
$groupedMedia = $mediaRepo->getAllCampaignMediaGrouped($campaignId);
$hasCover = !empty($groupedMedia['cover']);
$totalMediaCount = count($groupedMedia['cover']) + count($groupedMedia['gallery']) + count($groupedMedia['housing']) + count($groupedMedia['transportation']) + count($groupedMedia['meals']) + count($groupedMedia['services']);

// Find latest feedback notes if any
$latestFeedback = null;
foreach ($reviewHistory as $rh) {
    if (!empty($rh['notes'])) {
        $latestFeedback = $rh;
        break;
    }
}

// Flash feedback
$flash = Session::get('campaign_flash');
if ($flash) {
    Session::remove('campaign_flash');
}

$isVerified = !empty($reviewData['is_verified']) || ($camp['verification_summary'] ?? '') === 'verified';

$statusBadgeClass = match($visStatus) {
    'published'         => 'status-published',
    'approved'          => 'status-approved',
    'rejected'          => 'status-rejected',
    'changes_requested' => 'status-changes_requested',
    'under_review'      => 'status-under_review',
    'submitted'         => 'status-submitted',
    default             => 'status-draft'
};

$statusLabel = match($visStatus) {
    'published'         => ($isRtl ? 'منشورة' : 'Published'),
    'approved'          => ($isRtl ? 'معتمدة (جاهزة للنشر)' : 'Approved (Ready to Publish)'),
    'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
    'changes_requested' => ($isRtl ? 'تحتاج تعديلات' : 'Changes Requested'),
    'under_review'      => ($isRtl ? 'قيد المراجعة والتدقيق' : 'Under Review'),
    'submitted'         => ($isRtl ? 'مقدمة للمراجعة' : 'Submitted'),
    default             => ($isRtl ? 'مسودة' : 'Draft')
};

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Page Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/campaigns/index.php') ?>"><?= $isRtl ? 'إدارة الحملات' : 'Campaigns' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= e($camp['campaign_name_ar'] ?: $camp['campaign_name_en']) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('shield-check', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($camp['campaign_name_ar'] ?: $camp['campaign_name_en']) ?></h1>
                <span class="status-pill <?= $statusBadgeClass ?>" style="margin-inline-start: 0.5rem;">
                    <?= e($statusLabel) ?>
                </span>
                <span class="status-pill status-<?= e($camp['verification_summary'] ?? 'unverified') ?>" title="<?= $isRtl ? 'مستوى توثيق البيانات' : 'Verification Summary' ?>">
                    <?= e($camp['verification_summary'] ?? 'unverified') ?>
                </span>
                <?php if (!empty($camp['submission_status'])): ?>
                    <span class="status-pill status-<?= e($camp['submission_status']) ?>" title="<?= $isRtl ? 'حالة ملف التقديم' : 'Submission Record Status' ?>">
                        <?= $isRtl ? 'حالة الطلب: ' : 'Submission: ' ?><?= e($camp['submission_status']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'التدقيق الشامل لبيانات الحملة وتفاصيل السكن والنقل والإعاشة والوثائق المرفقة قبل اعتماد النشر العام.' : 'Comprehensive audit of campaign specifications, logistics packages, evidence documents, and verification state prior to publication.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/campaigns/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للحملات' : 'Back to Campaigns' ?></span>
            </a>
        </div>
    </header>

    <!-- Flash message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- Prominent Feedback Notification Banner if changes requested -->
    <?php if ($visStatus === 'changes_requested' && $latestFeedback): ?>
        <div style="margin-bottom: 1.5rem; padding: 1.25rem; border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3); border-inline-start: 4px solid #f59e0b;">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; color: #b45309; font-weight: 700;">
                <?= icon('alert-circle', 'icon-sm') ?>
                <span><?= $isRtl ? 'ملاحظات التعديل المطلوبة من ممثل الحملة (تظهر في حسابه):' : 'Changes Requested Feedback for Representative (Visible in portal):' ?></span>
            </div>
            <p style="margin: 0; color: var(--admin-text-body); font-size: 0.9rem; line-height: 1.6;">
                <?= nl2br(e($latestFeedback['notes'])) ?>
            </p>
            <span style="display: block; font-size: 0.75rem; color: var(--admin-text-muted); margin-top: 0.5rem;">
                <?= e(date('Y-m-d H:i', strtotime($latestFeedback['created_at']))) ?> — <?= e($latestFeedback['admin_name'] ?: 'Admin') ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- Two-column Review Workspace -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Left / Details Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- 1. Campaign Core Specifications -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('campaigns', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'بيانات الحملة والترخيص والتسعير' : 'Core Campaign Specifications' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'اسم الحملة (عربي)' : 'Campaign Name (AR)' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e($camp['campaign_name_ar'] ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'اسم الحملة (إنجليزي)' : 'Campaign Name (EN)' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e($camp['campaign_name_en'] ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'رقم تصريح الحج' : 'Hajj Permit Number' ?>
                            </span>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                    <?= e($camp['permit_number'] ?: ($isRtl ? 'غير متوفر' : 'Not available')) ?>
                                </strong>
                                <span class="status-pill status-<?= e($camp['permit_number_status'] ?? 'unverified') ?>" style="font-size: 0.7rem; padding: 0.15rem 0.45rem;">
                                    <?= e($camp['permit_number_status'] ?? 'unverified') ?>
                                </span>
                            </div>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'السعر المعلن' : 'Price' ?>
                            </span>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <strong style="color: var(--admin-emerald); font-size: 1.05rem; font-variant-numeric: tabular-nums; font-weight: 800;">
                                    <?= $camp['price'] !== null ? number_format((float)$camp['price'], 2) . ' ' . e($camp['price_currency'] ?? 'SAR') : ($isRtl ? 'غير متوفر' : 'Not available') ?>
                                </strong>
                                <span class="status-pill status-<?= e($camp['price_status'] ?? 'unverified') ?>" style="font-size: 0.7rem; padding: 0.15rem 0.45rem;">
                                    <?= e($camp['price_status'] ?? 'unverified') ?>
                                </span>
                            </div>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'موسم الحج' : 'Season Year' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                <?= e((string)$camp['season_year']) ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'منطقة ومقر الانطلاق' : 'Region & City' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e(implode(' — ', array_filter([$camp['region'] ?? null, $camp['city'] ?? null])) ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'تصنيف الحملة' : 'Category' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e($isRtl ? ($camp['category_name_ar'] ?: ($camp['category_name_en'] ?: ($isRtl ? 'غير متوفر' : 'Not available'))) : ($camp['category_name_en'] ?: ($camp['category_name_ar'] ?: ($isRtl ? 'غير متوفر' : 'Not available')))) ?>
                            </strong>
                        </div>
                    </div>

                    <?php if (!empty($camp['description_ar']) || !empty($camp['description_en'])): ?>
                        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                                <?= $isRtl ? 'نبذة ووصف الحملة:' : 'Campaign Description:' ?>
                            </span>
                            <p style="color: var(--admin-text-body); font-size: 0.9rem; line-height: 1.6; margin: 0;">
                                <?= nl2br(e($camp['description_ar'] ?: $camp['description_en'])) ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. Associated Company & Representative -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('building', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'بيانات المنشأة المرخصة والممثل والتقديم' : 'Licensed Enterprise, Representative & Submission' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'المنشأة الرسمية' : 'Enterprise' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e($camp['company_name_ar'] ?: $camp['company_name_en'] ?: '-') ?>
                            </strong>
                            <?php if (!empty($camp['headquarters_city'])): ?>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted);"><?= e($camp['headquarters_city']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'السجل التجاري' : 'Commercial Reg.' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                <?= e($camp['commercial_registration_number'] ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'ترخيص المنشأة' : 'License Number' ?>
                            </span>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                    <?= e($camp['license_number'] ?: '-') ?>
                                </strong>
                                <span class="status-pill status-<?= e($camp['license_status'] ?? 'unverified') ?>" style="font-size: 0.7rem; padding: 0.15rem 0.45rem;">
                                    <?= e($camp['license_status'] ?? 'unverified') ?>
                                </span>
                            </div>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'ممثل الحملة' : 'Representative' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e($camp['representative_name'] ?: '-') ?>
                            </strong>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted);"><?= e($camp['representative_email'] ?? '') ?></span>
                            <?php if (!empty($camp['representative_phone'])): ?>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); direction: ltr; text-align: start;"><?= e($camp['representative_phone']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'بيانات ملف التقديم' : 'Submission Details' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= !empty($camp['submission_id']) ? '#' . (int)$camp['submission_id'] : ($isRtl ? 'لا يوجد' : 'None') ?>
                            </strong>
                            <?php if (!empty($camp['submitted_at'])): ?>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted);"><?= e(date('Y-m-d H:i', strtotime($camp['submitted_at']))) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Logistics: Accommodation, Transport, Meals & Additional Services -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('layers', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'حزم الخدمات اللوجستية (السكن، النقل، الإعاشة، الخدمات المساندة)' : 'Logistics Packages & Services' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <!-- Housing Subsection -->
                    <div style="margin-bottom: 1.5rem;">
                        <h3 style="font-size: 0.95rem; color: var(--admin-text-title); margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('building', 'icon-xs') ?>
                            <span><?= $isRtl ? 'بيانات السكن والإقامة (' . count($housing) . ')' : 'Accommodation Records (' . count($housing) . ')' ?></span>
                        </h3>
                        <?php if (!empty($housing)): ?>
                            <div class="admin-table-container">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th><?= $isRtl ? 'الموقع' : 'Location' ?></th>
                                            <th><?= $isRtl ? 'اسم المنشأة / السكن' : 'Facility' ?></th>
                                            <th><?= $isRtl ? 'النوع' : 'Type' ?></th>
                                            <th><?= $isRtl ? 'الغرف والتكييف' : 'Room & AC' ?></th>
                                            <th><?= $isRtl ? 'المسافة' : 'Distance' ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($housing as $h): ?>
                                            <tr>
                                                <td><strong><?= e($isRtl ? ($h['location_name_ar'] ?? '') : ($h['location_name_en'] ?? '')) ?></strong></td>
                                                <td><?= e($h['accommodation_name'] ?? '-') ?></td>
                                                <td><?= e($h['accommodation_type'] ?? '-') ?></td>
                                                <td><?= e(implode(' / ', array_filter([$h['room_type'] ?? null, $h['air_conditioning'] ?? null])) ?: '-') ?></td>
                                                <td><?= e($h['distance_from_relevant_site'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;"><?= $isRtl ? 'لم يتم تسجيل تفاصيل سكن لهذه الحملة.' : 'No housing records registered.' ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Transport Subsection -->
                    <div style="margin-bottom: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--admin-border-subtle);">
                        <h3 style="font-size: 0.95rem; color: var(--admin-text-title); margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('bus', 'icon-xs') ?>
                            <span><?= $isRtl ? 'بيانات النقل والتنقل (' . count($transport) . ')' : 'Transportation Records (' . count($transport) . ')' ?></span>
                        </h3>
                        <?php if (!empty($transport)): ?>
                            <div class="admin-table-container">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th><?= $isRtl ? 'وسيلة النقل' : 'Mode' ?></th>
                                            <th><?= $isRtl ? 'المسار / خط السير' : 'Route' ?></th>
                                            <th><?= $isRtl ? 'الشركة الناقلة' : 'Provider' ?></th>
                                            <th><?= $isRtl ? 'التضمين بالسعر' : 'Price Status' ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transport as $t): ?>
                                            <tr>
                                                <td><strong><?= e($isRtl ? ($t['mode_name_ar'] ?? '') : ($t['mode_name_en'] ?? '')) ?></strong></td>
                                                <td>
                                                    <?= e(implode(' ➔ ', array_filter([$t['origin'] ?? null, $t['destination'] ?? null])) ?: ($t['route_type'] ?? '-')) ?>
                                                    <?php if (!empty($t['vehicle_type'])): ?>
                                                        <span style="display: block; font-size: 0.75rem; color: var(--admin-text-muted);"><?= e($t['vehicle_type']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($t['provider_name'] ?? '-') ?></td>
                                                <td>
                                                    <?php if (!empty($t['included_in_price'])): ?>
                                                        <span class="status-pill status-published" style="font-size: 0.75rem;"><?= $isRtl ? 'مشمول' : 'Included' ?></span>
                                                    <?php else: ?>
                                                        <span style="color: var(--admin-gold); font-size: 0.8rem;"><?= $isRtl ? 'تكلفة إضافية' : 'Extra' ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;"><?= $isRtl ? 'لم يتم تسجيل بيانات نقل لهذه الحملة.' : 'No transport records registered.' ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Meals Subsection -->
                    <div style="margin-bottom: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--admin-border-subtle);">
                        <h3 style="font-size: 0.95rem; color: var(--admin-text-title); margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('utensils', 'icon-xs') ?>
                            <span><?= $isRtl ? 'بيانات الوجبات والإعاشة (' . count($meals) . ')' : 'Meal Records (' . count($meals) . ')' ?></span>
                        </h3>
                        <?php if (!empty($meals)): ?>
                            <div class="admin-table-container">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th><?= $isRtl ? 'نوع الوجبة' : 'Type' ?></th>
                                            <th><?= $isRtl ? 'اسم الوجبة / الوصف' : 'Meal Name' ?></th>
                                            <th><?= $isRtl ? 'فئة التقديم' : 'Category' ?></th>
                                            <th><?= $isRtl ? 'وقت التقديم' : 'Serving Time' ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($meals as $m): ?>
                                            <tr>
                                                <td><strong><?= e($isRtl ? ($m['type_name_ar'] ?? '') : ($m['type_name_en'] ?? '')) ?></strong></td>
                                                <td><?= e($isRtl ? ($m['meal_name_ar'] ?: $m['meal_name_en'] ?: '-') : ($m['meal_name_en'] ?: $m['meal_name_ar'] ?: '-')) ?></td>
                                                <td><?= e($m['meal_category'] ?? '-') ?></td>
                                                <td><?= e($m['serving_time'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;"><?= $isRtl ? 'لم يتم تسجيل بيانات إعاشة لهذه الحملة.' : 'No meal records registered.' ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Additional Services Subsection -->
                    <div style="padding-top: 1.25rem; border-top: 1px solid var(--admin-border-subtle);">
                        <h3 style="font-size: 0.95rem; color: var(--admin-text-title); margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('layers', 'icon-xs') ?>
                            <span><?= $isRtl ? 'الخدمات المساندة والإضافية (' . count($services) . ')' : 'Additional Services (' . count($services) . ')' ?></span>
                        </h3>
                        <?php if (!empty($services)): ?>
                            <div class="admin-table-container">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th><?= $isRtl ? 'اسم الخدمة' : 'Service Name' ?></th>
                                            <th><?= $isRtl ? 'التصنيف' : 'Category' ?></th>
                                            <th><?= $isRtl ? 'حالة التضمين' : 'Inclusion' ?></th>
                                            <th><?= $isRtl ? 'التفاصيل' : 'Details' ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($services as $s): ?>
                                            <tr>
                                                <td><strong><?= e($isRtl ? ($s['service_name_ar'] ?: $s['service_name_en'] ?: '-') : ($s['service_name_en'] ?: $s['service_name_ar'] ?: '-')) ?></strong></td>
                                                <td><?= e($s['service_category'] ?? '-') ?></td>
                                                <td>
                                                    <?php if (!empty($s['is_included'])): ?>
                                                        <span class="status-pill status-published" style="font-size: 0.75rem;">
                                                            <?= $isRtl ? 'مشمولة في السعر' : 'Included' ?>
                                                        </span>
                                                    <?php elseif ($s['additional_cost'] !== null && (float)$s['additional_cost'] > 0): ?>
                                                        <span style="color: var(--admin-gold); font-weight: 700; font-size: 0.85rem;">
                                                            <?= number_format((float)$s['additional_cost'], 2) ?> SAR
                                                        </span>
                                                    <?php else: ?>
                                                        <span><?= $isRtl ? 'تكلفة إضافية' : 'Extra Cost' ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($isRtl ? ($s['details_ar'] ?: ($s['details_en'] ?: '-')) : ($s['details_en'] ?: ($s['details_ar'] ?: '-'))) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;"><?= $isRtl ? 'لم يتم تسجيل خدمات إضافية لهذه الحملة.' : 'No additional services registered.' ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 3.5. Campaign Media & Images Audit -->
            <div class="admin-card" style="margin-bottom: 2rem;">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('image', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading">
                            <?= $isRtl ? 'تدقيق وسائط وصور الحملة' : 'Campaign Media & Images Audit' ?>
                        </h2>
                    </div>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <span class="admin-badge <?= $hasCover ? 'status-approved' : 'status-rejected' ?>">
                            <?= $hasCover ? ($isRtl ? 'صورة الغلاف متوفرة' : 'Cover Available') : ($isRtl ? 'صورة الغلاف مفقودة' : 'Cover Missing') ?>
                        </span>
                        <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-main); font-weight: 700;">
                            <?= $totalMediaCount ?> <?= $isRtl ? 'إجمالي الوسائط' : 'Total Media' ?>
                        </span>
                    </div>
                </div>

                <div class="admin-card-body">
                    <?php
                    $adminActionUrl = base_url('website/admin/media/action.php');
                    $adminReturnUrl = 'website/admin/campaigns/review.php?id=' . $campaignId;
                    ?>

                    <!-- 1. Cover Image -->
                    <?= renderMediaManager(
                        'campaign',
                        $campaignId,
                        $campaignId,
                        'cover',
                        $groupedMedia['cover'],
                        true,
                        $adminActionUrl,
                        $adminReturnUrl,
                        $isRtl ? 'صورة الغلاف الرئيسية للحملة' : 'Primary Campaign Cover Image',
                        $isRtl ? 'صورة الغلاف التي تظهر في الواجهة الرئيسية وبطاقات المقارنة والبحث.' : 'Cover banner displayed on homepage, search cards, and details banner.',
                        true
                    ) ?>

                    <!-- 2. Campaign Gallery -->
                    <?= renderMediaManager(
                        'campaign',
                        $campaignId,
                        $campaignId,
                        'gallery',
                        $groupedMedia['gallery'],
                        true,
                        $adminActionUrl,
                        $adminReturnUrl,
                        $isRtl ? 'صور الحملة' : 'Campaign Images',
                        $isRtl ? 'صور الحملة الإضافية.' : 'Campaign gallery images.',
                        false
                    ) ?>

                    <!-- 3. Sub-Logistics Media Overview -->
                    <?php if (!empty($groupedMedia['housing']) || !empty($groupedMedia['transportation']) || !empty($groupedMedia['meals']) || !empty($groupedMedia['services'])): ?>
                        <div style="border-top: 1px solid var(--admin-border-subtle); padding-top: 1.5rem; margin-top: 1rem;">
                            <h3 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem;">
                                <?= $isRtl ? 'صور الخدمات المرفقة' : 'Attached Service Images' ?>
                            </h3>

                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem;">
                                <?php
                                $subLogisticsList = array_merge(
                                    $groupedMedia['housing'],
                                    $groupedMedia['transportation'],
                                    $groupedMedia['meals'],
                                    $groupedMedia['services']
                                );
                                ?>
                                <?php foreach ($subLogisticsList as $item): ?>
                                    <div style="border: 1px solid var(--admin-border-subtle); border-radius: 8px; overflow: hidden; background: var(--admin-bg-alt);">
                                        <div style="position: relative; height: 110px; background: #000;">
                                            <img src="<?= asset_url($item['file_path']) ?>" alt="" style="width: 100%; height: 100%; object-fit: cover; cursor: pointer;" onclick="openMediaLightbox('<?= asset_url($item['file_path']) ?>', '<?= htmlspecialchars(addslashes($item['alt_ar'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($item['caption_ar'] ?? '')) ?>')">
                                            <span style="position: absolute; bottom: 4px; inset-inline-start: 4px; background: rgba(0,0,0,0.7); color: #fff; font-size: 0.68rem; padding: 0.1rem 0.35rem; border-radius: 3px;">
                                                <?= htmlspecialchars($item['media_role']) ?>
                                            </span>
                                        </div>
                                        <div style="padding: 0.5rem; font-size: 0.75rem; color: var(--admin-text-muted); display: flex; justify-content: space-between; align-items: center;">
                                            <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 110px;" title="<?= htmlspecialchars($item['original_name']) ?>">
                                                <?= htmlspecialchars($item['original_name']) ?>
                                            </span>
                                            <form method="POST" action="<?= $adminActionUrl ?>" onsubmit="return confirm('<?= $isRtl ? 'هل تريد حذف هذه الصورة؟' : 'Delete this photo?' ?>');" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                                                <input type="hidden" name="entity_media_id" value="<?= (int)$item['entity_media_id'] ?>">
                                                <input type="hidden" name="return_url" value="<?= htmlspecialchars($adminReturnUrl) ?>">
                                                <button type="submit" class="admin-icon-btn" style="color: #dc2626;" title="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                    <?= icon('trash', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 4. Submitted Documents & Verification Records -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('file-text', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'الوثائق الداعمة ومصادر التحقق' : 'Evidence Documents & Verification' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <?php if (!empty($documents)): ?>
                        <div class="admin-table-container" style="margin-bottom: 1.5rem;">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th><?= $isRtl ? 'نوع الوثيقة' : 'Type' ?></th>
                                        <th><?= $isRtl ? 'اسم الملف' : 'Filename' ?></th>
                                        <th><?= $isRtl ? 'الحجم' : 'Size' ?></th>
                                        <th><?= $isRtl ? 'تاريخ الرفع' : 'Uploaded' ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($documents as $doc): ?>
                                        <tr>
                                            <td><strong><?= e($doc['document_type'] ?? '') ?></strong></td>
                                            <td><?= e($doc['original_filename'] ?? '') ?></td>
                                            <td><?= number_format(round(((int)($doc['file_size_bytes'] ?? 0)) / 1024)) ?> KB</td>
                                            <td><?= !empty($doc['uploaded_at']) ? e(date('Y-m-d', strtotime($doc['uploaded_at']))) : '-' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin-bottom: 1rem;"><?= $isRtl ? 'لا توجد ملفات وثائق مرفوعة مع هذا الطلب.' : 'No uploaded document files.' ?></p>
                    <?php endif; ?>

                    <!-- Provenance / Verification Records -->
                    <h3 style="font-size: 0.92rem; color: var(--admin-text-title); margin: 1rem 0 0.5rem;">
                        <?= $isRtl ? 'سجلات التحقق المعتمدة (verification_records):' : 'Canonical Verification Records:' ?>
                    </h3>
                    <?php if (!empty($verifications)): ?>
                        <div class="admin-table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th><?= $isRtl ? 'الحقل المتحقق منه' : 'Field' ?></th>
                                        <th><?= $isRtl ? 'حالة التحقق' : 'Status' ?></th>
                                        <th><?= $isRtl ? 'المصدر المعتمد' : 'Source' ?></th>
                                        <th><?= $isRtl ? 'التاريخ' : 'Date' ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($verifications as $v): ?>
                                        <tr>
                                            <td><code><?= e($v['field_name'] ?? '') ?></code></td>
                                            <td><span class="status-pill status-<?= e($v['status'] ?? 'unverified') ?>"><?= e($v['status'] ?? 'unverified') ?></span></td>
                                            <td><?= e($v['source_name'] ?? $v['organization'] ?? ($isRtl ? 'المصدر المعتمد' : 'Official Source')) ?></td>
                                            <td><?= e(date('Y-m-d', strtotime($v['verified_at'] ?? $v['created_at'] ?? 'now'))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;"><?= $isRtl ? 'لا توجد سجلات تحقق ميدانية مسجلة حتى الآن.' : 'No field-level verification records recorded yet.' ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 5. Historical Admin Review Actions Trail -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('history', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'سجل قرارات وملاحظات المراجعة (admin_review_actions)' : 'Review Decisions History' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body" style="padding: 0;">
                    <?php if (!empty($reviewHistory)): ?>
                        <div class="admin-table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th><?= $isRtl ? 'الإجراء' : 'Decision' ?></th>
                                        <th><?= $isRtl ? 'الملاحظات الظاهرة' : 'Notes' ?></th>
                                        <th><?= $isRtl ? 'المسؤول' : 'Admin' ?></th>
                                        <th><?= $isRtl ? 'التاريخ' : 'Date' ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reviewHistory as $rh): ?>
                                        <tr>
                                            <td>
                                                <span class="status-pill status-<?= e($rh['action']) ?>">
                                                    <?= e($rh['action']) ?>
                                                </span>
                                            </td>
                                            <td style="max-width: 300px;"><?= e($rh['notes'] ?: '-') ?></td>
                                            <td><?= e($rh['admin_name'] ?: 'Admin') ?></td>
                                            <td><?= e(date('Y-m-d H:i', strtotime($rh['created_at']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1.5rem;">
                            <p class="empty-desc" style="font-size: 0.85rem; margin: 0;"><?= $isRtl ? 'لا توجد قرارات مراجعة سابقة لهذه الحملة.' : 'No previous review decisions recorded.' ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right / Decision Controls Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Primary Admin Action Decision Box -->
            <div class="admin-card" style="border-top: 3px solid var(--admin-gold);">
                <div class="admin-card-header">
                    <h3 class="card-heading" style="font-size: 1.05rem;">
                        <?= $isRtl ? 'قرارات اعتماد ونشر الحملة' : 'Campaign Review Actions' ?>
                    </h3>
                </div>

                <div class="admin-card-body">
                    <!-- Current Status Display -->
                    <div style="margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--admin-border-subtle);">
                        <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'حالة النشر الحالية:' : 'Current Visibility:' ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                            <span class="status-pill <?= $statusBadgeClass ?>" style="font-size: 0.88rem; padding: 0.35rem 0.85rem;">
                                <?= e($statusLabel) ?>
                            </span>
                        </div>

                        <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'حالة التوثيق المعتمدة:' : 'Canonical Verification:' ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                            <span class="status-pill status-<?= $isVerified ? 'verified' : 'unverified' ?>" style="font-size: 0.88rem; padding: 0.35rem 0.85rem;">
                                <?= $isVerified ? ($isRtl ? 'موثقة رسمياً' : 'Verified') : ($isRtl ? 'غير موثقة' : 'Unverified') ?>
                            </span>
                        </div>

                        <?php if (!empty($camp['submission_status'])): ?>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted);">
                                <?= $isRtl ? 'حالة ملف التقديم:' : 'Submission Status:' ?>
                                <strong style="color: var(--admin-text-title);"><?= e($camp['submission_status']) ?></strong>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Canonical Verification Action Box -->
                    <div style="margin-bottom: 1.25rem; padding: 0.85rem; background: <?= $isVerified ? 'rgba(16, 185, 129, 0.08)' : 'rgba(217, 119, 6, 0.08)' ?>; border: 1px solid <?= $isVerified ? 'rgba(16, 185, 129, 0.25)' : 'rgba(217, 119, 6, 0.25)' ?>; border-radius: var(--radius-md);">
                        <div style="display: flex; align-items: center; gap: 0.4rem; color: <?= $isVerified ? '#065f46' : '#92400e' ?>; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.85rem;">
                            <?= icon('shield-check', 'icon-xs') ?>
                            <span><?= $isVerified ? ($isRtl ? 'الحملة موثقة رسمياً' : 'Campaign is Officially Verified') : ($isRtl ? 'الحملة غير موثقة' : 'Campaign is Unverified') ?></span>
                        </div>
                        <p style="font-size: 0.8rem; color: <?= $isVerified ? '#065f46' : '#78350f' ?>; margin: 0 0 0.75rem; line-height: 1.5;">
                            <?php if ($isVerified): ?>
                                <?= $isRtl 
                                    ? 'تم تسجيل توثيق رسمي للحملة في سجلات التوثيق المعتمدة (verification_records). الحملة مؤهلة للظهور العام عند النشر.' 
                                    : 'Campaign is backed by a canonical verification record (is_current = 1). Eligible for public listing when published.' 
                                ?>
                            <?php else: ?>
                                <?= $isRtl 
                                    ? 'تنبيه: الحملات غير الموثقة لا تظهر في الموقع العام وتطبيقات الحجاج حتى لو كانت منشورة، وفق السياسة النظامية المعتمدة (Published + Verified).' 
                                    : 'Notice: Unverified campaigns remain hidden from the public website and pilgrim apps even when published, per the canonical Published + Verified rule.' 
                                ?>
                            <?php endif; ?>
                        </p>

                        <!-- Explicit Verify Action Trigger -->
                        <button type="button" class="admin-btn <?= $isVerified ? 'admin-btn-outline' : 'admin-btn-emerald' ?>" style="width: 100%; justify-content: center; padding: 0.65rem; font-size: 0.9rem; font-weight: 700;" onclick="document.getElementById('verify-box').style.display = document.getElementById('verify-box').style.display === 'none' ? 'block' : 'none';">
                            <?= icon('shield-check', 'icon-xs') ?>
                            <span><?= $isVerified ? ($isRtl ? 'تحديث توثيق الحملة' : 'Re-verify Campaign') : ($isRtl ? 'توثيق الحملة' : 'Verify Campaign') ?></span>
                        </button>

                        <div id="verify-box" style="display: none; margin-top: 0.75rem; background: #fff; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: var(--radius-md); padding: 0.85rem;">
                            <form method="POST" action="<?= base_url('website/admin/campaigns/action.php') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل تؤكد توثيق هذه الحملة رسمياً في سجلات التوثيق المعتمدة؟' : 'Confirm official verification of this campaign in canonical records?' ?>');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="campaign_id" value="<?= (int)$camp['id'] ?>">
                                <input type="hidden" name="action_type" value="verify">
                                <input type="hidden" name="return_url" value="website/admin/campaigns/review.php?id=<?= (int)$camp['id'] ?>">

                                <div style="margin-bottom: 0.5rem;">
                                    <label style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.2rem;">
                                        <?= $isRtl ? 'ملاحظات التوثيق (اختيارية):' : 'Verification notes (optional):' ?>
                                    </label>
                                    <textarea name="notes" rows="2" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.8rem;" placeholder="<?= $isRtl ? 'أدخل ملاحظات التوثيق والاعتماد...' : 'Enter verification notes...' ?>"></textarea>
                                </div>

                                <button type="submit" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center; padding: 0.55rem; font-weight: 700;">
                                    <?= icon('check', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'تأكيد توثيق الحملة' : 'Confirm Verify Campaign' ?></span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <?php if ($visStatus === 'published'): ?>
                        <!-- Campaign is Published -->
                        <div style="margin-bottom: 1.25rem; padding: 0.85rem; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: var(--radius-md);">
                            <div style="display: flex; align-items: center; gap: 0.4rem; color: #065f46; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.85rem;">
                                <?= icon('check-circle', 'icon-xs') ?>
                                <span><?= $isRtl ? 'الحملة منشورة ومعروضة للجمهور' : 'Campaign is Live & Publicly Visible' ?></span>
                            </div>
                            <p style="font-size: 0.8rem; color: #065f46; margin: 0;">
                                <?= $isRtl ? 'الحملة متاحة الآن في دليل الحملات العام وتطبيقات الهاتف الذكي.' : 'The campaign is actively queryable in the public website catalog and pilgrim APIs.' ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($visStatus === 'approved'): ?>
                        <!-- Approved, awaiting separate publication -->
                        <div style="margin-bottom: 1.25rem; padding: 0.85rem; background: rgba(59, 130, 246, 0.08); border: 1px solid rgba(59, 130, 246, 0.25); border-radius: var(--radius-md);">
                            <div style="display: flex; align-items: center; gap: 0.4rem; color: #1e40af; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.85rem;">
                                <?= icon('check-circle', 'icon-xs') ?>
                                <span><?= $isRtl ? 'الحملة معتمدة ولم تُنشر بعد' : 'Campaign Approved (Not yet public)' ?></span>
                            </div>
                            <p style="font-size: 0.8rem; color: #1e40af; margin: 0 0 0.75rem;">
                                <?= $isRtl ? 'تمت الموافقة المبدئية على الحملة بنجاح، ولن تظهر في الموقع العام إلا بعد تنفيذ إجراء النشر الصريح أدناه.' : 'The campaign has been approved. It will remain hidden from the public until you explicitly publish it.' ?>
                            </p>

                            <!-- Explicit Publish Action -->
                            <button type="button" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center; padding: 0.75rem; font-size: 0.95rem; font-weight: 700;" onclick="document.getElementById('publish-only-box').style.display = document.getElementById('publish-only-box').style.display === 'none' ? 'block' : 'none';">
                                <?= icon('globe', 'icon-xs') ?>
                                <span><?= $isRtl ? 'نشر الحملة في الدليل العام' : 'Publish Campaign' ?></span>
                            </button>

                            <div id="publish-only-box" style="display: block; margin-top: 0.75rem; background: #fff; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: var(--radius-md); padding: 0.85rem;">
                                <form method="POST" action="<?= base_url('website/admin/campaigns/action.php') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل تؤكد نشر الحملة وجعلها مرئية للجمهور في الدليل العام؟' : 'Confirm publication of this approved campaign?' ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="campaign_id" value="<?= (int)$camp['id'] ?>">
                                    <input type="hidden" name="action_type" value="publish">
                                    <input type="hidden" name="return_url" value="website/admin/campaigns/review.php?id=<?= (int)$camp['id'] ?>">

                                    <div style="margin-bottom: 0.5rem;">
                                        <label style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.2rem;">
                                            <?= $isRtl ? 'ملاحظة النشر (اختيارية):' : 'Publication note (optional):' ?>
                                        </label>
                                        <textarea name="notes" rows="2" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.8rem;" placeholder="<?= $isRtl ? 'ملاحظات النشر...' : 'Publication notes...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center; padding: 0.6rem; font-weight: 700;">
                                        <?= icon('check', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'تأكيد النشر الفوري' : 'Confirm Publish' ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($visStatus === 'under_review' || $visStatus === 'submitted'): ?>
                        <!-- Action 1: Approve Campaign (Separate from publishing) -->
                        <div style="margin-bottom: 1rem;">
                            <button type="button" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center; padding: 0.75rem; font-size: 0.95rem; font-weight: 700;" onclick="document.getElementById('approve-box').style.display = document.getElementById('approve-box').style.display === 'none' ? 'block' : 'none';">
                                <?= icon('shield-check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'اعتماد الحملة (موافقة دون نشر)' : 'Approve Campaign' ?></span>
                            </button>

                            <div id="approve-box" style="display: none; margin-top: 0.75rem; background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: var(--radius-md); padding: 0.85rem;">
                                <p style="font-size: 0.8rem; color: #065f46; margin: 0 0 0.5rem; line-height: 1.5;">
                                    <?= $isRtl ? 'ينقل الحملة إلى حالة (معتمدة). لن تظهر للجمهور إلا بعد النشر الصريح.' : 'Transitions to approved state. Remains non-public until explicit publication.' ?>
                                </p>
                                <form method="POST" action="<?= base_url('website/admin/campaigns/action.php') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل تؤكد اعتماد الحملة؟ ستظل غير منشورة حتى تقوم بنشرها.' : 'Confirm campaign approval?' ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="campaign_id" value="<?= (int)$camp['id'] ?>">
                                    <input type="hidden" name="action_type" value="approve">
                                    <input type="hidden" name="return_url" value="website/admin/campaigns/review.php?id=<?= (int)$camp['id'] ?>">

                                    <div style="margin-bottom: 0.5rem;">
                                        <label style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.2rem;">
                                            <?= $isRtl ? 'ملاحظة الاعتماد (اختيارية):' : 'Approval notes (optional):' ?>
                                        </label>
                                        <textarea name="notes" rows="2" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.8rem;" placeholder="<?= $isRtl ? 'ملاحظات الاعتماد...' : 'Approval notes...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center; padding: 0.55rem; font-weight: 700;">
                                        <?= icon('check', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'تأكيد الاعتماد' : 'Confirm Approval' ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Action 2: Approve & Publish Directly -->
                        <div style="margin-bottom: 1.25rem;">
                            <button type="button" class="admin-btn admin-btn-gold" style="width: 100%; justify-content: center; padding: 0.75rem; font-size: 0.95rem; font-weight: 700;" onclick="document.getElementById('publish-box').style.display = document.getElementById('publish-box').style.display === 'none' ? 'block' : 'none';">
                                <?= icon('globe', 'icon-xs') ?>
                                <span><?= $isRtl ? 'موافقة ونشر مباشر' : 'Approve & Publish Immediately' ?></span>
                            </button>

                            <div id="publish-box" style="display: none; margin-top: 0.75rem; background: rgba(217, 119, 6, 0.06); border: 1px solid rgba(217, 119, 6, 0.25); border-radius: var(--radius-md); padding: 0.85rem;">
                                <p style="font-size: 0.8rem; color: #78350f; margin: 0 0 0.5rem; line-height: 1.5;">
                                    <?= $isRtl ? '⚠️ هذا الإجراء سيجعل الحملة ظاهرة ومتاحة للمستخدمين والحجاج في الواجهة العامة للمنصة فوراً.' : 'Transitions visibility_status to published, exposing the campaign to public catalog immediately.' ?>
                                </p>
                                <form method="POST" action="<?= base_url('website/admin/campaigns/action.php') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل تؤكد الموافقة على نشر الحملة وجعلها مرئية للجمهور فوراً؟' : 'Confirm publication of this campaign?' ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="campaign_id" value="<?= (int)$camp['id'] ?>">
                                    <input type="hidden" name="action_type" value="approve_and_publish">
                                    <input type="hidden" name="return_url" value="website/admin/campaigns/review.php?id=<?= (int)$camp['id'] ?>">

                                    <div style="margin-bottom: 0.5rem;">
                                        <label style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.2rem;">
                                            <?= $isRtl ? 'ملاحظة النشر (اختيارية):' : 'Publication notes (optional):' ?>
                                        </label>
                                        <textarea name="notes" rows="2" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.8rem;" placeholder="<?= $isRtl ? 'ملاحظات النشر...' : 'Publication notes...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center; padding: 0.55rem; font-weight: 700;">
                                        <?= icon('check', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'تأكيد الموافقة والنشر' : 'Confirm Publish' ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($visStatus !== 'published' && $visStatus !== 'rejected'): ?>
                        <!-- Action 3: Request Changes -->
                        <div style="margin-bottom: 1rem; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                            <button type="button" class="admin-btn admin-btn-outline" style="width: 100%; justify-content: center; padding: 0.65rem;" onclick="document.getElementById('changes-box').style.display = document.getElementById('changes-box').style.display === 'none' ? 'block' : 'none';">
                                <?= icon('edit-3', 'icon-xs') ?>
                                <span><?= $isRtl ? 'طلب تعديلات من الممثل' : 'Request Changes' ?></span>
                            </button>

                            <div id="changes-box" style="display: none; margin-top: 0.75rem; background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); padding: 0.85rem;">
                                <form method="POST" action="<?= base_url('website/admin/campaigns/action.php') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل تريد إرسال ملاحظات التعديل إلى ممثل الحملة؟ لن يتم نشر الحملة.' : 'Send changes requested to representative?' ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="campaign_id" value="<?= (int)$camp['id'] ?>">
                                    <input type="hidden" name="action_type" value="request_changes">
                                    <input type="hidden" name="return_url" value="website/admin/campaigns/review.php?id=<?= (int)$camp['id'] ?>">

                                    <div style="margin-bottom: 0.5rem;">
                                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #b45309; margin-bottom: 0.2rem;">
                                            <?= $isRtl ? 'ملاحظات التعديل المطلوبة (تظهر للممثل) *' : 'Feedback Notes (Visible to Rep) *' ?>
                                        </label>
                                        <textarea name="notes" required rows="3" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.8rem;" placeholder="<?= $isRtl ? 'حدد بالتفصيل ما يجب على الممثل تعديله...' : 'Specify what needs revision...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn admin-btn-gold" style="width: 100%; justify-content: center; padding: 0.55rem; font-weight: 700;">
                                        <?= icon('send', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'إرسال طلب التعديلات' : 'Submit Changes Request' ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($visStatus !== 'published' && $visStatus !== 'rejected'): ?>
                        <!-- Action 4: Reject Campaign -->
                        <div style="padding-top: 0.75rem; border-top: 1px solid var(--admin-border-subtle);">
                            <button type="button" class="admin-btn" style="width: 100%; justify-content: center; padding: 0.65rem; background: rgba(220, 38, 38, 0.08); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.25);" onclick="document.getElementById('reject-box').style.display = document.getElementById('reject-box').style.display === 'none' ? 'block' : 'none';">
                                <?= icon('x-circle', 'icon-xs') ?>
                                <span><?= $isRtl ? 'رفض الحملة' : 'Reject Campaign' ?></span>
                            </button>

                            <div id="reject-box" style="display: none; margin-top: 0.75rem; background: rgba(220, 38, 38, 0.05); border: 1px solid rgba(220, 38, 38, 0.2); border-radius: var(--radius-md); padding: 0.85rem;">
                                <form method="POST" action="<?= base_url('website/admin/campaigns/action.php') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل تؤكد رفض الحملة؟ ستبقى غير منشورة ولن تحذف.' : 'Confirm rejection of this campaign?' ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="campaign_id" value="<?= (int)$camp['id'] ?>">
                                    <input type="hidden" name="action_type" value="reject">
                                    <input type="hidden" name="return_url" value="website/admin/campaigns/review.php?id=<?= (int)$camp['id'] ?>">

                                    <div style="margin-bottom: 0.5rem;">
                                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #991b1b; margin-bottom: 0.2rem;">
                                            <?= $isRtl ? 'سبب الرفض (يظهر للممثل) *' : 'Rejection Reason (Visible to Rep) *' ?>
                                        </label>
                                        <textarea name="notes" required rows="3" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.8rem;" placeholder="<?= $isRtl ? 'أدخل أسباب عدم مطابقة الحملة للشروط...' : 'Reason for rejection...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn" style="width: 100%; justify-content: center; background: #dc2626; color: #fff; padding: 0.55rem; font-weight: 700;">
                                        <?= icon('x', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'تأكيد الرفض' : 'Confirm Rejection' ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Independence & Verification Reminder Note -->
            <div class="admin-card" style="background: var(--admin-bg-muted);">
                <div class="admin-card-body" style="font-size: 0.82rem; color: var(--admin-text-muted); line-height: 1.6;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; color: var(--admin-gold); font-weight: 700;">
                        <?= icon('info', 'icon-xs') ?>
                        <span><?= $isRtl ? 'قواعد النشر والتحقق المعتمدة' : 'Publication Governance' ?></span>
                    </div>
                    <p style="margin: 0 0 0.5rem;">
                        <?= $isRtl ? '• الموافقة على نشر الحملة تجعلها مرئية في الدليل العام، ولكنها لا تمنح تلقائياً صفة (موثق) لجميع الحقول.' : '• Publication approval makes the campaign public, but does NOT mark all individual fields as verified.' ?>
                    </p>
                    <p style="margin: 0;">
                        <?= $isRtl ? '• يبقى توثيق الأسعار والتصاريح محكوماً بسجلات جدول (verification_records) المستقلة.' : '• Field-level trust remains governed by canonical verification_records.' ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
