<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Campaign Review Action Handler
 * Handles Request Changes, Reject, and Approve & Publish with strict CSRF,
 * Admin-only authorization, and immutable audit logs.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminCampaignRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminCampaignRepository;

// Strictly ensure POST request
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(base_url('website/admin/campaigns/index.php'));
}

// Strictly verify CSRF token
$csrfToken = (string)($_POST['_csrf_token'] ?? '');
$returnUrl = (string)($_POST['return_url'] ?? 'website/admin/campaigns/index.php');
$safeReturn = getSafeRedirectUrl($returnUrl, 'website/admin/campaigns/index.php');

if (!verify_csrf($csrfToken)) {
    Session::set('campaign_flash', [
        'type' => 'error',
        'message_ar' => 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح. يرجى إعادة المحاولة.',
        'message_en' => 'Session expired or invalid security token. Please try again.',
    ]);
    redirect($safeReturn);
}

$campaignId = (int)($_POST['campaign_id'] ?? 0);
$actionType = trim((string)($_POST['action_type'] ?? ''));
$notes = trim((string)($_POST['notes'] ?? ''));

$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

if ($campaignId <= 0) {
    Session::set('campaign_flash', [
        'type' => 'error',
        'message_ar' => 'معرّف الحملة غير صالح.',
        'message_en' => 'Invalid campaign ID.',
    ]);
    redirect($safeReturn);
}

$adminCampaignRepo = new AdminCampaignRepository();
$reviewData = $adminCampaignRepo->findReviewDetails($campaignId);

if (!$reviewData) {
    Session::set('campaign_flash', [
        'type' => 'error',
        'message_ar' => 'لم يتم العثور على سجلات الحملة المطلوبة.',
        'message_en' => 'Target campaign was not found.',
    ]);
    redirect($safeReturn);
}

$repUserId = (int)($reviewData['representative_id'] ?? 0);
require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
$notifRepo = new \HajjPlatform\Repositories\NotificationRepository();

