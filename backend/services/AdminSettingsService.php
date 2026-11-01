<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminSettingsRepository;

class AdminSettingsService extends BaseService
{
    private AdminSettingsRepository $repository;

    public function __construct(?AdminSettingsRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminSettingsRepository();
    }

    public function getRepository(): AdminSettingsRepository
    {
        return $this->repository;
    }

    /**
     * Build the complete data model for the Admin System Settings page.
     *
     * @param string $lang
     * @return array<string, mixed>
     */
    public function getSettingsData(string $lang = 'ar'): array
    {
        $isRtl = ($lang === 'ar');
        $allSettings = $this->repository->getAllSettings();
        $languages = $this->repository->getLanguages();

        // 1. Feature Flags Status
        $submissionEnabled = ((string)($allSettings['campaign_submission_enabled'] ?? '1') === '1');
        $favoritesEnabled  = ((string)($allSettings['favorites_enabled'] ?? '1') === '1');
        $reviewsEnabled    = ((string)($allSettings['reviews_enabled'] ?? '0') === '1');

        $activeFeaturesCount = ($submissionEnabled ? 1 : 0) + ($favoritesEnabled ? 1 : 0) + ($reviewsEnabled ? 1 : 0);

        // 2. Default Language Info
        $defaultLangCode = (string)($allSettings['platform_default_language'] ?? 'ar');
        $defaultLangLabel = $isRtl ? 'العربية' : 'Arabic';
        foreach ($languages as $l) {
            if ($l['code'] === $defaultLangCode) {
                $defaultLangLabel = $isRtl ? ($l['name_native'] ?? $l['code']) : ($l['name_en'] ?? $l['code']);
                break;
            }
        }

        // 3. Maintenance Mode Info
        $maintenanceEnabled = ((string)($allSettings['maintenance_mode_enabled'] ?? '0') === '1');
        $maintenanceMsgAr = (string)($allSettings['maintenance_message_ar'] ?? 'المنصة قيد الصيانة المجدولة حاليًا. نعود إليكم قريبًا بإذن الله.');
        $maintenanceMsgEn = (string)($allSettings['maintenance_message_en'] ?? 'The platform is currently undergoing scheduled maintenance. We will be back shortly.');

        // 4. Six Real Status KPI Cards
        $kpis = [
            [
                'id'       => 'system_status',
                'label_ar' => 'حالة المنظومة',
                'label_en' => 'System Status',
                'value_ar' => 'تعمل بشكل طبيعي',
                'value_en' => 'Operational',
                'icon'     => 'activity',
                'color'    => 'emerald',
            ],
            [
                'id'       => 'default_lang',
                'label_ar' => 'اللغة الافتراضية',
                'label_en' => 'Default Language',
                'value_ar' => $defaultLangLabel,
                'value_en' => $defaultLangLabel,
                'icon'     => 'globe',
                'color'    => 'gold',
            ],
            [
                'id'       => 'active_features',
                'label_ar' => 'الميزات المفعلة',
                'label_en' => 'Active Features',
                'value_ar' => "{$activeFeaturesCount} من 3",
                'value_en' => "{$activeFeaturesCount} of 3",
                'icon'     => 'sliders',
                'color'    => 'purple',
            ],
            [
                'id'       => 'campaign_submissions',
                'label_ar' => 'استقبال طلبات الحملات',
                'label_en' => 'Campaign Submissions',
                'value_ar' => $submissionEnabled ? 'مفعّل' : 'معطّل',
                'value_en' => $submissionEnabled ? 'Enabled' : 'Disabled',
                'icon'     => 'briefcase',
                'color'    => $submissionEnabled ? 'teal' : 'slate',
            ],
            [
                'id'       => 'reviews',
                'label_ar' => 'المراجعات والتقييمات',
                'label_en' => 'Reviews & Ratings',
                'value_ar' => $reviewsEnabled ? 'مفعّل' : 'معطّل',
                'value_en' => $reviewsEnabled ? 'Enabled' : 'Disabled',
                'icon'     => 'star',
                'color'    => $reviewsEnabled ? 'emerald' : 'slate',
            ],
            [
                'id'       => 'favorites',
                'label_ar' => 'قائمة المفضلة',
                'label_en' => 'Saved Favorites',
                'value_ar' => $favoritesEnabled ? 'مفعّل' : 'معطّل',
                'value_en' => $favoritesEnabled ? 'Enabled' : 'Disabled',
                'icon'     => 'heart',
                'color'    => $favoritesEnabled ? 'emerald' : 'slate',
            ],
        ];

        // 5. Technical System Information (Safe, no secrets, no absolute local paths)
        $technicalInfo = $this->getSafeTechnicalInfo();

        // 6. Recent Settings Audit Logs
        $auditLogs = $this->repository->getRecentSettingsAudit(8);

        return [
            'settings'           => $allSettings,
            'languages'          => $languages,
            'default_lang'       => $defaultLangCode,
            'features'           => [
                'campaign_submission_enabled' => $submissionEnabled,
                'favorites_enabled'           => $favoritesEnabled,
                'reviews_enabled'             => $reviewsEnabled,
            ],
            'maintenance'        => [
                'enabled'    => $maintenanceEnabled,
                'message_ar' => $maintenanceMsgAr,
                'message_en' => $maintenanceMsgEn,
            ],
            'kpis'               => $kpis,
            'technical_info'     => $technicalInfo,
            'audit_logs'         => $auditLogs,
        ];
    }

