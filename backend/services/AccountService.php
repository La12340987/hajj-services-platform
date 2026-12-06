<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\UserRepository;

class AccountService
{
    protected UserRepository $userRepo;

    public function __construct(?UserRepository $userRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    /**
     * Get fresh user record by user ID
     */
    public function getUser(int $userId): ?array
    {
        return $this->userRepo->findById($userId);
    }

    /**
     * Update personal info (full_name, email, phone) with validation and audit logging
     */
    public function updatePersonalInfo(int $userId, array $data): array
    {
        $currentUser = $this->userRepo->findById($userId);
        if (!$currentUser) {
            return ['success' => false, 'error' => __('auth.err_user_not_found') ?? 'المستخدم غير موجود'];
        }

        $fullName    = trim((string)($data['full_name'] ?? ''));
        $email       = strtolower(trim((string)($data['email'] ?? '')));
        $phone       = trim((string)($data['phone'] ?? ''));
        $nationality = array_key_exists('nationality', $data) ? trim((string)$data['nationality']) : ($currentUser['nationality'] ?? null);
        $nationalId  = array_key_exists('national_id', $data) ? trim((string)$data['national_id']) : ($currentUser['national_id'] ?? null);

        $errors = [];

        // 1. Full name validation
        if ($fullName === '') {
            $errors['full_name'] = __('auth.err_name_required') ?? 'الاسم الكامل مطلوب';
        } elseif (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
            $errors['full_name'] = __('auth.err_name_length') ?? 'يجب أن يكون الاسم بين 3 و 100 حرف';
        }

        // 2. Email validation
        if ($email === '') {
            $errors['email'] = __('auth.err_email_required') ?? 'البريد الإلكتروني مطلوب';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('auth.err_email_invalid') ?? 'البريد الإلكتروني غير صالح';
        } elseif ($this->userRepo->emailExists($email, $userId)) {
            $errors['email'] = __('auth.err_email_taken') ?? 'البريد الإلكتروني مستخدم بالفعل';
        }

        // 3. Phone validation
        if ($phone === '') {
            $errors['phone'] = __('auth.err_phone_required') ?? 'رقم الهاتف مطلوب';
        } elseif (!preg_match('/^(\+?[0-9]{9,15}|05[0-9]{8})$/', str_replace([' ', '-', '(', ')'], '', $phone))) {
            $errors['phone'] = __('auth.err_phone_invalid') ?? 'رقم الهاتف غير صالح';
        } elseif ($this->userRepo->phoneExists($phone, $userId)) {
            $errors['phone'] = __('auth.err_phone_taken') ?? 'رقم الهاتف مستخدم بالفعل';
        }

        // 4. Nationality validation (optional, max 80 chars)
        if ($nationality !== null && $nationality !== '' && mb_strlen($nationality) > 80) {
            $errors['nationality'] = 'يجب ألا تتجاوز الجنسية 80 حرفاً.';
        }

        // 5. National ID / Iqama validation (optional, between 5 and 50 characters, unique)
        if ($nationalId !== null && $nationalId !== '') {
            if (mb_strlen($nationalId) < 5 || mb_strlen($nationalId) > 50) {
                $errors['national_id'] = 'رقم الهوية أو الإقامة يجب أن يكون بين 5 و 50 حرفاً.';
            } elseif ($this->userRepo->nationalIdExists($nationalId, $userId)) {
                $errors['national_id'] = 'رقم الهوية أو الإقامة مسجل بالفعل لمستخدم آخر.';
            }
        } else {
            $nationalId = null;
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check if anything actually changed
        $hasChanges = (
            $currentUser['full_name'] !== $fullName ||
            strtolower((string)$currentUser['email']) !== $email ||
            $currentUser['phone'] !== $phone ||
            (string)($currentUser['nationality'] ?? '') !== (string)($nationality ?? '') ||
            (string)($currentUser['national_id'] ?? '') !== (string)($nationalId ?? '')
        );

        if (!$hasChanges) {
            return ['success' => true, 'message' => 'تم حفظ المعلومات دون تغيير.'];
        }

        $oldValues = [
            'full_name'   => $currentUser['full_name'],
            'email'       => $currentUser['email'],
            'phone'       => $currentUser['phone'],
            'nationality' => $currentUser['nationality'] ?? null,
            'national_id' => $currentUser['national_id'] ?? null,
        ];

        $newValues = [
            'full_name'   => $fullName,
            'email'       => $email,
            'phone'       => $phone,
            'nationality' => $nationality !== '' ? $nationality : null,
            'national_id' => $nationalId,
        ];

        $updated = $this->userRepo->updateProfile(
            $userId,
            $fullName,
            $email,
            $phone,
            $nationality !== '' ? $nationality : null,
            $nationalId
        );
        if (!$updated) {
            return ['success' => false, 'error' => 'حدث خطأ أثناء حفظ المعلومات الشخصية.'];
        }

        // Immutable audit log
        $this->userRepo->logAudit($userId, 'profile_updated', 'users', $userId, $oldValues, $newValues);

        return ['success' => true, 'message' => 'تم تحديث معلوماتك الشخصية بنجاح.'];
    }

    /**
     * Upload and update user profile avatar photo
     */
    public function updateProfilePhoto(int $userId, array $file): array
    {
        $currentUser = $this->userRepo->findById($userId);
        if (!$currentUser) {
            return ['success' => false, 'error' => 'المستخدم غير موجود'];
        }

        if (empty($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'فشل في رفع ملف الصورة.'];
        }

        // 1. Max size check (2MB)
        $maxBytes = 2 * 1024 * 1024;
        if (($file['size'] ?? 0) > $maxBytes) {
            return ['success' => false, 'error' => 'الحد الأقصى لحجم الصورة هو 2 ميجابايت.'];
        }

        // 2. Extension check
        $originalName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExtensions, true)) {
            return ['success' => false, 'error' => 'نوع الملف غير مدعوم. الصيغ المدعومة هي: JPG, PNG, WEBP.'];
        }

        // 3. MIME validation server-side
        $tmpPath = (string)($file['tmp_name'] ?? '');
        if (!is_file($tmpPath) || !is_readable($tmpPath)) {
            return ['success' => false, 'error' => 'ملف الصورة غير صالح أو يتعذر قراءته.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : mime_content_type($tmpPath);
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowedMimes, true)) {
            return ['success' => false, 'error' => 'نوع محتوى الصورة غير آمن أو غير مدعوم.'];
        }

        // 4. Safe target directory (works both in XAMPP website/ and Hostinger public_html/)
        $uploadDir = function_exists('web_root_path')
            ? web_root_path('uploads/profiles')
            : (dirname(__DIR__, 2) . '/website/uploads/profiles');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // 5. Unique random filename
        $safeName = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $destination = $uploadDir . '/' . $safeName;

        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['success' => false, 'error' => 'فشل في حفظ ملف الصورة على الخادم.'];
        }

