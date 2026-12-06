<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/FavoriteRepository.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/NotificationRepository.php';
require_once dirname(__DIR__, 2) . '/backend/services/AccountService.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\FavoriteRepository;
use HajjPlatform\Repositories\NotificationRepository;
use HajjPlatform\Services\AccountService;

// Ensure authenticated user
$user = require_auth();
$userId = (int)$user['id'];

// If Admin or Approved Representative, route to their specialized profile shell
$roleCode = (string)($user['role_code'] ?? auth_role() ?? '');
if ($roleCode === 'admin' || $roleCode === 'campaign_representative') {
    redirect(base_url('website/account.php'));
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$accountService = new AccountService();
$favRepo = new FavoriteRepository();
$notifRepo = new NotificationRepository();

// Handle Profile Updates
$feedback = Session::get('account_feedback');
if ($feedback) {
    Session::remove('account_feedback');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('account_feedback', [
            'type' => 'danger',
            'message' => $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Session expired or invalid security token. Please try again.'
        ]);
        redirect(base_url('website/account/index.php'));
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $res = $accountService->updatePersonalInfo($userId, [
            'full_name' => $_POST['full_name'] ?? '',
            'email'     => $_POST['email'] ?? '',
            'phone'     => $_POST['phone'] ?? '',
        ]);

        if ($res['success']) {
            Session::set('account_feedback', ['type' => 'success', 'message' => $res['message']]);
        } else {
            $errMsg = $res['error'] ?? (isset($res['errors']) ? reset($res['errors']) : ($isRtl ? 'حدث خطأ أثناء حفظ المعلومات.' : 'Error saving information.'));
            Session::set('account_feedback', ['type' => 'danger', 'message' => $errMsg]);
        }
        redirect(base_url('website/account/index.php'));
    }

    if ($action === 'update_photo') {
        $file = $_FILES['avatar'] ?? [];
        $res = $accountService->updateProfilePhoto($userId, $file);

        if ($res['success']) {
            Session::set('account_feedback', ['type' => 'success', 'message' => $res['message']]);
        } else {
            Session::set('account_feedback', ['type' => 'danger', 'message' => $res['error'] ?? ($isRtl ? 'فشل في تحديث صورة الملف الشخصي.' : 'Failed to update profile photo.')]);
        }
        redirect(base_url('website/account/index.php'));
    }
}

// Fresh user record
$freshUser = $accountService->getUser($userId) ?: $user;
$userInitials = mb_substr((string)($freshUser['full_name'] ?? 'ح'), 0, 1, 'UTF-8');
$avatarSrc = !empty($freshUser['avatar_url'])
    ? ((str_starts_with($freshUser['avatar_url'], 'http') || str_starts_with($freshUser['avatar_url'], '/')) ? $freshUser['avatar_url'] : base_url($freshUser['avatar_url']))
    : null;

// Stats for Quick Cards
$favoriteCount = $favRepo->getFavoriteCount($userId);
$unreadNotifCount = $notifRepo->getUnreadCount($userId);