    /**
     * Update General System Settings (Default Language).
     *
     * @param array<string, mixed> $input
     * @param int $adminUserId
     * @return array{success: bool, errors?: array<string, string>}
     */
    public function saveGeneralSettings(array $input, int $adminUserId): array
    {
        $errors = [];
        $langCode = trim((string)($input['default_language'] ?? 'ar'));

        $languages = $this->repository->getLanguages();
        $allowedCodes = array_column($languages, 'code');

        if (!in_array($langCode, $allowedCodes, true)) {
            $errors['default_language'] = 'اللغة المختارة غير معتمدة أو غير مفعلة.';
            return ['success' => false, 'errors' => $errors];
        }

        $oldLang = (string)$this->repository->getSetting('platform_default_language', 'ar');

        $ok = $this->repository->setDefaultLanguage($langCode);

        if ($ok) {
            if ($oldLang !== $langCode) {
                $this->repository->logAudit(
                    'default_language_changed',
                    'setting',
                    0,
                    ['platform_default_language' => $langCode],
                    ['platform_default_language' => $oldLang],
                    $adminUserId
                );
            }
            return ['success' => true];
        }

        return ['success' => false, 'errors' => ['general' => 'تعذر حفظ الإعدادات العامة.']];
    }

    /**
     * Update Platform Feature Toggles (Whitelisted: submissions, favorites, reviews).
     *
     * @param array<string, mixed> $input
     * @param int $adminUserId
     * @return array{success: bool, errors?: array<string, string>}
     */
    public function saveFeatureSettings(array $input, int $adminUserId): array
    {
        $featuresToUpdate = [
            'campaign_submission_enabled' => isset($input['campaign_submission_enabled']) ? '1' : '0',
            'favorites_enabled'           => isset($input['favorites_enabled']) ? '1' : '0',
            'reviews_enabled'             => isset($input['reviews_enabled']) ? '1' : '0',
        ];

        foreach ($featuresToUpdate as $key => $newValue) {
            $oldValue = (string)$this->repository->getSetting($key, $key === 'reviews_enabled' ? '0' : '1');

            if ($oldValue !== $newValue) {
                $this->repository->saveSetting($key, $newValue, 'features');

                $action = ($newValue === '1')
                    ? str_replace('_enabled', '_enabled', $key)
                    : str_replace('_enabled', '_disabled', $key);

                $this->repository->logAudit(
                    $action,
                    'setting',
                    0,
                    [$key => $newValue],
                    [$key => $oldValue],
                    $adminUserId
                );
            }
        }

        return ['success' => true];
    }

