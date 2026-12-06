<?php
declare(strict_types=1);

function project_root_path(string $subpath = ''): string
{
    $root = dirname(__DIR__, 2);
    return $subpath === '' ? $root : $root . '/' . ltrim($subpath, '/\\');
}

function web_root_path(string $subpath = ''): string
{
    $configured = getenv('APP_PUBLIC_DIR');
    if ($configured !== false && trim($configured) !== '') {
        $base = rtrim(str_replace('\\', '/', trim($configured)), '/');
    } else {
        $root = dirname(__DIR__, 2);
        $base = is_dir($root . '/public_html') ? ($root . '/public_html') : ($root . '/website');
    }
    return $subpath === '' ? $base : $base . '/' . ltrim($subpath, '/\\');
}

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on') {
        return true;
    }
    $appEnv = getenv('APP_ENV') ?: 'local';
    $appUrl = getenv('APP_URL') ?: '';
    return ($appEnv === 'production' && str_starts_with(strtolower($appUrl), 'https://'));
}

function is_root_web_deployment(): bool
{
    $mode = strtolower((string)(getenv('APP_WEB_ROOT_MODE') ?: ''));
    if ($mode === 'root') {
        return true;
    }
    if ($mode === 'subfolder') {
        return false;
    }

    if (!empty($_SERVER['HTTP_HOST'])) {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (str_contains($script, '/hajj-services-platform') || str_contains($script, '/website/')) {
            return false;
        }
        return true;
    }

    return is_dir(dirname(__DIR__, 2) . '/public_html') && (getenv('APP_ENV') ?: 'local') === 'production';
}

function base_url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');

    if (is_root_web_deployment()) {
        if ($cleanPath === 'website' || $cleanPath === 'website/') {
            $cleanPath = '';
        } elseif (str_starts_with($cleanPath, 'website/')) {
            $cleanPath = substr($cleanPath, 8);
        }
        if ($cleanPath === 'index.php') {
            $cleanPath = '';
        }
    }

    // Dynamically detect base in web requests to seamlessly support localhost, custom ports (e.g. :8080, :8000), subdirectories, and root domains
    if (!empty($_SERVER['HTTP_HOST'])) {
        $protocol = is_https_request() ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];

        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $baseDir = '';
        if (preg_match('#^(.*?)/(?:website|backend|api)/#i', $script, $matches)) {
            $baseDir = $matches[1];
        } elseif (str_contains($script, '/hajj-services-platform')) {
            $baseDir = '/hajj-services-platform';
        }

        $base = rtrim("{$protocol}://{$host}{$baseDir}", '/');
        if ($cleanPath === '') {
            return $baseDir === '' ? "{$base}/" : $base;
        }
        return "{$base}/{$cleanPath}";
    }

    $config = require dirname(__DIR__) . '/config/app.php';
    $base = rtrim($config['url'], '/');
    return $cleanPath === '' ? $base : "{$base}/{$cleanPath}";
}

function asset_url(string $path = ''): string
{
    $clean = ltrim($path, '/\\');
    if (str_starts_with($clean, 'website/')) {
        return base_url($clean);
    }
    return base_url('website/' . $clean);
}

function api_url(string $path = ''): string
{
    return base_url('api/v1/' . ltrim($path, '/'));
}

function current_url(): string
{
    $protocol = is_https_request() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return "{$protocol}://{$host}{$uri}";
}

function redirect(string $url, int $statusCode = 302): void
{
    header("Location: {$url}", true, $statusCode);
    exit;
}

/**
 * Returns the current local request URI safely with query parameters.
 * Portable across public and nested admin modules.
 */
function current_request_uri(string $fallback = 'website/index.php'): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (!empty($uri)) {
        // Strip carriage returns or newlines to prevent header injection
        $uri = str_replace(["\r", "\n"], '', $uri);
        // Ensure it doesn't target switch_lang or lang selection
        if (!str_contains($uri, 'switch_lang.php') && !str_contains($uri, 'lang.php')) {
            return $uri;
        }
    }
    return base_url($fallback);
}

