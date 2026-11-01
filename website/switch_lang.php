<?php
declare(strict_types=1);

/**
 * Direct Language Switch Handler (Task 2)
 * Switches locale immediately between Arabic and English without rendering an interstitial screen.
 * Safely preserves current route, parameters, session, and cookie, strictly preventing Open Redirects.
 */

require_once dirname(__DIR__) . '/backend/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;

$config = require dirname(__DIR__) . '/backend/config/app.php';
$supportedLocales = $config['supported_locales'] ?? ['ar', 'en'];

$currentLocale = I18n::getLocale();
$targetLocale = trim((string)($_GET['lang'] ?? ''));

// If target not provided or unsupported, cleanly toggle between 'ar' and 'en'
if (!in_array($targetLocale, $supportedLocales, true)) {
    $targetLocale = ($currentLocale === 'ar') ? 'en' : 'ar';
}

// 1. Update Session
Session::set('locale', $targetLocale);

// 2. Update Persistent Cookie (1 year)
setcookie('hajj_lang', $targetLocale, [
    'expires' => time() + (86400 * 365),
    'path' => '/',
    'samesite' => 'Lax',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'
]);

// 3. Update I18n runtime state
I18n::setLocale($targetLocale);

// 4. Determine Safe Return Destination
$rawRedirect = (string)($_GET['redirect'] ?? $_GET['return'] ?? $_SERVER['HTTP_REFERER'] ?? '');
$isAdminOrigin = str_contains($rawRedirect, '/admin') 
    || str_contains((string)($_SERVER['HTTP_REFERER'] ?? ''), '/admin')
    || (isset($_GET['admin']) && (string)$_GET['admin'] === '1');
$defaultFallback = $isAdminOrigin ? 'website/admin/index.php' : 'website/index.php';
$safeDestination = getSafeRedirectUrl($rawRedirect, $defaultFallback);

// 5. Cleanse any stale ?lang= parameter from the destination to avoid overriding the newly selected locale
$parsed = parse_url($safeDestination);
$path = $parsed['path'] ?? '';
$query = [];
if (!empty($parsed['query'])) {
    parse_str($parsed['query'], $query);
    unset($query['lang']);
    unset($query['admin']);
}

$queryString = http_build_query($query);
$finalUrl = $path . ($queryString !== '' ? '?' . $queryString : '');

if (empty($finalUrl) || $finalUrl === '/') {
    $finalUrl = base_url($defaultFallback);
} elseif (!str_starts_with($finalUrl, '/') && !preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $finalUrl)) {
    $finalUrl = base_url($finalUrl);
}

redirect($finalUrl);
