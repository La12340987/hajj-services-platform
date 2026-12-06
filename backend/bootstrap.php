<?php
declare(strict_types=1);

// 0. Lightweight .env loader (does not overwrite real server/OS environment variables)
(static function (): void {
    $envFile = dirname(__DIR__) . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $name = trim(substr($trimmed, 0, $eqPos));
        $value = trim(substr($trimmed, $eqPos + 1));
        if ($name === '') {
            continue;
        }

        // Strip matching single or double quotes
        $len = strlen($value);
        if ($len >= 2 && (
            ($value[0] === '"' && $value[$len - 1] === '"') ||
            ($value[0] === "'" && $value[$len - 1] === "'")
        )) {
            $value = substr($value, 1, -1);
        }

        if (getenv($name) === false && !array_key_exists($name, $_ENV)) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
})();

// Locate canonical Composer autoloader
$vendorAutoload = dirname(__DIR__) . '/vendor/autoload.php';

if (!file_exists($vendorAutoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    die("Composer autoloader not found at: {$vendorAutoload}\nPlease run 'composer install' or 'composer dump-autoload' in the project root.");
}

require_once $vendorAutoload;
require_once __DIR__ . '/helpers/auth.php';

// 0b. Production-safe PHP error visibility & file logging
(static function (): void {
    $appEnv = getenv('APP_ENV') ?: 'local';
    $rawDebug = getenv('APP_DEBUG');
    $isDebug = $rawDebug !== false
        ? filter_var($rawDebug, FILTER_VALIDATE_BOOLEAN)
        : ($appEnv !== 'production');

    if ($appEnv === 'production' || !$isDebug) {
        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');
        @ini_set('log_errors', '1');
        $logDir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        if (is_dir($logDir) && is_writable($logDir)) {
            @ini_set('error_log', $logDir . '/php-errors.log');
        }
    } else {
        @ini_set('display_errors', '1');
        @ini_set('log_errors', '1');
    }
})();

// 1. Initialize Error and Exception Handling
\HajjPlatform\Core\ExceptionHandler::register();

// 2. Initialize Secure Session
\HajjPlatform\Core\Session::start();

// 3. Initialize Localization (Arabic RTL / English LTR)
\HajjPlatform\Lang\I18n::init();
