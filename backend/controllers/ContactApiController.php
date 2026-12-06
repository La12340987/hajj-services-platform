<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Core\Database;
use PDO;

class ContactApiController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * POST /api/v1/contact
     */
    public function submit(Request $request): Response
    {
        $name        = trim(strip_tags((string)($request->get('name') ?? '')));
        $email       = strtolower(trim((string)($request->get('email') ?? '')));
        $phone       = trim(strip_tags((string)($request->get('phone') ?? '')));
        $messageType = trim(strip_tags((string)($request->get('message_type') ?? 'general')));
        $subject     = trim(strip_tags((string)($request->get('subject') ?? '')));
        $message     = trim(strip_tags((string)($request->get('message') ?? '')));

        if ($messageType === '') {
            $messageType = 'general';
        }

        $errors = [];

        // 1. Validation
        if ($name === '') {
            $errors['name'] = ['Name is required'];
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = ['Name must be between 2 and 100 characters'];
        }

        if ($email === '') {
            $errors['email'] = ['Email is required'];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = ['Please enter a valid email address'];
        }

        if ($phone !== '' && !preg_match('/^(\+?[0-9]{9,18}|05[0-9]{8})$/', str_replace([' ', '-', '(', ')'], '', $phone))) {
            $errors['phone'] = ['Please enter a valid phone number'];
        }

        if ($subject === '') {
            $errors['subject'] = ['Subject is required'];
        } elseif (mb_strlen($subject) < 3 || mb_strlen($subject) > 200) {
            $errors['subject'] = ['Subject must be between 3 and 200 characters'];
        }

        if ($message === '') {
            $errors['message'] = ['Message content is required'];
        } elseif (mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
            $errors['message'] = ['Message must be between 10 and 3000 characters'];
        }

        if (!empty($errors)) {
            return json_error('Contact submission validation failed', 422, $errors);
        }

        $ip = $request->getClientIp();

        // 2. Abuse / Rate-limiting protection: max 5 submissions per IP in 10 minutes
        $rateStmt = $this->db->prepare("
            SELECT COUNT(*) FROM contact_messages 
            WHERE ip_address = :ip 
              AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
        ");
        $rateStmt->execute([':ip' => $ip]);
        if ((int)$rateStmt->fetchColumn() >= 5) {
            return json_error('Too many requests. Please wait a few minutes before sending another inquiry.', 429);
        }

        // 3. Persistence
        $userId = $request->getUserId();
        $stmt = $this->db->prepare("
            INSERT INTO contact_messages 
                (user_id, name, email, phone, message_type, subject, message, ip_address, user_agent, status, created_at, updated_at)
            VALUES 
                (:user_id, :name, :email, :phone, :message_type, :subject, :message, :ip, :ua, 'new', NOW(), NOW())
        ");
        $stmt->execute([
            ':user_id'      => $userId,
            ':name'         => $name,
            ':email'        => $email,
            ':phone'        => $phone ?: null,
            ':message_type' => $messageType,
            ':subject'      => $subject,
            ':message'      => $message,
            ':ip'           => $ip,
            ':ua'           => mb_substr($request->getUserAgent(), 0, 255),
        ]);

        $messageId = (int)$this->db->lastInsertId();

        // 4. Real Event-Driven Notification for General Administrators
        try {
            require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
            $notifRepo = new \HajjPlatform\Repositories\NotificationRepository($this->db);
            $locale = \HajjPlatform\Lang\I18n::getLocale();
            $notifTitle = ($locale === 'ar') ? 'رسالة جديدة من صفحة تواصل معنا' : 'New Contact Us Message';
            $notifMsg = ($locale === 'ar')
                ? "أرسل {$name} استفساراً بعنوان \"{$subject}\"."
                : "{$name} sent an inquiry titled \"{$subject}\".";
            $notifRepo->notifyAdmins(
                'contact_message_received',
                $notifTitle,
                $notifMsg,
                'website/admin/messages/view.php?id=' . $messageId,
                'contact_messages',
                $messageId,
                $userId
            );
        } catch (\Throwable $ne) {
            error_log('Contact notification dispatch failed: ' . $ne->getMessage());
        }

        return json_success([
            'id'         => $messageId,
            'status'     => 'received',
            'created_at' => date('c'),
        ], 'Your message has been sent successfully. The Hajjk platform team will review your inquiry.', 201);
    }
}

