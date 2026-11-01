/**
 * Hajjk Platform - Admin Shell Controller
 * Handles mobile sidebar off-canvas drawer, backdrop, and theme synchronization.
 */
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.admin-sidebar');
    const backdrop = document.querySelector('.admin-sidebar-backdrop');
    const toggleBtn = document.querySelector('.sidebar-toggle-btn');
    const closeBtn = document.querySelector('.sidebar-close-btn');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('is-open');
        if (backdrop) backdrop.classList.add('is-active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-active');
        document.body.style.overflow = '';
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            openSidebar();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            closeSidebar();
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    // Close on escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) {
            closeSidebar();
        }
    });

    // ========================================================
    // Theme Toggle Controller (Canonical hajj_theme_preference)
    // ========================================================
    const themeBtn = document.getElementById('theme-toggle-btn');
    const isRtl = document.documentElement.getAttribute('dir') === 'rtl';

    function updateThemeButtonLabels(theme) {
        if (!themeBtn) return;
        const isDark = theme === 'dark';
        const label = isRtl
            ? (isDark ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن')
            : (isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        themeBtn.setAttribute('title', label);
        themeBtn.setAttribute('aria-label', label);
    }

    // Initialize button labels based on initial data-theme attribute
    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    updateThemeButtonLabels(currentTheme);

    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try {
                localStorage.setItem('hajj_theme_preference', next);
            } catch (e) { }
            updateThemeButtonLabels(next);
        });
    }

    // ========================================================
    // Admin Notifications Dropdown Controller
    // ========================================================
    const notifToggle = document.getElementById('admin-notifications-toggle');
    const notifDropdown = document.getElementById('admin-notifications-dropdown') || document.getElementById('rep-notifications-dropdown');
    const notifWrapper = document.querySelector('.header-notifications-wrapper');

    function openNotifDropdown() {
        if (!notifDropdown || !notifToggle) return;
        // Mutual exclusion: Close profile dropdown if open
        closeProfileDropdown();
        notifDropdown.classList.add('is-open');
        notifToggle.setAttribute('aria-expanded', 'true');
        notifDropdown.setAttribute('aria-hidden', 'false');
    }

    function closeNotifDropdown() {
        if (!notifDropdown || !notifToggle) return;
        notifDropdown.classList.remove('is-open');
        notifToggle.setAttribute('aria-expanded', 'false');
        notifDropdown.setAttribute('aria-hidden', 'true');
    }

    if (notifToggle && notifDropdown) {
        notifToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = notifDropdown.classList.contains('is-open');
            if (isOpen) {
                closeNotifDropdown();
            } else {
                openNotifDropdown();
            }
        });

        // Close on clicking an item inside dropdown
        notifDropdown.querySelectorAll('.header-notification-item, .header-notifications-view-all').forEach(function (item) {
            item.addEventListener('click', function () {
                closeNotifDropdown();
            });
        });
    }

    // ========================================================
    // Admin Profile Avatar Dropdown Controller
    // ========================================================
    const profileToggle = document.getElementById('admin-profile-toggle');
    const profileDropdown = document.getElementById('admin-profile-dropdown');
    const profileWrapper = document.querySelector('.header-profile-wrapper');

    function openProfileDropdown() {
        if (!profileDropdown || !profileToggle) return;
        // Mutual exclusion: Close notifications dropdown if open
        closeNotifDropdown();
        profileDropdown.classList.add('is-open');
        profileToggle.setAttribute('aria-expanded', 'true');
        profileDropdown.setAttribute('aria-hidden', 'false');
    }

    function closeProfileDropdown() {
        if (!profileDropdown || !profileToggle) return;
        profileDropdown.classList.remove('is-open');
        profileToggle.setAttribute('aria-expanded', 'false');
        profileDropdown.setAttribute('aria-hidden', 'true');
    }

    if (profileToggle && profileDropdown) {
        profileToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = profileDropdown.classList.contains('is-open');
            if (isOpen) {
                closeProfileDropdown();
            } else {
                openProfileDropdown();
            }
        });

        // Close on clicking an item inside dropdown
        profileDropdown.querySelectorAll('.header-profile-dropdown-item').forEach(function (item) {
            item.addEventListener('click', function () {
                closeProfileDropdown();
            });
        });
    }

    // Unified click outside handler for both header dropdowns
    document.addEventListener('click', function (e) {
        if (profileWrapper && !profileWrapper.contains(e.target)) {
            closeProfileDropdown();
        }
        if (notifWrapper && !notifWrapper.contains(e.target)) {
            closeNotifDropdown();
        }
    });

    // Unified Escape key handler for both header dropdowns
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (profileDropdown && profileDropdown.classList.contains('is-open')) {
                closeProfileDropdown();
                if (profileToggle) profileToggle.focus();
            }
            if (notifDropdown && notifDropdown.classList.contains('is-open')) {
                closeNotifDropdown();
                if (notifToggle) notifToggle.focus();
            }
        }
    });

    // ========================================================
    // Profile Page Helpers (Password Toggle & Photo Auto-Submit)
    // ========================================================
    document.querySelectorAll('.password-toggle-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const wrap = btn.closest('.password-input-wrap');
            if (!wrap) return;
            const input = wrap.querySelector('input');
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-label', isPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        });
    });

    const avatarTrigger = document.getElementById('avatar-trigger-btn');
    const avatarInput = document.getElementById('avatar-file-input');
    const avatarForm = document.getElementById('avatar-upload-form');

    if (avatarTrigger && avatarInput) {
        avatarTrigger.addEventListener('click', function () {
            avatarInput.click();
        });

        avatarInput.addEventListener('change', function () {
            if (avatarInput.files && avatarInput.files.length > 0 && avatarForm) {
                avatarForm.submit();
            }
        });
    }
});