/**
 * Returns the canonical current Admin URI safely preserving query parameters.
 * Automatically falls back to the Admin Dashboard (never the public homepage).
 */
function current_admin_uri(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (!empty($uri)) {
        $uri = str_replace(["\r", "\n"], '', $uri);
        if (!str_contains($uri, 'switch_lang.php') && !str_contains($uri, 'lang.php')) {
            return $uri;
        }
    }
    return base_url('website/admin/index.php');
}

/**
 * Validates return destination to strictly prevent Open Redirect vulnerabilities.
 * Allows local paths and same-origin URLs while strictly rejecting external domains.
 */
function getSafeRedirectUrl(?string $url, string $fallback = 'website/index.php'): string
{
    if (empty($url)) {
        return base_url($fallback);
    }

    $url = trim($url);

    // Strip carriage returns or newlines to prevent header injection
    $url = str_replace(["\r", "\n"], '', $url);

    // Reject protocol-relative URLs
    if (str_starts_with($url, '//')) {
        return base_url($fallback);
    }

    // Check if it's an absolute URL with scheme (e.g. http://... or https://...)
    if (preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $url)) {
        $parsedUrl = parse_url($url);
        $urlHost = $parsedUrl['host'] ?? '';
        $currentHost = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST);

        // Reject external domains to strictly prevent Open Redirect vulnerabilities
        if (empty($urlHost) || strcasecmp($urlHost, (string)$currentHost) !== 0) {
            return base_url($fallback);
        }

        // If same host, normalize to local path and query
        $path = $parsedUrl['path'] ?? '';
        $query = isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : '';
        $url = $path . $query;
    }

    // Parse path component
    $parsed = parse_url($url);
    $path = $parsed['path'] ?? '';

    // Must not redirect to lang.php or switch_lang.php itself
    if (str_contains($path, 'lang.php') || str_contains($path, 'switch_lang.php')) {
        return base_url($fallback);
    }

    // If local relative or absolute path, ensure it remains within application
    if (str_starts_with($path, '/')) {
        $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        return $path . $query;
    }

    return base_url($url);
}
/**
 * Returns current URL merged with given query parameters
 */
function current_url_with(array $params): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $parts = parse_url($uri);
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    foreach ($params as $k => $v) {
        if ($v === null) {
            unset($query[$k]);
        } else {
            $query[$k] = $v;
        }
    }
    $newQuery = http_build_query($query);
    return ($parts['path'] ?? '') . ($newQuery !== '' ? '?' . $newQuery : '');
}

/**
 * Canonical Site Setting Accessor with Static Request Cache.
 * Returns setting value from database settings table, falling back to provided default.
 */
function get_site_setting(string $key, mixed $default = null): mixed
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $db = \HajjPlatform\Core\Database::getConnection();
        $stmt = $db->prepare("SELECT `value` FROM `settings` WHERE `key` = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        $val = $stmt->fetchColumn();
        if ($val !== false && $val !== null && $val !== '') {
            $cache[$key] = $val;
            return $val;
        }
    } catch (\Throwable $e) {
        // Fallback gracefully without throwing
    }

    $cache[$key] = $default;
    return $default;
}

/**
 * Returns canonical platform display name based on active or specified locale.
 */
function get_platform_name(?string $locale = null): string
{
    $loc = $locale ?? (\HajjPlatform\Lang\I18n::getLocale() ?? 'ar');
    return $loc === 'ar' 
        ? (string)get_site_setting('platform_name_ar', 'حجك')
        : (string)get_site_setting('platform_name_en', 'Hajjk');
}

/**
 * Returns canonical platform descriptor based on locale.
 */
