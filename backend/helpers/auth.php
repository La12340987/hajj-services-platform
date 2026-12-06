<?php
declare(strict_types=1);

use HajjPlatform\Services\AuthService;

/**
 * Get current authenticated user array or null
 */
function auth(): ?array
{
    static $service = null;
    if ($service === null) {
        $service = new AuthService();
    }
    return $service->currentUser();
}

/**
 * Check if the visitor is authenticated
 */
function auth_check(): bool
{
    static $service = null;
    if ($service === null) {
        $service = new AuthService();
    }
    return $service->check();
}

/**
 * Get the currently authenticated user's ID
 */
function auth_id(): ?int
{
    $user = auth();
    return $user ? (int)$user['id'] : null;
}

/**
 * Get the currently authenticated user's role code
 */
function auth_role(): ?string
{
    static $service = null;
    if ($service === null) {
        $service = new AuthService();
    }
    return $service->role();
}

/**
 * Check if the currently authenticated user has one of the specified roles
 */
function has_role(string|array $roles): bool
{
    static $service = null;
    if ($service === null) {
        $service = new AuthService();
    }
    return $service->hasRole($roles);
}

/**
 * Route Guard: Require authenticated user. Redirects guests to login page.
 */
function require_auth(?string $redirectUrl = null): array
{
    if (!auth_check()) {
        $target = $redirectUrl ?? current_url();
        redirect(base_url('website/auth/login.php?redirect=' . urlencode($target)));
    }

    $user = auth();
    if (!$user) {
        redirect(base_url('website/auth/login.php'));
    }

    return $user;
}

/**
 * Route Guard: Require guest user. Redirects authenticated users away from login/register.
 */
function require_guest(string $defaultRedirect = 'website/account.php'): void
{
    if (auth_check()) {
        $role = auth_role();
        if ($role === 'admin') {
            redirect(base_url('website/admin/index.php'));
        } elseif ($role === 'campaign_representative') {
            $user = auth();
            $status = (string)($user['approval_status'] ?? 'pending_approval');
            if ($status === 'pending_approval') {
                redirect(base_url('website/representative/pending.php'));
            } elseif ($status === 'rejected') {
                redirect(base_url('website/representative/rejected.php'));
            } else {
                redirect(base_url('website/representative/index.php'));
            }
        } else {
            redirect(base_url($defaultRedirect));
        }
    }
}

/**
 * Route Guard: Require specific role or roles.
 */
function require_role(string|array $allowedRoles, string $forbiddenRedirect = 'website/index.php'): array
{
    $user = require_auth();

    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($user['role_code'], $roles, true)) {
        http_response_code(403);
        $pageTitle = '403 - ' . __('common.forbidden');
        $isRtl = \HajjPlatform\Lang\I18n::isRtl();
        require_once web_root_path('includes/header.php');
        echo '<div class="container section-py" style="text-align: center; max-width: 600px;">';
        echo '<div class="card" style="padding: 3rem 1.5rem;">';
        echo '<h1 style="font-size: 2rem; color: #DC2626; margin-bottom: 0.75rem;">403</h1>';
        echo '<h2 style="font-size: 1.25rem; margin-bottom: 0.5rem; color: var(--color-primary);">' . ($isRtl ? 'غير مصرح بالدخول' : 'Access Forbidden') . '</h2>';
        echo '<p style="color: var(--text-muted); margin-bottom: 1.5rem;">' . ($isRtl ? 'ليس لديك صلاحية الوصول إلى هذه الصفحة وفق نوع حسابك الحالي.' : 'You do not have permission to access this page with your current account role.') . '</p>';
        echo '<a href="' . base_url($forbiddenRedirect) . '" class="btn btn-primary">' . ($isRtl ? 'العودة للرئيسية' : 'Return Home') . '</a>';
        echo '</div>';
        echo '</div>';
        require_once web_root_path('includes/footer.php');
        exit;
    }

    return $user;
}

/**
 * Route Guard: Require approved campaign representative.
 * Strictly checks:
 * 1. User is authenticated
 * 2. User role is 'campaign_representative'
 * 3. User account is active (not suspended)
 * 4. User approval_status is 'approved'
 *
 * If pending_approval: redirects to website/representative/pending.php
 * If rejected: redirects to website/representative/rejected.php
 * If suspended or unauthorized: shows appropriate 403 screen.
 */
function require_approved_representative(): array
{
    $user = require_auth();

    if (($user['role_code'] ?? '') !== 'campaign_representative') {
        http_response_code(403);
        $pageTitle = '403 - ' . __('common.forbidden');
        $isRtl = \HajjPlatform\Lang\I18n::isRtl();
        require_once web_root_path('includes/header.php');
        echo '<div class="container section-py" style="text-align: center; max-width: 600px;">';
        echo '<div class="card" style="padding: 3rem 1.5rem;">';
        echo '<h1 style="font-size: 2rem; color: #DC2626; margin-bottom: 0.75rem;">403</h1>';
        echo '<h2 style="font-size: 1.25rem; margin-bottom: 0.5rem; color: var(--color-primary);">' . ($isRtl ? 'غير مصرح بالدخول' : 'Access Forbidden') . '</h2>';
        echo '<p style="color: var(--text-muted); margin-bottom: 1.5rem;">' . ($isRtl ? 'هذه البوابة مخصصة حصرياً لممثلي الحملات المعتمدين.' : 'This portal is strictly restricted to approved campaign representatives.') . '</p>';
        echo '<a href="' . base_url('website/index.php') . '" class="btn btn-primary">' . ($isRtl ? 'العودة للرئيسية' : 'Return Home') . '</a>';
        echo '</div>';
        echo '</div>';
        require_once web_root_path('includes/footer.php');
        exit;
    }

    // Check account active / suspended state
    if ((int)($user['is_active'] ?? 1) !== 1) {
        http_response_code(403);
        $pageTitle = '403 - ' . __('auth.err_account_disabled');
        $isRtl = \HajjPlatform\Lang\I18n::isRtl();
        require_once web_root_path('includes/header.php');
        echo '<div class="container section-py" style="text-align: center; max-width: 600px;">';
        echo '<div class="card" style="padding: 3rem 1.5rem;">';
        echo '<h1 style="font-size: 2rem; color: #DC2626; margin-bottom: 0.75rem;">' . ($isRtl ? 'الحساب موقوف' : 'Account Suspended') . '</h1>';
        echo '<p style="color: var(--text-muted); margin-bottom: 1.5rem;">' . ($isRtl ? 'تم إيقاف حسابك مؤقتاً من قِبل إدارة منصة حجك. يرجى التواصل مع إدارة المنظومة للاستيضاح.' : 'Your account has been temporarily suspended by Hajjk administration. Please contact support.') . '</p>';
        echo '<a href="' . base_url('website/auth/logout.php') . '" class="btn btn-outline">' . ($isRtl ? 'تسجيل الخروج' : 'Logout') . '</a>';
        echo '</div>';
        echo '</div>';
        require_once web_root_path('includes/footer.php');
        exit;
    }

    // Check representative approval status
    $approvalStatus = (string)($user['approval_status'] ?? 'pending_approval');
    if ($approvalStatus === 'pending_approval') {
        redirect(base_url('website/representative/pending.php'));
    }

    if ($approvalStatus === 'rejected') {
        redirect(base_url('website/representative/rejected.php'));
    }

    return $user;
}