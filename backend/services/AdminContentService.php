<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminContentRepository;

class AdminContentService extends BaseService
{
    private AdminContentRepository $repository;

    public function __construct(?AdminContentRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminContentRepository();
    }

    /**
     * Get complete dataset for the Admin Content & Global Branding Management dashboard.
     *
     * @return array<string, mixed>
     */
    public function getContentManagementData(): array
    {
        $counts = $this->repository->getCounts();
        $branding = $this->repository->getBrandingSettings();
        $slides = $this->repository->getHeroSlides(false);
        $sections = $this->repository->getContentSections(false);

        return [
            'counts'   => $counts,
            'branding' => $branding,
            'slides'   => $slides,
            'sections' => $sections,
        ];
    }

    /**
     * Process and validate global platform branding settings update.
     * Handles safe media upload for Logo, Compact Icon, and Browser Favicon.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message: string}
     */
    public function saveBranding(
        array $input,
        array $files,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $nameAr = trim((string)($input['platform_name_ar'] ?? ''));
        $nameEn = trim((string)($input['platform_name_en'] ?? ''));
        $seasonGregorian = trim((string)($input['current_hajj_season'] ?? ''));
        $seasonHijri = trim((string)($input['current_hajj_season_hijri'] ?? ''));

        // Basic validation
        if ($nameAr === '' || mb_strlen($nameAr) < 2) {
            return ['success' => false, 'message' => 'اسم المنصة بالعربية مطلوب / Arabic platform name is required'];
        }
        if ($nameEn === '' || mb_strlen($nameEn) < 2) {
            return ['success' => false, 'message' => 'اسم المنصة بالإنجليزية مطلوب / English platform name is required'];
        }
        if ($seasonGregorian === '' || !preg_match('/^[0-9]{4}$/', $seasonGregorian)) {
            return ['success' => false, 'message' => 'سنة موسم الحج الميلادي يجب أن تتكون من 4 أرقام / Invalid Gregorian season year'];
        }
        if ($seasonHijri === '') {
            return ['success' => false, 'message' => 'موسم الحج الهجري مطلوب / Hijri season label is required'];
        }

        $email = trim((string)($input['platform_contact_email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'البريد الإلكتروني المدخل غير صالح / Invalid contact email format'];
        }

        $brandingData = [
            'platform_name_ar'              => $nameAr,
            'platform_name_en'              => $nameEn,
            'platform_short_description_ar' => trim((string)($input['platform_short_description_ar'] ?? '')),
            'platform_short_description_en' => trim((string)($input['platform_short_description_en'] ?? '')),
            'current_hajj_season'           => $seasonGregorian,
            'current_hajj_season_hijri'     => $seasonHijri,
            'platform_contact_email'        => $email !== '' ? $email : null,
            'platform_footer_desc_ar'       => trim((string)($input['platform_footer_desc_ar'] ?? '')),
            'platform_footer_desc_en'       => trim((string)($input['platform_footer_desc_en'] ?? '')),
        ];

        // Ensure upload directory exists
        $uploadDir = function_exists('web_root_path')
            ? web_root_path('uploads/site')
            : (dirname(__DIR__, 2) . '/website/uploads/site');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // 1. Process Logo Upload (Up to 2MB)
        if (!empty($files['logo_file']['name']) && ($files['logo_file']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $logoUpload = $this->handleAssetUpload($files['logo_file'], $uploadDir, 'logo', ['png', 'jpg', 'jpeg', 'webp'], 2097152);
            if (!$logoUpload['success']) {
                return ['success' => false, 'message' => 'خطأ في رفع الشعار: ' . $logoUpload['error']];
            }
            $brandingData['platform_logo_url'] = $logoUpload['relative_path'];
        }

        // 2. Process Compact Icon Upload (Up to 2MB for 512x512 PNG/WebP)
        if (!empty($files['icon_file']['name']) && ($files['icon_file']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $iconUpload = $this->handleAssetUpload($files['icon_file'], $uploadDir, 'icon', ['png', 'jpg', 'jpeg', 'webp'], 2097152);
            if (!$iconUpload['success']) {
                return ['success' => false, 'message' => 'خطأ في رفع أيقونة الهوية: ' . $iconUpload['error']];
            }
            $brandingData['platform_icon_url'] = $iconUpload['relative_path'];
        }

        // 3. Process Favicon Upload (Up to 2MB for multi-resolution ICO/PNG/WebP)
        if (!empty($files['favicon_file']['name']) && ($files['favicon_file']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $faviconUpload = $this->handleAssetUpload($files['favicon_file'], $uploadDir, 'favicon', ['ico', 'png', 'webp'], 2097152);
            if (!$faviconUpload['success']) {
                return ['success' => false, 'message' => 'خطأ في رفع أيقونة المتصفح: ' . $faviconUpload['error']];
            }
            $brandingData['platform_favicon_url'] = $faviconUpload['relative_path'];
        }

        // Persist to database
        $saved = $this->repository->saveBrandingSettings($brandingData, $adminUserId, $ipAddress, $userAgent);
        if ($saved) {
            return ['success' => true, 'message' => 'تم حفظ إعدادات الهوية والموسم بنجاح / Global identity updated successfully'];
        }

        return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ الإعدادات في قاعدة البيانات / Failed to save settings'];
    }

    /**
     * Remove a specific branding asset setting and safely delete its uploaded file.
     * Strictly whitelisted to platform_logo_url, platform_icon_url, or platform_favicon_url.
     *
     * @param string $assetKey
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message: string, asset_key?: string}
     */
    public function removeBrandingAsset(
        string $assetKey,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $allowedAssets = [
            'platform_logo_url',
            'platform_icon_url',
            'platform_favicon_url',
        ];

        if (!in_array($assetKey, $allowedAssets, true)) {
            return [
                'success' => false,
                'message' => 'أصل الهوية غير صالح / Invalid branding asset specified',
            ];
        }

        $branding = $this->repository->getBrandingSettings();
        $oldPath = $branding[$assetKey] ?? null;

        $saved = $this->repository->saveBrandingSettings(
            [$assetKey => null],
            $adminUserId,
            $ipAddress,
            $userAgent
        );

        if (!$saved) {
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف أصل الهوية من قاعدة البيانات / Failed to remove branding asset',
            ];
        }

        if (is_string($oldPath) && str_starts_with($oldPath, 'website/uploads/site/') && !str_contains($oldPath, '..')) {
            $fullPath = dirname(__DIR__, 2) . '/' . ltrim($oldPath, '/');
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        return [
            'success'   => true,
            'message'   => 'تم حذف أصل الهوية بنجاح / Branding asset removed successfully',
            'asset_key' => $assetKey,
        ];
    }

    /**
     * Process and validate hero slide submission.
     */
    public function saveHeroSlide(
        array $input,
        array $files,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $titleAr = trim((string)($input['title_ar'] ?? ''));
        $titleEn = trim((string)($input['title_en'] ?? ''));
        $descAr = trim((string)($input['description_ar'] ?? ''));
        $descEn = trim((string)($input['description_en'] ?? ''));

        if ($titleAr === '' || $titleEn === '') {
            return ['success' => false, 'message' => 'عنوان الشريحة بالعربية والإنجليزية مطلوب / Slide titles are required'];
        }
        if ($descAr === '' || $descEn === '') {
            return ['success' => false, 'message' => 'وصف الشريحة بالعربية والإنجليزية مطلوب / Slide descriptions are required'];
        }

        $primaryUrl = trim((string)($input['primary_cta_url'] ?? ''));
        $secondaryUrl = trim((string)($input['secondary_cta_url'] ?? ''));

        if (!$this->isSafeUrl($primaryUrl) || !$this->isSafeUrl($secondaryUrl)) {
            return ['success' => false, 'message' => 'أحد الروابط المدخلة غير آمن / Unsafe CTA URL detected'];
        }

        $slideData = [
            'id'                      => (int)($input['id'] ?? 0),
            'badge_ar'                => trim((string)($input['badge_ar'] ?? '')),
            'badge_en'                => trim((string)($input['badge_en'] ?? '')),
            'badge_icon'              => trim((string)($input['badge_icon'] ?? 'kaaba')),
            'title_ar'                => $titleAr,
            'highlight_ar'            => trim((string)($input['highlight_ar'] ?? '')),
            'title_en'                => $titleEn,
            'highlight_en'            => trim((string)($input['highlight_en'] ?? '')),
            'description_ar'          => $descAr,
            'description_en'          => $descEn,
            'primary_cta_label_ar'    => trim((string)($input['primary_cta_label_ar'] ?? '')),
            'primary_cta_label_en'    => trim((string)($input['primary_cta_label_en'] ?? '')),
            'primary_cta_url'         => $primaryUrl !== '' ? $primaryUrl : null,
            'secondary_cta_label_ar'  => trim((string)($input['secondary_cta_label_ar'] ?? '')),
            'secondary_cta_label_en'  => trim((string)($input['secondary_cta_label_en'] ?? '')),
            'secondary_cta_url'       => $secondaryUrl !== '' ? $secondaryUrl : null,
            'sort_order'              => (int)($input['sort_order'] ?? 0),
            'status'                  => in_array($input['status'] ?? '', ['published', 'draft', 'archived'], true) ? $input['status'] : 'published',
        ];

        // Handle Image Upload if provided
        $uploadDir = function_exists('web_root_path')
            ? web_root_path('uploads/site')
            : (dirname(__DIR__, 2) . '/website/uploads/site');
        if (!empty($files['image_file']['name']) && ($files['image_file']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $imgUpload = $this->handleAssetUpload($files['image_file'], $uploadDir, 'hero_slide', ['jpg', 'jpeg', 'png', 'webp'], 5242880);
            if ($imgUpload['success']) {
                $slideData['image_url'] = $imgUpload['relative_path'];
            }
        } elseif (!empty($input['existing_image_url'])) {
            $slideData['image_url'] = trim((string)$input['existing_image_url']);
        } else {
            $slideData['image_url'] = 'images/hero/slide_kaaba.jpg';
        }

        $saved = $this->repository->saveHeroSlide($slideData, $adminUserId, $ipAddress, $userAgent);
        if ($saved) {
            return ['success' => true, 'message' => 'تم حفظ الشريحة بنجاح / Hero slide saved successfully'];
        }

        return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ الشريحة / Failed to save hero slide'];
    }

    /**
     * Retrieve single hero slide by ID.
     */
    public function getHeroSlide(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->repository->getHeroSlideById($id);
    }

    /**
     * Archive (soft-delete) hero slide.
     */
    public function archiveHeroSlide(
        int $slideId,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        if ($slideId <= 0) {
            return ['success' => false, 'message' => 'معرف الشريحة غير صالح / Invalid slide ID'];
        }

        $res = $this->repository->archiveHeroSlide($slideId, $adminUserId, $ipAddress, $userAgent);
        if ($res) {
            return ['success' => true, 'message' => 'تمت أرشفة الشريحة بنجاح / Slide archived successfully'];
        }
        return ['success' => false, 'message' => 'تعذر أرشفة الشريحة / Failed to archive slide'];
    }

    /**
     * Toggle homepage section visibility.
     */
    public function toggleContentSection(
        string $sectionKey,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        if ($sectionKey === '') {
            return ['success' => false, 'message' => 'مفتاح القسم غير صالح / Invalid section key'];
        }

        $res = $this->repository->toggleContentSection($sectionKey, $adminUserId, $ipAddress, $userAgent);
        if ($res) {
            return ['success' => true, 'message' => 'تم تحديث حالة القسم بنجاح / Section status toggled successfully'];
        }
        return ['success' => false, 'message' => 'تعذر تحديث حالة القسم / Failed to toggle section'];
    }

    /**
     * Handle safe file upload with rigorous MIME and extension validation.
     *
     * @param array<string, mixed> $file
     * @param string $targetDir
     * @param string $prefix
     * @param array<string> $allowedExtensions
     * @param int $maxBytes
     * @return array{success: bool, relative_path?: string, error?: string}
     */
    private function handleAssetUpload(
        array $file,
        string $targetDir,
        string $prefix,
        array $allowedExtensions,
        int $maxBytes
    ): array {
        $originalName = (string)($file['name'] ?? '');
        $tmpPath = (string)($file['tmp_name'] ?? '');
        $size = (int)($file['size'] ?? 0);

        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / 1048576, 1);
            return ['success' => false, 'error' => 'حجم الملف يتجاوز الحد المسموح به (' . $maxMb . ' ميجابايت) / File size exceeds limit (' . $maxMb . 'MB)'];
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            return ['success' => false, 'error' => 'امتداد الملف غير مدعوم / File extension not permitted'];
        }

        // Verify real MIME type using Fileinfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMimes = [
            'image/png',
            'image/jpeg',
            'image/webp',
            'image/x-icon',
            'image/vnd.microsoft.icon',
        ];

        // For .ico, mime can sometimes be octet-stream on windows
        if ($ext === 'ico' && ($mime === 'image/x-icon' || $mime === 'image/vnd.microsoft.icon' || $mime === 'application/octet-stream')) {
            // Allow
        } elseif (!in_array($mime, $allowedMimes, true)) {
            return ['success' => false, 'error' => 'نوع الملف المرفوع غير صالح / Invalid MIME type'];
        }

        // Generate cryptographically unique safe filename
        $safeName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['success' => false, 'error' => 'تعذر حفظ الملف في مجلد الرفع / Failed to move uploaded file'];
        }

        return [
            'success'       => true,
            'relative_path' => 'website/uploads/site/' . $safeName,
        ];
    }

    /**
     * Validate CTA URL to prevent XSS and malicious redirect schemes.
     * Allows safe local relative paths (e.g. website/campaigns/index.php) and secure HTTPS URLs only.
     */
    public function isSafeUrl(string $url): bool
    {
        if ($url === '') {
            return true;
        }

        $trimmed = trim($url);
        $lower = strtolower($trimmed);

        // Disallow dangerous script and data schemes
        if (str_starts_with($lower, 'javascript:') || str_starts_with($lower, 'data:') || str_starts_with($lower, 'vbscript:')) {
            return false;
        }

        // Disallow protocol-relative URLs
        if (str_starts_with($lower, '//')) {
            return false;
        }

        // External URLs must be HTTPS only
        if (str_starts_with($lower, 'http://')) {
            return false;
        }

        if (str_starts_with($lower, 'https://')) {
            return filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
        }

        // Reject null bytes and control characters
        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed)) {
            return false;
        }

        return true;
    }
}
