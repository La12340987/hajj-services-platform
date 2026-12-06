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

        // Real Event-Driven Notification for General Administrators
        try {
            require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
            $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
            if ($isRep) {
                $notifRepo->notifyAdmins(
                    'rep_request_submitted',
                    'طلب حساب ممثل حملة جديد',
                    "قدم {$fullName} طلباً لاعتماد حساب ممثل حملة ({$email}).",
                    'website/admin/representatives/view.php?id=' . $userId,
                    'users',
                    $userId,
                    $userId
                );
            } else {
                $notifRepo->notifyAdmins(
                    'user_registered',
                    'تسجيل مستخدم جديد',
                    "انضم المستخدم الجديد {$fullName} ({$email}) إلى منصة حجك.",
                    'website/admin/users/index.php?search=' . urlencode($email),
                    'users',
                    $userId,
                    $userId
                );
            }
        } catch (\Throwable $ne) {
            error_log('User registration notification failed: ' . $ne->getMessage());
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
     * Password Reset: Generate secure token, enforce rate limits, store SHA-256 hash,
     * and dispatch email via canonical MailService without exposing tokens in logs or API responses.
     */
    public function requestPasswordReset(string $email, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'code'    => 422,
                'error'   => __('auth.err_email_invalid'),
            ];
        }

        $ip = trim((string)($ipAddress ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1')));
        $emailFingerprint = hash('sha256', $cleanEmail);

        if ($this->isPasswordResetRateLimited($emailFingerprint, $ip)) {
            return [
                'success' => false,
                'code'    => 429,
                'error'   => __('password_recovery.err_rate_limited'),
            ];
        }

        $this->recordPasswordResetAttempt($emailFingerprint, $ip, $userAgent);

        $genericMessage = __('password_recovery.request_sent') ?: __('auth.reset_instructions_sent');

        $user = $this->userRepo->findByEmail($cleanEmail);
        if (!$user || (int)($user['is_active'] ?? 0) !== 1) {
            // Identical non-enumerating response whether account exists or not
            return [
                'success'    => true,
                'code'       => 200,
                'raw_token'  => null,
                'email'      => $cleanEmail,
                'dispatched' => false,
                'message'    => $genericMessage,
            ];
        }

        // Generate cryptographically secure random token (64 hex characters = 256-bit entropy)
        $rawToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $rawToken);

        $this->userRepo->storePasswordResetToken($cleanEmail, $hashedToken);

        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $baseUrl = rtrim((string)($appConfig['url'] ?? 'https://hajjk.online'), '/');
        $resetPath = !empty($appConfig['is_production'])
            ? '/auth/reset-password.php'
            : '/website/auth/reset-password.php';
        $resetUrl = $baseUrl . $resetPath . '?token=' . urlencode($rawToken) . '&email=' . urlencode($cleanEmail);

        $locale = \HajjPlatform\Lang\I18n::getLocale();
        $mailService = new MailService();
        $delivery = $mailService->sendPasswordResetLink($cleanEmail, $resetUrl, $locale);

        return [
            'success'    => true,
            'code'       => 200,
            'raw_token'  => !empty($appConfig['is_production']) ? null : $rawToken,
            'email'      => $cleanEmail,
            'dispatched' => !empty($delivery['dispatched']),
            'driver'     => $delivery['driver'] ?? 'php_mail',
            'message'    => $genericMessage,
        ];
    }

    /**
     * Password Reset: Verify token, apply new password, consume single-use token,
     * and revoke ALL existing API tokens and active sessions.
     */
    public function resetPassword(string $email, string $rawToken, string $newPassword, string $newPasswordConfirmation): array
    {
        $cleanEmail = strtolower(trim($email));
        $cleanToken = trim($rawToken);

        if ($cleanEmail === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) || $cleanToken === '') {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_token_invalid_or_expired')];
        }
        if ($newPassword === '') {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_password_required')];
        }
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_password_min')];
        }
        if (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_password_complexity')];
        }
        if ($newPassword !== $newPasswordConfirmation) {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_password_mismatch')];
        }

        $record = $this->userRepo->findPasswordResetToken($cleanEmail);
        if (!$record) {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        // Enforce 2-hour token expiration using consistent database clock
        $ageSeconds = isset($record['age_seconds']) && is_numeric($record['age_seconds'])
            ? (int)$record['age_seconds']
            : ((($ts = strtotime((string)$record['created_at'])) !== false) ? (time() - $ts) : 999999);
        if ($ageSeconds < 0 || $ageSeconds > 7200) {
            $this->userRepo->deletePasswordResetToken($cleanEmail);
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        // Constant-time token verification against stored SHA-256 hash
        $expectedHash = (string)$record['token'];
        $actualHash = hash('sha256', $cleanToken);

        if (!hash_equals($expectedHash, $actualHash)) {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        $user = $this->userRepo->findByEmail($cleanEmail);
        if (!$user) {
            return ['success' => false, 'code' => 422, 'error' => __('auth.err_token_invalid_or_expired')];
        }

        $userId = (int)$user['id'];

        // Update password and consume single-use token
        $this->userRepo->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        $this->userRepo->deletePasswordResetToken($cleanEmail);

        // Invalidate ALL existing API bearer tokens for this user
        try {
            $tokenRepo = new \HajjPlatform\Repositories\TokenRepository();
            $tokenRepo->revokeAllForUser($userId);
        } catch (\Throwable $e) {
            error_log('AuthService::resetPassword token revocation error: ' . $e->getMessage());
        }

        // Clear any current PHP session state
        if (Session::has('auth_user_id') && (int)Session::get('auth_user_id') === $userId) {
            Session::clearAuth();
        }

        // Audit completion (never storing passwords or tokens)
        $this->userRepo->logAudit(
            $userId,
            'password_reset_completed',
            'users',
            $userId,
            null,
            ['tokens_revoked' => true]
        );

        return [
            'success' => true,
            'code'    => 200,
            'error'   => null,
            'message' => __('password_recovery.reset_success'),
        ];
    }

    /**
     * Stateless rate limiting for password reset requests:
     * Maximum 5 requests per 15 minutes per email fingerprint or IP address.
     */
    private function isPasswordResetRateLimited(string $emailFingerprint, string $ipAddress): bool
    {
        try {
            $db = \HajjPlatform\Core\Database::getConnection();
            $stmt = $db->prepare("
                SELECT COUNT(*)
                FROM audit_logs
                WHERE action = 'password_reset_requested'
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                  AND (
                      ip_address = :ip
                      OR new_values LIKE :fp
                  )
            ");
            $stmt->execute([
                ':ip' => $ipAddress,
                ':fp' => '%"email_hash":"' . $emailFingerprint . '"%',
            ]);
            return (int)$stmt->fetchColumn() >= 5;
        } catch (\Throwable $e) {
            error_log('AuthService::isPasswordResetRateLimited error: ' . $e->getMessage());
            return false;
        }
    }

    private function recordPasswordResetAttempt(string $emailFingerprint, string $ipAddress, ?string $userAgent = null): void
    {
        try {
            $db = \HajjPlatform\Core\Database::getConnection();
            $stmt = $db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id,
                    old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    NULL, 'password_reset_requested', 'password_reset_tokens', 0,
                    NULL, :new_values, :ip, :ua, NOW()
                )
            ");
            $stmt->execute([
                ':new_values' => json_encode(['email_hash' => $emailFingerprint], JSON_UNESCAPED_UNICODE),
                ':ip'         => mb_substr($ipAddress, 0, 45),
                ':ua'         => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);
        } catch (\Throwable $e) {
            error_log('AuthService::recordPasswordResetAttempt error: ' . $e->getMessage());
        }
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