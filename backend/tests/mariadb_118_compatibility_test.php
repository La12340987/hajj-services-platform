<?php
declare(strict_types=1);

/**
 * Hajjk — MariaDB 10.4.27 & 11.8.9 Compatibility & Referential Integrity Test Suite
 *
 * Verifies:
 *   1. Schema compliance (STORED keys, uq_company_season_camp_cat_norm, ON DELETE RESTRICT on campaign/category FKs)
 *   2. Duplicate prevention (NULL/NULL, camp/NULL, NULL/cat, camp/cat, distinct, UPDATE dup, concurrent dual-connection race)
 *   3. Referential integrity (valid refs, invalid FK rejection, campaign deletion safe detach + conflict block,
 *      category deletion safe detach + conflict block + campaign-usage block, company deletion cascade & protection,
 *      zero inconsistent normalized keys, zero orphans, CHECK TABLE EXTENDED)
 *   4. Application workflows (participation create, edit, document upload/path protection, submit, review approve/reject,
 *      public verified visibility, representative ownership restriction)
 *
 * Uses strictly isolated fixtures and guarantees full cleanup in finally{}.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Database;
use HajjPlatform\Repositories\AdminCampaignCategoryRepository;
use HajjPlatform\Repositories\AdminCampaignRepository;
use HajjPlatform\Repositories\CompanySeasonParticipationRepository;
use HajjPlatform\Services\AdminCampaignCategoryService;

$pdo = Database::getConnection();
$engineVersion = (string)$pdo->query("SELECT VERSION()")->fetchColumn();
echo "=== Hajjk MariaDB 11.8 Compatibility & Integrity Test Suite ===\n";
echo "Database: " . (string)$pdo->query("SELECT DATABASE()")->fetchColumn() . " | Engine: {$engineVersion}\n\n";

$passed = 0;
$failed = 0;
$suiteStats = [];

function assertCompat(string $group, string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed, $suiteStats;
    if (!isset($suiteStats[$group])) {
        $suiteStats[$group] = ['passed' => 0, 'failed' => 0];
    }
    if ($cond) {
        $passed++;
        $suiteStats[$group]['passed']++;
        echo "  [PASS] ({$group}) {$name}\n";
    } else {
        $failed++;
        $suiteStats[$group]['failed']++;
        echo "  [FAIL] ({$group}) {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

$cleanup = [
    'participations' => [],
    'campaigns'      => [],
    'categories'     => [],
    'companies'      => [],
    'users'          => [],
    'files'          => [],
    'audit_after_id' => (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM audit_logs")->fetchColumn(),
    'rev_after_id'   => (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM admin_review_actions")->fetchColumn(),
];

try {
    // =========================================================================
    // 1. SCHEMA & FK RULE VERIFICATION
    // =========================================================================
    $fkRules = $pdo->query("
        SELECT CONSTRAINT_NAME, DELETE_RULE
        FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = 'company_season_participations'
        ORDER BY CONSTRAINT_NAME
    ")->fetchAll(PDO::FETCH_KEY_PAIR);

    assertCompat('Schema', 'fk_csp_campaign and fk_csp_category use ON DELETE RESTRICT (MariaDB 11.8.9 safe)',
        ($fkRules['fk_csp_campaign'] ?? '') === 'RESTRICT' && ($fkRules['fk_csp_category'] ?? '') === 'RESTRICT',
        json_encode($fkRules)
    );
    assertCompat('Schema', 'fk_csp_company uses ON DELETE CASCADE and user/source FKs preserve ON DELETE SET NULL',
        ($fkRules['fk_csp_company'] ?? '') === 'CASCADE' &&
        ($fkRules['fk_csp_submitted_by'] ?? '') === 'SET NULL' &&
        ($fkRules['fk_csp_reviewed_by'] ?? '') === 'SET NULL' &&
        ($fkRules['fk_csp_source_ref'] ?? '') === 'SET NULL',
        json_encode($fkRules)
    );

    $colRows = $pdo->query("SHOW COLUMNS FROM company_season_participations WHERE Field IN ('campaign_key','category_key')")->fetchAll(PDO::FETCH_ASSOC);
    $storedCount = 0;
    foreach ($colRows as $cr) {
        if (str_contains(strtoupper((string)$cr['Extra']), 'STORED GENERATED')) {
            $storedCount++;
        }
    }
    assertCompat('Schema', 'campaign_key and category_key are STORED GENERATED columns', $storedCount === 2, "stored={$storedCount}");

    // Setup isolated fixtures
    $adminRoleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'admin' LIMIT 1")->fetchColumn();
    $repRoleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'campaign_representative' LIMIT 1")->fetchColumn();
    $suffix = (string)time() . '_' . random_int(1000, 9999);

    $insUser = $pdo->prepare("
        INSERT INTO users (role_id, full_name, email, phone, password, is_active, approval_status, created_at, updated_at)
        VALUES (:role, :name, :email, :phone, :pass, 1, 'approved', NOW(), NOW())
    ");
    $hash = password_hash('TestCompatPass123!', PASSWORD_BCRYPT);

    $insUser->execute([':role' => $adminRoleId, ':name' => "Compat Admin {$suffix}", ':email' => "cadmin_{$suffix}@test.local", ':phone' => '0590000001', ':pass' => $hash]);
    $adminId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $adminId;

    $insUser->execute([':role' => $repRoleId, ':name' => "Compat Rep A {$suffix}", ':email' => "crepa_{$suffix}@test.local", ':phone' => '0590000002', ':pass' => $hash]);
    $repAId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $repAId;

    $insUser->execute([':role' => $repRoleId, ':name' => "Compat Rep B {$suffix}", ':email' => "crepb_{$suffix}@test.local", ':phone' => '0590000003', ':pass' => $hash]);
    $repBId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $repBId;

    $insComp = $pdo->prepare("
        INSERT INTO companies (representative_id, name_ar, name_en, license_number, approval_status, license_status, created_at, updated_at)
        VALUES (:rep, :ar, :en, :lic, 'approved', 'verified', NOW(), NOW())
    ");
    $insComp->execute([':rep' => $repAId, ':ar' => "شركة توافق أ {$suffix}", ':en' => "Compat Co A {$suffix}", ':lic' => "LIC-CA-{$suffix}"]);
    $compAId = (int)$pdo->lastInsertId();
    $cleanup['companies'][] = $compAId;

    $insComp->execute([':rep' => $repBId, ':ar' => "شركة توافق ب {$suffix}", ':en' => "Compat Co B {$suffix}", ':lic' => "LIC-CB-{$suffix}"]);
    $compBId = (int)$pdo->lastInsertId();
    $cleanup['companies'][] = $compBId;

    $insCat = $pdo->prepare("
        INSERT INTO campaign_categories (code, name_ar, name_en, sort_order, is_active, created_at, updated_at)
        VALUES (:code, :ar, :en, 99, 1, NOW(), NOW())
    ");
    $insCat->execute([':code' => "compat_cat1_{$suffix}", ':ar' => "تصنيف توافق 1 {$suffix}", ':en' => "Compat Cat 1 {$suffix}"]);
    $cat1Id = (int)$pdo->lastInsertId();
    $cleanup['categories'][] = $cat1Id;

    $insCat->execute([':code' => "compat_cat2_{$suffix}", ':ar' => "تصنيف توافق 2 {$suffix}", ':en' => "Compat Cat 2 {$suffix}"]);
    $cat2Id = (int)$pdo->lastInsertId();
    $cleanup['categories'][] = $cat2Id;

    $insCat->execute([':code' => "compat_cat3_{$suffix}", ':ar' => "تصنيف توافق 3 {$suffix}", ':en' => "Compat Cat 3 {$suffix}"]);
    $cat3Id = (int)$pdo->lastInsertId();
    $cleanup['categories'][] = $cat3Id;

    $insCamp = $pdo->prepare("
        INSERT INTO campaigns (company_id, category_id, campaign_name_ar, campaign_name_en, slug, season_year, visibility_status, verification_summary, created_at, updated_at)
        VALUES (:co, :cat, :ar, :en, :slug, :season, 'published', 'verified', NOW(), NOW())
    ");
    $insCamp->execute([':co' => $compAId, ':cat' => $cat1Id, ':ar' => "حملة توافق 1 {$suffix}", ':en' => "Compat Camp 1 {$suffix}", ':slug' => "compat-camp1-{$suffix}", ':season' => 2024]);
    $camp1Id = (int)$pdo->lastInsertId();
    $cleanup['campaigns'][] = $camp1Id;

    $insCamp->execute([':co' => $compAId, ':cat' => $cat1Id, ':ar' => "حملة توافق 2 {$suffix}", ':en' => "Compat Camp 2 {$suffix}", ':slug' => "compat-camp2-{$suffix}", ':season' => 2025]);
    $camp2Id = (int)$pdo->lastInsertId();
    $cleanup['campaigns'][] = $camp2Id;

    $insCamp->execute([':co' => $compAId, ':cat' => $cat1Id, ':ar' => "حملة توافق 3 {$suffix}", ':en' => "Compat Camp 3 {$suffix}", ':slug' => "compat-camp3-{$suffix}", ':season' => 2026]);
    $camp3Id = (int)$pdo->lastInsertId();
    $cleanup['campaigns'][] = $camp3Id;

    $partRepo = new CompanySeasonParticipationRepository($pdo);
    $adminCampRepo = new AdminCampaignRepository($pdo);
    $catRepo = new AdminCampaignCategoryRepository($pdo);
    $catService = new AdminCampaignCategoryService($catRepo);

    // =========================================================================
    // 2. DUPLICATE PREVENTION TESTS
    // =========================================================================
    $expectDbDup = function (callable $fn): bool {
        try {
            $fn();
            return false;
        } catch (PDOException $e) {
            return ((string)$e->getCode() === '23000');
        }
    };

    // 2a. (NULL, NULL)
    $r1 = $partRepo->create(['company_id' => $compAId, 'season_year' => 2022, 'campaign_id' => null, 'category_id' => null], $repAId);
    if (!empty($r1['id'])) $cleanup['participations'][] = (int)$r1['id'];
    assertCompat('DuplicatePrevention', 'Same company+season with NULL campaign and NULL category rejected by DB',
        $r1['success'] === true && $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2022, NULL, NULL)"))
    );

    // 2b. (campaign, NULL)
    $r2 = $partRepo->create(['company_id' => $compAId, 'season_year' => 2022, 'campaign_id' => $camp1Id, 'category_id' => null], $repAId);
    if (!empty($r2['id'])) $cleanup['participations'][] = (int)$r2['id'];
    assertCompat('DuplicatePrevention', 'Same company+season+campaign with NULL category rejected by DB',
        $r2['success'] === true && $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2022, {$camp1Id}, NULL)"))
    );

    // 2c. (NULL, category)
    $r3 = $partRepo->create(['company_id' => $compAId, 'season_year' => 2022, 'campaign_id' => null, 'category_id' => $cat1Id], $repAId);
    if (!empty($r3['id'])) $cleanup['participations'][] = (int)$r3['id'];
    assertCompat('DuplicatePrevention', 'Same company+season+category with NULL campaign rejected by DB',
        $r3['success'] === true && $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2022, NULL, {$cat1Id})"))
    );

    // 2d. (campaign, category)
    $r4 = $partRepo->create(['company_id' => $compAId, 'season_year' => 2022, 'campaign_id' => $camp1Id, 'category_id' => $cat1Id], $repAId);
    if (!empty($r4['id'])) $cleanup['participations'][] = (int)$r4['id'];
    assertCompat('DuplicatePrevention', 'Same company+season+campaign+category rejected by DB',
        $r4['success'] === true && $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2022, {$camp1Id}, {$cat1Id})"))
    );

    // 2e. Valid distinct combinations all exist (4 rows for 2022)
    $cnt2022 = (int)$pdo->query("SELECT COUNT(*) FROM company_season_participations WHERE company_id = {$compAId} AND season_year = 2022")->fetchColumn();
    assertCompat('DuplicatePrevention', 'All 4 valid distinct combinations for same company+season persisted', $cnt2022 === 4, "count={$cnt2022}");

    // 2f. Duplicate-producing UPDATE blocked
    $dupUpdBlocked = $expectDbDup(fn() => $pdo->exec("UPDATE company_season_participations SET campaign_id = NULL WHERE id = " . (int)$r2['id']));
    assertCompat('DuplicatePrevention', 'Duplicate-producing UPDATE blocked by DB unique index', $dupUpdBlocked);

    // 2g. Concurrent dual-connection duplicate insertion attempt (Connection 1 holds uncommitted row, Connection 2 tries inserting same tuple)
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST') ?: '127.0.0.1',
        getenv('DB_PORT') ?: '3306',
        (string)$pdo->query("SELECT DATABASE()")->fetchColumn()
    );
    $dbUser = getenv('DB_USER') ?: (getenv('DB_USERNAME') ?: 'root');
    $dbPass = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : (getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : '');
    $conn1 = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $conn2 = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $conn2->exec("SET SESSION innodb_lock_wait_timeout = 2");
    $conn1->beginTransaction();
    $conn1->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2021, NULL, NULL)");
    $concurrentBlocked = false;
    try {
        $conn2->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2021, NULL, NULL)");
    } catch (PDOException $e) {
        // InnoDB blocks conn2 with lock wait timeout (HY000/1205) or duplicate entry (23000/1062) — NEVER allows both!
        $concurrentBlocked = in_array((string)$e->getCode(), ['23000', 'HY000'], true);
    }
    $conn1->rollBack();
    $rem2021 = (int)$pdo->query("SELECT COUNT(*) FROM company_season_participations WHERE company_id = {$compAId} AND season_year = 2021")->fetchColumn();
    assertCompat('DuplicatePrevention', 'Concurrent dual-connection duplicate insert cannot bypass uniqueness', $concurrentBlocked && $rem2021 === 0);

    // =========================================================================
    // 3. REFERENTIAL INTEGRITY & SAFE DELETION WORKFLOWS
    // =========================================================================
    // 3a. Invalid FK rejection
    assertCompat('ReferentialIntegrity', 'Invalid campaign_id foreign key rejected',
        $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2019, 999999999, NULL)"))
    );
    assertCompat('ReferentialIntegrity', 'Invalid category_id foreign key rejected',
        $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2019, NULL, 999999999)"))
    );

    // 3b. Raw SQL DELETE FROM campaigns with linked participation blocked by ON DELETE RESTRICT
    $pCampSafe = $partRepo->create(['company_id' => $compAId, 'season_year' => 2025, 'campaign_id' => $camp2Id, 'category_id' => $cat2Id], $repAId);
    $pCampSafeId = (int)($pCampSafe['id'] ?? 0);
    if ($pCampSafeId > 0) $cleanup['participations'][] = $pCampSafeId;

    assertCompat('ReferentialIntegrity', 'Raw SQL DELETE on referenced campaign blocked by ON DELETE RESTRICT',
        $expectDbDup(fn() => $pdo->exec("DELETE FROM campaigns WHERE id = {$camp2Id}"))
    );

    // 3c. Safe campaign permanent deletion WITH linked participation and NO conflict
    $delSafeCamp = $adminCampRepo->deleteCampaignPermanently($camp2Id, $adminId, '127.0.0.1', 'CompatTest');
    $postDetachCampRow = $pdo->query("SELECT id, campaign_id, campaign_key, category_id, category_key FROM company_season_participations WHERE id = {$pCampSafeId}")->fetch(PDO::FETCH_ASSOC);
    $camp2Gone = (int)$pdo->query("SELECT COUNT(*) FROM campaigns WHERE id = {$camp2Id}")->fetchColumn() === 0;
    $postDetachDupBlocked = $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2025, NULL, {$cat2Id})"));
    assertCompat('ReferentialIntegrity', 'Safe permanent campaign deletion detaches participation, updates campaign_key=0, preserves record & uniqueness',
        ($delSafeCamp['success'] ?? false) === true &&
        $camp2Gone &&
        $postDetachCampRow !== false &&
        $postDetachCampRow['campaign_id'] === null &&
        (int)$postDetachCampRow['campaign_key'] === 0 &&
        (int)$postDetachCampRow['category_id'] === $cat2Id &&
        $postDetachDupBlocked
    );

    // 3d. Campaign deletion WITH duplicate conflict (camp1 in 2022 has BOTH (compA,2022,NULL,NULL) and (compA,2022,camp1,NULL)!)
    $delConflictCamp = $adminCampRepo->deleteCampaignPermanently($camp1Id, $adminId, '127.0.0.1', 'CompatTest');
    $camp1StillExists = (int)$pdo->query("SELECT COUNT(*) FROM campaigns WHERE id = {$camp1Id}")->fetchColumn() === 1;
    $partCount2022Still4 = (int)$pdo->query("SELECT COUNT(*) FROM company_season_participations WHERE company_id = {$compAId} AND season_year = 2022")->fetchColumn() === 4;
    assertCompat('ReferentialIntegrity', 'Conflicting campaign deletion safely blocked & rolled back without deleting historical records',
        ($delConflictCamp['success'] ?? true) === false &&
        ($delConflictCamp['conflict'] ?? false) === true &&
        $camp1StillExists &&
        $partCount2022Still4
    );

    // 3e. Category deletion blocked when used by campaigns
    $delCatUsed = $catService->deleteCategory($cat1Id);
    assertCompat('ReferentialIntegrity', 'Category deletion blocked when referenced by campaigns',
        ($delCatUsed['success'] ?? true) === false && ($delCatUsed['blocked'] ?? false) === true
    );

    // 3f. Category deletion WITH linked participation and NO conflict (cat3 has 0 campaigns, 1 participation in 2023)
    $pCatSafe = $partRepo->create(['company_id' => $compAId, 'season_year' => 2023, 'campaign_id' => null, 'category_id' => $cat3Id], $repAId);
    $pCatSafeId = (int)($pCatSafe['id'] ?? 0);
    if ($pCatSafeId > 0) $cleanup['participations'][] = $pCatSafeId;

    assertCompat('ReferentialIntegrity', 'Raw SQL DELETE on referenced category blocked by ON DELETE RESTRICT',
        $expectDbDup(fn() => $pdo->exec("DELETE FROM campaign_categories WHERE id = {$cat3Id}"))
    );

    $delCatSafe = $catService->deleteCategory($cat3Id);
    $postDetachCatRow = $pdo->query("SELECT id, category_id, category_key FROM company_season_participations WHERE id = {$pCatSafeId}")->fetch(PDO::FETCH_ASSOC);
    $cat3Gone = (int)$pdo->query("SELECT COUNT(*) FROM campaign_categories WHERE id = {$cat3Id}")->fetchColumn() === 0;
    $postDetachCatDupBlocked = $expectDbDup(fn() => $pdo->exec("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES ({$compAId}, 2023, NULL, NULL)"));
    assertCompat('ReferentialIntegrity', 'Safe category deletion detaches participation, updates category_key=0, preserves record & uniqueness',
        ($delCatSafe['success'] ?? false) === true &&
        $cat3Gone &&
        $postDetachCatRow !== false &&
        $postDetachCatRow['category_id'] === null &&
        (int)$postDetachCatRow['category_key'] === 0 &&
        $postDetachCatDupBlocked
    );

    // 3g. Category deletion WITH duplicate conflict (cat2 has 0 campaigns; 2025 already has (compA,2025,NULL,cat2) — add (compA,2025,NULL,NULL) to create conflict!)
    $pCatConflictBase = $partRepo->create(['company_id' => $compAId, 'season_year' => 2025, 'campaign_id' => null, 'category_id' => null], $repAId);
    if (!empty($pCatConflictBase['id'])) $cleanup['participations'][] = (int)$pCatConflictBase['id'];

    $delCatConflict = $catService->deleteCategory($cat2Id);
    $cat2StillExists = (int)$pdo->query("SELECT COUNT(*) FROM campaign_categories WHERE id = {$cat2Id}")->fetchColumn() === 1;
    $cat2PartStillIntact = (int)$pdo->query("SELECT category_id FROM company_season_participations WHERE id = {$pCampSafeId}")->fetchColumn() === $cat2Id;
    assertCompat('ReferentialIntegrity', 'Conflicting category deletion safely blocked & rolled back without deleting historical records',
        ($delCatConflict['success'] ?? true) === false &&
        ($delCatConflict['blocked'] ?? false) === true &&
        ($delCatConflict['conflict'] ?? false) === true &&
        $cat2StillExists &&
        $cat2PartStillIntact
    );

    // 3h. Company deletion behavior (company B with NULL-campaign participation cascades cleanly)
    $pCoB = $partRepo->create(['company_id' => $compBId, 'season_year' => 2024, 'campaign_id' => null, 'category_id' => null], $repBId);
    $pCoBId = (int)($pCoB['id'] ?? 0);
    $pdo->exec("DELETE FROM companies WHERE id = {$compBId}");
    $coBCascaded = ((int)$pdo->query("SELECT COUNT(*) FROM company_season_participations WHERE id = {$pCoBId}")->fetchColumn()) === 0;
    assertCompat('ReferentialIntegrity', 'Company deletion cascades cleanly to company_season_participations (ON DELETE CASCADE)', $coBCascaded);

    // 3i. Normalized key consistency, zero orphans, and CHECK TABLE EXTENDED
    $inconsistentKeys = (int)$pdo->query("
        SELECT COUNT(*) FROM company_season_participations
        WHERE campaign_key != IFNULL(campaign_id, 0) OR category_key != IFNULL(category_id, 0)
    ")->fetchColumn();
    $orphans = (int)$pdo->query("
        SELECT COUNT(*) FROM company_season_participations p
        LEFT JOIN companies co ON co.id = p.company_id
        LEFT JOIN campaigns ca ON ca.id = p.campaign_id
        LEFT JOIN campaign_categories cc ON cc.id = p.category_id
        WHERE co.id IS NULL
           OR (p.campaign_id IS NOT NULL AND ca.id IS NULL)
           OR (p.category_id IS NOT NULL AND cc.id IS NULL)
    ")->fetchColumn();
    $chkRows = $pdo->query("CHECK TABLE company_season_participations EXTENDED")->fetchAll(PDO::FETCH_ASSOC);
    $chkOk = !empty($chkRows) && end($chkRows)['Msg_text'] === 'OK';
    assertCompat('ReferentialIntegrity', 'Zero inconsistent normalized keys, zero orphans, and CHECK TABLE EXTENDED OK',
        $inconsistentKeys === 0 && $orphans === 0 && $chkOk,
        "inconsistent={$inconsistentKeys}, orphans={$orphans}, chk=" . json_encode($chkRows)
    );

    // =========================================================================
    // 4. APPLICATION WORKFLOWS (Create, Edit, Document, Submit, Approve/Reject, Public, Ownership)
    // =========================================================================
    $wfCreate = $partRepo->create([
        'company_id'           => $compAId,
        'season_year'          => 2020,
        'campaign_id'          => $camp3Id,
        'category_id'          => $cat1Id,
        'package_count'        => 3,
        'permit_number'        => "PRM-WF-{$suffix}",
        'description_ar'       => 'مشاركة تاريخية اختبارية',
        'supporting_reference' => 'مرجع توثيق رسمي',
    ], $repAId);
    $wfId = (int)($wfCreate['id'] ?? 0);
    if ($wfId > 0) $cleanup['participations'][] = $wfId;

    $wfEdit = $partRepo->update($wfId, ['package_count' => 4, 'description_en' => 'Updated historical note'], $repAId);

    // Attach private document outside public_html (under company subdir as required by resolveSafePhysicalPath)
    $privDir = dirname(__DIR__) . "/storage/private_documents/participations/{$compAId}";
    if (!is_dir($privDir)) mkdir($privDir, 0750, true);
    $docFile = $privDir . "/compat_test_{$suffix}.pdf";
    file_put_contents($docFile, "%PDF-1.4\n%CompatTest\n%%EOF\n");
    $cleanup['files'][] = $docFile;
    $cleanup['dirs'][] = $privDir;
    $pdo->prepare("UPDATE company_season_participations SET document_path = :p WHERE id = :id")
        ->execute([':p' => "participations/{$compAId}/compat_test_{$suffix}.pdf", ':id' => $wfId]);

    $wfRowBeforeApprove = $partRepo->findById($wfId);
    $docOutsideWeb = is_file($docFile) && !str_contains(realpath($docFile) ?: '', 'website');

    // Secure document access control checks (Guest=401, Cross-Company Rep B=403, Owner Rep A=200, Admin=200)
    $docGuest = $partRepo->resolveAuthorizedDocument($wfId, null, false);
    $docCross = $partRepo->resolveAuthorizedDocument($wfId, ['id' => $repBId, 'role_code' => 'campaign_representative', 'approval_status' => 'approved'], false);
    $docOwner = $partRepo->resolveAuthorizedDocument($wfId, ['id' => $repAId, 'role_code' => 'campaign_representative', 'approval_status' => 'approved'], false);
    $docAdmin = $partRepo->resolveAuthorizedDocument($wfId, ['id' => $adminId, 'role_code' => 'admin', 'approval_status' => 'approved'], false);

    // Representative submit (rejects wrong company ownership!) + Admin approve
    $submitWrongCo = $partRepo->submitForReview($wfId, $compAId + 999999, $repBId);
    $wfSubmit = $partRepo->submitForReview($wfId, $compAId, $repAId);
    $wfApprove = $partRepo->verify($wfId, $adminId, 'Verified in compatibility suite');

    // Public verified display includes ONLY verified participations and strips private fields
    $pubList = $partRepo->getByCompanyId($compAId, true);
    $foundInPub = null;
    foreach ($pubList as $pItem) {
        if ((int)$pItem['id'] === $wfId) {
            $foundInPub = $pItem;
            break;
        }
    }
    $pubStripsPrivate = $foundInPub !== null && !array_key_exists('document_path', $foundInPub) && !array_key_exists('campaign_key', $foundInPub);

    // Reject workflow on a second record
    $wfRejCreate = $partRepo->create(['company_id' => $compAId, 'season_year' => 2019, 'campaign_id' => null, 'category_id' => null], $repAId);
    $wfRejId = (int)($wfRejCreate['id'] ?? 0);
    if ($wfRejId > 0) $cleanup['participations'][] = $wfRejId;
    $partRepo->submitForReview($wfRejId, $compAId, $repAId);
    $wfReject = $partRepo->reject($wfRejId, $adminId, 'Insufficient supporting evidence');
    $pubIds = array_map(fn($x) => (int)$x['id'], $partRepo->getByCompanyId($compAId, true));

    assertCompat('Workflows', 'Create, edit, private document storage, submit, and admin approval succeed',
        ($wfCreate['success'] ?? false) === true &&
        ($wfEdit['success'] ?? false) === true &&
        $docOutsideWeb &&
        !empty($wfRowBeforeApprove['document_path']) &&
        ($wfSubmit['success'] ?? false) === true &&
        ($wfApprove['success'] ?? false) === true
    );
    assertCompat('Workflows', 'Private document access control enforces 401 guest, 403 cross-company, 200 owner/admin',
        ($docGuest['code'] ?? 0) === 401 &&
        ($docCross['code'] ?? 0) === 403 &&
        ($docOwner['code'] ?? 0) === 200 &&
        ($docAdmin['code'] ?? 0) === 200,
        json_encode(['guest' => $docGuest['code'] ?? null, 'cross' => $docCross['code'] ?? null, 'owner' => $docOwner['code'] ?? null, 'admin' => $docAdmin['code'] ?? null])
    );
    assertCompat('Workflows', 'Public display returns approved verified record with private fields stripped and excludes rejected records',
        $pubStripsPrivate && ($wfReject['success'] ?? false) === true && !in_array($wfRejId, $pubIds, true)
    );
    assertCompat('Workflows', 'Representative cross-company ownership restriction blocks unauthorized submission',
        ($submitWrongCo['success'] ?? true) === false
    );
} finally {
    // GUARANTEED FULL CLEANUP
    if (!empty($cleanup['participations'])) {
        $in = implode(',', array_map('intval', array_unique($cleanup['participations'])));
        $pdo->exec("DELETE FROM company_season_participations WHERE id IN ({$in})");
    }
    if (!empty($cleanup['campaigns'])) {
        $in = implode(',', array_map('intval', array_unique($cleanup['campaigns'])));
        $pdo->exec("DELETE FROM company_season_participations WHERE campaign_id IN ({$in})");
        $pdo->exec("DELETE FROM campaigns WHERE id IN ({$in})");
    }
    if (!empty($cleanup['categories'])) {
        $in = implode(',', array_map('intval', array_unique($cleanup['categories'])));
        $pdo->exec("DELETE FROM company_season_participations WHERE category_id IN ({$in})");
        $pdo->exec("DELETE FROM campaign_categories WHERE id IN ({$in})");
    }
    if (!empty($cleanup['companies'])) {
        $in = implode(',', array_map('intval', array_unique($cleanup['companies'])));
        $pdo->exec("DELETE FROM company_season_participations WHERE company_id IN ({$in})");
        $pdo->exec("DELETE FROM companies WHERE id IN ({$in})");
    }
    $pdo->exec("DELETE FROM audit_logs WHERE id > " . (int)$cleanup['audit_after_id']);
    $pdo->exec("DELETE FROM admin_review_actions WHERE id > " . (int)$cleanup['rev_after_id']);
    if (!empty($cleanup['users'])) {
        $in = implode(',', array_map('intval', array_unique($cleanup['users'])));
        $pdo->exec("DELETE FROM users WHERE id IN ({$in})");
    }
    foreach ($cleanup['files'] as $f) {
        if (is_file($f)) @unlink($f);
    }
    foreach (($cleanup['dirs'] ?? []) as $d) {
        if (is_dir($d)) @rmdir($d);
    }
    echo "\nCleanup complete. All isolated compatibility test fixtures removed.\n";
}

echo "\n=== COMPATIBILITY SUITE BREAKDOWN ===\n";
foreach ($suiteStats as $g => $st) {
    echo sprintf("  %-22s Passed: %d, Failed: %d\n", $g, $st['passed'], $st['failed']);
}
echo "\n=== TOTAL: Executed=" . ($passed + $failed) . ", Passed={$passed}, Failed={$failed} ===\n";
exit($failed > 0 ? 1 : 0);
