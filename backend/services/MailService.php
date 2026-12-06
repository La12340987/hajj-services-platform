<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use Throwable;

/**
 * Lightweight Canonical Mail Delivery Service
 * - Uses existing PHP / environment mail configuration when available.
 * - Supports isolated local test capture ONLY when non-production AND
 *   HAJJK_MAIL_CAPTURE_FILE is explicitly set by local test harnesses.
 * - Never logs raw reset tokens to error logs or exposes them in API responses.
 */
class MailService
{
    /**
     * Attempt to dispatch a password reset email containing the canonical web reset link.
     *
     * @return array{dispatched: bool, driver: string}
     */
    public function sendPasswordResetLink(string $recipientEmail, string $resetUrl, string $locale = 'ar'): array
    {
        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $isProduction = !empty($appConfig['is_production']);

        $subject = $locale === 'ar'
            ? 'إعادة تعيين كلمة المرور — منصة حجك'
            : 'Password Reset Request — Hajjk Platform';

        $body = $locale === 'ar'
            ? "مرحباً،\n\nتلقينا طلباً لإعادة تعيين كلمة المرور لحسابك في منصة حجك.\nيرجى استخدام الرابط الآمن التالي خلال ساعتين (للاستخدام مرة واحدة فقط):\n{$resetUrl}\n\nإذا لم تطلب ذلك، يمكنك تجاهل هذه الرسالة بأمان.\n"
            : "Hello,\n\nWe received a request to reset the password for your Hajjk account.\nPlease use the secure link below within 2 hours (single-use only):\n{$resetUrl}\n\nIf you did not request this, you may safely ignore this message.\n";

        // Isolated local test capture sink (strictly disabled in production)
        $captureFile = getenv('HAJJK_MAIL_CAPTURE_FILE');
        if (!$isProduction && is_string($captureFile) && trim($captureFile) !== '') {
            try {
                $payload = [
                    'to'        => $recipientEmail,
                    'subject'   => $subject,
                    'body'      => $body,
                    'reset_url' => $resetUrl,
                    'sent_at'   => date('c'),
                ];
                $dir = dirname($captureFile);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0750, true);
                }
                file_put_contents(
                    $captureFile,
                    json_encode($payload, JSON_UNESCAPED_UNICODE) . PHP_EOL,
                    FILE_APPEND | LOCK_EX
                );
                return ['dispatched' => true, 'driver' => 'local_test_capture'];
            } catch (Throwable $e) {
                error_log('MailService local capture failed');
                return ['dispatched' => false, 'driver' => 'local_test_capture_error'];
            }
        }

        // Native mail transport (uses Hostinger / server configured sendmail/SMTP when present)
        $fromEmail = getenv('MAIL_FROM_ADDRESS') ?: ($isProduction ? 'no-reply@hajjk.online' : 'no-reply@localhost');
        $fromName = getenv('MAIL_FROM_NAME') ?: 'Hajjk Platform';

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'X-Auto-Response-Suppress: OOF, AutoReply',
        ];

        $sent = @mail($recipientEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
        return [
            'dispatched' => (bool)$sent,
            'driver'     => 'php_mail',
        ];
    }
}
