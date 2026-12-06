<?php
declare(strict_types=1);

namespace HajjPlatform\Core;

use Throwable;
use ErrorException;

class ExceptionHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handleException']);
    }

    public static function handleException(Throwable $e): void
    {
        error_log(sprintf(
            '[Hajjk Exception] %s: %s in %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));

        $config = require dirname(__DIR__) . '/config/app.php';
        $isDebug = !empty($config['debug']) && empty($config['is_production']);
        $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
        $statusCode = 500;

        if (!headers_sent()) {
            http_response_code($statusCode);
            foreach ($config['security_headers'] as $h => $v) {
                header("{$h}: {$v}");
            }
            if ($isApi) {
                header('Content-Type: application/json; charset=utf-8');
            }
        }

        if ($isApi) {
            $response = [
                'success' => false,
                'message' => $isDebug ? $e->getMessage() : 'An internal server error occurred',
                'meta' => [
                    'code' => $e->getCode(),
                    'timestamp' => date('c')
                ]
            ];
            if ($isDebug) {
                $response['debug'] = [
                    'type' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => explode(PHP_EOL, $e->getTraceAsString())
                ];
            }
            echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        // Friendly HTML view for website routes
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8">';
        echo '<title>خطأ في النظام</title>';
        echo '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#0f172a;color:#f8fafc;padding:3rem;line-height:1.6;margin:0;}';
        echo '.card{max-width:700px;margin:auto;background:#1e293b;padding:2rem;border-radius:12px;border:1px solid #334155;}';
        echo 'h1{color:#f87171;margin-top:0;}pre{background:#0f172a;padding:1rem;border-radius:8px;overflow:auto;font-size:0.85rem;color:#cbd5e1;}</style>';
        echo '</head><body><div class="card">';
        echo '<h1>حدث خطأ في النظام</h1>';
        echo '<p>' . htmlspecialchars($isDebug ? $e->getMessage() : 'عذراً، حدث خطأ غير متوقع. يرجى المحاولة لاحقاً.') . '</p>';
        if ($isDebug) {
            echo '<pre>' . htmlspecialchars($e->getFile() . ':' . $e->getLine() . PHP_EOL . $e->getTraceAsString()) . '</pre>';
        }
        echo '</div></body></html>';
        exit;
    }
}
