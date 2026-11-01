<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Approved Campaign Representative Dashboard
 * Built with the enterprise Admin design language (Sibling Portal).
 * Real representative-owned data, strict IDOR protection, NO hero banner.
 */

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\CampaignSubmissionRepository;
use HajjPlatform\Repositories\RepresentativeDashboardRepository;

// Strictly Protected: Only Approved Campaign Representative
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$subRepo = new CampaignSubmissionRepository();
$repDashboardRepo = new RepresentativeDashboardRepository();

// Handle Representative POST operations (e.g., submit for review)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        Session::set('rep_campaign_flash', [
            'type'    => 'error',
            'message' => $isRtl ? 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح.' : 'Invalid security token or session expired.',
        ]);
        redirect(base_url('website/representative/index.php'));
    }

    $action = trim((string)($_POST['action'] ?? ''));
    $submissionId = (int)($_POST['submission_id'] ?? 0);

    // CRITICAL SECURITY INVARIANT:
    // Disallow and ignore any forged attempt by representative to set 'published' or bypass admin review
    if (isset($_POST['visibility_status']) || (isset($_POST['status']) && in_array($_POST['status'], ['published', 'approved'], true))) {
        Session::set('rep_campaign_flash', [
            'type'    => 'error',
            'message' => $isRtl ? 'غير مصرح: لا يمكن لممثل الحملة نشر الحملة مباشرة دون موافقة الإدارة.' : 'Unauthorized: Representatives cannot directly publish campaigns.',
        ]);
        redirect(base_url('website/representative/index.php'));
    }

    if ($action === 'request_publication') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $result = $subRepo->submitForReview($submissionId, $repUserId, $ip, $ua);

        Session::set('rep_campaign_flash', [
            'type'    => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
        redirect(base_url('website/representative/index.php'));
    }
}

// Fetch authentic real representative-owned data
$kpi = $repDashboardRepo->getKpis($repUserId);
$submissions = $repDashboardRepo->getRecentSubmissions($repUserId, 15);
$activities = $repDashboardRepo->getRecentActivity($repUserId, 6);

// Optional search filter
$searchQuery = trim((string)($_GET['search'] ?? ''));
if ($searchQuery !== '') {
    $searchLower = mb_strtolower($searchQuery, 'UTF-8');
    $submissions = array_filter($submissions, function ($s) use ($searchLower) {
        $nameAr = mb_strtolower((string)($s['campaign_name_ar'] ?? ''), 'UTF-8');
        $nameEn = mb_strtolower((string)($s['campaign_name_en'] ?? ''), 'UTF-8');
        $permit = mb_strtolower((string)($s['permit_number'] ?? ''), 'UTF-8');
        return str_contains($nameAr, $searchLower) || str_contains($nameEn, $searchLower) || str_contains($permit, $searchLower);
    });
}

// Flash feedback message
$flash = Session::get('rep_campaign_flash');
if ($flash) {
    Session::remove('rep_campaign_flash');
}

