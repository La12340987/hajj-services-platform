<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Core\Session;
use HajjPlatform\Services\AuthService;
use HajjPlatform\Services\AccountService;
use HajjPlatform\Repositories\UserRepository;
use HajjPlatform\Repositories\TokenRepository;
use HajjPlatform\Lang\I18n;

class AuthApiController
{
    private AuthService $authService;
    private AccountService $accountService;
    private UserRepository $userRepo;
    private TokenRepository $tokenRepo;

    public function __construct(
        ?AuthService $authService = null,
        ?AccountService $accountService = null,
        ?UserRepository $userRepo = null,
        ?TokenRepository $tokenRepo = null
    ) {
        $this->userRepo = $userRepo ?? new UserRepository();
        $this->authService = $authService ?? new AuthService($this->userRepo);
        $this->accountService = $accountService ?? new AccountService($this->userRepo);
        $this->tokenRepo = $tokenRepo ?? new TokenRepository();
    }

    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request): Response
    {
        $loginId = trim((string)($request->get('credential') ?? $request->get('email') ?? $request->get('login') ?? $request->get('phone') ?? ''));
        $password = (string)($request->get('password') ?? '');

        if ($loginId === '' || $password === '') {
            return json_error(
                I18n::trans('auth.err_invalid_credentials'),
                422,
                ['credentials' => [I18n::trans('auth.err_invalid_credentials')]]
            );
        }

        $result = $this->authService->login($loginId, $password);

        if (!$result['success']) {
            $err = $result['error'] ?? I18n::trans('auth.err_invalid_credentials');
            $status = str_contains($err, 'disabled') || str_contains($err, 'معطل') ? 403 : 401;
            return json_error($err, $status);
        }

        $user = $result['user'];
        $tokenData = $this->tokenRepo->createToken((int)$user['id'], 'mobile_app');

        return json_success([
            'user'       => $this->normalizeUser($user),
            'token'      => $tokenData['token'],
            'token_type' => $tokenData['token_type'],
            'expires_at' => $tokenData['expires_at'],
        ], I18n::trans('auth.login_success') ?: 'Login successful');
    }

    /**
     * POST /api/v1/auth/register
     */
    public function register(Request $request): Response
    {
        $input = [
            'full_name'             => $request->get('full_name'),
            'email'                 => $request->get('email'),
            'phone'                 => $request->get('phone'),
            'password'              => $request->get('password'),
            'password_confirmation' => $request->get('password_confirmation') ?? $request->get('password_confirm'),
            'account_type'          => $request->get('account_type') ?? 'pilgrim',
        ];

        // Explicitly reject any attempt to supply admin role
        if (in_array(strtolower(trim((string)$input['account_type'])), ['admin', 'super_admin'], true)) {
            return json_error(
                I18n::trans('auth.err_invalid_role') ?: 'Invalid account type',
                422,
                ['account_type' => [I18n::trans('auth.err_invalid_role')]]
            );
        }

        $result = $this->authService->register($input);

        if (!$result['success']) {
            return json_error(
                'Registration validation failed',
                422,
                $result['errors'] ?? []
            );
        }

        $user = $result['user'];
        $tokenData = $this->tokenRepo->createToken((int)$user['id'], 'mobile_app');

        $message = ($user['role_code'] ?? '') === 'campaign_representative'
            ? (I18n::trans('auth.rep_registered_pending') ?: 'Account created successfully. Campaign representative accounts require administrator approval before managing campaigns.')
            : (I18n::trans('auth.registered_success') ?: 'Account created successfully');

        return json_success([
            'user'       => $this->normalizeUser($user),
            'token'      => $tokenData['token'],
            'token_type' => $tokenData['token_type'],
            'expires_at' => $tokenData['expires_at'],
        ], $message, 201);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): Response
    {
        $bearer = $request->getBearerToken();
        if ($bearer) {
            $this->tokenRepo->revokeToken($bearer);
        }

        if (Session::has('user_id')) {
            Session::destroy();
        }

        return json_success(null, I18n::trans('auth.logout_success') ?: 'Logged out successfully');
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        // Fetch fresh record from database
        $freshUser = $this->userRepo->findById((int)$user['id']);
        if (!$freshUser || (int)($freshUser['is_active'] ?? 0) !== 1) {
            return json_error('Account inactive or not found', 401);
        }

        return json_success([
            'user' => $this->normalizeUser($freshUser),
        ], 'Profile retrieved successfully');
    }

    /**
     * PUT /api/v1/auth/me
     */
    public function updateProfile(Request $request): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $userId = (int)$user['id'];

        // Strict whitelist: only allow editable profile fields
        $updateData = [
            'full_name'   => $request->get('full_name'),
            'email'       => $request->get('email'),
            'phone'       => $request->get('phone'),
            'nationality' => $request->get('nationality'),
            'national_id' => $request->get('national_id') ?? $request->get('national_id_or_iqama'),
        ];

        $result = $this->accountService->updatePersonalInfo($userId, $updateData);

        if (!$result['success']) {
            $errors = $result['errors'] ?? ['profile' => [$result['error'] ?? 'Profile update failed']];
            return json_error('Profile update failed', 422, $errors);
        }

        $freshUser = $this->userRepo->findById($userId);

        return json_success([
            'user' => $this->normalizeUser($freshUser),
        ], $result['message'] ?? 'Profile updated successfully');
    }

    /**
     * POST /api/v1/auth/avatar
     * Upload and update user profile avatar photo
     */
    public function updateAvatar(Request $request): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $userId = (int)$user['id'];
        $file = $_FILES['avatar'] ?? [];

        $res = $this->accountService->updateProfilePhoto($userId, $file);
        if (!$res['success']) {
            return json_error($res['error'] ?? 'Avatar update failed', 422);
        }

        $freshUser = $this->userRepo->findById($userId);

        return json_success([
            'user' => $this->normalizeUser($freshUser),
        ], $res['message'] ?? 'Profile avatar updated successfully');
    }

    /**
     * POST /api/v1/auth/change-password
     * Change user account password securely
     */
    public function changePassword(Request $request): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $userId = (int)$user['id'];
        $currentPassword = (string)($request->get('current_password') ?? '');
        $newPassword = (string)($request->get('new_password') ?? '');
        $confirmPassword = (string)($request->get('password_confirmation') ?? $request->get('confirm_password') ?? '');

        $res = $this->accountService->changePassword($userId, $currentPassword, $newPassword, $confirmPassword);
        if (!$res['success']) {
            return json_error($res['error'] ?? 'Failed to change password', 422);
        }

        return json_success(null, $res['message'] ?? 'Password changed successfully');
    }

    /**
     * POST /api/v1/auth/forgot-password
     * Request password recovery. Never exposes raw tokens or reveals account existence.
     */
    public function forgotPassword(Request $request): Response
    {
        $email = trim((string)($request->get('email') ?? ''));

        $res = $this->authService->requestPasswordReset(
            $email,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if (!$res['success']) {
            $code = (int)($res['code'] ?? 422);
            return json_error(
                (string)($res['error'] ?? __('auth.err_email_invalid')),
                $code
            );
        }

        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $baseUrl = rtrim((string)($appConfig['url'] ?? 'https://hajjk.online'), '/');
        $webResetPath = !empty($appConfig['is_production'])
            ? '/auth/reset-password.php'
            : '/website/auth/reset-password.php';

        // Strict security: NEVER include raw_token in API responses!
        return json_success([
            'web_reset_url' => $baseUrl . $webResetPath,
            'expires_in_minutes' => 120,
        ], (string)$res['message'], 200);
    }

    /**
     * POST /api/v1/auth/reset-password
     * Complete password reset using a valid, unexpired, single-use token.
     */
    public function resetPassword(Request $request): Response
    {
        $email = trim((string)($request->get('email') ?? ''));
        $token = trim((string)($request->get('token') ?? ''));
        $password = (string)($request->get('password') ?? $request->get('new_password') ?? '');
        $confirm = (string)($request->get('password_confirmation') ?? $request->get('confirm_password') ?? '');

        $res = $this->authService->resetPassword($email, $token, $password, $confirm);
        if (!$res['success']) {
            return json_error(
                (string)($res['error'] ?? __('auth.err_token_invalid_or_expired')),
                (int)($res['code'] ?? 422)
            );
        }

        return json_success(null, (string)($res['message'] ?? __('password_recovery.reset_success')), 200);
    }

    /**
     * Normalize user array, excluding hashes and sensitive metadata
     */
    private function normalizeUser(array $user): array
    {
        $avatar = $user['avatar_url'] ?? null;
        if (!empty($avatar) && !str_starts_with((string)$avatar, 'http')) {
            $avatar = function_exists('asset_url')
                ? asset_url((string)$avatar)
                : (rtrim(function_exists('base_url') ? base_url() : '', '/') . '/' . ltrim((string)$avatar, '/'));
        }

        return [
            'id'               => (int)$user['id'],
            'full_name'        => (string)($user['full_name'] ?? ''),
            'email'            => (string)($user['email'] ?? ''),
            'phone'            => (string)($user['phone'] ?? ''),
            'nationality'      => $user['nationality'] ?? null,
            'national_id'      => $user['national_id'] ?? null,
            'role_id'          => (int)($user['role_id'] ?? 0),
            'role_code'        => (string)($user['role_code'] ?? 'pilgrim'),
            'role_name_ar'     => (string)($user['role_name_ar'] ?? ''),
            'role_name_en'     => (string)($user['role_name_en'] ?? ''),
            'approval_status'  => (string)($user['approval_status'] ?? 'approved'),
            'rejection_reason' => $user['rejection_reason'] ?? null,
            'admin_notes'      => $user['admin_notes'] ?? null,
            'is_active'        => (int)($user['is_active'] ?? 1) === 1,
            'avatar_url'       => $avatar,
            'created_at'       => $user['created_at'] ?? null,
            'updated_at'       => $user['updated_at'] ?? null,
        ];
    }
}

