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
        $loginId = trim((string)($request->get('email') ?? $request->get('login') ?? $request->get('phone') ?? ''));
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
            'full_name' => $request->get('full_name'),
            'email'     => $request->get('email'),
            'phone'     => $request->get('phone'),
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
     * Normalize user array, excluding hashes and sensitive metadata
     */
    private function normalizeUser(array $user): array
    {
        $baseUrl = function_exists('base_url') ? base_url() : '';
        $avatar = $user['avatar_url'] ?? null;
        if (!empty($avatar) && !str_starts_with($avatar, 'http')) {
            $avatar = rtrim($baseUrl, '/') . '/' . ltrim($avatar, '/');
        }

        return [
            'id'              => (int)$user['id'],
            'full_name'       => (string)($user['full_name'] ?? ''),
            'email'           => (string)($user['email'] ?? ''),
            'phone'           => (string)($user['phone'] ?? ''),
            'role_id'         => (int)($user['role_id'] ?? 0),
            'role_code'       => (string)($user['role_code'] ?? 'pilgrim'),
            'role_name_ar'    => (string)($user['role_name_ar'] ?? ''),
            'role_name_en'    => (string)($user['role_name_en'] ?? ''),
            'approval_status' => (string)($user['approval_status'] ?? 'approved'),
            'is_active'       => (int)($user['is_active'] ?? 1) === 1,
            'avatar_url'      => $avatar,
            'created_at'      => $user['created_at'] ?? null,
        ];
    }
}

