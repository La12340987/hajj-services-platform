<?php
declare(strict_types=1);

use HajjPlatform\Lang\I18n;
use HajjPlatform\Core\Session;

if (!function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        return I18n::trans($key, $replace);
    }
}

/**
 * Checks if the current visitor needs to select a language.
 * Strict exemptions to prevent any redirection loops or interference with APIs/assets.
 */
if (!function_exists('shouldRequireLanguageSelection')) {
    function shouldRequireLanguageSelection(): bool
    {
        // 1. CLI exemption
        if (PHP_SAPI === 'cli') {
            return false;
        }

        // 2. Explicit query param exemption
        if (!empty($_GET['lang'])) {
            return false;
        }

        // 3. User session has locale set
        if (Session::has('locale')) {
            return false;
        }

        // 4. User has language preference cookie
        if (!empty($_COOKIE['hajj_lang'])) {
            return false;
        }

        // 5. Inspect request path
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $script = $_SERVER['SCRIPT_NAME'] ?? '';

        // Exclude lang.php and switch_lang.php (CRITICAL: prevents redirect loops)
        if (str_contains($uri, 'lang.php') || str_contains($script, 'lang.php') || str_contains($uri, 'switch_lang.php') || str_contains($script, 'switch_lang.php')) {
            return false;
        }

        // Exclude all REST API endpoints
        if (str_contains($uri, '/api/')) {
            return false;
        }

        // Exclude static assets
        $extension = strtolower(pathinfo(parse_url($uri, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        $assetExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'svg', 'gif', 'webp', 'ico', 'woff', 'woff2', 'ttf'];
        if (in_array($extension, $assetExtensions, true)) {
            return false;
        }

        return true;
    }
}