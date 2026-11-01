<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Reusable Representative Top Header Component
 * Identical visual structure, height, borders, and controls as Admin Header.
 * Strictly excludes profile photo/name/greeting per enterprise specification.
 */

$isRtl = $isRtl ?? \HajjPlatform\Lang\I18n::isRtl();
$otherLang = $isRtl ? 'en' : 'ar';
$season = $season ?? (function_exists('get_current_hajj_season') ? (string)get_current_hajj_season() : '2026');
$currentUri = current_url();

$user = $user ?? auth();
$userInitials = mb_substr($user['full_name'] ?? 'م', 0, 1, 'UTF-8');

// Operational Alerts for Representative Bell
if (!isset($repAlerts) && isset($user['id'])) {
    try {
        $repAlertRepo = $repDashboardRepo ?? new \HajjPlatform\Repositories\RepresentativeDashboardRepository();
        $repAlerts = $repAlertRepo->getOperationalAlerts((int)$user['id'], 10);
    } catch (\Throwable) {
        $repAlerts = ['count' => 0, 'items' => []];
    }
}
$alertCount = (int)($repAlerts['count'] ?? 0);
$alertItems = $repAlerts['items'] ?? [];
?>

<header class="admin-top-header" role="banner">
    <!-- Left Cluster: Mobile Toggle & Global Search -->
    <div class="header-left-cluster">
        <button type="button" class="sidebar-toggle-btn" aria-label="<?= $isRtl ? 'فتح القائمة الجانبية' : 'Open Sidebar' ?>">
            <?= icon('menu', 'icon-sm') ?>
        </button>

        <form action="<?= base_url('website/representative/index.php') ?>" method="GET" class="header-search-form" role="search">
            <span class="header-search-icon">
                <?= icon('search', 'icon-sm') ?>
            </span>
            <input 
                type="search" 
                name="search" 
                class="header-search-input" 
                value="<?= e($_GET['search'] ?? '') ?>"
                placeholder="<?= $isRtl ? 'البحث في حملاتي والخدمات...' : 'Search my campaigns and services...' ?>"
                aria-label="<?= $isRtl ? 'البحث في حملاتي والخدمات' : 'Search my campaigns and services' ?>"
                autocomplete="off"
            >
        </form>
    </div>

    <!-- Right Cluster: Season Badge, Controls & Alerts (Zero Profile Photo/Name in Header) -->
    <div class="header-right-cluster">
        <!-- Hajj Season Pill -->
        <div class="hajj-season-pill" title="<?= $isRtl ? 'الموسم التشغيلي المعتمد' : 'Operational Hajj Season' ?>">
            <?= icon('kaaba', 'icon-xs') ?>
            <span><?= $isRtl ? 'موسم حج ' . e($season) . 'م' : 'Hajj Season ' . e($season) ?></span>
        </div>

        <!-- Language Switcher -->
        <a href="<?= base_url('website/switch_lang.php?lang=' . $otherLang . '&redirect=' . urlencode($currentUri)) ?>" class="header-action-btn" title="<?= $isRtl ? 'Switch to English' : 'التحويل إلى العربية' ?>" aria-label="<?= $isRtl ? 'Switch to English' : 'التحويل إلى العربية' ?>">
            <?= icon('globe', 'icon-sm') ?>
        </a>

        <!-- Light / Dark Mode Toggle -->
        <button type="button" id="theme-toggle-btn" class="header-action-btn" title="<?= $isRtl ? 'تفعيل الوضع الداكن' : 'Switch to Dark Mode' ?>" aria-label="<?= $isRtl ? 'تبديل المظهر' : 'Toggle Theme' ?>">
            <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
            <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
        </button>

        <!-- Operational Alerts Notifications Dropdown Trigger & Panel -->
        <div class="header-notifications-wrapper">
            <button 
                type="button" 
                class="header-action-btn" 
                id="admin-notifications-toggle" 
                title="<?= $isRtl ? 'الإشعارات' : 'Notifications' ?>" 
                aria-label="<?= $isRtl ? 'الإشعارات' : 'Notifications' ?>"
                aria-haspopup="menu"
                aria-expanded="false"
                aria-controls="admin-notifications-dropdown"
            >
                <?= icon('bell', 'icon-sm') ?>
                <?php if ($alertCount > 0): ?>
                    <span class="header-badge-count" aria-label="<?= $isRtl ? $alertCount . ' إشعارات نشطة' : $alertCount . ' active notifications' ?>">
                        <?= $alertCount > 99 ? '99+' : $alertCount ?>
                    </span>
                <?php endif; ?>
            </button>

            <!-- Notifications Dropdown Menu -->
            <div class="header-notifications-dropdown" id="admin-notifications-dropdown" role="menu" aria-hidden="true" aria-labelledby="admin-notifications-toggle">
                <!-- Dropdown Header -->
                <div class="header-notifications-dropdown-header">
                    <div class="header-notifications-title-wrap">
                        <span class="header-notifications-title"><?= $isRtl ? 'الإشعارات' : 'Notifications' ?></span>
                        <?php if ($alertCount > 0): ?>
                            <span class="header-notifications-badge">
                                <?= $isRtl ? $alertCount . ' تنبيه' : $alertCount . ' actionable' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Notifications List / Empty State -->
                <div class="header-notifications-list">
                    <?php if (empty($alertItems)): ?>
                        <div class="header-notifications-empty">
                            <div class="header-notifications-empty-icon">
                                <?= icon('check-circle', 'icon-md') ?>
                            </div>
                            <p class="header-notifications-empty-text">
                                <?= $isRtl ? 'لا توجد إشعارات جديدة' : 'No new notifications' ?>
                            </p>
                            <span class="header-notifications-empty-sub">
                                <?= $isRtl ? 'كافة حملاتك وبيانات المنشأة محدثة حالياً.' : 'All your campaigns and company records are up to date.' ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <?php foreach ($alertItems as $item): ?>
                            <?php 
                                $isCompany = !empty($item['is_company_alert']);
                                $status = $item['submission_status'] ?? 'draft';
                                $isActionRequired = in_array($status, ['changes_requested', 'rejected'], true);
                                $isPublished = ($item['visibility_status'] ?? '') === 'published';
                                $campId = (int)($item['campaign_id'] ?? 0);
                                $feedbackAction = $item['feedback_action'] ?? $status;

                                if ($isCompany) {
                                    $campTitle = $isRtl 
                                        ? ($item['campaign_name_ar'] ?: 'منشأة الحج') 
                                        : ($item['campaign_name_en'] ?: 'Hajj Company');
                                    $alertUrl = base_url('website/representative/company/index.php');
                                    $alertText = match($status) {
                                        'changes_requested' => ($isRtl ? 'مطلوب تعديلات على بيانات المنشأة' : 'Changes requested on company profile'),
                                        'rejected'          => ($isRtl ? 'تم رفض اعتماد المنشأة' : 'Company profile rejected'),
                                        'approved'          => ($isRtl ? 'تم اعتماد المنشأة بنجاح' : 'Company profile approved'),
                                        default             => ($isRtl ? 'تحديث حالة المنشأة' : 'Company status update')
                                    };
                                } else {
                                    $campTitle = $isRtl 
                                        ? ($item['campaign_name_ar'] ?: $item['campaign_name_en'] ?: ('حملة رقم #' . ($campId ?: $item['submission_id'])))
                                        : ($item['campaign_name_en'] ?: $item['campaign_name_ar'] ?: ('Campaign #' . ($campId ?: $item['submission_id'])));

                                    if ($status === 'changes_requested' || $feedbackAction === 'changes_requested') {
                                        $alertUrl = $campId > 0 
                                            ? base_url('website/representative/campaigns/edit.php?id=' . $campId)
                                            : base_url('website/representative/campaigns/index.php?status=changes_requested');
                                        $alertText = $isRtl ? 'مطلوب مراجعة وتعديل بيانات الحملة' : 'Changes requested by administration';
                                    } elseif ($status === 'rejected' || $feedbackAction === 'rejected') {
                                        $alertUrl = base_url('website/representative/campaigns/index.php?status=rejected');
                                        $alertText = $isRtl ? 'تم رفض طلب نشر الحملة' : 'Campaign publication rejected';
                                    } elseif ($status === 'approved' || $feedbackAction === 'approved') {
                                        $alertUrl = base_url('website/representative/campaigns/index.php?status=approved');
                                        $alertText = $isRtl ? 'تمت الموافقة على الحملة وبانتظار النشر' : 'Campaign approved awaiting publication';
                                    } elseif ($isPublished || $feedbackAction === 'published') {
                                        $alertUrl = base_url('website/representative/campaigns/index.php?status=published');
                                        $alertText = $isRtl ? 'تم نشر الحملة بنجاح' : 'Campaign published';
                                    } else {
                                        $alertUrl = base_url('website/representative/campaigns/index.php');
                                        $alertText = $isRtl ? 'تحديث حالة الحملة' : 'Campaign status update';
                                    }
                                }
                            ?>
                            <a href="<?= $alertUrl ?>" class="header-notification-item" role="menuitem">
                                <div class="header-notification-icon <?= $isActionRequired ? 'is-camp' : 'is-rep' ?>">
                                    <?= icon($isActionRequired ? 'alert-triangle' : ($isCompany ? 'building' : 'check-circle'), 'icon-xs') ?>
                                </div>
                                <div class="header-notification-content">
                                    <span class="header-notification-text"><?= e($campTitle) ?></span>
                                    <span class="header-notification-time"><?= e($alertText) ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Profile Avatar Trigger & Compact Dropdown (Avatar only, no name/role, circular container) -->
        <div class="header-profile-wrapper">
            <button 
                type="button" 
                class="header-profile-box" 
                id="admin-profile-toggle" 
                aria-expanded="false" 
                aria-haspopup="menu" 
                aria-controls="admin-profile-dropdown"
                title="<?= $isRtl ? 'قائمة الحساب' : 'Account Menu' ?>" 
                aria-label="<?= $isRtl ? 'قائمة الحساب' : 'Account Menu' ?>"
            >
                <div class="header-user-avatar">
                    <?php if (!empty($user['avatar_url'])): ?>
                        <?php $hdrAvatarSrc = (str_starts_with($user['avatar_url'], 'http') || str_starts_with($user['avatar_url'], '/')) ? $user['avatar_url'] : base_url($user['avatar_url']); ?>
                        <img src="<?= e($hdrAvatarSrc) ?>" alt="<?= e($user['full_name'] ?? '') ?>">
                    <?php else: ?>
                        <span><?= e($userInitials) ?></span>
                    <?php endif; ?>
                </div>
            </button>

            <!-- Compact Profile Dropdown Menu -->
            <div class="header-profile-dropdown" id="admin-profile-dropdown" role="menu" aria-hidden="true" aria-labelledby="admin-profile-toggle">
                <div class="header-profile-dropdown-menu" style="padding: 0.5rem 0;">
                    <!-- Profile -->
                    <a href="<?= base_url('website/account.php') ?>" class="header-profile-dropdown-item" role="menuitem">
                        <span class="header-profile-dropdown-icon">
                            <?= icon('user', 'icon-sm') ?>
                        </span>
                        <span><?= $isRtl ? 'الملف الشخصي' : 'Profile' ?></span>
                    </a>

                    <div class="header-profile-dropdown-divider" role="separator" style="margin: 0.4rem 0;"></div>

                    <!-- Logout -->
                    <a href="<?= base_url('website/auth/logout.php') ?>" class="header-profile-dropdown-item is-destructive" role="menuitem">
                        <span class="header-profile-dropdown-icon">
                            <?= icon('log-out', 'icon-sm') ?>
                        </span>
                        <span><?= $isRtl ? 'تسجيل الخروج' : 'Logout' ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