$pageTitle = $isRtl ? 'حسابي' : 'My Account';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py" style="max-width: 960px;">
    <!-- Breadcrumb -->
    <nav class="breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumbs' ?>" style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; color: var(--color-muted); margin-bottom: 1.25rem;">
        <a href="<?= base_url('website/index.php') ?>" style="color: var(--color-muted); text-decoration: none;"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
        <span>/</span>
        <span style="color: var(--color-primary); font-weight: 600;"><?= $isRtl ? 'حسابي' : 'My Account' ?></span>
    </nav>

    <!-- Feedback Banner -->
    <?php if ($feedback): ?>
        <div class="alert alert-<?= e($feedback['type'] === 'danger' ? 'danger' : 'success') ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <?= icon($feedback['type'] === 'danger' ? 'alert-circle' : 'check-circle', 'icon-sm') ?>
            <span><?= e($feedback['message'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <!-- User Identity Hero Card -->
    <div class="card" style="padding: 1.75rem 2rem; border-radius: var(--radius-lg); background: var(--color-surface); border: 1px solid var(--color-border); margin-bottom: 1.75rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 1.25rem;">
                <!-- Avatar with Upload Trigger -->
                <div style="position: relative;">
                    <?php if ($avatarSrc): ?>
                        <img src="<?= e($avatarSrc) ?>" alt="<?= e($freshUser['full_name']) ?>" style="width: 76px; height: 76px; border-radius: 50%; object-fit: cover; border: 2px solid var(--color-primary);">
                    <?php else: ?>
                        <div style="width: 76px; height: 76px; border-radius: 50%; background: rgba(24, 71, 52, 0.1); color: var(--color-primary); display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 800; border: 2px solid rgba(24, 71, 52, 0.2);">
                            <?= e($userInitials) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?= base_url('website/account/index.php') ?>" method="POST" enctype="multipart/form-data" id="avatarForm" style="display: none;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_photo">
                        <input type="file" name="avatar" id="avatarInput" accept="image/*" onchange="document.getElementById('avatarForm').submit();">
                    </form>
                    <label for="avatarInput" style="position: absolute; bottom: -4px; right: -4px; width: 28px; height: 28px; border-radius: 50%; background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 2px 5px rgba(0,0,0,0.2);" title="<?= $isRtl ? 'تغيير الصورة' : 'Change photo' ?>">
                        <?= icon('camera', 'icon-xs') ?>
                    </label>
                </div>

                <div>
                    <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem;">
                        <h1 style="font-size: 1.4rem; font-weight: 800; margin: 0; color: var(--color-text);">
                            <?= e($freshUser['full_name']) ?>
                        </h1>
                        <span class="badge badge-gold" style="font-size: 0.75rem; padding: 0.2rem 0.6rem; border-radius: 999px;">
                            <?= $isRtl ? 'حاج' : 'Pilgrim' ?>
                        </span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; font-size: 0.88rem; color: var(--color-muted);">
                        <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                            <?= icon('mail', 'icon-xs') ?>
                            <span dir="ltr"><?= e($freshUser['email']) ?></span>
                        </span>
                        <?php if (!empty($freshUser['phone'])): ?>
                            <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                <?= icon('phone', 'icon-xs') ?>
                                <span dir="ltr"><?= e($freshUser['phone']) ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Status & Meta Pills -->
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <span class="badge" style="background: rgba(16, 185, 129, 0.1); color: #047857; border: 1px solid rgba(16, 185, 129, 0.25); padding: 0.4rem 0.85rem; border-radius: 999px; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'الحساب نشط' : 'Active Account' ?></span>
                </span>
                <span style="font-size: 0.82rem; color: var(--color-muted);">
                    <?= $isRtl ? 'عضو منذ: ' : 'Member since: ' ?>
                    <span dir="ltr"><?= date('Y-m-d', strtotime((string)$freshUser['created_at'])) ?></span>
                </span>
            </div>
        </div>
    </div>

    <!-- Quick Access Cards (Requirement #5) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
        <!-- Card 1: Favorites -->
        <a href="<?= base_url('website/favorites/index.php') ?>" class="card" style="padding: 1.25rem; border-radius: var(--radius-md); background: var(--color-surface); border: 1px solid var(--color-border); text-decoration: none; color: inherit; display: flex; align-items: center; gap: 1rem; transition: transform 0.15s ease, box-shadow 0.15s ease;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(220, 38, 38, 0.1); color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('heart', 'icon-md') ?>
            </div>
            <div style="flex: 1; min-width: 0;">
                <span style="font-size: 0.82rem; color: var(--color-muted); display: block; margin-bottom: 0.15rem;">
                    <?= $isRtl ? 'الحملات المحفوظة' : 'Saved Campaigns' ?>
                </span>
                <div style="display: flex; align-items: baseline; gap: 0.5rem;">
                    <span style="font-size: 1.45rem; font-weight: 800; color: var(--color-text);">
                        <?= $favoriteCount ?>
                    </span>
                    <span style="font-size: 0.82rem; color: var(--color-primary); font-weight: 600;">
                        <?= $isRtl ? 'استعراض المفضلة ←' : 'View all →' ?>
                    </span>
                </div>
            </div>
        </a>

        <!-- Card 2: Notifications -->
        <a href="<?= base_url('website/notifications/index.php') ?>" class="card" style="padding: 1.25rem; border-radius: var(--radius-md); background: var(--color-surface); border: 1px solid var(--color-border); text-decoration: none; color: inherit; display: flex; align-items: center; gap: 1rem; transition: transform 0.15s ease, box-shadow 0.15s ease;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(24, 71, 52, 0.1); color: var(--color-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('bell', 'icon-md') ?>
            </div>
            <div style="flex: 1; min-width: 0;">
                <span style="font-size: 0.82rem; color: var(--color-muted); display: block; margin-bottom: 0.15rem;">
                    <?= $isRtl ? 'الإشعارات غير المقروءة' : 'Unread Notifications' ?>
                </span>
                <div style="display: flex; align-items: baseline; gap: 0.5rem;">
                    <span style="font-size: 1.45rem; font-weight: 800; color: <?= $unreadNotifCount > 0 ? '#dc2626' : 'var(--color-text)' ?>;">
                        <?= $unreadNotifCount ?>
                    </span>
                    <span style="font-size: 0.82rem; color: var(--color-primary); font-weight: 600;">
                        <?= $isRtl ? 'فتح المركز ←' : 'Open inbox →' ?>
                    </span>
                </div>
            </div>
        </a>

        <!-- Card 3: Account Settings -->
        <a href="<?= base_url('website/account/settings.php') ?>" class="card" style="padding: 1.25rem; border-radius: var(--radius-md); background: var(--color-surface); border: 1px solid var(--color-border); text-decoration: none; color: inherit; display: flex; align-items: center; gap: 1rem; transition: transform 0.15s ease, box-shadow 0.15s ease;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(146, 100, 31, 0.1); color: var(--color-gold); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('lock', 'icon-md') ?>
            </div>
            <div style="flex: 1; min-width: 0;">
                <span style="font-size: 0.82rem; color: var(--color-muted); display: block; margin-bottom: 0.15rem;">
                    <?= $isRtl ? 'إعدادات الحساب والأمان' : 'Security & Settings' ?>
                </span>
                <div style="display: flex; align-items: baseline; gap: 0.5rem;">
                    <span style="font-size: 0.95rem; font-weight: 700; color: var(--color-text);">
                        <?= $isRtl ? 'كلمة المرور والمظهر' : 'Password & Theme' ?>
                    </span>
                    <span style="font-size: 0.82rem; color: var(--color-primary); font-weight: 600;">
                        <?= $isRtl ? 'تعديل ←' : 'Manage →' ?>
                    </span>
                </div>
            </div>
        </a>
    </div>

    <!-- Edit Profile Form (Requirement #4 & #12) -->
    <div class="card" style="padding: 2rem; border-radius: var(--radius-lg); background: var(--color-surface); border: 1px solid var(--color-border);">
        <div style="border-bottom: 1px solid var(--color-border); padding-bottom: 1rem; margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 style="font-size: 1.2rem; font-weight: 800; margin: 0 0 0.25rem; color: var(--color-text);">
                    <?= $isRtl ? 'المعلومات الشخصية' : 'Personal Information' ?>
                </h2>
                <p style="margin: 0; font-size: 0.88rem; color: var(--color-muted);">
                    <?= $isRtl ? 'تعديل بيانات الاتصال والاسم الخاص بحسابك على منصة حجك.' : 'Update your contact details and display name on Hajjk.' ?>
                </p>
            </div>
            <span style="font-size: 0.82rem; color: var(--color-muted); font-family: monospace;">
                ID: #<?= $userId ?>
            </span>
        </div>

        <form action="<?= base_url('website/account/index.php') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
                <!-- Full Name -->
                <div class="form-group">
                    <label class="form-label" for="full_name" style="font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem; display: block;">
                        <?= $isRtl ? 'الاسم الكامل *' : 'Full Name *' ?>
                    </label>
                    <input type="text" 
                           id="full_name" 
                           name="full_name" 
                           class="form-control" 
                           value="<?= e($freshUser['full_name']) ?>" 
                           required 
                           minlength="3" 
                           maxlength="100"
                           style="width: 100%; height: 42px; border-radius: var(--radius-md); border: 1px solid var(--color-border); padding: 0 0.75rem; background: var(--color-bg); color: var(--color-text);">
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label class="form-label" for="email" style="font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem; display: block;">
                        <?= $isRtl ? 'البريد الإلكتروني *' : 'Email Address *' ?>
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-control" 
                           value="<?= e($freshUser['email']) ?>" 
                           required 
                           dir="ltr"
                           style="width: 100%; height: 42px; border-radius: var(--radius-md); border: 1px solid var(--color-border); padding: 0 0.75rem; background: var(--color-bg); color: var(--color-text);">
                </div>

                <!-- Phone -->
                <div class="form-group">
                    <label class="form-label" for="phone" style="font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem; display: block;">
                        <?= $isRtl ? 'رقم الهاتف / الجوال *' : 'Phone Number *' ?>
                    </label>
                    <input type="tel" 
                           id="phone" 
                           name="phone" 
                           class="form-control" 
                           value="<?= e($freshUser['phone'] ?? '') ?>" 
                           required 
                           dir="ltr" 
                           placeholder="05XXXXXXXX"
                           style="width: 100%; height: 42px; border-radius: var(--radius-md); border: 1px solid var(--color-border); padding: 0 0.75rem; background: var(--color-bg); color: var(--color-text);">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.5rem;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

