<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Review & Submit Module
 * Canonical implementation for Representative Review & Wizard Step 7.
 *
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership enforcement across all queries & mutations (Zero IDOR)
 * - Resolves ONE canonical CURRENT submission per campaign across revision cycles without row duplication
 * - Dynamic real readiness percentage & checklist computed from authentic underlying data
 * - Transparent trust model: Representative input is marked unverified unless backed by real verification_records
 * - Representative-visible Admin feedback inspection
 * - Server-side verified acknowledgment and atomic submission transition (draft/changes_requested -> submitted)
 * - Safe Post-Redirect-Get with confirmation modal
 * - Visual layout, typography, cards, and responsive behavior matching Representative Portal shell 1:1
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\CampaignSubmissionRepository;
use HajjPlatform\Repositories\RepresentativeReviewRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'review';
$siteTitle = $isRtl ? 'مراجعة وإرسال الحملة | بوابة ممثل الحملة' : 'Review & Submit Campaign | Representative Portal';

$reviewRepo = new RepresentativeReviewRepository();
$submissionRepo = new CampaignSubmissionRepository();

// 1. Load All Representative Campaigns for the Selector
$repCampaigns = $reviewRepo->getRepresentativeCampaigns($repUserId);
$hasCampaigns = !empty($repCampaigns);

// Resolve Target Campaign ID from GET or default to first owned campaign
$selectedCampaignId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : 0;
$validCampaignSelected = false;

if ($hasCampaigns) {
    foreach ($repCampaigns as $c) {
        if ((int)$c['id'] === $selectedCampaignId) {
            $validCampaignSelected = true;
            break;
        }
    }
    if (!$validCampaignSelected) {
        $selectedCampaignId = (int)$repCampaigns[0]['id'];
    }
}

// 2. Handle Final Submission Action (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_for_review') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('review_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
        header('Location: ' . base_url('website/representative/review/index.php?campaign_id=' . $selectedCampaignId));
        exit;
    }

    $postCampaignId = (int)($_POST['campaign_id'] ?? 0);
    $postAcknowledge = !empty($_POST['acknowledgment']) && $_POST['acknowledgment'] === '1';

    // Verify Acknowledgment Checkbox Server-Side
    if (!$postAcknowledge) {
        Session::set('review_flash', [
            'type'       => 'error',
            'message_ar' => 'يجب الموافقة والإقرار بصحة البيانات والمستندات قبل إرسال الحملة للمراجعة.',
            'message_en' => 'You must acknowledge the accuracy of information and documents before submitting.',
        ]);
        header('Location: ' . base_url('website/representative/review/index.php?campaign_id=' . $postCampaignId));
        exit;
    }

    // Recompute Full Readiness Server-Side (Zero Trust on frontend)
    $evalData = $reviewRepo->getCampaignReviewData($postCampaignId, $repUserId);

    if (!$evalData) {
        Session::set('review_flash', [
            'type'       => 'error',
            'message_ar' => 'الحملة المحددة غير موجودة أو لا تملك صلاحية الوصول إليها.',
            'message_en' => 'Selected campaign not found or access denied.',
        ]);
        header('Location: ' . base_url('website/representative/review/index.php'));
        exit;
    }

    if (!$evalData['is_company_eligible']) {
        Session::set('review_flash', [
            'type'       => 'error',
            'message_ar' => 'لا يمكن إرسال الحملة لأن ملف الشركة التابع لها غير معتمد أو غير نشط حالياً.',
            'message_en' => 'Cannot submit campaign because your company profile is not approved or inactive.',
        ]);
        header('Location: ' . base_url('website/representative/review/index.php?campaign_id=' . $postCampaignId));
        exit;
    }

    if (!$evalData['is_editable']) {
        Session::set('review_flash', [
            'type'       => 'error',
            'message_ar' => 'لا يمكن إرسال الحملة نظراً لأنها في حالة: ' . htmlspecialchars($evalData['submission_status']),
            'message_en' => 'Cannot submit campaign because current status is: ' . htmlspecialchars($evalData['submission_status']),
        ]);
        header('Location: ' . base_url('website/representative/review/index.php?campaign_id=' . $postCampaignId));
        exit;
    }

    if (!empty($evalData['missing_sections'])) {
        $missingTitles = array_map(function($sec) use ($isRtl) {
            return $isRtl ? $sec['title_ar'] : $sec['title_en'];
        }, $evalData['missing_sections']);

        $missingStr = implode('، ', $missingTitles);
        Session::set('review_flash', [
            'type'       => 'error',
            'message_ar' => 'الحملة غير جاهزة للإرسال. يرجى استكمال الأقسام الإلزامية التالية أولاً: ' . $missingStr,
            'message_en' => 'Campaign is not ready. Please complete the following required sections first: ' . $missingStr,
        ]);
        header('Location: ' . base_url('website/representative/review/index.php?campaign_id=' . $postCampaignId));
        exit;
    }

    // Atomic Submission Transition via canonical repository method
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? null;
    $clientAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $res = $submissionRepo->submitForReview(
        (int)$evalData['submission_id'],
        $repUserId,
        $clientIp,
        $clientAgent
    );

    if ($res['success']) {
        Session::set('review_flash', [
            'type'       => 'success',
            'message_ar' => 'تم إرسال الحملة إلى إدارة حجك للمراجعة والنشر بنجاح. لن تظهر الحملة في الموقع العام حتى تتم مراجعتها واعتمادها.',
            'message_en' => 'Campaign submitted to Hajjk administration for review successfully. It will remain non-public until approved.',
        ]);
    } else {
        Session::set('review_flash', [
            'type'       => 'error',
            'message_ar' => $res['message'],
            'message_en' => $res['message'],
        ]);
    }

    header('Location: ' . base_url('website/representative/review/index.php?campaign_id=' . $postCampaignId));
    exit;
}