function get_platform_descriptor(?string $locale = null): string
{
    $loc = $locale ?? (\HajjPlatform\Lang\I18n::getLocale() ?? 'ar');
    return $loc === 'ar' 
        ? (string)get_site_setting('platform_short_description_ar', 'منصة مستقلة لاكتشاف ومقارنة حملات الحج')
        : (string)get_site_setting('platform_short_description_en', 'Independent platform for discovering and comparing Hajj campaigns');
}

/**
 * Returns primary platform logo path/URL, or null if using default vector brand mark.
 */
function get_platform_logo_url(): ?string
{
    $val = get_site_setting('platform_logo_url');
    return !empty($val) ? (string)$val : null;
}

/**
 * Returns compact brand icon path/URL, or null if using default Kaaba vector icon.
 */
function get_platform_icon_url(): ?string
{
    $val = get_site_setting('platform_icon_url');
    return !empty($val) ? (string)$val : null;
}

/**
 * Returns browser favicon asset path/URL.
 */
function get_platform_favicon_url(): ?string
{
    $val = get_site_setting('platform_favicon_url');
    return !empty($val) ? (string)$val : null;
}

/**
 * Canonical Hero slide image URL resolver.
 * Handles relative paths (e.g. images/hero/..., website/uploads/site/...) and full URLs safely.
 */
function get_hero_slide_image_url(?string $path): string
{
    if (empty($path)) {
        return base_url('website/images/hero/slide_kaaba.jpg');
    }

    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
        return $path;
    }

    $trimmed = ltrim($path, '/\\');
    if (str_starts_with($trimmed, 'website/')) {
        return base_url($trimmed);
    }

    return base_url('website/' . $trimmed);
}

/**
 * Returns current operational Gregorian Hajj season year (e.g. 2027).
 */
function get_current_hajj_season(): int
{
    $val = get_site_setting('current_hajj_season', 2027);
    return (int)$val;
}

/**
 * Returns current operational Hijri Hajj season year (e.g. 1448هـ).
 */
function get_current_hajj_season_hijri(): string
{
    return (string)get_site_setting('current_hajj_season_hijri', '1448هـ');
}

/**
 * Returns formatted bilingual combined Hajj season badge.
 */
function get_current_hajj_season_badge(?string $locale = null): string
{
    $loc = $locale ?? (\HajjPlatform\Lang\I18n::getLocale() ?? 'ar');
    $gregorian = get_current_hajj_season();
    $hijri = get_current_hajj_season_hijri();

    return $loc === 'ar'
        ? "موسم حج {$hijri} - {$gregorian}م"
        : "Hajj Season {$hijri} - {$gregorian}G";
}

/**
 * Canonical Feature Flag: Campaign Representative Submissions Intake.
 */
function is_campaign_submission_enabled(): bool
{
    return (string)get_site_setting('campaign_submission_enabled', '1') === '1';
}

/**
 * Canonical Feature Flag: Pilgrim Saved Favorites & Bookmarks.
 */
function is_favorites_enabled(): bool
{
    return (string)get_site_setting('favorites_enabled', '1') === '1';
}

/**
 * Canonical Feature Flag: Authentic Reviews & Ratings Engine.
 */
function is_reviews_enabled(): bool
{
    return (string)get_site_setting('reviews_enabled', '0') === '1';
}

/**
 * Canonical System Status: Scheduled Maintenance Mode Toggle.
 */
function is_maintenance_mode_enabled(): bool
{
    return (string)get_site_setting('maintenance_mode_enabled', '0') === '1';
}

/**
 * Returns localized maintenance message for display during maintenance mode.
 */
function get_maintenance_message(?string $locale = null): string
{
    $loc = $locale ?? (\HajjPlatform\Lang\I18n::getLocale() ?? 'ar');
    return $loc === 'ar'
        ? (string)get_site_setting('maintenance_message_ar', 'المنصة قيد الصيانة المجدولة حاليًا. نعود إليكم قريبًا بإذن الله.')
        : (string)get_site_setting('maintenance_message_en', 'The platform is currently undergoing scheduled maintenance. We will be back shortly.');
}