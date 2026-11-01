<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Reusable Representative Sidebar Navigation Component
 * Sibling of Admin Sidebar: Deep Emerald, Warm Gold highlights, grouped enterprise navigation.
 */

$isRtl = $isRtl ?? \HajjPlatform\Lang\I18n::isRtl();
$activePage = $activeRepPage ?? 'dashboard';
?>

<aside class="admin-sidebar" aria-label="<?= $isRtl ? 'القائمة الجانبية لممثل الحملة' : 'Representative Sidebar' ?>">
    <!-- Sidebar Brand -->
    <div class="admin-sidebar-brand">
        <a href="<?= base_url('website/representative/index.php') ?>" class="brand-link">
            <div class="brand-icon-box">
                <?php $sideBrandIcon = get_platform_icon_url(); ?>
                <?php if (!empty($sideBrandIcon)): ?>
                    <img src="<?= base_url($sideBrandIcon) ?>" alt="" style="width: 24px; height: 24px; object-fit: contain;">
                <?php else: ?>
                    <?= icon('kaaba', 'icon-sm') ?>
                <?php endif; ?>
            </div>
            <div class="brand-titles">
                <span class="brand-name"><?= e(get_platform_name($isRtl ? 'ar' : 'en')) ?></span>
                <span class="brand-badge"><?= $isRtl ? 'بوابة ممثل الحملة' : 'Representative Portal' ?></span>
            </div>
        </a>
        <button type="button" class="sidebar-close-btn" aria-label="<?= $isRtl ? 'إغلاق القائمة' : 'Close Sidebar' ?>">
            <?= icon('x', 'icon-sm') ?>
        </button>
    </div>

    <!-- Navigation Groups -->
    <nav class="admin-sidebar-nav">
        <!-- Group 1: Main (الرئيسية) -->
        <div class="nav-section-group">
            <div class="nav-section-title"><?= $isRtl ? 'الرئيسية' : 'Main' ?></div>
            <ul class="nav-group-list">
                <li>
                    <a href="<?= base_url('website/representative/index.php') ?>" class="nav-link-item <?= $activePage === 'dashboard' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('home', 'icon-sm') ?>
                            <span><?= $isRtl ? 'لوحة التحكم' : 'Dashboard' ?></span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Group 2: Campaigns Management (إدارة الحملات) -->
        <div class="nav-section-group">
            <div class="nav-section-title"><?= $isRtl ? 'إدارة الحملات' : 'Campaigns Management' ?></div>
            <ul class="nav-group-list">
                <li>
                    <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="nav-link-item <?= $activePage === 'campaigns' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('campaigns', 'icon-sm') ?>
                            <span><?= $isRtl ? 'حملاتي' : 'My Campaigns' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/company/index.php') ?>" class="nav-link-item <?= $activePage === 'company_profile' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('building', 'icon-sm') ?>
                            <span><?= $isRtl ? 'بيانات المنشأة' : 'Company Profile' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="nav-link-item <?= $activePage === 'new_campaign' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('plus', 'icon-sm') ?>
                            <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'New Campaign' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="nav-link-item <?= $activePage === 'accommodation' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('building', 'icon-sm') ?>
                            <span><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="nav-link-item <?= $activePage === 'transportation' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('bus', 'icon-sm') ?>
                            <span><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/meals/index.php') ?>" class="nav-link-item <?= $activePage === 'meals' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('utensils', 'icon-sm') ?>
                            <span><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/services/index.php') ?>" class="nav-link-item <?= $activePage === 'services' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('layers', 'icon-sm') ?>
                            <span><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/documents/index.php') ?>" class="nav-link-item <?= $activePage === 'documents' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('file-text', 'icon-sm') ?>
                            <span><?= $isRtl ? 'المستندات' : 'Documents' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/representative/review/index.php') ?>" class="nav-link-item <?= ($activePage === 'review' || $activePage === 'review_submit') ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('send', 'icon-sm') ?>
                            <span><?= $isRtl ? 'مراجعة وإرسال' : 'Review & Submit' ?></span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Utility: View Public Website -->
        <div class="nav-section-group" style="margin-top: auto; padding-top: 0.85rem; border-top: 1px solid var(--admin-sidebar-border);">
            <ul class="nav-group-list">
                <li>
                    <a href="<?= base_url('website/index.php') ?>" class="nav-link-item" target="_blank" rel="noopener noreferrer">
                        <span class="nav-link-content">
                            <?= icon('external-link', 'icon-sm') ?>
                            <span><?= $isRtl ? 'عرض الموقع العام' : 'View Public Website' ?></span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</aside>