// 3. Flash feedback message
$flash = Session::get('review_flash');
if ($flash) {
    Session::remove('review_flash');
}

// 4. Retrieve Comprehensive Authentic Review Data for Current Campaign
$reviewData = null;
if ($hasCampaigns && $selectedCampaignId > 0) {
    $reviewData = $reviewRepo->getCampaignReviewData($selectedCampaignId, $repUserId);
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    
    <!-- 1. Breadcrumb & Compact Page Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'مراجعة وإرسال' : 'Review & Submit' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('send', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'مراجعة وإرسال الحملة' : 'Review & Submit Campaign' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'راجع بيانات الحملة واكتمال الأقسام المطلوبة قبل إرسالها إلى إدارة حجك للمراجعة والنشر.' 
                    : 'Review the campaign information and required sections before submitting it to Hajjk administration for review and publication.' ?>
            </p>
        </div>

        <?php if ($hasCampaigns && count($repCampaigns) > 1): ?>
            <!-- Campaign Switcher Dropdown in Header -->
            <div class="admin-header-actions">
                <form method="GET" action="<?= base_url('website/representative/review/index.php') ?>" style="display: flex; align-items: center; gap: 0.5rem;">
                    <label for="campaign_selector" style="font-size: 0.88rem; font-weight: 700; color: var(--admin-text-main); white-space: nowrap;">
                        <?= $isRtl ? 'الحملة:' : 'Campaign:' ?>
                    </label>
                    <select name="campaign_id" id="campaign_selector" class="admin-form-select" onchange="this.form.submit()" style="height: 42px; min-width: 220px; font-weight: 600; border-radius: var(--radius-md);">
                        <?php foreach ($repCampaigns as $c): ?>
                            <?php 
                                $cName = $isRtl 
                                    ? ($c['campaign_name_ar'] ?: $c['campaign_name_en']) 
                                    : ($c['campaign_name_en'] ?: $c['campaign_name_ar']);
                            ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $selectedCampaignId ? 'selected' : '' ?>>
                                <?= e($cName) ?> (<?= e((string)$c['season_year']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        <?php endif; ?>
    </header>

    <!-- Flash feedback message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: 12px; background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span style="font-weight: 600;"><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$hasCampaigns): ?>
        <!-- Zero Campaigns Empty State -->
        <section class="admin-card" style="padding: 4rem 1.5rem; text-align: center; margin-top: 1.5rem;">
            <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                <?= icon('campaigns', 'icon-lg') ?>
            </div>
            <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                <?= $isRtl ? 'لا توجد حملات متاحة للمراجعة والإرسال.' : 'No campaigns available for review and submission.' ?>
            </h3>
            <p style="color: var(--admin-text-muted); max-width: 480px; margin: 0 auto 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                <?= $isRtl 
                    ? 'ابدأ بإنشاء مسودة حملة جديدة وإدخال خدماتها ومستنداتها لتتمكن من مراجعتها وإرسالها للاعتماد.' 
                    : 'Start by creating a new campaign draft and attaching its services and documents to review and submit it.' ?>
            </p>
            <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
            </a>
        </section>

    <?php elseif (!$reviewData): ?>
        <!-- Campaign Load Error / IDOR Block -->
        <section class="admin-card" style="padding: 3rem 1.5rem; text-align: center;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(220, 38, 38, 0.1); color: #dc2626; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                <?= icon('alert-triangle', 'icon-md') ?>
            </div>
            <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                <?= $isRtl ? 'تعذر تحميل بيانات مراجعة الحملة' : 'Could not load campaign review data' ?>
            </h3>
            <p style="color: var(--admin-text-muted); margin: 0 auto 1.25rem;">
                <?= $isRtl ? 'الحملة المطلوبة غير موجودة أو ليست مرتبطة بشركتك.' : 'The requested campaign does not exist or is not associated with your company.' ?>
            </p>
            <a href="<?= base_url('website/representative/review/index.php') ?>" class="admin-btn admin-btn-outline">
                <span><?= $isRtl ? 'العودة لقائمة الحملات' : 'Back to Campaigns' ?></span>
            </a>
        </section>

    <?php else: ?>
        <?php
        $camp = $reviewData['campaign'];
        $sub = $reviewData['submission'];
        $status = $reviewData['submission_status'];
        $isEditable = $reviewData['is_editable'];
        $canSubmit = $reviewData['can_submit'];
        $readinessPct = $reviewData['readiness_percentage'];
        $counts = $reviewData['counts'];
        $steps = $reviewData['steps'];
        $verifs = $reviewData['verifications'];
        $missing = $reviewData['missing_sections'];
        $adminFeedback = $reviewData['admin_feedback'];

        // Determine Status Pill Presentation
        $statusClass = 'status-pending';
        $statusLabel = $status;
        if ($status === 'draft') {
            $statusClass = 'status-draft';
            $statusLabel = $isRtl ? 'مسودة' : 'Draft';
        } elseif ($status === 'changes_requested') {
            $statusClass = 'status-rejected';
            $statusLabel = $isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
        } elseif (in_array($status, ['submitted', 'under_review'], true)) {
            $statusClass = 'status-submitted';
            $statusLabel = $isRtl ? 'قيد المراجعة' : 'Under Review';
        } elseif ($status === 'approved') {
            $statusClass = 'status-approved';
            $statusLabel = $isRtl ? 'معتمدة' : 'Approved';
        } elseif ($status === 'published') {
            $statusClass = 'status-approved';
            $statusLabel = $isRtl ? 'منشورة' : 'Published';
        } elseif ($status === 'rejected') {
            $statusClass = 'status-rejected';
            $statusLabel = $isRtl ? 'مرفوضة' : 'Rejected';
        }
        ?>

        <!-- 2. Prominent Readiness Status Card -->
        <section class="admin-card" style="margin-bottom: 1.5rem; padding: 1.5rem; border-radius: var(--radius-lg);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
                <div style="display: flex; align-items: center; gap: 1.25rem;">
                    <!-- Circular / Sized Progress Indicator -->
                    <div style="width: 64px; height: 64px; border-radius: 50%; background: <?= $readinessPct === 100 ? 'rgba(16, 185, 129, 0.15)' : 'rgba(245, 158, 11, 0.15)' ?>; color: <?= $readinessPct === 100 ? '#065f46' : '#b45309' ?>; display: flex; flex-direction: column; align-items: center; justify-content: center; font-weight: 900; font-size: 1.15rem; flex-shrink: 0; border: 2px solid <?= $readinessPct === 100 ? 'rgba(16, 185, 129, 0.4)' : 'rgba(245, 158, 11, 0.4)' ?>;">
                        <?= $readinessPct ?>%
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.35rem;">
                            <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0;">
                                <?= e($isRtl ? $camp['campaign_name_ar'] : ($camp['campaign_name_en'] ?: $camp['campaign_name_ar'])) ?>
                            </h2>
                            <span class="status-pill <?= $statusClass ?>" style="font-size: 0.75rem; padding: 0.2rem 0.65rem;">
                                <?= e($statusLabel) ?>
                            </span>
                        </div>
                        <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                            <?= $isRtl ? 'اكتمال المراحل الإلزامية:' : 'Required steps completed:' ?>
                            <strong style="color: var(--admin-text-title);"><?= $reviewData['completed_required'] ?> / <?= $reviewData['total_required'] ?></strong>
                            &bull; <?= $isRtl ? 'الموسم:' : 'Season:' ?> <?= e((string)$camp['season_year']) ?>
                            &bull; <?= $isRtl ? 'الشركة:' : 'Company:' ?> <?= e($isRtl ? $camp['company_name_ar'] : ($camp['company_name_en'] ?: $camp['company_name_ar'])) ?>
                        </p>
                    </div>
                </div>

                <div>
                    <?php if ($canSubmit): ?>
                        <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(16, 185, 129, 0.12); color: #065f46; padding: 0.5rem 1rem; border-radius: 9999px; font-weight: 700; font-size: 0.88rem; border: 1px solid rgba(16, 185, 129, 0.3);">
                            <?= icon('check-circle', 'icon-xs') ?>
                            <span><?= $isRtl ? 'الحملة جاهزة للإرسال للمراجعة.' : 'Campaign is ready for review submission.' ?></span>
                        </div>
                    <?php elseif ($isEditable): ?>
                        <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(245, 158, 11, 0.12); color: #b45309; padding: 0.5rem 1rem; border-radius: 9999px; font-weight: 700; font-size: 0.88rem; border: 1px solid rgba(245, 158, 11, 0.3);">
                            <?= icon('alert-circle', 'icon-xs') ?>
                            <span><?= $isRtl ? 'الحملة غير جاهزة للإرسال بعد.' : 'Campaign is not ready to submit yet.' ?></span>
                        </div>
                    <?php else: ?>
                        <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: var(--admin-bg-alt); color: var(--admin-text-muted); padding: 0.5rem 1rem; border-radius: 9999px; font-weight: 700; font-size: 0.88rem; border: 1px solid var(--admin-border-subtle);">
                            <?= icon('lock', 'icon-xs') ?>
                            <span><?= $isRtl ? 'الحملة مقفلة عن التعديل والإرسال.' : 'Campaign is locked for modifications.' ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Incomplete Sections Callout if Editable and Incomplete -->
            <?php if ($isEditable && !empty($missing)): ?>
                <div style="margin-top: 1.25rem; padding: 1rem 1.25rem; background: rgba(245, 158, 11, 0.08); border-radius: var(--radius-md); border: 1px solid rgba(245, 158, 11, 0.25);">
                    <div style="font-weight: 800; color: #b45309; font-size: 0.92rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('alert-triangle', 'icon-xs') ?>
                        <span><?= $isRtl ? 'أقسام إلزامية تحتاج إلى استكمال قبل الإرسال:' : 'Mandatory sections requiring completion:' ?></span>
                    </div>
                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <?php foreach ($missing as $mSec): ?>
                            <a href="<?= e($mSec['route']) ?>" class="admin-btn admin-btn-outline" style="font-size: 0.82rem; height: 34px; padding: 0 0.75rem; border-color: rgba(245, 158, 11, 0.4); color: #92400e; background: #fff;">
                                <?= icon('edit-3', 'icon-xs') ?>
                                <span><?= e($isRtl ? $mSec['title_ar'] : $mSec['title_en']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- 3. Post-Submission Notice (if submitted / under review / approved) -->
        <?php if (in_array($status, ['submitted', 'under_review'], true)): ?>
            <div class="wizard-trust-notice" style="margin-bottom: 1.5rem; background: rgba(59, 130, 246, 0.08); border: 1px solid rgba(59, 130, 246, 0.25);">
                <div class="wizard-trust-icon" style="color: #2563eb;">
                    <?= icon('clock', 'icon-sm') ?>
                </div>
                <div class="wizard-trust-text">
                    <strong style="color: #1e40af; font-size: 0.95rem; display: block; margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'تم إرسال الحملة للمراجعة' : 'Campaign Submitted for Review' ?>
                    </strong>
                    <span style="color: var(--admin-text-main); font-size: 0.88rem; line-height: 1.6;">
                        <?= $isRtl 
                            ? 'تم استلام الحملة من إدارة حجك، ولن تظهر في الموقع العام حتى تتم مراجعتها والموافقة عليها. تاريخ الإرسال: ' . e((string)($sub['submitted_at'] ?? $sub['updated_at'] ?? ''))
                            : 'The campaign has been received by Hajjk administration and will remain non-public until approved. Submission timestamp: ' . e((string)($sub['submitted_at'] ?? $sub['updated_at'] ?? '')) ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <!-- 4. Prominent Administration Feedback Section -->
        <?php if (!empty($adminFeedback)): ?>
            <section class="admin-card" style="margin-bottom: 1.5rem; padding: 1.5rem; border-radius: var(--radius-lg); border-inline-start: 4px solid <?= $status === 'changes_requested' ? '#f59e0b' : ($status === 'rejected' ? '#dc2626' : 'var(--admin-emerald)') ?>;">
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
                    <div style="width: 36px; height: 36px; border-radius: var(--radius-sm); background: var(--admin-bg-alt); display: flex; align-items: center; justify-content: center; color: var(--admin-text-title);">
                        <?= icon('message-square', 'icon-xs') ?>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= $isRtl ? 'ملاحظات إدارة المنظومة' : 'Administration Feedback' ?>
                        </h3>
                    </div>
                </div>

                <?php if ($status === 'changes_requested'): ?>
                    <div style="padding: 0.85rem 1.1rem; background: rgba(245, 158, 11, 0.1); border-radius: 8px; margin-bottom: 1rem; border: 1px solid rgba(245, 158, 11, 0.3);">
                        <strong style="color: #b45309; font-size: 0.95rem; display: block; margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'طلبت الإدارة إجراء تعديلات على الحملة.' : 'The administration requested modifications on the campaign.' ?>
                        </strong>
                        <span style="font-size: 0.88rem; color: #92400e;">
                            <?= $isRtl ? 'يرجى مراجعة الملاحظات وتعديل الأقسام المعنية ثم إعادة الإرسال للمراجعة.' : 'Please review feedback, modify requested sections, and resubmit for review.' ?>
                        </span>
                    </div>
                <?php elseif ($status === 'rejected'): ?>
                    <div style="padding: 0.85rem 1.1rem; background: rgba(220, 38, 38, 0.1); border-radius: 8px; margin-bottom: 1rem; border: 1px solid rgba(220, 38, 38, 0.3);">
                        <strong style="color: #dc2626; font-size: 0.95rem; display: block; margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'تم رفض الحملة.' : 'The campaign was rejected.' ?>
                        </strong>
                    </div>
                <?php endif; ?>

                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <?php foreach ($adminFeedback as $fb): ?>
                        <div style="padding: 1rem; background: var(--admin-bg-alt); border-radius: 8px; border: 1px solid var(--admin-border-subtle);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                <span class="badge" style="background: var(--admin-card-bg); font-weight: 700; border: 1px solid var(--admin-border-subtle); font-size: 0.75rem;">
                                    <?= e($fb['action']) ?>
                                </span>
                                <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                    <?= date('Y-m-d H:i', strtotime($fb['created_at'])) ?>
                                </span>
                            </div>
                            <p style="margin: 0; font-size: 0.92rem; color: var(--admin-text-title); line-height: 1.6; white-space: pre-wrap;"><?= e($fb['notes']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- 5. Seven-Step Readiness Checklist Grid -->
        <section class="admin-card" style="margin-bottom: 1.5rem; padding: 1.5rem; border-radius: var(--radius-lg);">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 36px; height: 36px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">
                        <?= icon('check-circle', 'icon-xs') ?>
                    </div>
                    <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                        <?= $isRtl ? 'مراحل ومكونات الحملة' : 'Campaign Wizard Steps Checklist' ?>
                    </h3>
                </div>
                <span style="font-size: 0.85rem; color: var(--admin-text-muted);">
                    <?= $isRtl ? 'المراحل الإلزامية محددة بعلامة (*)' : 'Mandatory steps marked with (*)' ?>
                </span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem;">
                <?php foreach ($steps as $stepNum => $sInfo): ?>
                    <?php
                    $isStepDone = ($sInfo['status'] === 'complete');
                    $isNotReq = ($sInfo['status'] === 'not_required');
                    
                    $pillClass = 'status-draft';
                    $pillText = $isRtl ? 'يحتاج استكمال' : 'Incomplete';

                    if ($isStepDone) {
                        $pillClass = 'status-approved';
                        $pillText = $isRtl ? 'مكتمل' : 'Complete';
                    } elseif ($isNotReq) {
                        $pillClass = 'status-submitted';
                        $pillText = $isRtl ? 'غير مطلوب' : 'Not Required';
                    }
                    ?>
                    <div style="padding: 1.1rem; background: var(--admin-bg-alt); border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle); display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <span style="font-size: 0.78rem; font-weight: 800; color: var(--admin-text-muted);">
                                    <?= $isRtl ? "المرحلة {$stepNum}" : "Step {$stepNum}" ?>
                                </span>
                                <span class="status-pill <?= $pillClass ?>" style="font-size: 0.72rem; padding: 0.15rem 0.5rem;">
                                    <?= e($pillText) ?>
                                </span>
                            </div>

                            <h4 style="margin: 0 0 0.25rem; font-size: 0.98rem; font-weight: 800; color: var(--admin-text-title);">
                                <?= e($isRtl ? $sInfo['title_ar'] : $sInfo['title_en']) ?>
                                <?php if ($sInfo['is_required']): ?>
                                    <span style="color: #dc2626;" title="<?= $isRtl ? 'إلزامي' : 'Required' ?>">*</span>
                                <?php endif; ?>
                            </h4>

                            <?php if ($sInfo['count'] > 0 && $stepNum > 1 && $stepNum < 7): ?>
                                <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                    <?= number_format($sInfo['count']) ?> <?= $isRtl ? 'سجلات مسجلة' : 'records added' ?>
                                </span>
                            <?php elseif (!$sInfo['is_required'] && $sInfo['count'] === 0): ?>
                                <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                    <?= $isRtl ? 'قسم اختياري إضافي' : 'Optional additional section' ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div style="padding-top: 0.5rem; border-top: 1px dashed var(--admin-border-subtle); display: flex; justify-content: flex-end;">
                            <?php if ($isEditable): ?>
                                <a href="<?= e($sInfo['route']) ?>" class="admin-btn admin-btn-outline" style="height: 30px; font-size: 0.78rem; padding: 0 0.65rem;">
                                    <?= icon('edit-3', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'تعديل القسم' : 'Edit Section' ?></span>
                                </a>
                            <?php else: ?>
                                <a href="<?= e($sInfo['route']) ?>" class="admin-btn admin-btn-outline" style="height: 30px; font-size: 0.78rem; padding: 0 0.65rem;">
                                    <?= icon('eye', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'معاينة' : 'View' ?></span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 6. Summary Cards: Basic Info & Company Context -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            
            <!-- Campaign Information Card -->
            <section class="admin-card" style="padding: 1.5rem; border-radius: var(--radius-lg);">
                <div style="display: flex; align-items: center; gap: 0.75rem; padding-bottom: 1rem; border-bottom: 1px solid var(--admin-border-subtle); margin-bottom: 1.25rem;">
                    <div style="width: 36px; height: 36px; border-radius: var(--radius-sm); background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">
                        <?= icon('info', 'icon-xs') ?>
                    </div>
                    <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title);">
                        <?= $isRtl ? 'بيانات الحملة والتسعير' : 'Campaign Details & Pricing' ?>
                    </h3>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <div>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'اسم الحملة بالعربية' : 'Campaign Name (AR)' ?>
                        </span>
                        <strong style="color: var(--admin-text-title);"><?= e($camp['campaign_name_ar'] ?: '—') ?></strong>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'اسم الحملة بالإنجليزية' : 'Campaign Name (EN)' ?>
                        </span>
                        <strong style="color: var(--admin-text-title);"><?= e($camp['campaign_name_en'] ?: '—') ?></strong>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'تصنيف الحملة' : 'Category' ?>
                        </span>
                        <span><?= e($isRtl ? ($camp['category_name_ar'] ?: ($camp['category_name_en'] ?? '—')) : ($camp['category_name_en'] ?: ($camp['category_name_ar'] ?? '—'))) ?></span>
                    </div>

                    <div>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'موسم الحج' : 'Season Year' ?>
                        </span>
                        <span><?= e((string)$camp['season_year']) ?> هـ</span>
                    </div>

                    <!-- Permit Number with Truthful Verification Label -->
                    <div>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'رقم تصريح الحج' : 'Permit Number' ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <strong><?= e($camp['permit_number'] ?: '—') ?></strong>
                            <?php $permVerif = $verifs['permit_number'] ?? 'unverified'; ?>
                            <span class="badge" style="font-size: 0.7rem; background: <?= $permVerif === 'verified' ? 'rgba(16, 185, 129, 0.15); color: #065f46;' : 'var(--admin-bg-alt); color: var(--admin-text-muted); border: 1px solid var(--admin-border-subtle);' ?>">
                                <?= $permVerif === 'verified' ? ($isRtl ? 'متحقق' : 'Verified') : ($isRtl ? 'غير متحقق' : 'Unverified') ?>
                            </span>
                        </div>
                    </div>

                    <!-- Price with Truthful Verification Label -->
                    <div>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'السعر للفرد' : 'Price per Pilgrim' ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <strong><?= number_format((float)($camp['price'] ?? 0), 2) ?> <?= e($camp['price_currency'] ?: 'SAR') ?></strong>
                            <?php $priceVerif = $verifs['price'] ?? 'unverified'; ?>
                            <span class="badge" style="font-size: 0.7rem; background: <?= $priceVerif === 'verified' ? 'rgba(16, 185, 129, 0.15); color: #065f46;' : 'var(--admin-bg-alt); color: var(--admin-text-muted); border: 1px solid var(--admin-border-subtle);' ?>">
                                <?= $priceVerif === 'verified' ? ($isRtl ? 'متحقق' : 'Verified') : ($isRtl ? 'غير متحقق' : 'Unverified') ?>
                            </span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($camp['official_external_registration_url'])): ?>
                    <div style="padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">
                            <?= $isRtl ? 'رابط التسجيل الخارجي المعتمد' : 'External Registration URL' ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <a href="<?= e($camp['official_external_registration_url']) ?>" target="_blank" rel="noopener noreferrer" style="font-size: 0.88rem; color: var(--admin-emerald); font-weight: 600; word-break: break-all;">
                                <?= e($camp['official_external_registration_url']) ?>
                            </a>
                            <?php $urlVerif = $verifs['official_external_registration_url'] ?? 'unverified'; ?>
                            <span class="badge" style="font-size: 0.7rem; background: <?= $urlVerif === 'verified' ? 'rgba(16, 185, 129, 0.15); color: #065f46;' : 'var(--admin-bg-alt); color: var(--admin-text-muted); border: 1px solid var(--admin-border-subtle);' ?>">
                                <?= $urlVerif === 'verified' ? ($isRtl ? 'متحقق' : 'Verified') : ($isRtl ? 'غير متحقق' : 'Unverified') ?>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Company Context & Section Counts Card -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                
                <!-- Company Context -->
                <section class="admin-card" style="padding: 1.5rem; border-radius: var(--radius-lg);">
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); margin-bottom: 1rem;">
                        <div style="width: 32px; height: 32px; border-radius: var(--radius-sm); background: var(--admin-bg-alt); display: flex; align-items: center; justify-content: center; color: var(--admin-text-title);">
                            <?= icon('briefcase', 'icon-xs') ?>
                        </div>
                        <h4 style="margin: 0; font-size: 1rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= $isRtl ? 'المنشأة المصرحة' : 'Licensed Company' ?>
                        </h4>
                    </div>

                    <div style="font-size: 0.9rem; line-height: 1.6;">
                        <strong style="color: var(--admin-text-title); display: block; font-size: 0.95rem; margin-bottom: 0.35rem;">
                            <?= e($isRtl ? $camp['company_name_ar'] : ($camp['company_name_en'] ?: $camp['company_name_ar'])) ?>
                        </strong>
                        <div style="color: var(--admin-text-muted); font-size: 0.82rem;">
                            <?= $isRtl ? 'السجل التجاري:' : 'CR Number:' ?> <?= e($camp['commercial_registration_number'] ?: '—') ?>
                        </div>
                        <div style="color: var(--admin-text-muted); font-size: 0.82rem;">
                            <?= $isRtl ? 'رقم الترخيص:' : 'License Number:' ?> <?= e($camp['license_number'] ?: '—') ?>
                        </div>
                        <div style="margin-top: 0.5rem;">
                            <span class="status-pill status-approved" style="font-size: 0.72rem; padding: 0.15rem 0.5rem;">
                                <?= $isRtl ? 'ملف المنشأة معتمد' : 'Company Approved' ?>
                            </span>
                        </div>
                    </div>
                </section>

                <!-- Child Section Counts -->
                <section class="admin-card" style="padding: 1.5rem; border-radius: var(--radius-lg);">
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); margin-bottom: 1rem;">
                        <div style="width: 32px; height: 32px; border-radius: var(--radius-sm); background: var(--admin-bg-alt); display: flex; align-items: center; justify-content: center; color: var(--admin-text-title);">
                            <?= icon('layers', 'icon-xs') ?>
                        </div>
                        <h4 style="margin: 0; font-size: 1rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= $isRtl ? 'ملخص الخدمات والوثائق' : 'Services & Records Counts' ?>
                        </h4>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.65rem; font-size: 0.88rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'مواقع السكن والإقامة' : 'Accommodation Records' ?></span>
                            <strong style="color: var(--admin-text-title);"><?= number_format($counts['housing']) ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'مسارات وخدمات النقل' : 'Transportation Services' ?></span>
                            <strong style="color: var(--admin-text-title);"><?= number_format($counts['transport']) ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'خدمات الوجبات والإعاشة' : 'Meal Services' ?></span>
                            <strong style="color: var(--admin-text-title);"><?= number_format($counts['meals']) ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></span>
                            <strong style="color: var(--admin-text-title);"><?= number_format($counts['services']) ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 0.5rem; border-top: 1px dashed var(--admin-border-subtle);">
                            <span style="color: var(--admin-text-muted); font-weight: 700;"><?= $isRtl ? 'المستندات الداعمة' : 'Supporting Documents' ?></span>
                            <strong style="color: var(--admin-emerald);"><?= number_format($counts['documents']) ?></strong>
                        </div>
                    </div>
                </section>

            </div>
        </div>

        <!-- 7. Acknowledgment & Final Submission Action Card -->
        <?php if ($isEditable): ?>
            <section class="admin-card" style="padding: 1.75rem; border-radius: var(--radius-lg); border: 2px solid <?= $canSubmit ? 'var(--admin-emerald)' : 'var(--admin-border-subtle)' ?>; margin-bottom: 2rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
                    <div style="width: 36px; height: 36px; border-radius: var(--radius-sm); background: <?= $canSubmit ? 'var(--admin-emerald-subtle)' : 'var(--admin-bg-alt)' ?>; color: <?= $canSubmit ? 'var(--admin-emerald)' : 'var(--admin-text-muted)' ?>; display: flex; align-items: center; justify-content: center;">
                        <?= icon('send', 'icon-xs') ?>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= $isRtl ? 'الإقرار وإرسال الحملة للاعتماد والنشر' : 'Acknowledgment & Submit for Review' ?>
                        </h3>
                    </div>
                </div>

                <form id="submitReviewForm" method="POST" action="<?= base_url('website/representative/review/index.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_for_review">
                    <input type="hidden" name="campaign_id" value="<?= (int)$camp['campaign_id'] ?>">

                    <!-- Acknowledgment Checkbox (Mandatory) -->
                    <div style="padding: 1rem 1.25rem; background: var(--admin-bg-alt); border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle); margin-bottom: 1.5rem;">
                        <label style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer; user-select: none;">
                            <input type="checkbox" name="acknowledgment" id="acknowledgment" value="1" required style="width: 20px; height: 20px; margin-top: 2px; accent-color: var(--admin-emerald); cursor: pointer;">
                            <span style="font-size: 0.92rem; color: var(--admin-text-title); line-height: 1.6; font-weight: 600;">
                                <?= $isRtl 
                                    ? 'أقر بأن البيانات والمستندات المقدمة صحيحة حسب علمي، وأفهم أن إرسال الحملة لا يعني اعتمادها أو نشرها تلقائياً.' 
                                    : 'I confirm that the submitted information and documents are accurate to the best of my knowledge, and I understand that submission does not mean automatic approval or publication.' ?>
                            </span>
                        </label>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div style="font-size: 0.85rem; color: var(--admin-text-muted); max-width: 520px; line-height: 1.5;">
                            <?= $isRtl 
                                ? 'عند الضغط على الزر، سيتم نقل الحملة إلى قائمة تدقيق مشرفي منصة حجك. لن يتمكن الزوار في الموقع العام من الاطلاع عليها حتى تمام الاعتماد.' 
                                : 'Upon clicking, the campaign will enter the administrative review queue. It will remain invisible on the public website until full approval.' ?>
                        </div>

                        <div>
                            <?php if ($canSubmit): ?>
                                <button type="button" id="btnOpenSubmitModal" class="admin-btn admin-btn-primary" style="height: 48px; padding: 0 1.75rem; font-size: 1rem; font-weight: 800;">
                                    <?= icon('send', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'إرسال للمراجعة والنشر' : 'Submit for Review & Publication' ?></span>
                                </button>
                            <?php else: ?>
                                <button type="button" class="admin-btn admin-btn-primary" disabled style="height: 48px; padding: 0 1.75rem; font-size: 1rem; font-weight: 800; opacity: 0.55; cursor: not-allowed;" title="<?= $isRtl ? 'يرجى استكمال جميع الأقسام الإلزامية أولاً' : 'Please complete all mandatory sections first' ?>">
                                    <?= icon('lock', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'إرسال للمراجعة والنشر' : 'Submit for Review & Publication' ?></span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </section>
        <?php endif; ?>

    <?php endif; ?>

</div>

<!-- 8. Native Hajjk Confirmation Modal (No browser confirm) -->
<div id="confirmSubmitModal" class="admin-modal" style="display: none; position: fixed; inset: 0; z-index: 1000; background: rgba(0, 0, 0, 0.55); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1rem;">
    <div class="admin-modal-card" style="background: var(--admin-card-bg); border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-lg); max-width: 500px; width: 100%; padding: 2rem; box-shadow: var(--shadow-xl);">
        <div style="display: flex; align-items: flex-start; gap: 1rem; margin-bottom: 1.25rem;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('send', 'icon-sm') ?>
            </div>
            <div>
                <h3 style="margin: 0 0 0.35rem; font-size: 1.2rem; font-weight: 800; color: var(--admin-text-title);">
                    <?= $isRtl ? 'تأكيد إرسال الحملة للمراجعة والنشر' : 'Confirm Submission for Review' ?>
                </h3>
                <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem; line-height: 1.6;">
                    <?= $isRtl 
                        ? 'سيتم إرسال الحملة إلى إدارة حجك للمراجعة، ولن تظهر في الموقع العام حتى تتم الموافقة عليها.' 
                        : 'The campaign will be submitted to Hajjk administration for review, and will not appear on the public website until approved.' ?>
                </p>
            </div>
        </div>

        <div style="display: flex; gap: 0.75rem; justify-content: flex-end; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
            <button type="button" class="admin-btn admin-btn-outline" id="btnCancelModal" style="height: 42px; padding: 0 1.25rem;">
                <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
            </button>
            <button type="button" class="admin-btn admin-btn-primary" id="btnConfirmSubmit" style="height: 42px; padding: 0 1.5rem; font-weight: 800;">
                <?= icon('check', 'icon-xs') ?>
                <span><?= $isRtl ? 'تأكيد الإرسال' : 'Confirm Submission' ?></span>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('confirmSubmitModal');
    var btnOpen = document.getElementById('btnOpenSubmitModal');
    var btnCancel = document.getElementById('btnCancelModal');
    var btnConfirm = document.getElementById('btnConfirmSubmit');
    var form = document.getElementById('submitReviewForm');
    var ackCheckbox = document.getElementById('acknowledgment');

    if (btnOpen && modal) {
        btnOpen.addEventListener('click', function() {
            if (ackCheckbox && !ackCheckbox.checked) {
                alert('<?= $isRtl ? 'يرجى التأشير على الإقرار بصحة البيانات أولاً قبل المتابعة.' : 'Please tick the acknowledgment checkbox first before proceeding.' ?>');
                ackCheckbox.focus();
                return;
            }
            modal.style.display = 'flex';
        });
    }

    if (btnCancel && modal) {
        btnCancel.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }

    if (btnConfirm && form) {
        btnConfirm.addEventListener('click', function() {
            btnConfirm.disabled = true;
            btnConfirm.innerHTML = '<span><?= $isRtl ? 'جارٍ الإرسال...' : 'Submitting...' ?></span>';
            form.submit();
        });
    }

    // Close modal on click outside
    window.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
?>

