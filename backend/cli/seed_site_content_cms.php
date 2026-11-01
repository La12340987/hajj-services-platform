<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Explicit CLI Seeder for Site Content CMS
 * Run from terminal: php backend/cli/seed_site_content_cms.php
 *
 * Strictly CLI-only. Never automatically invoked by web requests.
 * Idempotent, duplicate-aware, non-destructive.
 */

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "Error: This script can only be executed via the command line interface.\n");
    exit(1);
}

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Database;

echo "========================================================\n";
echo " Hajjk - Site Content CMS Seeder\n";
echo "========================================================\n\n";

try {
    $db = Database::getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, "Database connection failed: " . $e->getMessage() . "\n");
    exit(1);
}

$configFile = dirname(__DIR__) . '/config/homepage.php';
if (!file_exists($configFile)) {
    fwrite(STDERR, "Configuration file not found: {$configFile}\n");
    exit(1);
}

$config = require $configFile;

// 1. Seed Site Hero Slides
echo "[1/2] Checking site_hero_slides...\n";
try {
    $slidesCount = (int)$db->query("SELECT COUNT(*) FROM `site_hero_slides`")->fetchColumn();
    if ($slidesCount > 0) {
        echo "  -> Found {$slidesCount} existing hero slide(s). Skipping to avoid overwriting Admin edits.\n";
    } else {
        $slides = $config['slides'] ?? [];
        $insertSlide = $db->prepare("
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
                :sort_order, 'published', NOW(), NOW()
            )
        ");

        $inserted = 0;
        foreach ($slides as $s) {
            $key = (string)($s['id'] ?? ('slide-' . uniqid()));
            $insertSlide->execute([
                ':slide_key'              => $key,
                ':badge_ar'               => $s['badge_ar'] ?? null,
                ':badge_en'               => $s['badge_en'] ?? null,
                ':badge_icon'             => $s['badge_icon'] ?? 'kaaba',
                ':title_ar'               => $s['title_ar'] ?? '',
                ':highlight_ar'           => $s['highlight_ar'] ?? null,
                ':title_en'               => $s['title_en'] ?? '',
                ':highlight_en'           => $s['highlight_en'] ?? null,
                ':description_ar'         => $s['description_ar'] ?? '',
                ':description_en'         => $s['description_en'] ?? '',
                ':image_url'              => $s['image'] ?? 'images/hero/slide_kaaba.jpg',
                ':primary_cta_label_ar'   => $s['primary_cta_label_ar'] ?? null,
                ':primary_cta_label_en'   => $s['primary_cta_label_en'] ?? null,
                ':primary_cta_url'        => $s['primary_cta_url'] ?? null,
                ':secondary_cta_label_ar' => $s['secondary_cta_label_ar'] ?? null,
                ':secondary_cta_label_en' => $s['secondary_cta_label_en'] ?? null,
                ':secondary_cta_url'      => $s['secondary_cta_url'] ?? null,
                ':sort_order'             => (int)($s['sort_order'] ?? 1),
            ]);
            $inserted++;
        }
        echo "  -> Successfully seeded {$inserted} baseline hero slide(s).\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "  -> Error seeding hero slides (table might not exist, run migration first): " . $e->getMessage() . "\n");
}

// 2. Seed Site Content Sections
echo "[2/2] Checking site_content_sections...\n";
try {
    $sectionsCount = (int)$db->query("SELECT COUNT(*) FROM `site_content_sections`")->fetchColumn();
    if ($sectionsCount > 0) {
        echo "  -> Found {$sectionsCount} existing section(s). Skipping to avoid overwriting Admin edits.\n";
    } else {
        $sections = $config['sections'] ?? [];
        $insertSection = $db->prepare("
            INSERT INTO `site_content_sections` (
                `section_key`, `title_ar`, `title_en`, `subtitle_ar`, `subtitle_en`,
                `content_ar`, `content_en`, `is_enabled`, `sort_order`, `status`, `created_at`, `updated_at`
            ) VALUES (
                :section_key, :title_ar, :title_en, :subtitle_ar, :subtitle_en,
                :content_ar, :content_en, :is_enabled, :sort_order, 'published', NOW(), NOW()
            )
        ");

        $secMeta = [
            'hero_slider'        => ['ar' => 'الشريط البصري التفاعلي (Hero Slider)', 'en' => 'Interactive Hero Slider Showcase', 'desc_ar' => 'معرض الصور السينمائي الرئيسي في أعلى الصفحة', 'desc_en' => 'Main cinematic photographic slider at top of homepage'],
            'core_services'      => ['ar' => 'أبرز خدماتنا (Core Services Grid)', 'en' => 'Core Services Grid', 'desc_ar' => 'بطاقات الخدمات الأربع: الحملات، السكن، النقل، الوجبات', 'desc_en' => 'Four core service cards: Campaigns, Housing, Transport, Meals'],
            'transparency_trust' => ['ar' => 'الشفافية والموثوقية (Trust & Transparency)', 'en' => 'Trust & Transparency Principle', 'desc_ar' => 'مبدأ الشفافية والموضوعية واستبعاد البيانات المختلقة', 'desc_en' => 'Principles of transparency, neutrality and factual accuracy'],
            'campaign_preview'   => ['ar' => 'معاينة الحملات المنشورة (Campaigns Showcase)', 'en' => 'Published Campaigns Showcase', 'desc_ar' => 'استعراض مباشر للحملات المعتمدة من قاعدة البيانات', 'desc_en' => 'Direct database preview of published campaigns'],
            'representative_cta' => ['ar' => 'دعوة ممثلي الحملات (Representative CTA)', 'en' => 'Campaign Representative Invitation', 'desc_ar' => 'بطاقة دعوة أصحاب الحملات لتقديم بياناتهم للمراجعة', 'desc_en' => 'Invitation card for representatives to submit campaign data'],
            'footer_info'        => ['ar' => 'تذييل الموقع العام (Public Website Footer)', 'en' => 'Public Website Footer', 'desc_ar' => 'إخلاء المسؤولية المستقل وروابط المنصة والوصول السريع', 'desc_en' => 'Independent platform disclaimer and quick navigation links'],
        ];

        $order = 1;
        $insertedSec = 0;
        foreach ($secMeta as $k => $meta) {
            $insertSection->execute([
                ':section_key' => $k,
                ':title_ar'    => $meta['ar'],
                ':title_en'    => $meta['en'],
                ':subtitle_ar' => $meta['desc_ar'],
                ':subtitle_en' => $meta['desc_en'],
                ':content_ar'  => null,
                ':content_en'  => null,
                ':is_enabled'  => 1,
                ':sort_order'  => $order++,
            ]);
            $insertedSec++;
        }
        echo "  -> Successfully seeded {$insertedSec} content section(s).\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "  -> Error seeding content sections: " . $e->getMessage() . "\n");
}

echo "\nSeeding process completed.\n";
