<?php
declare(strict_types=1);

namespace HajjPlatform\Core;

class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            if (empty($_SESSION['_csrf_token'])) {
                $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
            }
            return;
        }

        // Only modify session cookie settings if headers haven't been sent yet
        if (!headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');

            $isHttps = function_exists('is_https_request')
                ? is_https_request()
                : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
                   (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'));

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            session_start();
        }

        self::$started = true;

        // Initialize CSRF token if absent
        if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function regenerate(bool $deleteOldSession = true): bool
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            return session_regenerate_id($deleteOldSession);
        }
        return false;
    }

    /**
     * Clear all user authentication data while preserving CSRF token and language
     */
    public static function clearAuth(): void
    {
        self::start();
        $preserveKeys = ['_csrf_token', 'hajj_lang'];
        $preserved = [];
        foreach ($preserveKeys as $k) {
            if (isset($_SESSION[$k])) {
                $preserved[$k] = $_SESSION[$k];
            }
        }
        $_SESSION = $preserved;
        self::regenerate(true);
    }

    public static function getCsrfToken(): string
    {
        self::start();
        return (string)($_SESSION['_csrf_token'] ?? '');
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        self::start();
        $stored = (string)($_SESSION['_csrf_token'] ?? '');
        if ($stored === '' || $token === null || $token === '') {
            return false;
        }
        return hash_equals($stored, $token);
    }
}