        // 6. Relative stored path
        $relativeUrl = 'website/uploads/profiles/' . $safeName;
        $oldAvatar = $currentUser['avatar_url'] ?? null;

        $updated = $this->userRepo->updateAvatar($userId, $relativeUrl);
        if (!$updated) {
            // Remove uploaded file if DB update failed
            if (file_exists($destination)) {
                @unlink($destination);
            }
            return ['success' => false, 'error' => 'حدث خطأ أثناء تحديث صورة الملف الشخصي.'];
        }

        // Delete previous avatar file if exists in the same upload folder
        if ($oldAvatar && !str_starts_with($oldAvatar, 'http')) {
            $oldRel = ltrim($oldAvatar, '/');
            $webRel = str_starts_with($oldRel, 'website/') ? substr($oldRel, 8) : $oldRel;
            $oldPath = function_exists('web_root_path')
                ? web_root_path($webRel)
                : (dirname(__DIR__, 2) . '/' . $oldRel);
            if (!is_file($oldPath)) {
                $oldPath = dirname(__DIR__, 2) . '/' . $oldRel;
            }
            if (file_exists($oldPath) && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        // 7. Audit logging
        $this->userRepo->logAudit($userId, 'profile_image_updated', 'users', $userId, ['avatar_url' => $oldAvatar], ['avatar_url' => $relativeUrl]);

        return [
            'success'    => true,
            'avatar_url' => $relativeUrl,
            'message'    => 'تم تحديث صورة الملف الشخصي بنجاح.'
        ];
    }

    /**
     * Change user password securely
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        $currentUser = $this->userRepo->findById($userId);
        if (!$currentUser) {
            return ['success' => false, 'error' => 'المستخدم غير موجود'];
        }

        // 1. Verify current password
        if ($currentPassword === '' || !password_verify($currentPassword, (string)$currentUser['password'])) {
            return ['success' => false, 'error' => 'كلمة المرور الحالية غير صحيحة.'];
        }

        // 2. Validate new password
        if ($newPassword === '') {
            return ['success' => false, 'error' => __('auth.err_password_required') ?? 'يرجى إدخال كلمة المرور الجديدة'];
        }

        if (mb_strlen($newPassword) < 8) {
            return ['success' => false, 'error' => __('auth.err_password_min') ?? 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل'];
        }

        if (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            return ['success' => false, 'error' => __('auth.err_password_complexity') ?? 'يجب أن تحتوي كلمة المرور على أحرف وأرقام معاً'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => __('auth.err_password_mismatch') ?? 'كلمتا المرور غير متطابقتين'];
        }

        // 3. Hash new password securely
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);

        $updated = $this->userRepo->updatePassword($userId, $hashed);
        if (!$updated) {
            return ['success' => false, 'error' => 'حدث خطأ أثناء تحديث كلمة المرور.'];
        }

        // 4. Log audit (NEVER log plaintext passwords or hashes!)
        $this->userRepo->logAudit($userId, 'password_changed', 'users', $userId, null, null);

        return ['success' => true, 'message' => 'تم تغيير كلمة المرور بنجاح.'];
    }

    /**
     * Retrieve recent account activity
     */
    public function getRecentActivity(int $userId, int $limit = 10): array
    {
        $logs = $this->userRepo->getAuditLogsForUser($userId, $limit);
        $activity = [];

        foreach ($logs as $log) {
            $action = $log['action'] ?? '';
            $descAr = '';
            $descEn = '';
            $icon = 'activity';

            switch ($action) {
                case 'profile_updated':
                    $descAr = 'تم تحديث المعلومات الشخصية للحساب';
                    $descEn = 'Personal account information updated';
                    $icon = 'user';
                    break;
                case 'profile_image_updated':
                    $descAr = 'تم تحديث صورة الملف الشخصي';
                    $descEn = 'Profile photo updated';
                    $icon = 'camera';
                    break;
                case 'password_changed':
                    $descAr = 'تم تغيير كلمة مرور الحساب بنجاح';
                    $descEn = 'Account password successfully changed';
                    $icon = 'lock';
                    break;
                case 'login':
                    $descAr = 'تسجيل دخول ناجح إلى المنصة';
                    $descEn = 'Successful sign-in to the platform';
                    $icon = 'check-circle';
                    break;
                case 'user_created':
                    $descAr = 'تم إنشاء الحساب في المنصة';
                    $descEn = 'Account created on the platform';
                    $icon = 'check-circle';
                    break;
                default:
                    $descAr = 'نشاط متعلق بالحساب (' . $action . ')';
                    $descEn = 'Account activity (' . $action . ')';
                    $icon = 'activity';
                    break;
            }

            $activity[] = [
                'id'         => $log['id'],
                'action'     => $action,
                'desc_ar'    => $descAr,
                'desc_en'    => $descEn,
                'icon'       => $icon,
                'ip_address' => $log['ip_address'] ?? null,
                'created_at' => $log['created_at'] ?? null,
            ];
        }

        return $activity;
    }
}
