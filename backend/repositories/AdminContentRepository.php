<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminContentRepository extends BaseRepository
{
    private static array $settingsCache = [];

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Retrieve single setting value from settings table with memory caching.
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$settingsCache)) {
            return self::$settingsCache[$key];
        }

        try {
            $stmt = $this->db->prepare("SELECT `value` FROM settings WHERE `key` = :key LIMIT 1");
            $stmt->execute([':key' => $key]);
            $val = $stmt->fetchColumn();

            if ($val !== false) {
                self::$settingsCache[$key] = $val;
                return $val;
            }
        } catch (Throwable $e) {
            error_log('AdminContentRepository::getSetting error: ' . $e->getMessage());
        }

        self::$settingsCache[$key] = $default;
        return $default;
    }

    /**
     * Persist setting value in settings table.
     */
    public function setSetting(string $key, mixed $value, string $category = 'branding', ?string $description = null): bool
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO settings (`key`, `value`, `category`, `description`, `created_at`, `updated_at`)
                VALUES (:key, :value, :category, :description, NOW(), NOW())
                ON DUPLICATE KEY UPDATE 
                    `value` = VALUES(`value`),
                    `category` = VALUES(`category`),
                    `description` = COALESCE(VALUES(`description`), `description`),
                    `updated_at` = NOW()
            ");
            $res = $stmt->execute([
                ':key'         => $key,
                ':value'       => $value !== null ? (string)$value : null,
                ':category'    => $category,
                ':description' => $description,
            ]);

            self::$settingsCache[$key] = $value;
            return $res;
        } catch (Throwable $e) {
            error_log('AdminContentRepository::setSetting error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve all canonical platform branding and season settings in one call.
     *
     * @return array<string, mixed>
     */
    public function getBrandingSettings(): array
    {
        $keys = [
            'platform_name_ar'              => 'حجك',
            'platform_name_en'              => 'Hajjk',
            'platform_short_description_ar' => 'منصة مستقلة لاكتشاف ومقارنة حملات الحج',
            'platform_short_description_en' => 'Independent platform for discovering and comparing Hajj campaigns',
            'platform_logo_url'             => null,
            'platform_icon_url'             => null,
            'platform_favicon_url'          => null,
            'current_hajj_season'           => '2026',
            'current_hajj_season_hijri'     => '1447هـ',
            'platform_contact_email'        => null,
            'platform_footer_desc_ar'       => null,
            'platform_footer_desc_en'       => null,
        ];

        $results = [];
        foreach ($keys as $k => $default) {
            $val = $this->getSetting($k, $default);
            $results[$k] = ($val !== null && $val !== '') ? $val : $default;
        }

        return $results;
    }

    /**
     * Save updated branding and identity settings with audit logging.
     *
     * @param array<string, mixed> $data
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function saveBrandingSettings(
        array $data,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $allowedKeys = [
            'platform_name_ar'              => ['category' => 'branding', 'desc' => 'Canonical Arabic Platform Name'],
            'platform_name_en'              => ['category' => 'branding', 'desc' => 'Canonical English Platform Name'],
            'platform_short_description_ar' => ['category' => 'branding', 'desc' => 'Arabic Platform Short Descriptor'],
            'platform_short_description_en' => ['category' => 'branding', 'desc' => 'English Platform Short Descriptor'],
            'platform_logo_url'             => ['category' => 'branding', 'desc' => 'Primary Platform Logo URL / Path'],
            'platform_icon_url'             => ['category' => 'branding', 'desc' => 'Square Compact Brand Icon URL / Path'],
            'platform_favicon_url'          => ['category' => 'branding', 'desc' => 'Browser Favicon Asset URL / Path'],
            'current_hajj_season'           => ['category' => 'season',   'desc' => 'Current Gregorian Operational Hajj Season Year'],
            'current_hajj_season_hijri'     => ['category' => 'season',   'desc' => 'Current Hijri Operational Hajj Season Label'],
            'platform_contact_email'        => ['category' => 'contact',  'desc' => 'Configured Public Contact Email Address'],
            'platform_footer_desc_ar'       => ['category' => 'branding', 'desc' => 'Custom Arabic Footer Description'],
            'platform_footer_desc_en'       => ['category' => 'branding', 'desc' => 'Custom English Footer Description'],
        ];

        try {
            $this->beginTransaction();

            $oldSettings = $this->getBrandingSettings();
            $changedSettings = [];

            foreach ($allowedKeys as $k => $meta) {
                if (array_key_exists($k, $data)) {
                    $newVal = trim((string)($data[$k] ?? ''));
                    if ($newVal === '' && in_array($k, ['platform_logo_url', 'platform_icon_url', 'platform_favicon_url', 'platform_contact_email', 'platform_footer_desc_ar', 'platform_footer_desc_en'], true)) {
                        $newVal = null;
                    }

                    $oldVal = $oldSettings[$k] ?? null;
                    if ($newVal !== $oldVal) {
                        $this->setSetting($k, $newVal, $meta['category'], $meta['desc']);
                        $changedSettings[$k] = ['old' => $oldVal, 'new' => $newVal];
                    }
                }
            }

            if (!empty($changedSettings)) {
                $auditStmt = $this->db->prepare("
                    INSERT INTO audit_logs (
                        actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                    ) VALUES (
                        :actor_user_id, 'branding_updated', 'settings', 1, :old_values, :new_values, :ip_address, :user_agent, NOW()
                    )
                ");

                $auditStmt->execute([
                    ':actor_user_id' => $adminUserId,
                    ':old_values'    => json_encode(array_map(fn($c) => $c['old'], $changedSettings), JSON_UNESCAPED_UNICODE),
                    ':new_values'    => json_encode(array_map(fn($c) => $c['new'], $changedSettings), JSON_UNESCAPED_UNICODE),
                    ':ip_address'    => $ipAddress,
                    ':user_agent'    => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                ]);
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminContentRepository::saveBrandingSettings error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve all hero slides ordered by sort order.
     *
     * @param bool $onlyPublished
     * @return array<int, array<string, mixed>>
     */
    public function getHeroSlides(bool $onlyPublished = false): array
    {
        try {
            $where = $onlyPublished ? "WHERE `status` = 'published'" : "WHERE `status` != 'archived'";
            $stmt = $this->db->query("
                SELECT * FROM `site_hero_slides` 
                {$where} 
                ORDER BY `sort_order` ASC, `id` ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminContentRepository::getHeroSlides error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve single hero slide by ID.
     */
    public function getHeroSlideById(int $id): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM `site_hero_slides` WHERE `id` = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('AdminContentRepository::getHeroSlideById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Save (insert or update) a hero slide with audit logging.
     */
    public function saveHeroSlide(
        array $data,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $id = (int)($data['id'] ?? 0);

        try {
            $this->beginTransaction();

            if ($id > 0) {
                // Update existing
                $oldSlide = $this->getHeroSlideById($id);
                $stmt = $this->db->prepare("
                    UPDATE `site_hero_slides`
                    SET `badge_ar` = :badge_ar,
                        `badge_en` = :badge_en,
                        `badge_icon` = :badge_icon,
                        `title_ar` = :title_ar,
                        `highlight_ar` = :highlight_ar,
                        `title_en` = :title_en,
                        `highlight_en` = :highlight_en,
                        `description_ar` = :description_ar,
                        `description_en` = :description_en,
                        `image_url` = :image_url,
                        `primary_cta_label_ar` = :primary_cta_label_ar,
                        `primary_cta_label_en` = :primary_cta_label_en,
                        `primary_cta_url` = :primary_cta_url,
                        `secondary_cta_label_ar` = :secondary_cta_label_ar,
                        `secondary_cta_label_en` = :secondary_cta_label_en,
                        `secondary_cta_url` = :secondary_cta_url,
                        `sort_order` = :sort_order,
                        `status` = :status,
                        `updated_at` = NOW()
                    WHERE `id` = :id
                ");
                $stmt->execute([
                    ':badge_ar'                => $data['badge_ar'] ?? null,
                    ':badge_en'                => $data['badge_en'] ?? null,
                    ':badge_icon'              => $data['badge_icon'] ?? 'kaaba',
                    ':title_ar'                => $data['title_ar'] ?? '',
                    ':highlight_ar'            => $data['highlight_ar'] ?? null,
                    ':title_en'                => $data['title_en'] ?? '',
                    ':highlight_en'            => $data['highlight_en'] ?? null,
                    ':description_ar'          => $data['description_ar'] ?? '',
                    ':description_en'          => $data['description_en'] ?? '',
                    ':image_url'               => $data['image_url'] ?? 'images/hero/slide_kaaba.jpg',
                    ':primary_cta_label_ar'    => $data['primary_cta_label_ar'] ?? null,
                    ':primary_cta_label_en'    => $data['primary_cta_label_en'] ?? null,
                    ':primary_cta_url'         => $data['primary_cta_url'] ?? null,
                    ':secondary_cta_label_ar'  => $data['secondary_cta_label_ar'] ?? null,
                    ':secondary_cta_label_en'  => $data['secondary_cta_label_en'] ?? null,
                    ':secondary_cta_url'       => $data['secondary_cta_url'] ?? null,
                    ':sort_order'              => (int)($data['sort_order'] ?? 0),
                    ':status'                  => in_array($data['status'] ?? '', ['published', 'draft', 'archived'], true) ? $data['status'] : 'published',
                    ':id'                      => $id,
                ]);

                // Audit
                $audit = $this->db->prepare("
                    INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at)
                    VALUES (:actor_user_id, 'hero_slide_updated', 'site_hero_slides', :entity_id, :old, :new, :ip, :ua, NOW())
                ");
                $audit->execute([
                    ':actor_user_id' => $adminUserId,
                    ':entity_id'     => $id,
                    ':old'           => json_encode($oldSlide, JSON_UNESCAPED_UNICODE),
                    ':new'           => json_encode($data, JSON_UNESCAPED_UNICODE),
                    ':ip'            => $ipAddress,
                    ':ua'            => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                ]);
            } else {
                // Insert new
                $slideKey = 'slide-' . time() . '-' . mt_rand(100, 999);
                $stmt = $this->db->prepare("
                    INSERT INTO `site_hero_slides` (
                        `slide_key`, `badge_ar`, `badge_en`, `badge_icon`,
                        `title_ar`, `highlight_ar`, `title_en`, `highlight_en`,
                        `description_ar`, `description_en`, `image_url`,
                        `primary_cta_label_ar`, `primary_cta_label_en`, `primary_cta_url`,
                        `secondary_cta_label_ar`, `secondary_cta_label_en`, `secondary_cta_url`,
                        `sort_order`, `status`, `created_at`, `updated_at`
                    ) VALUES (
                        :slide_key, :badge_ar, :badge_en, :badge_icon,
                        :title_ar, :highlight_ar, :title_en, :highlight_en,
                        :description_ar, :description_en, :image_url,
                        :primary_cta_label_ar, :primary_cta_label_en, :primary_cta_url,
                        :secondary_cta_label_ar, :secondary_cta_label_en, :secondary_cta_url,
                        :sort_order, :status, NOW(), NOW()
                    )
                ");
                $stmt->execute([
                    ':slide_key'               => $slideKey,
                    ':badge_ar'                => $data['badge_ar'] ?? null,
                    ':badge_en'                => $data['badge_en'] ?? null,
                    ':badge_icon'              => $data['badge_icon'] ?? 'kaaba',
                    ':title_ar'                => $data['title_ar'] ?? '',
                    ':highlight_ar'            => $data['highlight_ar'] ?? null,
                    ':title_en'                => $data['title_en'] ?? '',
                    ':highlight_en'            => $data['highlight_en'] ?? null,
                    ':description_ar'          => $data['description_ar'] ?? '',
                    ':description_en'          => $data['description_en'] ?? '',
                    ':image_url'               => $data['image_url'] ?? 'images/hero/slide_kaaba.jpg',
                    ':primary_cta_label_ar'    => $data['primary_cta_label_ar'] ?? null,
                    ':primary_cta_label_en'    => $data['primary_cta_label_en'] ?? null,
                    ':primary_cta_url'         => $data['primary_cta_url'] ?? null,
                    ':secondary_cta_label_ar'  => $data['secondary_cta_label_ar'] ?? null,
                    ':secondary_cta_label_en'  => $data['secondary_cta_label_en'] ?? null,
                    ':secondary_cta_url'       => $data['secondary_cta_url'] ?? null,
                    ':sort_order'              => (int)($data['sort_order'] ?? 0),
                    ':status'                  => in_array($data['status'] ?? '', ['published', 'draft', 'archived'], true) ? $data['status'] : 'published',
                ]);
                $newId = (int)$this->db->lastInsertId();

                // Audit
                $audit = $this->db->prepare("
                    INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, new_values, ip_address, user_agent, created_at)
                    VALUES (:actor_user_id, 'hero_slide_created', 'site_hero_slides', :entity_id, :new, :ip, :ua, NOW())
                ");
                $audit->execute([
                    ':actor_user_id' => $adminUserId,
                    ':entity_id'     => $newId,
                    ':new'           => json_encode($data, JSON_UNESCAPED_UNICODE),
                    ':ip'            => $ipAddress,
                    ':ua'            => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                ]);
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminContentRepository::saveHeroSlide error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Archive (soft-delete) a hero slide. Hard deletion is prohibited.
     */
    public function archiveHeroSlide(
        int $id,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        try {
            $stmt = $this->db->prepare("UPDATE `site_hero_slides` SET `status` = 'archived', `updated_at` = NOW() WHERE `id` = :id");
            $res = $stmt->execute([':id' => $id]);

            if ($res) {
                $audit = $this->db->prepare("
                    INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at)
                    VALUES (:actor_user_id, 'hero_slide_archived', 'site_hero_slides', :entity_id, '{\"status\":\"published\"}', '{\"status\":\"archived\"}', :ip, :ua, NOW())
                ");
                $audit->execute([
                    ':actor_user_id' => $adminUserId,
                    ':entity_id'     => $id,
                    ':ip'            => $ipAddress,
                    ':ua'            => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                ]);
            }
            return $res;
        } catch (Throwable $e) {
            error_log('AdminContentRepository::archiveHeroSlide error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve all homepage content sections.
     *
     * @param bool $onlyPublished
     * @return array<int, array<string, mixed>>
     */
    public function getContentSections(bool $onlyPublished = false): array
    {
        try {
            $where = $onlyPublished ? "WHERE `status` = 'published' AND `is_enabled` = 1" : "WHERE `status` != 'archived'";
            $stmt = $this->db->query("
                SELECT * FROM `site_content_sections` 
                {$where} 
                ORDER BY `sort_order` ASC, `id` ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminContentRepository::getContentSections error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Toggle content section enabled / disabled status.
     */
    public function toggleContentSection(
        string $sectionKey,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        try {
            $stmt = $this->db->prepare("SELECT `id`, `is_enabled` FROM `site_content_sections` WHERE `section_key` = :k LIMIT 1");
            $stmt->execute([':k' => $sectionKey]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return false;
            }

            $oldState = (int)$row['is_enabled'];
            $newState = $oldState === 1 ? 0 : 1;

            $update = $this->db->prepare("UPDATE `site_content_sections` SET `is_enabled` = :st, `updated_at` = NOW() WHERE `id` = :id");
            $res = $update->execute([':st' => $newState, ':id' => (int)$row['id']]);

            if ($res) {
                $audit = $this->db->prepare("
                    INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at)
                    VALUES (:actor_user_id, 'content_section_toggled', 'site_content_sections', :entity_id, :old, :new, :ip, :ua, NOW())
                ");
                $audit->execute([
                    ':actor_user_id' => $adminUserId,
                    ':entity_id'     => (int)$row['id'],
                    ':old'           => json_encode(['is_enabled' => $oldState], JSON_UNESCAPED_UNICODE),
                    ':new'           => json_encode(['is_enabled' => $newState], JSON_UNESCAPED_UNICODE),
                    ':ip'            => $ipAddress,
                    ':ua'            => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                ]);
            }
            return $res;
        } catch (Throwable $e) {
            error_log('AdminContentRepository::toggleContentSection error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve aggregated KPI metrics for the Content Management dashboard.
     * All metrics computed from real database records.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total_sections'          => 0,
            'published_sections'      => 0,
            'active_hero_slides'      => 0,
            'branding_settings_count' => 0,
            'media_assets_count'      => 0,
            'total_cms_items'         => 0,
        ];

        try {
            // 1. Total sections
            $stmt = $this->db->query("SELECT COUNT(*) FROM `site_content_sections` WHERE `status` != 'archived'");
            $counts['total_sections'] = (int)$stmt->fetchColumn();

            // 2. Published sections
            $stmt = $this->db->query("SELECT COUNT(*) FROM `site_content_sections` WHERE `status` = 'published' AND `is_enabled` = 1");
            $counts['published_sections'] = (int)$stmt->fetchColumn();

            // 3. Active hero slides
            $stmt = $this->db->query("SELECT COUNT(*) FROM `site_hero_slides` WHERE `status` = 'published'");
            $counts['active_hero_slides'] = (int)$stmt->fetchColumn();

            // 4. Branding settings configured
            $stmt = $this->db->query("SELECT COUNT(*) FROM `settings` WHERE `category` IN ('branding', 'season', 'contact') AND `value` IS NOT NULL AND `value` != ''");
            $counts['branding_settings_count'] = (int)$stmt->fetchColumn();

            // 5. Media assets count (count uploaded files in uploads/site/)
            $mediaDir = function_exists('web_root_path')
                ? web_root_path('uploads/site')
                : (dirname(__DIR__, 2) . '/website/uploads/site');
            $mediaCount = 0;
            if (is_dir($mediaDir)) {
                $files = scandir($mediaDir);
                if ($files !== false) {
                    $mediaCount = count(array_filter($files, fn($f) => !in_array($f, ['.', '..', '.gitkeep'], true)));
                }
            }
            $counts['media_assets_count'] = $mediaCount;

            // 6. Total CMS items
            $counts['total_cms_items'] = $counts['total_sections'] + $counts['active_hero_slides'];
        } catch (Throwable $e) {
            error_log('AdminContentRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }
}
