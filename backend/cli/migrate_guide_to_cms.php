<?php
declare(strict_types=1);

/**
 * Hajjk Platform - One-time CLI Importer: Migrate Guide Config to Database CMS
 * Usage: php backend/cli/migrate_guide_to_cms.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die("Access denied: CLI execution only.\n");
}

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\core\Database;
use Throwable;

echo "========================================================\n";
echo "Hajjk Guide CMS - Database Migration & Content Importer\n";
echo "========================================================\n\n";

try {
    $pdo = Database::getConnection();
    echo "[OK] Connected to database: hajj_services_db\n";
} catch (Throwable $e) {
    die("[ERROR] Database connection failed: " . $e->getMessage() . "\n");
}

// 1. Ensure CMS tables exist
$migrationSqlFile = dirname(__DIR__, 2) . '/database/migrations/2026_10_26_create_guide_cms.sql';
if (file_exists($migrationSqlFile)) {
    echo "[INFO] Running schema migration file: database/migrations/2026_10_26_create_guide_cms.sql\n";
    $sql = file_get_contents($migrationSqlFile);
    try {
        $pdo->exec($sql);
        echo "[OK] Tables guide_sections, guide_contents, guide_faqs verified/created.\n";
    } catch (Throwable $e) {
        die("[ERROR] Schema execution failed: " . $e->getMessage() . "\n");
    }
} else {
    die("[ERROR] Migration SQL file missing.\n");
}

// 2. Check if content is already populated to ensure idempotency
$existingSectionCount = (int)$pdo->query("SELECT COUNT(*) FROM guide_sections")->fetchColumn();
$existingContentCount = (int)$pdo->query("SELECT COUNT(*) FROM guide_contents")->fetchColumn();
$existingFaqCount     = (int)$pdo->query("SELECT COUNT(*) FROM guide_faqs")->fetchColumn();

if ($existingSectionCount > 0 && $existingContentCount > 0) {
    echo "\n[NOTICE] Guide CMS already contains data:\n";
    echo "  - Existing Sections: {$existingSectionCount}\n";
    echo "  - Existing Contents: {$existingContentCount}\n";
    echo "  - Existing FAQs:     {$existingFaqCount}\n";
    echo "[SKIPPED] To avoid overwriting administrator edits, existing records were preserved.\n";
    exit(0);
}

// 3. Load authoritative source configuration
$configFile = dirname(__DIR__) . '/config/guide.php';
if (!file_exists($configFile)) {
    die("[ERROR] Guide config file not found at: {$configFile}\n");
}

$config = require $configFile;
echo "[INFO] Loaded source configuration from backend/config/guide.php\n";

$pdo->beginTransaction();

try {
    // ----------------------------------------------------
    // Step A: Migrate Sections
    // ----------------------------------------------------
    echo "\n--- Migrating Sections ---\n";
    $sectionMap = []; // slug => id
    $secStmt = $pdo->prepare("
        INSERT INTO guide_sections (slug, title_ar, title_en, description_ar, description_en, icon, sort_order, status, created_at, updated_at)
        VALUES (:slug, :title_ar, :title_en, :desc_ar, :desc_en, :icon, :sort_order, 'active', NOW(), NOW())
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), title_ar = VALUES(title_ar), title_en = VALUES(title_en)
    ");

    $categories = $config['categories'] ?? [];
    foreach ($categories as $idx => $cat) {
        $slug = (string)($cat['id'] ?? 'sec-' . ($idx + 1));
        $secStmt->execute([
            ':slug'        => $slug,
            ':title_ar'    => (string)($cat['title_ar'] ?? ''),
            ':title_en'    => (string)($cat['title_en'] ?? ''),
            ':desc_ar'     => (string)($cat['badge_ar'] ?? null),
            ':desc_en'     => (string)($cat['badge_en'] ?? null),
            ':icon'        => (string)($cat['icon'] ?? 'book'),
            ':sort_order'  => ($idx + 1) * 10,
        ]);
        $sectionId = (int)$pdo->lastInsertId();
        if ($sectionId === 0) {
            $q = $pdo->prepare("SELECT id FROM guide_sections WHERE slug = :slug");
            $q->execute([':slug' => $slug]);
            $sectionId = (int)$q->fetchColumn();
        }
        $sectionMap[$slug] = $sectionId;
        echo "  [+] Section: {$slug} -> ID {$sectionId}\n";
    }

    // ----------------------------------------------------
    // Step B: Migrate Guide Contents
    // ----------------------------------------------------
    echo "\n--- Migrating Contents ---\n";
    $cntStmt = $pdo->prepare("
        INSERT INTO guide_contents (
            guide_section_id, slug, content_type, title_ar, title_en, 
            summary_ar, summary_en, body_ar, body_en, notice_ar, notice_en, 
            sort_order, publication_status, published_at, created_at, updated_at
        ) VALUES (
            :guide_section_id, :slug, :content_type, :title_ar, :title_en,
            :summary_ar, :summary_en, :body_ar, :body_en, :notice_ar, :notice_en,
            :sort_order, 'published', NOW(), NOW(), NOW()
        )
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)
    ");

    $contentsCount = 0;

    // 1. Stages (Ritual stages)
    $stagesSectionId = $sectionMap['stages'] ?? array_values($sectionMap)[0];
    foreach ($config['stages'] ?? [] as $sIdx => $stage) {
        $slug = (string)($stage['id'] ?? 'stage-' . ($sIdx + 1));
        $bodyAr = !empty($stage['key_points_ar']) ? implode("\n", $stage['key_points_ar']) : (string)($stage['summary_ar'] ?? '');
        $bodyEn = !empty($stage['key_points_en']) ? implode("\n", $stage['key_points_en']) : (string)($stage['summary_en'] ?? '');

        $cntStmt->execute([
            ':guide_section_id'  => $stagesSectionId,
            ':slug'              => $slug,
            ':content_type'      => 'ritual_stage',
            ':title_ar'          => (string)($stage['title_ar'] ?? ''),
            ':title_en'          => (string)($stage['title_en'] ?? ''),
            ':summary_ar'        => (string)($stage['summary_ar'] ?? null),
            ':summary_en'        => (string)($stage['summary_en'] ?? null),
            ':body_ar'           => $bodyAr,
            ':body_en'           => $bodyEn,
            ':notice_ar'         => (string)($stage['notice_ar'] ?? null),
            ':notice_en'         => (string)($stage['notice_en'] ?? null),
            ':sort_order'        => (int)($stage['sort_order'] ?? ($sIdx + 1)),
        ]);
        $contentsCount++;
        echo "  [+] Ritual Stage: {$slug}\n";
    }

    // 2. Health Guidelines
    $healthSectionId = $sectionMap['health'] ?? $stagesSectionId;
    foreach ($config['health'] ?? [] as $hIdx => $h) {
        $slug = (string)($h['id'] ?? 'health-' . ($hIdx + 1));
        $pointsAr = !empty($h['points_ar']) ? implode("\n", $h['points_ar']) : '';
        $pointsEn = !empty($h['points_en']) ? implode("\n", $h['points_en']) : '';
        $summaryAr = !empty($h['points_ar']) ? implode(' • ', array_slice($h['points_ar'], 0, 2)) : '';
        $summaryEn = !empty($h['points_en']) ? implode(' • ', array_slice($h['points_en'], 0, 2)) : '';

        $cntStmt->execute([
            ':guide_section_id'  => $healthSectionId,
            ':slug'              => $slug,
            ':content_type'      => 'health_guidance',
            ':title_ar'          => (string)($h['title_ar'] ?? ''),
            ':title_en'          => (string)($h['title_en'] ?? ''),
            ':summary_ar'        => $summaryAr,
            ':summary_en'        => $summaryEn,
            ':body_ar'           => $pointsAr ?: $summaryAr,
            ':body_en'           => $pointsEn ?: $summaryEn,
            ':notice_ar'         => null,
            ':notice_en'         => null,
            ':sort_order'        => ($hIdx + 1),
        ]);
        $contentsCount++;
        echo "  [+] Health Item: {$slug}\n";
    }

    // 3. Safety Guidelines
    $safetySectionId = $sectionMap['safety'] ?? $stagesSectionId;
    foreach ($config['safety'] ?? [] as $sfIdx => $s) {
        $slug = (string)($s['id'] ?? 'safety-' . ($sfIdx + 1));
        $pointsAr = !empty($s['points_ar']) ? implode("\n", $s['points_ar']) : '';
        $pointsEn = !empty($s['points_en']) ? implode("\n", $s['points_en']) : '';
        $summaryAr = !empty($s['points_ar']) ? implode(' • ', array_slice($s['points_ar'], 0, 2)) : '';
        $summaryEn = !empty($s['points_en']) ? implode(' • ', array_slice($s['points_en'], 0, 2)) : '';

        $cntStmt->execute([
            ':guide_section_id'  => $safetySectionId,
            ':slug'              => $slug,
            ':content_type'      => 'safety_notice',
            ':title_ar'          => (string)($s['title_ar'] ?? ''),
            ':title_en'          => (string)($s['title_en'] ?? ''),
            ':summary_ar'        => $summaryAr,
            ':summary_en'        => $summaryEn,
            ':body_ar'           => $pointsAr ?: $summaryAr,
            ':body_en'           => $pointsEn ?: $summaryEn,
            ':notice_ar'         => null,
            ':notice_en'         => null,
            ':sort_order'        => ($sfIdx + 1),
        ]);
        $contentsCount++;
        echo "  [+] Safety Item: {$slug}\n";
    }

    // 4. Checklist Items
    $prepSectionId = $sectionMap['preparation'] ?? $stagesSectionId;
    foreach ($config['checklist'] ?? [] as $cIdx => $c) {
        $slug = (string)($c['id'] ?? 'chk-' . ($cIdx + 1));
        $titleAr = (string)($c['title_ar'] ?? '');
        $titleEn = (string)($c['title_en'] ?? '');

        $cntStmt->execute([
            ':guide_section_id'  => $prepSectionId,
            ':slug'              => $slug,
            ':content_type'      => 'preparation',
            ':title_ar'          => $titleAr,
            ':title_en'          => $titleEn,
            ':summary_ar'        => 'عنصر أساسي من تجهيزات ومستلزمات رحلة الحاج النظامية.',
            ':summary_en'        => 'Essential necessity for the pilgrim’s official journey preparation.',
            ':body_ar'           => $titleAr,
            ':body_en'           => $titleEn,
            ':notice_ar'         => null,
            ':notice_en'         => null,
            ':sort_order'        => ($cIdx + 1),
        ]);
        $contentsCount++;
        echo "  [+] Checklist Item: {$slug}\n";
    }

    // 5. Notices
    $noticesSectionId = $sectionMap['notices'] ?? $stagesSectionId;
    foreach ($config['notices'] ?? [] as $nIdx => $n) {
        $slug = (string)($n['id'] ?? 'notice-' . ($nIdx + 1));
        $titleAr = (string)($n['title_ar'] ?? '');
        $titleEn = (string)($n['title_en'] ?? '');
        $textAr = (string)($n['text_ar'] ?? '');
        $textEn = (string)($n['text_en'] ?? '');

        $cntStmt->execute([
            ':guide_section_id'  => $noticesSectionId,
            ':slug'              => $slug,
            ':content_type'      => 'safety_notice',
            ':title_ar'          => $titleAr,
            ':title_en'          => $titleEn,
            ':summary_ar'        => $textAr,
            ':summary_en'        => $textEn,
            ':body_ar'           => $textAr,
            ':body_en'           => $textEn,
            ':notice_ar'         => $textAr,
            ':notice_en'         => $textEn,
            ':sort_order'        => ($nIdx + 1),
        ]);
        $contentsCount++;
        echo "  [+] Notice: {$slug}\n";
    }

    // ----------------------------------------------------
    // Step C: Migrate FAQs
    // ----------------------------------------------------
    echo "\n--- Migrating FAQs ---\n";
    $faqSectionId = $sectionMap['faq'] ?? null;
    $faqStmt = $pdo->prepare("
        INSERT INTO guide_faqs (
            guide_section_id, question_ar, question_en, answer_ar, answer_en, 
            sort_order, publication_status, published_at, created_at, updated_at
        ) VALUES (
            :guide_section_id, :q_ar, :q_en, :a_ar, :a_en,
            :sort_order, 'published', NOW(), NOW(), NOW()
        )
    ");

    $faqsCount = 0;
    foreach ($config['faqs'] ?? [] as $fIdx => $f) {
        $faqStmt->execute([
            ':guide_section_id'  => $faqSectionId,
            ':q_ar'              => (string)($f['question_ar'] ?? ''),
            ':q_en'              => (string)($f['question_en'] ?? ''),
            ':a_ar'              => (string)($f['answer_ar'] ?? ''),
            ':a_en'              => (string)($f['answer_en'] ?? ''),
            ':sort_order'        => (int)($f['sort_order'] ?? ($fIdx + 1)),
        ]);
        $faqsCount++;
        echo "  [+] FAQ: " . mb_substr((string)($f['question_ar'] ?? ''), 0, 40) . "...\n";
    }

    // ----------------------------------------------------
    // Step D: Write audit trail log
    // ----------------------------------------------------
    try {
        $auditStmt = $pdo->prepare("
            INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, new_values, created_at)
            VALUES (NULL, 'guide_cms_migrated', 'guide_system', 1, :vals, NOW())
        ");
        $auditStmt->execute([
            ':vals' => json_encode([
                'sections_migrated' => count($categories),
                'contents_migrated' => $contentsCount,
                'faqs_migrated'     => $faqsCount,
                'source'            => 'backend/config/guide.php',
            ], JSON_UNESCAPED_UNICODE)
        ]);
    } catch (Throwable $e) {
        // Audit log insert optional if table differs
    }

    $pdo->commit();

    echo "\n========================================================\n";
    echo "[SUCCESS] Migration completed successfully!\n";
    echo "  - Total Sections Migrated: " . count($categories) . "\n";
    echo "  - Total Contents Migrated: {$contentsCount}\n";
    echo "  - Total FAQs Migrated:     {$faqsCount}\n";
    echo "========================================================\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("\n[ERROR] Migration failed and was rolled back: " . $e->getMessage() . "\n");
}
