<?php
declare(strict_types=1);

// Database-driven canonical season accessor with fallback
$canonicalSeason = function_exists('get_current_hajj_season')
    ? get_current_hajj_season()
    : (int)(getenv('CURRENT_HAJJ_SEASON') ?: 2027);

return [
    'name' => getenv('APP_NAME') ?: 'منصة خدمات الحج المتكاملة',
    'env' => getenv('APP_ENV') ?: 'local',
    'debug' => filter_var(getenv('APP_DEBUG') ?: true, FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim(getenv('APP_URL') ?: 'http://localhost/hajj-services-platform', '/'),
    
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
