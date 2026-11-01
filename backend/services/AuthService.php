<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\UserRepository;

class AuthService extends BaseService
{
    private UserRepository $userRepo;

    public function __construct(?UserRepository $userRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    /**
     * Register a new user account (Pilgrim or Campaign Representative)
     * Strictly disallows public registration of the 'admin' role.
     */
    public function register(array $input): array
    {
        $fullName = trim((string)($input['full_name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $phone = trim((string)($input['phone'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $passwordConfirmation = (string)($input['password_confirmation'] ?? '');
        $accountType = trim((string)($input['account_type'] ?? 'pilgrim'));

        $errors = [];

        // 1. Full name validation
        if ($fullName === '') {
            $errors['full_name'] = __('auth.err_name_required');
        } elseif (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
            $errors['full_name'] = __('auth.err_name_length');
        }

        // 2. Email validation
        if ($email === '') {
            $errors['email'] = __('auth.err_email_required');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('auth.err_email_invalid');
        } elseif ($this->userRepo->emailExists($email)) {
            $errors['email'] = __('auth.err_email_taken');
        }

        // 3. Phone validation (Reasonable domestic Saudi & international phone pattern)
        if ($phone === '') {
            $errors['phone'] = __('auth.err_phone_required');
        } elseif (!preg_match('/^(\+?[0-9]{9,15}|05[0-9]{8})$/', str_replace([' ', '-', '(', ')'], '', $phone))) {
            $errors['phone'] = __('auth.err_phone_invalid');
        } elseif ($this->userRepo->phoneExists($phone)) {
            $errors['phone'] = __('auth.err_phone_taken');
        }

        // 4. Role validation - strictly allow only 'pilgrim' and 'campaign_representative'
        $allowedRoles = ['pilgrim', 'campaign_representative'];
        if (!in_array($accountType, $allowedRoles, true)) {
            $errors['account_type'] = __('auth.err_invalid_role');
        }

        // 5. Password validation
        if ($password === '') {
            $errors['password'] = __('auth.err_password_required');
        } elseif (strlen($password) < 8) {
            $errors['password'] = __('auth.err_password_min');
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = __('auth.err_password_complexity');
        }

        if ($password !== $passwordConfirmation) {
            $errors['password_confirmation'] = __('auth.err_password_mismatch');
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'user'    => null,
                'errors'  => $errors
            ];
        }

        // Fetch validated role ID
        $role = $this->userRepo->findRoleByName($accountType);
        if (!$role) {
            return [
                'success' => false,
                'user'    => null,
                'errors'  => ['account_type' => __('auth.err_invalid_role')]
            ];
        }

        $isRep = ($accountType === 'campaign_representative');
        $approvalStatus = $isRep ? 'pending_approval' : 'approved';

        // Create user with hashed password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $userId = $this->userRepo->create([
            'role_id'         => (int)$role['id'],
            'full_name'       => $fullName,
            'email'           => $email,
            'phone'           => $phone,
            'password'        => $hashedPassword,
            'is_active'       => 1,
            'approval_status' => $approvalStatus,
        ]);

        $user = $this->userRepo->findById($userId);

        // Record audit trail for representative account request
        if ($isRep) {
            $this->userRepo->logAudit(
                $userId,
                'representative_account_submitted',
                'users',
                $userId,
                null,
                ['email' => $email, 'full_name' => $fullName, 'approval_status' => 'pending_approval']
            );
        }

        // Establish session
        if ($user) {
            $this->establishSession($user);
        }

        return [
            'success' => true,
            'user'    => $user,
            'errors'  => []
        ];
    }

    /**
     * Authenticate an existing user with generic non-enumerating error responses
     */
    public function login(string $emailOrPhone, string $password): array
    {
        $loginId = trim($emailOrPhone);

        // 1. Basic rate-limit readiness check
        if ($this->isRateLimited()) {
            return [
                'success' => false,
                'user'    => null,
                'error'   => __('auth.err_rate_limited')
            ];
        }

        if ($loginId === '' || $password === '') {
            return [
                'success' => false,
                'user'    => null,
                'error'   => __('auth.err_invalid_credentials')
            ];
        }

        // Check if input looks like an email or phone number
        $user = str_contains($loginId, '@')
            ? $this->userRepo->findByEmail($loginId)
            : $this->userRepo->findByPhone($loginId);

        if (!$user) {
            $this->recordFailedAttempt();
            return [
                'success' => false,
                'user'    => null,
                'error'   => __('auth.err_invalid_credentials')
            ];
        }

        // Verify password hash
        if (!password_verify($password, (string)$user['password'])) {
            $this->recordFailedAttempt();
            return [
                'success' => false,
                'user'    => null,
                'error'   => __('auth.err_invalid_credentials')
            ];
        }

        // Check account active status
        if ((int)$user['is_active'] !== 1) {
            return [
                'success' => false,
                'user'    => null,
                'error'   => __('auth.err_account_disabled')
            ];
        }

        // Reset rate-limit counter on success
        $this->clearRateLimit();

        // Establish session and regenerate session ID
        $this->establishSession($user);

        return [
            'success' => true,
            'user'    => $user,
            'error'   => null
        ];
    }

    /**
     * Establish user authentication state in session
     */
    private function establishSession(array $user): void
    {
        Session::start();
        Session::set('auth_user_id', (int)$user['id']);
        Session::set('auth_role', (string)$user['role_code']);
        Session::set('auth_user_name', (string)$user['full_name']);
        Session::set('auth_user_email', (string)$user['email']);
        Session::set('authenticated_at', time());

        // Regenerate session ID to prevent session fixation attacks
        Session::regenerate(true);
    }

    /**
     * Destroy user authentication session
     */
    public function logout(): void
    {
        Session::clearAuth();
    }

    /**
     * Get the currently authenticated user record
     */
    public function currentUser(): ?array
    {
        $userId = Session::get('auth_user_id');
        if (!$userId || !is_numeric($userId)) {
            return null;
        }

        return $this->userRepo->findById((int)$userId);
    }

    /**
     * Check if current session is authenticated
     */
    public function check(): bool
    {
        if (!Session::has('auth_user_id') || (int)Session::get('auth_user_id') <= 0) {
            return false;
        }

        $user = $this->currentUser();
        if ($user === null) {
            Session::clearAuth();
            return false;
        }

        return true;
    }

    /**
     * Get currently authenticated user's role code
     */
    public function userId(): ?int
    {
        $id = Session::get('auth_user_id');
        return $id ? (int)$id : null;
    }

    public function role(): ?string
    {
        return Session::get('auth_role');
    }

    /**
     * Check if user possesses given role(s)
     */
    public function hasRole(string|array $role): bool
    {
        $currentRole = $this->role();
        if (!$currentRole) {
            return false;
        }

        if (is_string($role)) {
            return $currentRole === $role;
        }

        return in_array($currentRole, $role, true);
    }

    /**
     * Password Reset: Generate secure token and store hash
     */
    public function requestPasswordReset(string $email): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'error'   => __('auth.err_email_invalid')
            ];
        }

        $user = $this->userRepo->findByEmail($cleanEmail);
        if (!$user) {
            // Generic success return to prevent email enumeration
            return [
                'success' => true,
                'token'   => null,
                'message' => __('auth.reset_instructions_sent')
            ];
        }

        // Generate cryptographically secure random token (64 hex characters)
        $rawToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $rawToken);

        $this->userRepo->storePasswordResetToken($cleanEmail, $hashedToken);

        return [
            'success'   => true,
            'raw_token' => $rawToken,
            'email'     => $cleanEmail,
            'message'   => __('auth.reset_instructions_sent')
        ];
    }

    /**
     * Password Reset: Verify token and apply new password
     */
    public function resetPassword(string $email, string $rawToken, string $newPassword, string $newPasswordConfirmation): array
    {
        $cleanEmail = strtolower(trim($email));

        if ($newPassword === '') {
            return ['success' => false, 'error' => __('auth.err_password_required')];
        }
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'error' => __('auth.err_password_min')];
        }
        if (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            return ['success' => false, 'error' => __('auth.err_password_complexity')];
        }
        if ($newPassword !== $newPasswordConfirmation) {
            return ['success' => false, 'error' => __('auth.err_password_mismatch')];
        }

        $record = $this->userRepo->findPasswordResetToken($cleanEmail);
        if (!$record) {
            return ['success' => false, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        // Check if token is older than 2 hours
        $createdAt = strtotime((string)$record['created_at']);
        if ($createdAt === false || (time() - $createdAt) > 7200) {
            $this->userRepo->deletePasswordResetToken($cleanEmail);
            return ['success' => false, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        // Constant-time token verification against stored SHA-256 hash
        $expectedHash = (string)$record['token'];
        $actualHash = hash('sha256', $rawToken);

        if (!hash_equals($expectedHash, $actualHash)) {
            return ['success' => false, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        $user = $this->userRepo->findByEmail($cleanEmail);
        if (!$user) {
            return ['success' => false, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        // Update password and invalidate token
        $this->userRepo->updatePassword((int)$user['id'], password_hash($newPassword, PASSWORD_DEFAULT));
        $this->userRepo->deletePasswordResetToken($cleanEmail);

        return ['success' => true, 'error' => null];
    }

    // ----------------------------------------------------
    // Rate Limiting Readiness (Local session-based counter)
    // ----------------------------------------------------

    private function isRateLimited(): bool
    {
        $lockoutUntil = (int)Session::get('auth_lockout_until', 0);
        if ($lockoutUntil > time()) {
            return true;
        }

        return false;
    }

    private function recordFailedAttempt(): void
    {
        $attempts = (int)Session::get('auth_failed_attempts', 0) + 1;
        Session::set('auth_failed_attempts', $attempts);

        if ($attempts >= 5) {
            // Lock out for 60 seconds after 5 failed attempts
            Session::set('auth_lockout_until', time() + 60);
            Session::set('auth_failed_attempts', 0);
        }
    }

    private function clearRateLimit(): void
    {
        Session::remove('auth_failed_attempts');
        Session::remove('auth_lockout_until');
    }
}