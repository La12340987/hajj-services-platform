<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

use HajjPlatform\Core\Database;

$pageTitle = __('contact.title');
$locale = \HajjPlatform\Lang\I18n::getLocale() ?? 'ar';
$isRtl = ($locale === 'ar');

$errors = [];
$submitted = false;

// Anti-spam & Rate-limiting settings
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

// Handle PRG (Post-Redirect-Get) success notice
if (isset($_GET['sent']) && $_GET['sent'] === '1') {
    $submitted = true;
}

// Preserve old input
$formData = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'message_type' => '',
    'subject' => '',
    'message' => '',
    'privacy_consent' => 0
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF validation
    $csrfToken = (string)($_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        $errors['csrf'] = __('contact.err_csrf');
    }

    // 2. Anti-spam honeypot check (field named "hp_website_contact" that must remain blank)
    $honeypot = trim((string)($_POST['hp_website_contact'] ?? ''));
    if ($honeypot !== '') {
        // Silently treat as spam bot, redirect back as if success without saving
        redirect(base_url('website/contact/index.php?sent=1'));
    }

    // 3. Extract & sanitize input
    $name = trim(strip_tags((string)($_POST['name'] ?? '')));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim(strip_tags((string)($_POST['phone'] ?? '')));
    $messageType = trim(strip_tags((string)($_POST['message_type'] ?? '')));
    $subject = trim(strip_tags((string)($_POST['subject'] ?? '')));
    $message = trim(strip_tags((string)($_POST['message'] ?? '')));
    $privacyConsent = isset($_POST['privacy_consent']) && (int)$_POST['privacy_consent'] === 1;

    $formData = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'message_type' => $messageType,
        'subject' => $subject,
        'message' => $message,
        'privacy_consent' => $privacyConsent ? 1 : 0
    ];

    // 4. Validation
    if ($name === '') {
        $errors['name'] = __('contact.err_name_required');
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = __('contact.err_name_length');
    }

    if ($email === '') {
        $errors['email'] = __('contact.err_email_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors['email'] = __('contact.err_email_invalid');
    }

    if ($phone !== '' && !preg_match('/^(\+?[0-9]{9,18}|05[0-9]{8})$/', str_replace([' ', '-', '(', ')'], '', $phone))) {
        $errors['phone'] = __('contact.err_phone_invalid');
    }

    $validTypes = ['general', 'campaign', 'technical', 'suggestion', 'complaint', 'other'];
    if ($messageType === '' || !in_array($messageType, $validTypes, true)) {
        $errors['message_type'] = __('contact.err_type_required');
    }

    if ($subject === '') {
        $errors['subject'] = __('contact.err_subject_required');
    } elseif (mb_strlen($subject) < 3 || mb_strlen($subject) > 200) {
        $errors['subject'] = __('contact.err_subject_length');
    }

    if ($message === '') {
        $errors['message'] = __('contact.err_message_required');
    } elseif (mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
        $errors['message'] = __('contact.err_message_length');
    }

    if (!$privacyConsent) {
        $errors['privacy_consent'] = __('contact.err_privacy_required');
    }

    // 5. Rate limiting check: max 5 messages per IP in 10 minutes
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $rateStmt = $pdo->prepare("
                SELECT COUNT(*) FROM contact_messages
                WHERE ip_address = :ip AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
            ");
            $rateStmt->execute([':ip' => $ip]);
            if ((int)$rateStmt->fetchColumn() >= 5) {
                $errors['rate_limit'] = __('contact.err_rate_limit');
            }
        } catch (\Throwable) {
            // Ignore DB count check failure here
        }
    }

    // 6. Persistence & PRG Redirect
    if (empty($errors)) {
        try {
            $pdo = Database::getConnection();
            $userId = auth()['id'] ?? null;
            $userAgent = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (
                    user_id, name, email, phone, message_type, subject, message,
                    ip_address, user_agent, status, created_at, updated_at
                ) VALUES (
                    :user_id, :name, :email, :phone, :message_type, :subject, :message,
                    :ip_address, :user_agent, 'new', NOW(), NOW()
                )
            ");
            $stmt->execute([
                ':user_id' => $userId,
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null,
                ':message_type' => $messageType,
                ':subject' => $subject,
                ':message' => $message,
                ':ip_address' => $ip,
                ':user_agent' => $userAgent
            ]);

            $msgId = (int)$pdo->lastInsertId();

            // Real Event-Driven Notification for General Administrators
            try {
                require_once dirname(__DIR__, 2) . '/backend/repositories/NotificationRepository.php';
                $notifRepo = new \HajjPlatform\Repositories\NotificationRepository($pdo);
                $notifTitle = ($locale === 'ar') ? 'رسالة جديدة من صفحة تواصل معنا' : 'New Contact Us Message';
                $notifMsg = ($locale === 'ar') 
                    ? "أرسل {$name} استفساراً بعنوان \"{$subject}\"." 
                    : "{$name} sent an inquiry titled \"{$subject}\".";
                $notifRepo->notifyAdmins(
                    'contact_message_received',
                    $notifTitle,
                    $notifMsg,
                    'website/admin/messages/view.php?id=' . $msgId,
                    'contact_messages',
                    $msgId,
                    $userId
                );
            } catch (\Throwable $ne) {
                error_log('Contact notification dispatch failed: ' . $ne->getMessage());
            }

            // PRG Safe Redirect to prevent duplicate submission on refresh
            redirect(base_url('website/contact/index.php?sent=1'));
        } catch (\Throwable $e) {
            error_log('Contact form error: ' . $e->getMessage());
            $errors['general'] = __('contact.err_general');
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
/* Scoped Styles for Public Contact Page */
.contact-page-wrapper {
    max-width: 840px;
    margin: 0 auto;
    padding: 2rem 1.25rem 4.5rem;
}

.contact-hero-section {
    text-align: center;
    max-width: 680px;
    margin: 0 auto 2.25rem;
}

.contact-hero-section .contact-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.35rem 0.95rem;
    font-size: 0.85rem;
    font-weight: 700;
    border-radius: 9999px;
    background: rgba(197, 160, 89, 0.15);
    color: var(--color-gold-dark, #9E7B35);
    border: 1px solid var(--border-gold, rgba(197, 160, 89, 0.4));
    margin-bottom: 0.85rem;
}

[data-theme="dark"] .contact-hero-section .contact-badge {
    background: rgba(197, 160, 89, 0.2);
    color: var(--color-gold-light, #DFCA8E);
}

.contact-hero-title {
    font-size: 2.15rem;
    font-weight: 800;
    color: var(--color-primary, #184734);
    margin: 0 0 0.75rem;
    line-height: 1.3;
}

[data-theme="dark"] .contact-hero-title {
    color: var(--text-primary, #f8fafc);
}

.contact-hero-subtitle {
    font-size: 1.05rem;
    color: var(--text-muted, #5E726A);
    line-height: 1.65;
    margin: 0;
}

/* Centered Form Card */
.contact-card {
    background: var(--card-bg, #ffffff);
    border: 1px solid var(--border-color, #E6DECE);
    border-radius: var(--radius-xl, 16px);
    box-shadow: 0 4px 20px -2px rgba(24, 71, 52, 0.05), 0 2px 6px -1px rgba(0, 0, 0, 0.03);
    padding: 2.5rem;
    position: relative;
    overflow: hidden;
}

[data-theme="dark"] .contact-card {
    background: var(--card-bg, #1e293b);
    border-color: rgba(255, 255, 255, 0.08);
    box-shadow: 0 6px 24px rgba(0, 0, 0, 0.25);
}

.contact-card-header {
    margin-bottom: 1.75rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid var(--border-light, #F0EAE0);
}

[data-theme="dark"] .contact-card-header {
    border-bottom-color: rgba(255, 255, 255, 0.08);
}

.contact-card-title {
    font-size: 1.3rem;
    font-weight: 800;
    color: var(--color-primary, #184734);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.55rem;
}

[data-theme="dark"] .contact-card-title {
    color: var(--text-primary, #f8fafc);
}

/* Form Layout Grids & Fields */
.contact-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
    margin-bottom: 1.25rem;
}

.contact-field-group {
    margin-bottom: 1.25rem;
}

.contact-label {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--text-main, #14231E);
    margin-bottom: 0.45rem;
}

[data-theme="dark"] .contact-label {
    color: #e2e8f0;
}

.contact-label .req-star {
    color: #ef4444;
    font-weight: 800;
}

.contact-label .opt-tag {
    font-size: 0.76rem;
    font-weight: 500;
    color: var(--text-muted, #788C84);
    margin-inline-start: 0.35rem;
}

.contact-input,
.contact-select,
.contact-textarea {
    width: 100%;
    box-sizing: border-box;
    font-family: inherit;
    font-size: 0.95rem;
    color: var(--text-main, #14231E);
    background-color: var(--surface-bg, #FAF8F3);
    border: 1.5px solid var(--border-color, #E6DECE);
    border-radius: 10px;
    padding: 0.75rem 1rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
}

[data-theme="dark"] .contact-input,
[data-theme="dark"] .contact-select,
[data-theme="dark"] .contact-textarea {
    color: #f1f5f9;
    background-color: rgba(255, 255, 255, 0.04);
    border-color: rgba(255, 255, 255, 0.12);
}

.contact-input,
.contact-select {
    height: 48px;
}

.contact-textarea {
    min-height: 130px;
    resize: vertical;
    line-height: 1.6;
}

.contact-input:focus,
.contact-select:focus,
.contact-textarea:focus {
    outline: none;
    border-color: var(--color-primary, #184734);
    background-color: #ffffff;
    box-shadow: 0 0 0 3.5px rgba(24, 71, 52, 0.12);
}

[data-theme="dark"] .contact-input:focus,
[data-theme="dark"] .contact-select:focus,
[data-theme="dark"] .contact-textarea:focus {
    border-color: var(--color-primary-light, #348E67);
    background-color: rgba(255, 255, 255, 0.07);
    box-shadow: 0 0 0 3.5px rgba(52, 142, 103, 0.25);
}

.contact-input.is-invalid,
.contact-select.is-invalid,
.contact-textarea.is-invalid {
    border-color: #ef4444 !important;
    background-color: rgba(239, 68, 68, 0.02) !important;
}

.contact-field-error {
    color: #ef4444;
    font-size: 0.78rem;
    font-weight: 600;
    margin-top: 0.35rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

/* Privacy Consent */
.contact-consent-box {
    margin-bottom: 1.75rem;
    padding: 0.85rem 1rem;
    background: var(--bg-accent, rgba(24, 71, 52, 0.03));
    border-radius: 10px;
    border: 1px solid var(--border-light, #F0EAE0);
}

[data-theme="dark"] .contact-consent-box {
    background: rgba(255, 255, 255, 0.02);
    border-color: rgba(255, 255, 255, 0.06);
}

.contact-consent-label {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    cursor: pointer;
    font-size: 0.88rem;
    line-height: 1.55;
    color: var(--text-main, #14231E);
    user-select: none;
    margin: 0;
}

[data-theme="dark"] .contact-consent-label {
    color: #cbd5e1;
}

.contact-consent-input {
    width: 19px;
    height: 19px;
    margin-top: 0.15rem;
    accent-color: var(--color-primary, #184734);
    flex-shrink: 0;
    cursor: pointer;
}

/* Submit Button */
.contact-submit-btn {
    width: 100%;
    height: 50px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    font-size: 1.05rem;
    font-weight: 700;
    border-radius: 10px;
    cursor: pointer;
    background: var(--color-primary, #184734);
    color: #ffffff;
    border: none;
    transition: background-color 0.2s ease, transform 0.1s ease, box-shadow 0.2s ease;
    box-shadow: 0 3px 12px rgba(24, 71, 52, 0.25);
}

.contact-submit-btn:hover {
    background: var(--color-primary-dark, #0F3124);
    box-shadow: 0 5px 16px rgba(24, 71, 52, 0.35);
}

.contact-submit-btn:active {
    transform: translateY(1px);
}

[data-theme="dark"] .contact-submit-btn {
    background: var(--color-primary, #348E67);
    color: #ffffff;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
}

[data-theme="dark"] .contact-submit-btn:hover {
    background: var(--color-primary-light, #4CA880);
}

/* Responsive Rules */
@media (max-width: 768px) {
    .contact-page-wrapper {
        padding: 1.25rem 0.85rem 3.5rem;
    }
    .contact-card {
        padding: 1.5rem 1.15rem;
        border-radius: 12px;
    }
    .contact-hero-title {
        font-size: 1.65rem;
    }
    .contact-hero-subtitle {
        font-size: 0.95rem;
    }
    .contact-grid-2 {
        grid-template-columns: 1fr;
        gap: 0;
    }
    .contact-field-group {
        margin-bottom: 1.15rem;
    }
}
</style>

<div class="contact-page-wrapper">
    <!-- Breadcrumb -->
    <nav class="breadcrumb-nav" aria-label="Breadcrumb" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; color: var(--text-muted);">
        <a href="<?= base_url('website/index.php') ?>" style="color: var(--color-primary); text-decoration: none;"><?= e(__('nav.home')) ?></a>
        <span aria-hidden="true" style="color: var(--border-gold);">/</span>
        <span aria-current="page" style="font-weight: 700; color: var(--text-primary);"><?= e(__('contact.breadcrumb')) ?></span>
    </nav>

    <!-- Page Header Hero (Centered) -->
    <header class="contact-hero-section">
        <div class="contact-badge">
            <?= icon('mail', 'icon-xs') ?>
            <span><?= e(__('contact.title')) ?></span>
        </div>
        <h1 class="contact-hero-title"><?= e(__('contact.title')) ?></h1>
        <p class="contact-hero-subtitle"><?= e(__('contact.subtitle')) ?></p>
    </header>

    <!-- Main Centered Form Card -->
    <div class="contact-card">
        <?php if ($submitted): ?>
            <!-- Success State -->
            <div style="text-align: center; padding: 2rem 1rem;">
                <div style="width: 68px; height: 68px; border-radius: 50%; background: rgba(24, 71, 52, 0.1); color: var(--color-primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                    <?= icon('check', 'icon-md') ?>
                </div>
                <h2 style="font-size: 1.6rem; font-weight: 800; color: var(--color-primary); margin-bottom: 0.75rem;">
                    <?= e(__('contact.success_title')) ?>
                </h2>
                <p style="font-size: 0.98rem; color: var(--text-muted); line-height: 1.7; max-width: 520px; margin: 0 auto 2rem;">
                    <?= e(__('contact.success_desc')) ?>
                </p>
                <a href="<?= base_url('website/contact/index.php') ?>" class="btn btn-primary btn-md" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.65rem 1.5rem; border-radius: 10px;">
                    <?= icon('refresh', 'icon-xs') ?>
                    <span><?= e(__('contact.send_another')) ?></span>
                </a>
            </div>
        <?php else: ?>
            <div class="contact-card-header">
                <h2 class="contact-card-title">
                    <?= icon('message-square', 'icon-sm') ?>
                    <span><?= e(__('contact.form_heading')) ?></span>
                </h2>
            </div>

            <?php if (!empty($errors['csrf'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.5rem;"><?= e($errors['csrf']) ?></div>
            <?php endif; ?>
            <?php if (!empty($errors['rate_limit'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.5rem;"><?= e($errors['rate_limit']) ?></div>
            <?php endif; ?>
            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.5rem;"><?= e($errors['general']) ?></div>
            <?php endif; ?>

            <form action="<?= base_url('website/contact/index.php') ?>" method="POST" novalidate>
                <?= csrf_field() ?>

                <!-- Anti-spam Honeypot (hidden from human users) -->
                <div style="display: none !important;" aria-hidden="true">
                    <label for="hp_website_contact">Leave this field empty</label>
                    <input type="text" name="hp_website_contact" id="hp_website_contact" tabindex="-1" autocomplete="off">
                </div>

                <!-- Row 1: Full Name + Email (2 columns desktop, 1 column mobile) -->
                <div class="contact-grid-2">
                    <div class="contact-field-group">
                        <label for="name" class="contact-label">
                            <span><?= e(__('contact.name_label')) ?></span>
                            <span class="req-star" aria-hidden="true">*</span>
                        </label>
                        <input type="text" name="name" id="name" class="contact-input <?= !empty($errors['name']) ? 'is-invalid' : '' ?>" value="<?= e($formData['name']) ?>" placeholder="<?= e(__('contact.name_placeholder')) ?>" required maxlength="100">
                        <?php if (!empty($errors['name'])): ?>
                            <div class="contact-field-error">
                                <?= icon('alert-circle', 'icon-xs') ?>
                                <span><?= e($errors['name']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="contact-field-group">
                        <label for="email" class="contact-label">
                            <span><?= e(__('contact.email_label')) ?></span>
                            <span class="req-star" aria-hidden="true">*</span>
                        </label>
                        <input type="email" name="email" id="email" class="contact-input <?= !empty($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($formData['email']) ?>" placeholder="<?= e(__('contact.email_placeholder')) ?>" required maxlength="150" dir="ltr">
                        <?php if (!empty($errors['email'])): ?>
                            <div class="contact-field-error">
                                <?= icon('alert-circle', 'icon-xs') ?>
                                <span><?= e($errors['email']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Row 2: Phone + Message Type (2 columns desktop, 1 column mobile) -->
                <div class="contact-grid-2">
                    <div class="contact-field-group">
                        <label for="phone" class="contact-label">
                            <span><?= e(__('contact.phone_label')) ?></span>
                            <span class="opt-tag"><?= $isRtl ? '(اختياري)' : '(Optional)' ?></span>
                        </label>
                        <input type="tel" name="phone" id="phone" class="contact-input <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($formData['phone']) ?>" placeholder="<?= e(__('contact.phone_placeholder')) ?>" maxlength="30" dir="ltr">
                        <?php if (!empty($errors['phone'])): ?>
                            <div class="contact-field-error">
                                <?= icon('alert-circle', 'icon-xs') ?>
                                <span><?= e($errors['phone']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="contact-field-group">
                        <label for="message_type" class="contact-label">
                            <span><?= e(__('contact.type_label')) ?></span>
                            <span class="req-star" aria-hidden="true">*</span>
                        </label>
                        <select name="message_type" id="message_type" class="contact-select <?= !empty($errors['message_type']) ? 'is-invalid' : '' ?>" required>
                            <option value=""><?= e(__('contact.type_select')) ?></option>
                            <option value="general" <?= $formData['message_type'] === 'general' ? 'selected' : '' ?>><?= e(__('contact.type_general')) ?></option>
                            <option value="campaign" <?= $formData['message_type'] === 'campaign' ? 'selected' : '' ?>><?= e(__('contact.type_campaign')) ?></option>
                            <option value="technical" <?= $formData['message_type'] === 'technical' ? 'selected' : '' ?>><?= e(__('contact.type_technical')) ?></option>
                            <option value="suggestion" <?= $formData['message_type'] === 'suggestion' ? 'selected' : '' ?>><?= e(__('contact.type_suggestion')) ?></option>
                            <option value="complaint" <?= $formData['message_type'] === 'complaint' ? 'selected' : '' ?>><?= e(__('contact.type_complaint')) ?></option>
                            <option value="other" <?= $formData['message_type'] === 'other' ? 'selected' : '' ?>><?= e(__('contact.type_other')) ?></option>
                        </select>
                        <?php if (!empty($errors['message_type'])): ?>
                            <div class="contact-field-error">
                                <?= icon('alert-circle', 'icon-xs') ?>
                                <span><?= e($errors['message_type']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Row 3: Subject (Full width) -->
                <div class="contact-field-group">
                    <label for="subject" class="contact-label">
                        <span><?= e(__('contact.subject_label')) ?></span>
                        <span class="req-star" aria-hidden="true">*</span>
                    </label>
                    <input type="text" name="subject" id="subject" class="contact-input <?= !empty($errors['subject']) ? 'is-invalid' : '' ?>" value="<?= e($formData['subject']) ?>" placeholder="<?= e(__('contact.subject_placeholder')) ?>" required maxlength="200">
                    <?php if (!empty($errors['subject'])): ?>
                        <div class="contact-field-error">
                            <?= icon('alert-circle', 'icon-xs') ?>
                            <span><?= e($errors['subject']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Row 4: Message (Full width) -->
                <div class="contact-field-group">
                    <label for="message" class="contact-label">
                        <span><?= e(__('contact.message_label')) ?></span>
                        <span class="req-star" aria-hidden="true">*</span>
                    </label>
                    <textarea name="message" id="message" rows="5" class="contact-textarea <?= !empty($errors['message']) ? 'is-invalid' : '' ?>" placeholder="<?= e(__('contact.message_placeholder')) ?>" required maxlength="3000"><?= e($formData['message']) ?></textarea>
                    <?php if (!empty($errors['message'])): ?>
                        <div class="contact-field-error">
                            <?= icon('alert-circle', 'icon-xs') ?>
                            <span><?= e($errors['message']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Row 5: Privacy Consent Checkbox (Full width) -->
                <div class="contact-consent-box">
                    <label class="contact-consent-label">
                        <input type="checkbox" name="privacy_consent" value="1" <?= $formData['privacy_consent'] ? 'checked' : '' ?> class="contact-consent-input" required>
                        <span>
                            <?= e(__('contact.privacy_consent')) ?>
                        </span>
                    </label>
                    <?php if (!empty($errors['privacy_consent'])): ?>
                        <div class="contact-field-error" style="margin-top: 0.45rem;">
                            <?= icon('alert-circle', 'icon-xs') ?>
                            <span><?= e($errors['privacy_consent']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Row 6: Submit Button (Full width) -->
                <button type="submit" class="contact-submit-btn">
                    <?= icon('send', 'icon-xs') ?>
                    <span><?= e(__('contact.submit_btn')) ?></span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