    /**
     * Update Maintenance Mode configuration (Whitelisted: mode toggle, messages).
     *
     * @param array<string, mixed> $input
     * @param int $adminUserId
     * @return array{success: bool, errors?: array<string, string>}
     */
    public function saveMaintenanceSettings(array $input, int $adminUserId): array
    {
        $errors = [];

        $newMode = isset($input['maintenance_mode_enabled']) ? '1' : '0';
        $msgAr = trim((string)($input['maintenance_message_ar'] ?? ''));
        $msgEn = trim((string)($input['maintenance_message_en'] ?? ''));

        if ($msgAr === '') {
            $msgAr = 'المنصة قيد الصيانة المجدولة حاليًا. نعود إليكم قريبًا بإذن الله.';
        } elseif (mb_strlen($msgAr) > 500) {
            $errors['maintenance_message_ar'] = 'يجب ألا تتجاوز رسالة الصيانة 500 حرف.';
        }

        if ($msgEn === '') {
            $msgEn = 'The platform is currently undergoing scheduled maintenance. We will be back shortly.';
        } elseif (mb_strlen($msgEn) > 500) {
            $errors['maintenance_message_en'] = 'Maintenance message must not exceed 500 characters.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $oldMode = (string)$this->repository->getSetting('maintenance_mode_enabled', '0');
        $oldMsgAr = (string)$this->repository->getSetting('maintenance_message_ar', '');
        $oldMsgEn = (string)$this->repository->getSetting('maintenance_message_en', '');

        $this->repository->saveSetting('maintenance_mode_enabled', $newMode, 'system', 'Global maintenance mode toggle');
        $this->repository->saveSetting('maintenance_message_ar', $msgAr, 'system', 'Arabic maintenance message');
        $this->repository->saveSetting('maintenance_message_en', $msgEn, 'system', 'English maintenance message');

        if ($oldMode !== $newMode) {
            $action = ($newMode === '1') ? 'maintenance_mode_enabled' : 'maintenance_mode_disabled';
            $this->repository->logAudit(
                $action,
                'setting',
                0,
                ['maintenance_mode_enabled' => $newMode, 'message_ar' => $msgAr, 'message_en' => $msgEn],
                ['maintenance_mode_enabled' => $oldMode, 'message_ar' => $oldMsgAr, 'message_en' => $oldMsgEn],
                $adminUserId
            );
        }

        return ['success' => true];
    }

    /**
     * Collect safe, non-sensitive technical runtime information.
     * Guaranteed zero secrets, zero passwords, zero local filesystem paths.
     *
     * @return array<string, string>
     */
    private function getSafeTechnicalInfo(): array
    {
        $dbConnected = false;
        try {
            $db = \HajjPlatform\Core\Database::getConnection();
            $dbConnected = ($db->query("SELECT 1")->fetchColumn() == 1);
        } catch (\Throwable $e) {
            $dbConnected = false;
        }

        $sessionCookie = session_get_cookie_params();
        $totalSettings = $this->repository->countTotalSettings();

        return [
            'php_version'       => PHP_VERSION,
            'db_status'         => $dbConnected ? 'متصل ومستقر (Connected)' : 'غير متصل (Disconnected)',
            'db_connected'      => $dbConnected ? '1' : '0',
            'db_driver'         => 'PDO MySQL (utf8mb4)',
            'server_timezone'   => date_default_timezone_get(),
            'current_time'      => date('Y-m-d H:i:s T'),
            'session_lifetime'  => ($sessionCookie['lifetime'] > 0) ? ($sessionCookie['lifetime'] / 60) . ' دقيقة' : 'جلسة المتصفح',
            'session_secure'    => !empty($sessionCookie['secure']) ? 'مفعّل (Secure)' : 'قياسي',
            'total_settings'    => (string)$totalSettings,
        ];
    }
}
