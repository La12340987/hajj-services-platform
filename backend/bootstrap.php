<?php
declare(strict_types=1);

// Locate canonical Composer autoloader
$vendorAutoload = dirname(__DIR__) . '/vendor/autoload.php';

if (!file_exists($vendorAutoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    die("Composer autoloader not found at: {$vendorAutoload}\nPlease run 'composer install' or 'composer dump-autoload' in the project root.");
}

require_once $vendorAutoload;
require_once __DIR__ . '/helpers/auth.php';

// 1. Initialize Error and Exception Handling
\HajjPlatform\Core\ExceptionHandler::register();

// 2. Initialize Secure Session
\HajjPlatform\Core\Session::start();

// 3. Initialize Localization (Arabic RTL / English LTR)
\HajjPlatform\Lang\I18n::init();
