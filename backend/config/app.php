<?php
declare(strict_types=1);

// Database-driven canonical season accessor with fallback
$canonicalSeason = function_exists('get_current_hajj_season')
    ? get_current_hajj_season()
    : (int)(getenv('CURRENT_HAJJ_SEASON') ?: 2027);

$appEnv = getenv('APP_ENV') ?: 'local';
$rawDebug = getenv('APP_DEBUG');
$isDebug = $rawDebug !== false
    ? filter_var($rawDebug, FILTER_VALIDATE_BOOLEAN)
    : ($appEnv !== 'production');

$rawAllowedOrigins = getenv('CORS_ALLOWED_ORIGINS');
$allowedOrigins = ($rawAllowedOrigins !== false && trim($rawAllowedOrigins) !== '')
    ? array_values(array_filter(array_map('trim', explode(',', $rawAllowedOrigins))))
    : ($appEnv === 'production'
        ? ['https://hajjk.online', 'https://www.hajjk.online']
        : ['*']);

return [
    'name' => getenv('APP_NAME') ?: 'منصة خدمات الحج المتكاملة',
    'env' => $appEnv,
    'is_production' => ($appEnv === 'production'),
    'debug' => $isDebug,
    'url' => rtrim(getenv('APP_URL') ?: ($appEnv === 'production' ? 'https://hajjk.online' : 'http://localhost/hajj-services-platform'), '/'),
    'allowed_origins' => $allowedOrigins,

    // Canonical Hajj Season from database settings (settings table: current_hajj_season)
    'current_season' => $canonicalSeason,

    // Supported locales
    'default_locale' => getenv('DEFAULT_LOCALE') ?: 'ar',
    'supported_locales' => ['ar', 'en'],

    // Security headers (Adjustment #2: No deprecated X-XSS-Protection)
    'security_headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin'
    ]
];