if ($actionType === 'approve') {
    // Admin approves the campaign (remains unpublished until separate publication action)
    $success = $adminCampaignRepo->approveCampaign(
        $campaignId,
        $notes !== '' ? $notes : null,
        $adminUserId,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        if ($repUserId > 0) {
            try {
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_approved',
                    'تمت الموافقة على الحملة',
                    'وافقت إدارة المنظومة على بيانات حملتك، وهي بانتظار إجراء النشر.',
                    'website/representative/campaigns/index.php?status=approved',
                    'campaigns',
                    $campaignId,
                    $adminUserId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }
        }

        Session::set('campaign_flash', [
            'type' => 'success',
            'message_ar' => 'تمت الموافقة على الحملة بنجاح، وظلت غير منشورة بانتظار إجراء النشر المستقل.',
            'message_en' => 'Campaign approved successfully. It remains unpublished until explicit publication.',
        ]);
    } else {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر إتمام عملية اعتماد الحملة، يرجى التأكد من حالة الانتقال المسموح بها.',
            'message_en' => 'Failed to approve campaign. Please check current transition state.',
        ]);
    }
} elseif ($actionType === 'publish') {
    // Explicit publication action: transitions approved/under_review -> published
    $success = $adminCampaignRepo->publishCampaign(
        $campaignId,
        $notes !== '' ? $notes : null,
        $adminUserId,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        if ($repUserId > 0) {
            try {
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_published',
                    'تم نشر الحملة بنجاح',
                    'تم نشر حملتك رسمياً وأصبحت معروضة الآن في الدليل العام وتطبيقات الحجاج.',
                    'website/campaigns/details.php?id=' . $campaignId,
                    'campaigns',
                    $campaignId,
                    $adminUserId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }
        }

        Session::set('campaign_flash', [
            'type' => 'success',
            'message_ar' => 'تم نشر الحملة بنجاح، وأصبحت معروضة الآن في الدليل العام وتطبيقات الحجاج.',
            'message_en' => 'Campaign published successfully. Now visible to the public and mobile APIs.',
        ]);
    } else {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر إتمام عملية نشر الحملة في قاعدة البيانات.',
            'message_en' => 'Failed to publish campaign.',
        ]);
    }
} elseif ($actionType === 'approve_and_publish') {
    // Only Admin can perform this transition
    $success = $adminCampaignRepo->approveAndPublish(
        $campaignId,
        $notes !== '' ? $notes : null,
        $adminUserId,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        if ($repUserId > 0) {
            try {
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_published',
                    'تم اعتماد ونشر الحملة بنجاح',
                    'تمت الموافقة ونشر حملتك رسمياً في الدليل العام للحملات وتطبيقات الحجاج.',
                    'website/campaigns/details.php?id=' . $campaignId,
                    'campaigns',
                    $campaignId,
                    $adminUserId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }
        }

        Session::set('campaign_flash', [
            'type' => 'success',
            'message_ar' => 'تمت الموافقة ونشر الحملة بنجاح، وأصبحت معروضة في الدليل العام للحملات.',
            'message_en' => 'Campaign approved and published successfully. Now publicly visible.',
        ]);
    } else {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر إتمام عملية نشر الحملة في قاعدة البيانات.',
            'message_en' => 'Failed to publish campaign.',
        ]);
    }
} elseif ($actionType === 'request_changes') {
    if ($notes === '') {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'يجب إدخال ملاحظات التعديل المطلوبة لإعلام ممثل الحملة بها.',
            'message_en' => 'Feedback notes are mandatory when requesting revisions from representative.',
        ]);
        redirect($safeReturn);
    }

    $success = $adminCampaignRepo->requestChanges(
        $campaignId,
        $notes,
        $adminUserId,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        if ($repUserId > 0) {
            try {
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_changes_requested',
                    'مطلوب تعديلات على بيانات الحملة',
                    'طلبت إدارة المنظومة تعديلات على الحملة: ' . $notes,
                    'website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic',
                    'campaigns',
                    $campaignId,
                    $adminUserId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }
        }

        Session::set('campaign_flash', [
            'type' => 'success',
            'message_ar' => 'تم إرسال طلب التعديلات إلى ممثل الحملة بنجاح، وظلت الحملة غير منشورة.',
            'message_en' => 'Revisions requested from representative. Campaign remains un-published.',
        ]);
    } else {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر تسجيل طلب التعديلات في قاعدة البيانات.',
            'message_en' => 'Failed to record changes requested.',
        ]);
    }
} elseif ($actionType === 'reject') {
    if ($notes === '') {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'يجب إدخال سبب الرفض لإعلام ممثل الحملة به.',
            'message_en' => 'Rejection reason is mandatory when rejecting a campaign.',
        ]);
        redirect($safeReturn);
    }

    $success = $adminCampaignRepo->rejectCampaign(
        $campaignId,
        $notes,
        $adminUserId,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        if ($repUserId > 0) {
            try {
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_rejected',
                    'قرار بشأن طلب نشر الحملة',
                    'نأسف لإبلاغك بأنه تم رفض طلب نشر الحملة للسبب التالي: ' . $notes,
                    'website/representative/campaigns/index.php?status=rejected',
                    'campaigns',
                    $campaignId,
                    $adminUserId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }
        }

        Session::set('campaign_flash', [
            'type' => 'success',
            'message_ar' => 'تم رفض طلب نشر الحملة بنجاح، مع بقاء الحملة غير منشورة وحفظ السجلات.',
            'message_en' => 'Campaign publication rejected. Campaign remains un-published and records preserved.',
        ]);
    } else {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر تسجيل رفض الحملة في قاعدة البيانات.',
            'message_en' => 'Failed to record campaign rejection.',
        ]);
    }
} elseif ($actionType === 'verify') {
    // Explicit Admin Campaign Verification Action
    $success = $adminCampaignRepo->verifyCampaign(
        $campaignId,
        $notes !== '' ? $notes : null,
        $adminUserId,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        if ($repUserId > 0) {
            try {
                $notifRepo->notifyUser(
                    $repUserId,
                    'campaign_verified',
                    'تم توثيق الحملة رسمياً',
                    'تم توثيق بيانات حملتك رسمياً من قبل إدارة المنظومة.',
                    'website/representative/campaigns/index.php',
                    'campaigns',
                    $campaignId,
                    $adminUserId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }
        }

        Session::set('campaign_flash', [
            'type' => 'success',
            'message_ar' => 'تم توثيق الحملة بنجاح وأصبحت موثقة رسمياً في النظام.',
            'message_en' => 'Campaign verified successfully and is now officially verified in the system.',
        ]);
    } else {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر إتمام عملية توثيق الحملة في قاعدة البيانات.',
            'message_en' => 'Failed to verify campaign in database.',
        ]);
    }
} elseif ($actionType === 'delete') {
    // Explicit Admin Permanent Campaign Deletion Action
    $res = $adminCampaignRepo->deleteCampaignPermanently(
        $campaignId,
        $adminUserId,
        $ipAddress,
        $userAgent
    );

    if ($res['success']) {
        Session::set('campaign_flash', [
            'type' => 'success',
            'message_ar' => 'تم حذف الحملة نهائيًا بنجاح.',
            'message_en' => 'Campaign permanently deleted successfully.',
        ]);
        redirect(base_url('website/admin/campaigns/index.php'));
    } else {
        Session::set('campaign_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر إتمام عملية حذف الحملة نهائياً: ' . ($res['message'] ?? ''),
            'message_en' => 'Failed to permanently delete campaign: ' . ($res['message'] ?? ''),
        ]);
    }
} else {
    Session::set('campaign_flash', [
        'type' => 'error',
        'message_ar' => 'نوع الإجراء المطلوب غير معروف.',
        'message_en' => 'Unknown action requested.',
    ]);
}

redirect($safeReturn);
