<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Representative Requests Moderation Action Handler
 * Strict POST-only endpoint with CSRF verification, Admin authorization, and immutable audit logging.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminUserRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminUserRepository;

// Strictly ensure POST request
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(base_url('website/admin/representatives/index.php'));
}

// Strictly verify CSRF token
$csrfToken = (string)($_POST['_csrf_token'] ?? '');
$returnUrl = (string)($_POST['return_url'] ?? 'website/admin/representatives/index.php');
$safeReturn = getSafeRedirectUrl($returnUrl, 'website/admin/representatives/index.php');

if (!verify_csrf($csrfToken)) {
    Session::set('rep_flash', [
        'type' => 'error',
        'message_ar' => 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح. يرجى إعادة المحاولة.',
        'message_en' => 'Session expired or invalid security token. Please try again.',
    ]);
    redirect($safeReturn);
}

$userId = (int)($_POST['user_id'] ?? 0);
$actionType = trim((string)($_POST['action_type'] ?? ''));
$adminNotes = trim((string)($_POST['admin_notes'] ?? ''));
$rejectionReason = trim((string)($_POST['rejection_reason'] ?? ''));

$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

if ($userId <= 0) {
    Session::set('rep_flash', [
        'type' => 'error',
        'message_ar' => 'معرّف المستخدم غير صالح.',
        'message_en' => 'Invalid representative ID.',
    ]);
    redirect($safeReturn);
}

$adminUserRepo = new AdminUserRepository();
$targetUser = $adminUserRepo->findRepresentativeById($userId);

if (!$targetUser) {
    Session::set('rep_flash', [
        'type' => 'error',
        'message_ar' => 'لم يتم العثور على حساب ممثل الحملة المطلوب.',
        'message_en' => 'Target representative account was not found.',
    ]);
    redirect($safeReturn);
}

if ($actionType === 'approve') {
    $success = $adminUserRepo->approveRepresentative(
        $userId,
        $adminUserId,
        $adminNotes !== '' ? $adminNotes : null,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        // Real Event-Driven Notification for Representative
        try {
            require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
            $notifRepo = new NotificationRepository();
            $notifRepo->notifyUser(
                $userId,
                'rep_request_approved',
                'تم اعتماد حسابك كممثل حملة رسمي',
                'وافقت إدارة المنظومة على طلب اعتماد حسابك، ويمكنك الآن إدارة الحملات والخدمات من لوحة التحكم.',
                'website/representative/index.php',
                'users',
                $userId,
                $adminUserId
            );
        } catch (\Throwable $ne) {
            error_log('Notification error: ' . $ne->getMessage());
        }

        Session::set('rep_flash', [
            'type' => 'success',
            'message_ar' => 'تمت الموافقة على حساب ممثل الحملة بنجاح، وأصبح مؤهلاً لدخول بوابة الممثلين.',
            'message_en' => 'Representative account approved successfully and granted portal access.',
        ]);
    } else {
        Session::set('rep_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر إتمام عملية الاعتماد في قاعدة البيانات.',
            'message_en' => 'Could not complete account approval.',
        ]);
    }
} elseif ($actionType === 'reject') {
    if ($rejectionReason === '') {
        Session::set('rep_flash', [
            'type' => 'error',
            'message_ar' => 'يجب إدخال سبب واضح لرفض طلب ممثل الحملة لإعلامه به.',
            'message_en' => 'A clear rejection reason is mandatory to reject a representative application.',
        ]);
        redirect($safeReturn);
    }

    $success = $adminUserRepo->rejectRepresentative(
        $userId,
        $rejectionReason,
        $adminUserId,
        $adminNotes !== '' ? $adminNotes : null,
        $ipAddress,
        $userAgent
    );

    if ($success) {
        // Real Event-Driven Notification for Representative
        try {
            require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
            $notifRepo = new NotificationRepository();
            $notifRepo->notifyUser(
                $userId,
                'rep_request_rejected',
                'قرار بشأن طلب اعتماد حساب ممثل الحملة',
                'تم مراجعة طلب اعتماد حسابك وتبين تعذر قبوله للسبب التالي: ' . $rejectionReason,
                'website/account.php',
                'users',
                $userId,
                $adminUserId
            );
        } catch (\Throwable $ne) {
            error_log('Notification error: ' . $ne->getMessage());
        }

        Session::set('rep_flash', [
            'type' => 'success',
            'message_ar' => 'تم رفض طلب حساب ممثل الحملة بنجاح مع حفظ سبب الرفض.',
            'message_en' => 'Representative account application rejected with reason recorded.',
        ]);
    } else {
        Session::set('rep_flash', [
            'type' => 'error',
            'message_ar' => 'تعذر إتمام عملية رفض الطلب في قاعدة البيانات.',
            'message_en' => 'Could not complete rejection action.',
        ]);
    }
} else {
    Session::set('rep_flash', [
        'type' => 'error',
        'message_ar' => 'نوع الإجراء المطلوب غير معروف.',
        'message_en' => 'Unknown action requested.',
    ]);
}

redirect($safeReturn);