$activeRepPage = 'dashboard';
$siteTitle = $isRtl ? 'لوحة ممثل الحملات | لوحة تحكم حجك' : 'Campaign Representative Dashboard | Hajjk';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Breadcrumb & Header Bar (NO HERO BANNER) -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Main' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'لوحة ممثل الحملات' : 'Representative Dashboard' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('briefcase', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'لوحة ممثل الحملات' : 'Campaign Representative Dashboard' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'نظرة عامة على حملاتك وحالة المراجعة والإجراءات المطلوبة.' : 'Overview of your campaigns, review status, and actionable operational requests.' ?>
            </p>
        </div>
    </header>

    <!-- Flash message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.2rem; border-radius: 12px; background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($flash['message'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. Four Balanced Real KPI Cards (One Row on Desktop) -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات الحملات' : 'Campaign Metrics' ?>">
        <!-- Card 1: Total Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpi['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي حملاتي' : 'Total Campaigns' ?></span>
            </div>
        </div>

        <!-- Card 2: Under Review -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpi['under_review'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'قيد المراجعة' : 'Under Review' ?></span>
            </div>
        </div>

        <!-- Card 3: Changes Requested -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('alert-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpi['changes_requested'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'مطلوب تعديلات' : 'Changes Requested' ?></span>
            </div>
        </div>

        <!-- Card 4: Approved / Published -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpi['approved'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'معتمدة' : 'Approved' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Primary Dashboard Split Grid (Approx 2/3 Campaigns, 1/3 Activity) -->
    <div class="admin-split-grid" style="margin-top: 1.25rem;">
        <!-- 3.1 Recent Owned Campaigns Panel (حملاتي الأخيرة) -->
        <div class="admin-card" id="my-campaigns">
            <div class="admin-card-header">
                <div class="card-title-wrap">
                    <div class="card-title-icon">
                        <?= icon('campaigns', 'icon-sm') ?>
                    </div>
                    <h2 class="card-heading"><?= $isRtl ? 'حملاتي الأخيرة' : 'Recent Campaigns' ?></h2>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span class="status-pill status-submitted">
                        <?= number_format(count($submissions)) ?> <?= $isRtl ? 'حملة' : 'campaigns' ?>
                    </span>
                    <?php if ($searchQuery !== ''): ?>
                        <a href="<?= base_url('website/representative/index.php') ?>" class="admin-btn admin-btn-outline" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;" title="<?= $isRtl ? 'عرض الكل' : 'View All' ?>">
                            <?= icon('rotate-ccw', 'icon-xs') ?>
                            <span><?= $isRtl ? 'عرض الكل' : 'View All' ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="admin-card-body" style="padding: 0;">
                <?php if (!empty($submissions)): ?>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="min-width: 220px;"><?= $isRtl ? 'اسم الحملة' : 'Campaign Name' ?></th>
                                    <th class="rep-cell-center" style="min-width: 100px;"><?= $isRtl ? 'الموسم' : 'Season' ?></th>
                                    <th class="rep-cell-center" style="min-width: 140px;"><?= $isRtl ? 'الحالة' : 'Status' ?></th>
                                    <th class="rep-cell-center" style="min-width: 130px;"><?= $isRtl ? 'تاريخ التحديث' : 'Updated Date' ?></th>
                                    <th class="rep-cell-actions"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submissions as $sub): ?>
                                    <?php 
                                        $campTitle = $isRtl 
                                            ? ($sub['campaign_name_ar'] ?: $sub['campaign_name_en'] ?: ('مسودة رقم #' . $sub['submission_id'])) 
                                            : ($sub['campaign_name_en'] ?: $sub['campaign_name_ar'] ?: ('Submission #' . $sub['submission_id']));
                                        $companyTitle = $isRtl 
                                            ? ($sub['company_name_ar'] ?: $sub['company_name_en'] ?: '') 
                                            : ($sub['company_name_en'] ?: $sub['company_name_ar'] ?: '');
                                        
                                        $subStatus = (string)($sub['submission_status'] ?? 'draft');
                                        $visStatus = (string)($sub['campaign_visibility'] ?? 'draft');
                                        $updatedDate = !empty($sub['submission_updated_at']) ? date('Y-m-d', strtotime($sub['submission_updated_at'])) : date('Y-m-d', strtotime($sub['submission_created_at']));
                                        
                                        $isPublished = ($visStatus === 'published');
                                        $canSubmitForReview = ($subStatus === 'draft' || $subStatus === 'changes_requested');
                                        $canEdit = ($subStatus === 'draft' || $subStatus === 'changes_requested');
                                        
                                        // Status badge mapping according to canonical lifecycle
                                        $badgeClass = match($subStatus) {
                                            'approved'          => 'status-published',
                                            'rejected'          => 'status-rejected',
                                            'changes_requested' => 'status-changes_requested',
                                            'under_review'      => 'status-under_review',
                                            'submitted'         => 'status-submitted',
                                            default             => ($isPublished ? 'status-published' : 'status-draft')
                                        };

                                        $badgeLabel = match($subStatus) {
                                            'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
                                            'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
                                            'changes_requested' => ($isRtl ? 'مطلوب تعديلات' : 'Changes Requested'),
                                            'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
                                            'submitted'         => ($isRtl ? 'مقدمة للمراجعة' : 'Submitted'),
                                            default             => ($isPublished ? ($isRtl ? 'معتمدة / منشورة' : 'Published') : ($isRtl ? 'مسودة' : 'Draft'))
                                        };
                                    ?>
                                    <tr id="submission-<?= (int)$sub['submission_id'] ?>">
                                        <!-- Campaign Name, Company & Permit -->
                                        <td>
                                            <div style="display: flex; flex-direction: column; gap: 0.2rem;">
                                                <strong style="color: var(--admin-text-title); font-size: 0.94rem; line-height: 1.35;">
                                                    <?= e($campTitle) ?>
                                                </strong>
                                                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                    <span style="font-size: 0.74rem; color: var(--admin-text-muted);">ID: #<?= (int)$sub['submission_id'] ?></span>
                                                    <?php if (!empty($companyTitle)): ?>
                                                        <span style="font-size: 0.74rem; color: var(--admin-text-muted);">• <?= e($companyTitle) ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($sub['permit_number'])): ?>
                                                        <span style="font-size: 0.74rem; color: var(--admin-gold); font-weight: 600;">• <?= $isRtl ? 'تصريح: ' : 'Permit: ' ?><?= e($sub['permit_number']) ?></span>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Administration Feedback Note (If changes requested or rejected) -->
                                                <?php if (!empty($sub['latest_feedback_notes']) && ($subStatus === 'changes_requested' || $subStatus === 'rejected')): ?>
                                                    <div style="margin-top: 0.5rem; background: <?= $subStatus === 'rejected' ? 'rgba(239, 68, 68, 0.08)' : 'rgba(197, 160, 89, 0.12)' ?>; border: 1px solid <?= $subStatus === 'rejected' ? 'rgba(239, 68, 68, 0.25)' : 'rgba(197, 160, 89, 0.25)' ?>; padding: 0.5rem 0.75rem; border-radius: 8px;">
                                                        <span style="display: block; font-size: 0.76rem; font-weight: 700; color: <?= $subStatus === 'rejected' ? '#DC2626' : 'var(--admin-gold)' ?>;">
                                                            <?= $isRtl ? 'ملاحظات إدارة التدقيق:' : 'Audit Feedback:' ?>
                                                        </span>
                                                        <p style="margin: 0.15rem 0 0; font-size: 0.8rem; color: var(--admin-text-main); line-height: 1.45;">
                                                            <?= nl2br(e($sub['latest_feedback_notes'])) ?>
                                                        </p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <!-- Season -->
                                        <td class="rep-cell-center">
                                            <span style="font-size: 0.86rem; font-variant-numeric: tabular-nums; font-weight: 600;">
                                                <?= e((string)$sub['season_year']) ?>
                                            </span>
                                        </td>

                                        <!-- Status Badge -->
                                        <td class="rep-cell-center">
                                            <span class="status-pill <?= $badgeClass ?>">
                                                <?= e($badgeLabel) ?>
                                            </span>
                                        </td>

                                        <!-- Updated Date -->
                                        <td class="rep-cell-center">
                                            <span class="rep-table-date"><?= e($updatedDate) ?></span>
                                        </td>

                                        <!-- Compact Icon-Only Actions -->
                                        <td class="rep-cell-actions">
                                            <div style="display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center;">
                                                <?php if ($isPublished && !empty($sub['real_campaign_id'])): ?>
                                                    <!-- View Public (Eye icon) -->
                                                    <a href="<?= base_url('website/campaigns/details.php?id=' . (int)$sub['real_campaign_id']) ?>" 
                                                       class="rep-action-icon-btn" 
                                                       title="<?= $isRtl ? 'عرض في الموقع العام' : 'View Public Campaign' ?>" 
                                                       aria-label="<?= $isRtl ? 'عرض في الموقع العام' : 'View Public Campaign' ?>"
                                                       target="_blank">
                                                        <?= icon('eye', 'icon-sm') ?>
                                                    </a>
                                                <?php else: ?>
                                                    <!-- View Details / Preview (Eye icon) -->
                                                    <a href="<?= base_url('website/representative/index.php#submission-' . (int)$sub['submission_id']) ?>" 
                                                       class="rep-action-icon-btn" 
                                                       title="<?= $isRtl ? 'معاينة المسودة' : 'Preview Draft' ?>" 
                                                       aria-label="<?= $isRtl ? 'معاينة المسودة' : 'Preview Draft' ?>">
                                                        <?= icon('eye', 'icon-sm') ?>
                                                    </a>
                                                <?php endif; ?>

                                                <?php if ($canEdit): ?>
                                                    <!-- Edit Action (Pencil icon) -->
                                                    <a href="<?= base_url('website/representative/index.php#edit-' . (int)$sub['submission_id']) ?>" 
                                                       class="rep-action-icon-btn" 
                                                       title="<?= $isRtl ? 'تعديل بيانات الحملة' : 'Edit Campaign' ?>" 
                                                       aria-label="<?= $isRtl ? 'تعديل بيانات الحملة' : 'Edit Campaign' ?>">
                                                        <?= icon('pencil', 'icon-sm') ?>
                                                    </a>
                                                <?php endif; ?>

                                                <?php if ($canSubmitForReview): ?>
                                                    <!-- Submit for Review Action (Send icon) -->
                                                    <form method="POST" action="<?= base_url('website/representative/index.php') ?>" style="display: inline-block; margin: 0;" onsubmit="return confirm('<?= $isRtl ? 'هل تؤكد إرسال الحملة إلى إدارة حجك للمراجعة والتدقيق؟ لن تظهر في الموقع العام إلا بعد الموافقة الرسمية.' : 'Are you sure you want to submit this campaign for review? It will not appear publicly until approved.' ?>');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="request_publication">
                                                        <input type="hidden" name="submission_id" value="<?= (int)$sub['submission_id'] ?>">
                                                        <button type="submit" 
                                                                class="rep-action-icon-btn" 
                                                                style="background: rgba(24, 71, 52, 0.08); border-color: rgba(24, 71, 52, 0.2); cursor: pointer;" 
                                                                title="<?= $isRtl ? 'إرسال الحملة للمراجعة والاعتماد' : 'Submit for Review' ?>" 
                                                                aria-label="<?= $isRtl ? 'إرسال الحملة للمراجعة والاعتماد' : 'Submit for Review' ?>">
                                                            <?= icon('send', 'icon-sm') ?>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <!-- Truthful Empty State -->
                    <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                        <div class="empty-icon-wrap" style="width: 56px; height: 56px; margin: 0 auto 1.1rem; border-radius: 50%; background: var(--admin-bg-muted); display: flex; align-items: center; justify-content: center; color: var(--admin-text-muted);">
                            <?= icon('campaigns', 'icon-md') ?>
                        </div>
                        <h3 class="empty-title" style="margin-bottom: 0.5rem; color: var(--admin-text-title); font-size: 1.1rem; font-weight: 700;">
                            <?= $isRtl ? 'لا توجد حملات حتى الآن.' : 'No Campaigns Found' ?>
                        </h3>
                        <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.9rem; max-width: 480px; margin: 0 auto; line-height: 1.6;">
                            <?= $isRtl ? 'تظهر هنا جميع الحملات ومسودات التقديم الخاصة بشركتك لمتابعة مراحل التدقيق الإداري وتقديمها للاعتماد.' : 'All campaign drafts and submissions linked to your account will appear here for review and publication monitoring.' ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3.2 Latest Representative-Visible Activity Panel (أحدث الأنشطة) -->
        <div class="admin-card">
            <div class="admin-card-header">
                <div class="card-title-wrap">
                    <div class="card-title-icon">
                        <?= icon('activity', 'icon-sm') ?>
                    </div>
                    <h2 class="card-heading"><?= $isRtl ? 'أحدث الأنشطة' : 'Latest Activity' ?></h2>
                </div>
            </div>

            <div class="admin-card-body" style="padding: 1.25rem;">
                <?php if (!empty($activities)): ?>
                    <div class="activity-list">
                        <?php foreach ($activities as $act): ?>
                            <?php 
                                $actTime = !empty($act['created_at']) ? date('Y-m-d H:i', strtotime($act['created_at'])) : '';
                                $rawAction = (string)($act['action'] ?? '');
                                
                                $friendlyAction = match($rawAction) {
                                    'campaign_submitted_for_review', 'submitted' => ($isRtl ? 'تم إرسال الحملة للمراجعة' : 'Campaign submitted for review'),
                                    'opened_for_review'                          => ($isRtl ? 'بدأت مراجعة وتدقيق الحملة' : 'Review started by admin'),
                                    'changes_requested'                          => ($isRtl ? 'مطلوب تعديلات على الحملة' : 'Changes requested on campaign'),
                                    'approved'                                   => ($isRtl ? 'تمت الموافقة على الحملة' : 'Campaign approved'),
                                    'published'                                  => ($isRtl ? 'تم اعتماد ونشر الحملة في البوابة' : 'Campaign published publicly'),
                                    'rejected'                                   => ($isRtl ? 'تم رفض طلب نشر الحملة' : 'Campaign rejected'),
                                    'campaign_created', 'draft_created'          => ($isRtl ? 'إنشاء مسودة حملة جديدة' : 'New campaign draft created'),
                                    default                                      => ($isRtl ? 'تحديث على بيانات الحملة' : 'Campaign record updated')
                                };

                                $bulletColor = match($rawAction) {
                                    'approved', 'published' => '#10B981',
                                    'rejected'              => '#EF4444',
                                    'changes_requested'     => 'var(--admin-gold)',
                                    default                 => 'var(--admin-emerald)'
                                };
                            ?>
                            <div class="activity-item" style="display: flex; gap: 0.75rem; padding: 0.75rem 0; border-bottom: 1px solid var(--admin-border-subtle);">
                                <div class="activity-icon-bullet" style="width: 28px; height: 28px; border-radius: 50%; background: rgba(24, 71, 52, 0.08); display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: <?= $bulletColor ?>;">
                                    <?= icon('activity', 'icon-xs') ?>
                                </div>
                                <div class="activity-detail" style="flex: 1; min-width: 0;">
                                    <div style="font-size: 0.86rem; font-weight: 600; color: var(--admin-text-title); line-height: 1.35;">
                                        <?= e($friendlyAction) ?>
                                    </div>
                                    <span style="font-size: 0.74rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                        <?= e($actTime) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 2.5rem 1rem;">
                        <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--admin-bg-muted); display: inline-flex; align-items: center; justify-content: center; color: var(--admin-text-muted); margin-bottom: 0.75rem;">
                            <?= icon('clock', 'icon-sm') ?>
                        </div>
                        <p style="color: var(--admin-text-muted); font-size: 0.88rem; margin: 0;">
                            <?= $isRtl ? 'لا توجد أنشطة حديثة.' : 'No recent activity.' ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 4. Five Compact Quick Management Cards -->
    <section class="rep-quick-cards-section" aria-label="<?= $isRtl ? 'إدارة خدمات الحملات' : 'Campaign Services Management' ?>">
        <div class="rep-quick-cards-header">
            <h2 class="rep-quick-cards-title"><?= $isRtl ? 'إدارة محتويات وخدمات الحملة' : 'Campaign Logistics & Services' ?></h2>
        </div>

        <div class="rep-quick-cards-grid">
            <!-- 1. Accommodation -->
            <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="rep-quick-card">
                <div class="rep-quick-card-top">
                    <div class="rep-quick-card-icon">
                        <?= icon('building', 'icon-sm') ?>
                    </div>
                    <span class="rep-quick-card-arrow">
                        <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                    </span>
                </div>
                <div class="rep-quick-card-body">
                    <h3><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></h3>
                    <p><?= $isRtl ? 'إدارة بيانات السكن بمكة والمشاعر' : 'Manage hotel and camps data' ?></p>
                </div>
            </a>

            <!-- 2. Transportation -->
            <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="rep-quick-card">
                <div class="rep-quick-card-top">
                    <div class="rep-quick-card-icon">
                        <?= icon('bus', 'icon-sm') ?>
                    </div>
                    <span class="rep-quick-card-arrow">
                        <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                    </span>
                </div>
                <div class="rep-quick-card-body">
                    <h3><?= $isRtl ? 'النقل والمواصلات' : 'Transportation' ?></h3>
                    <p><?= $isRtl ? 'إدارة خدمات النقل وخطوط السير' : 'Manage transit and shuttle services' ?></p>
                </div>
            </a>

            <!-- 3. Meals -->
            <a href="<?= base_url('website/representative/meals/index.php') ?>" class="rep-quick-card">
                <div class="rep-quick-card-top">
                    <div class="rep-quick-card-icon">
                        <?= icon('utensils', 'icon-sm') ?>
                    </div>
                    <span class="rep-quick-card-arrow">
                        <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                    </span>
                </div>
                <div class="rep-quick-card-body">
                    <h3><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering' ?></h3>
                    <p><?= $isRtl ? 'تحديد خدمات الوجبات وقوائم الطعام' : 'Specify meal packages and catering' ?></p>
                </div>
            </a>

            <!-- 4. Additional Services -->
            <a href="<?= base_url('website/representative/services/index.php') ?>" class="rep-quick-card">
                <div class="rep-quick-card-top">
                    <div class="rep-quick-card-icon">
                        <?= icon('layers', 'icon-sm') ?>
                    </div>
                    <span class="rep-quick-card-arrow">
                        <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                    </span>
                </div>
                <div class="rep-quick-card-body">
                    <h3><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></h3>
                    <p><?= $isRtl ? 'إضافة الخدمات والتسهيلات المتاحة' : 'Add amenities and guide services' ?></p>
                </div>
            </a>

            <!-- 5. Documents -->
            <a href="<?= base_url('website/representative/documents/index.php') ?>" class="rep-quick-card">
                <div class="rep-quick-card-top">
                    <div class="rep-quick-card-icon">
                        <?= icon('file-text', 'icon-sm') ?>
                    </div>
                    <span class="rep-quick-card-arrow">
                        <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                    </span>
                </div>
                <div class="rep-quick-card-body">
                    <h3><?= $isRtl ? 'إدارة المستندات' : 'Document Management' ?></h3>
                    <p><?= $isRtl ? 'رفع ومتابعة المستندات والتراخيص' : 'Upload & track permit documents' ?></p>
                </div>
            </a>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>