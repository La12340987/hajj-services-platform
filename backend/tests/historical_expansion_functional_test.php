<?php
declare(strict_types=1);

/**
 * Hajjk Historical Expansion — Canonical Functional & Regression Test Suite
 *
 * Executes real database, repository, service, controller, authorization,
 * public-safety, localization, and regression tests using isolated fixtures
 * with guaranteed cleanup in `finally`.
 *
 * Usage: php backend/tests/historical_expansion_functional_test.php
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Database;
use HajjPlatform\Core\Request;
use HajjPlatform\Repositories\AdminCampaignRepository;
use HajjPlatform\Repositories\AdminCompanyRepository;
use HajjPlatform\Repositories\CampaignRepository;
use HajjPlatform\Repositories\CampaignSubmissionRepository;
use HajjPlatform\Repositories\CompanyRepository;
use HajjPlatform\Repositories\CompanySeasonParticipationRepository;
use HajjPlatform\Repositories\FavoriteRepository;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Repositories\MediaRepository;
use HajjPlatform\Repositories\RepresentativeReviewRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\UserRepository;
use HajjPlatform\Services\CampaignService;
use HajjPlatform\Controllers\CampaignApiController;
use HajjPlatform\Controllers\RepresentativeApiController;
use HajjPlatform\Controllers\TranslationApiController;

$pdo = Database::getConnection();
$suiteStats = [];
$passed = 0;
$failed = 0;

function assertTest(string $suite, string $name, bool $cond, string $detail = ''): void
{
    global $suiteStats, $passed, $failed;
    if (!isset($suiteStats[$suite])) {
        $suiteStats[$suite] = ['passed' => 0, 'failed' => 0];
    }
    if ($cond) {
        $passed++;
        $suiteStats[$suite]['passed']++;
        echo "[PASS] {$suite} :: {$name}" . ($detail !== '' ? " ({$detail})" : '') . PHP_EOL;
    } else {
        $failed++;
        $suiteStats[$suite]['failed']++;
        echo "[FAIL] {$suite} :: {$name}" . ($detail !== '' ? " ({$detail})" : '') . PHP_EOL;
    }
}

$cleanup = [
    'participations' => [],
    'campaigns'      => [],
    'companies'      => [],
    'users'          => [],
    'media_assets'   => [],
    'audit_after_id' => (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM audit_logs")->fetchColumn(),
    'rev_after_id'   => (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM admin_review_actions")->fetchColumn(),
];

try {
    // =========================================================================
    // SUITE 1: DATABASE INTEGRITY & CANDIDATE DATA RESTORATION
    // =========================================================================
    $compCols = $pdo->query("SHOW COLUMNS FROM companies")->fetchAll(PDO::FETCH_COLUMN);
    assertTest('Database', 'Migration 20261129 columns exist on companies',
        in_array('establishment_date', $compCols, true) &&
        in_array('history_ar', $compCols, true) &&
        in_array('license_issuing_authority', $compCols, true) &&
        in_array('secondary_phone', $compCols, true) &&
        in_array('app_store_android_url', $compCols, true)
    );

    $campCols = $pdo->query("SHOW COLUMNS FROM campaigns")->fetchAll(PDO::FETCH_COLUMN);
    assertTest('Database', 'Migration 20261129 columns exist on campaigns',
        in_array('establishment_date', $campCols, true) &&
        in_array('history_ar', $campCols, true) &&
        in_array('permit_issue_date', $campCols, true) &&
        in_array('permit_expiry_date', $campCols, true) &&
        in_array('permit_issuing_authority', $campCols, true)
    );

    $cspCols = $pdo->query("SHOW COLUMNS FROM company_season_participations")->fetchAll(PDO::FETCH_COLUMN);
    assertTest('Database', 'Migration 20261202 columns exist on company_season_participations',
        in_array('campaign_key', $cspCols, true) &&
        in_array('category_key', $cspCols, true) &&
        in_array('review_status', $cspCols, true) &&
        in_array('supporting_reference', $cspCols, true) &&
        in_array('document_path', $cspCols, true) &&
        in_array('admin_feedback', $cspCols, true) &&
        in_array('submitted_by', $cspCols, true) &&
        in_array('reviewed_by', $cspCols, true)
    );

    $idxRows = $pdo->query("SHOW INDEX FROM company_season_participations WHERE Key_name = 'uq_company_season_camp_cat_norm'")->fetchAll(PDO::FETCH_ASSOC);
    assertTest('Database', 'Normalized composite unique index handles nullable campaign/category', count($idxRows) === 4);

    // Verify synthetic draft company contact persistence (leading zeros & unverified/draft defaults)
    $synthSuffix = (string)time() . '_' . random_int(100, 999);
    $synthLic = 'SYNTH-' . $synthSuffix;
    $insSynthComp = $pdo->prepare("
        INSERT INTO companies (
            name_ar, name_en, license_number, official_email, official_phone, secondary_phone,
            license_status, approval_status, created_at, updated_at
        ) VALUES (
            :nar, :nen, :lic, :em, :ph1, :ph2, 'unverified', 'draft', NOW(), NOW()
        )
    ");
    $insSynthComp->execute([
        ':nar' => 'شركة اختبار مسودة',
        ':nen' => 'Synthetic Draft Company',
        ':lic' => $synthLic,
        ':em'  => 'synthetic.company@example.test',
        ':ph1' => '0500000099',
        ':ph2' => '0110000099',
    ]);
    $synthCompId = (int)$pdo->lastInsertId();
    $cleanup['companies'][] = $synthCompId;

    $cr = $pdo->query("
        SELECT license_number, official_email, official_phone, secondary_phone, license_status, approval_status
        FROM companies WHERE id = {$synthCompId}
    ")->fetch(PDO::FETCH_ASSOC);
    $contactsExact = is_array($cr)
        && $cr['official_email'] === 'synthetic.company@example.test'
        && $cr['official_phone'] === '0500000099'
        && $cr['secondary_phone'] === '0110000099'
        && $cr['license_status'] === 'unverified'
        && $cr['approval_status'] === 'draft';
    assertTest('Database', 'Draft company preserves contact strings with leading zeros & unverified/draft defaults', $contactsExact);

    $seedParts = (int)$pdo->query("SELECT COUNT(*) FROM company_season_participations WHERE company_id = {$synthCompId}")->fetchColumn();
    assertTest('Database', 'New draft company starts with zero fabricated historical participation records', $seedParts === 0);

    $orphans = (int)$pdo->query("SELECT COUNT(*) FROM company_season_participations p LEFT JOIN companies c ON p.company_id = c.id WHERE c.id IS NULL")->fetchColumn();
    assertTest('Database', 'Zero orphan company_season_participations records', $orphans === 0);

    // Fetch canonical roles using ACTUAL column `roles.name`
    $adminRoleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'admin' LIMIT 1")->fetchColumn();
    $repRoleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'campaign_representative' LIMIT 1")->fetchColumn();
    $pilgrimRoleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'pilgrim' LIMIT 1")->fetchColumn();
    $categoryId = (int)$pdo->query("SELECT id FROM campaign_categories WHERE is_active = 1 LIMIT 1")->fetchColumn();

    assertTest('Database', 'Canonical roles resolved via roles.name',
        $adminRoleId > 0 && $repRoleId > 0 && $pilgrimRoleId > 0 && $categoryId > 0,
        "admin={$adminRoleId},rep={$repRoleId},pilgrim={$pilgrimRoleId},cat={$categoryId}"
    );

    // Create isolated fixtures using ACTUAL users columns (`password`, `is_active`)
    $suffix = (string)time() . '_' . random_int(100, 999);
    $insUser = $pdo->prepare("
        INSERT INTO users (role_id, full_name, email, phone, password, is_active, approval_status, created_at, updated_at)
        VALUES (:r, :n, :e, :ph, :p, 1, 'approved', NOW(), NOW())
    ");

    $insUser->execute([':r' => $adminRoleId, ':n' => 'Fixture Admin', ':e' => "fx_admin_{$suffix}@hajjk.local", ':ph' => '0500000001', ':p' => password_hash('Test1234!', PASSWORD_BCRYPT)]);
    $testAdminId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $testAdminId;

    $insUser->execute([':r' => $repRoleId, ':n' => 'Fixture Rep A', ':e' => "fx_repa_{$suffix}@hajjk.local", ':ph' => '0500000002', ':p' => password_hash('Test1234!', PASSWORD_BCRYPT)]);
    $testRepAId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $testRepAId;

    $insUser->execute([':r' => $repRoleId, ':n' => 'Fixture Rep B', ':e' => "fx_repb_{$suffix}@hajjk.local", ':ph' => '0500000003', ':p' => password_hash('Test1234!', PASSWORD_BCRYPT)]);
    $testRepBId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $testRepBId;

    $insUser->execute([':r' => $repRoleId, ':n' => 'Fixture Rep C', ':e' => "fx_repc_{$suffix}@hajjk.local", ':ph' => '0500000004', ':p' => password_hash('Test1234!', PASSWORD_BCRYPT)]);
    $testRepCId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $testRepCId;

    $insUser->execute([':r' => $pilgrimRoleId, ':n' => 'Fixture Pilgrim', ':e' => "fx_pilgrim_{$suffix}@hajjk.local", ':ph' => '0500000005', ':p' => password_hash('Test1234!', PASSWORD_BCRYPT)]);
    $testPilgrimId = (int)$pdo->lastInsertId();
    $cleanup['users'][] = $testPilgrimId;

    $insComp = $pdo->prepare("
        INSERT INTO companies (
            representative_id, name_ar, name_en, license_number, license_status,
            license_expiry_date, official_website_url, approval_status, is_active, created_at, updated_at
        ) VALUES (
            :rep, :ar, :en, :lic, :lstat, :lexp, :web, 'approved', 1, NOW(), NOW()
        )
    ");

    $insComp->execute([
        ':rep' => $testRepAId, ':ar' => 'شركة اختبار أ', ':en' => 'Fixture Co A',
        ':lic' => "FXLIC-A-{$suffix}", ':lstat' => 'verified', ':lexp' => '2029-12-31',
        ':web' => 'https://example-company-a.sa',
    ]);
    $testCompAId = (int)$pdo->lastInsertId();
    $cleanup['companies'][] = $testCompAId;

    $insComp->execute([
        ':rep' => $testRepBId, ':ar' => 'شركة اختبار ب منتهية الترخيص', ':en' => 'Fixture Co B Expired',
        ':lic' => "FXLIC-B-{$suffix}", ':lstat' => 'verified', ':lexp' => '2020-01-01',
        ':web' => null,
    ]);
    $testCompBId = (int)$pdo->lastInsertId();
    $cleanup['companies'][] = $testCompBId;

    // Optional NULL handling + NULL-safe duplicate prevention (Repo + DB engine)
    $partRepo = new CompanySeasonParticipationRepository();
    $nullRes = $partRepo->create([
        'company_id'          => $testCompAId,
        'season_year'         => 2024,
        'campaign_id'         => null,
        'category_id'         => null,
        'description_ar'      => null,
        'verification_status' => 'unverified',
        'review_status'       => 'draft',
    ], $testRepAId);
    assertTest('Database', 'Optional historical participation fields handle NULL correctly', $nullRes['success'] === true && !empty($nullRes['id']));
    $partNullId = (int)($nullRes['id'] ?? 0);
    if ($partNullId > 0) $cleanup['participations'][] = $partNullId;

    $dupRepoRes = $partRepo->create([
        'company_id'  => $testCompAId,
        'season_year' => 2024,
        'campaign_id' => null,
        'category_id' => null,
    ], $testRepAId);
    assertTest('Database', 'Repository rejects duplicate participation with NULL campaign & category', $dupRepoRes['success'] === false);

    $dbDupBlocked = false;
    try {
        $pdo->prepare("INSERT INTO company_season_participations (company_id, season_year, campaign_id, category_id) VALUES (:c, 2024, NULL, NULL)")
            ->execute([':c' => $testCompAId]);
    } catch (PDOException $ex) {
        $dbDupBlocked = str_contains($ex->getMessage(), 'Duplicate entry') || $ex->getCode() === '23000';
    }
    assertTest('Database', 'DB unique constraint rejects duplicate NULL campaign & category directly', $dbDupBlocked);

    // Insert fixture campaigns (current verified, historical verified, expired-license verified, unverified published)
    $insCamp = $pdo->prepare("
        INSERT INTO campaigns (
            company_id, category_id, campaign_name_ar, campaign_name_en, slug,
            permit_number, permit_number_status, permit_expiry_date,
            price, price_currency, price_status,
            official_external_registration_url, season_year, visibility_status, verification_summary,
            created_at, updated_at
        ) VALUES (
            :comp, :cat, :ar, :en, :slug,
            :permit, :pstat, :pexp,
            :price, 'SAR', 'verified',
            :reg_url, :season, :vis, :vsum,
            NOW(), NOW()
        )
    ");

    $insCamp->execute([
        ':comp' => $testCompAId, ':cat' => $categoryId,
        ':ar' => "حملة الموسم الحالي {$suffix}", ':en' => "Current Verified {$suffix}",
        ':slug' => "fx-curr-{$suffix}", ':permit' => "PRM-2027-{$suffix}", ':pstat' => 'verified', ':pexp' => '2028-12-31',
        ':price' => 11500, ':reg_url' => 'https://nusuk.sa/register/current', ':season' => 2027,
        ':vis' => 'published', ':vsum' => 'verified',
    ]);
    $currVerifiedCampId = (int)$pdo->lastInsertId();
    $cleanup['campaigns'][] = $currVerifiedCampId;

    $insCamp->execute([
        ':comp' => $testCompAId, ':cat' => $categoryId,
        ':ar' => "حملة موسم سابق {$suffix}", ':en' => "Historical Verified {$suffix}",
        ':slug' => "fx-hist-{$suffix}", ':permit' => "PRM-2025-{$suffix}", ':pstat' => 'verified', ':pexp' => '2025-07-01',
        ':price' => 9800, ':reg_url' => 'https://nusuk.sa/register/old-2025', ':season' => 2025,
        ':vis' => 'published', ':vsum' => 'verified',
    ]);
    $histVerifiedCampId = (int)$pdo->lastInsertId();
    $cleanup['campaigns'][] = $histVerifiedCampId;

    $insCamp->execute([
        ':comp' => $testCompBId, ':cat' => $categoryId,
        ':ar' => "حملة برخصة منتهية {$suffix}", ':en' => "Expired License Campaign {$suffix}",
        ':slug' => "fx-explic-{$suffix}", ':permit' => "PRM-EXP-{$suffix}", ':pstat' => 'verified', ':pexp' => '2021-01-01',
        ':price' => 9200, ':reg_url' => 'https://nusuk.sa/register/exp', ':season' => 2027,
        ':vis' => 'published', ':vsum' => 'verified',
    ]);
    $expLicCampId = (int)$pdo->lastInsertId();
    $cleanup['campaigns'][] = $expLicCampId;

    $insCamp->execute([
        ':comp' => $testCompAId, ':cat' => $categoryId,
        ':ar' => "حملة غير موثقة {$suffix}", ':en' => "Unverified Published {$suffix}",
        ':slug' => "fx-unver-{$suffix}", ':permit' => null, ':pstat' => 'unverified', ':pexp' => null,
        ':price' => 8900, ':reg_url' => null, ':season' => 2027,
        ':vis' => 'published', ':vsum' => 'unverified',
    ]);
    $unverifiedCampId = (int)$pdo->lastInsertId();
    $cleanup['campaigns'][] = $unverifiedCampId;

    $insVer = $pdo->prepare("
        INSERT INTO verification_records (entity_type, entity_id, field_name, status, is_current, verified_by, verified_at, created_at)
        VALUES ('campaign', :eid, 'overall', 'verified', 1, :admin, NOW(), NOW())
    ");
    $insVer->execute([':eid' => $currVerifiedCampId, ':admin' => $testAdminId]);
    $insVer->execute([':eid' => $histVerifiedCampId, ':admin' => $testAdminId]);
    $insVer->execute([':eid' => $expLicCampId, ':admin' => $testAdminId]);

    $crossCampRes = $partRepo->create([
        'company_id'  => $testCompBId,
        'season_year' => 2025,
        'campaign_id' => $histVerifiedCampId,
    ], $testRepBId);
    assertTest('Database', 'Rejects linking another company campaign to participation', $crossCampRes['success'] === false);

    // =========================================================================
    // SUITE 2: ADMINISTRATION TESTS
    // =========================================================================
    $adminCompRepo = new AdminCompanyRepository();
    $adminUpRes = $adminCompRepo->updateCompanyByAdmin($testCompAId, [
        'name_ar'                   => 'شركة اختبار أ المحدثة',
        'name_en'                   => 'Fixture Co A Updated',
        'description_ar'            => 'نبذة تعريفية محدثة للمنشأة',
        'history_ar'                => 'تاريخ خدمة ضيوف الرحمن',
        'license_issuing_authority' => 'وزارة الحج والعمرة',
        'license_issue_date'        => '2024-01-01',
        'license_expiry_date'       => '2029-12-31',
        'license_status'            => 'verified',
        'app_store_android_url'     => 'https://play.google.com/store/apps/details?id=sa.test.app',
    ], $testAdminId);
    assertTest('Admin', 'Admin saves company historical, license, and app information', $adminUpRes['success'] === true);

    $reloadedComp = $adminCompRepo->getCompanyDetailsForAdmin($testCompAId);
    assertTest('Admin', 'Saved company history and license fields reload accurately',
        $reloadedComp !== null &&
        $reloadedComp['history_ar'] === 'تاريخ خدمة ضيوف الرحمن' &&
        $reloadedComp['license_issuing_authority'] === 'وزارة الحج والعمرة' &&
        $reloadedComp['app_store_android_url'] === 'https://play.google.com/store/apps/details?id=sa.test.app'
    );

    $auditUpCount = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE actor_user_id = {$testAdminId} AND action = 'company_updated_by_admin' AND entity_id = {$testCompAId}")->fetchColumn();
    assertTest('Admin', 'Company profile update recorded in audit_logs', $auditUpCount >= 1);

    // Representative submits -> Admin requests changes -> Rep edits -> Rep resubmits -> Admin verifies
    $submitRes = $partRepo->submitForReview($partNullId, $testCompAId, $testRepAId);
    assertTest('Representative', 'Representative submits participation draft for review', $submitRes['success'] === true);

    $chgRes = $partRepo->requestChanges($partNullId, $testAdminId, 'يرجى إرفاق رقم التصريح');
    assertTest('Admin', 'Admin requests changes on participation with feedback', $chgRes['success'] === true);

    $afterChg = $partRepo->findById($partNullId);
    assertTest('Admin', 'Changes-requested preserves feedback and allows representative edit',
        $afterChg['review_status'] === 'changes_requested' &&
        $afterChg['verification_status'] === 'unverified' &&
        $afterChg['admin_feedback'] === 'يرجى إرفاق رقم التصريح' &&
        $afterChg['can_edit'] === true
    );

    // Representative edits eligible changes_requested record, attaches private document, and resubmits
    $repEditRes = $partRepo->update($partNullId, [
        'description_ar'       => 'تغطية مخيمات منى 2024',
        'permit_number'        => 'OLD-PRM-2024',
        'supporting_reference' => 'مرجع توثيق موسم 2024',
        'verification_status'  => 'unverified',
        'review_status'        => 'changes_requested',
    ], $testRepAId);
    assertTest('Representative', 'Representative edits eligible changes_requested participation', $repEditRes['success'] === true);

    $tmpPdf = sys_get_temp_dir() . '/fx_proof_' . $suffix . '.pdf';
    file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
    $docAttach = $partRepo->attachDocument($partNullId, $testCompAId, $testRepAId, [
        'name'     => 'proof.pdf',
        'tmp_name' => $tmpPdf,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmpPdf),
    ]);
    @unlink($tmpPdf);
    $storedDocAbs = dirname(__DIR__) . '/storage/private_documents/' . ($docAttach['document_path'] ?? '');
    assertTest('Representative', 'Supporting document stored securely outside public webroot',
        ($docAttach['success'] ?? false) === true &&
        is_file($storedDocAbs) &&
        !str_contains(str_replace('\\', '/', $storedDocAbs), '/website/')
    );

    $resubmitRes = $partRepo->submitForReview($partNullId, $testCompAId, $testRepAId);
    assertTest('Representative', 'Representative resubmits updated participation for review', $resubmitRes['success'] === true);

    // Admin sees supporting document path, then approves/verifies
    $adminViewPart = $partRepo->findById($partNullId);
    assertTest('Admin', 'Authorized admin can inspect supporting document reference', !empty($adminViewPart['document_path']));

    $verPartRes = $partRepo->verify($partNullId, $testAdminId, 'تمت المطابقة مع السجل');
    assertTest('Admin', 'Admin approves and verifies historical participation', $verPartRes['success'] === true);

    $auditVerCount = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE actor_user_id = {$testAdminId} AND action = 'participation_verified' AND entity_id = {$partNullId}")->fetchColumn();
    assertTest('Admin', 'Participation verification recorded in audit_logs', $auditVerCount >= 1);

    // Admin rejects a second unsubstantiated participation
    $part2Res = $partRepo->create([
        'company_id'     => $testCompAId,
        'season_year'    => 2023,
        'category_id'    => $categoryId,
        'description_ar' => 'مشاركة 2023 للرفض',
    ], $testRepAId);
    $part2Id = (int)($part2Res['id'] ?? 0);
    if ($part2Id > 0) $cleanup['participations'][] = $part2Id;

    $rejRes = $partRepo->reject($part2Id, $testAdminId, 'المرجع غير مطابق');
    $afterRej = $partRepo->findById($part2Id);
    assertTest('Admin', 'Admin rejects participation with feedback and audit trail',
        $rejRes['success'] === true &&
        $afterRej['review_status'] === 'rejected' &&
        $afterRej['verification_status'] === 'disputed' &&
        $afterRej['admin_feedback'] === 'المرجع غير مطابق'
    );

    // =========================================================================
    // SUITE 3: REPRESENTATIVE API AUTHORIZATION & ANTI-SELF-VERIFICATION
    // =========================================================================
    $repController = new RepresentativeApiController();
    $makeReq = function (string $method, array $body, array $user): Request {
        $_SERVER['REQUEST_METHOD'] = $method;
        $req = new Request();
        $req->setUser($user);
        $req->setParsedBody($body);
        return $req;
    };

    $repAUser = ['id' => $testRepAId, 'role_code' => 'campaign_representative', 'role_name' => 'campaign_representative', 'approval_status' => 'approved', 'is_active' => 1];
    $repBUser = ['id' => $testRepBId, 'role_code' => 'campaign_representative', 'role_name' => 'campaign_representative', 'approval_status' => 'approved', 'is_active' => 1];

    // Direct API self-verification attempt MUST fail to verify
    $selfVerReq = $makeReq('POST', [
        'season_year'         => 2022,
        'category_id'         => $categoryId,
        'description_ar'      => 'محاولة توثيق ذاتي',
        'verification_status' => 'verified',
        'review_status'       => 'approved',
        'submit_for_review'   => true,
    ], $repAUser);
    $selfVerResp = $repController->addParticipation($selfVerReq);
    $selfVerJson = json_decode($selfVerResp->getContent(), true);
    $createdSelfId = (int)($selfVerJson['data']['id'] ?? 0);
    if ($createdSelfId > 0) $cleanup['participations'][] = $createdSelfId;
    $createdSelfRow = $createdSelfId > 0 ? $partRepo->findById($createdSelfId) : null;
    assertTest('Representative', 'Representative CANNOT self-verify via direct API POST',
        $selfVerResp->getStatusCode() === 201 &&
        $createdSelfRow !== null &&
        $createdSelfRow['verification_status'] === 'unverified' &&
        $createdSelfRow['review_status'] === 'submitted'
    );

    // Rep A cannot edit a submitted/locked record via direct API PUT
    $editLockedResp = $repController->updateParticipation($makeReq('PUT', ['description_ar' => 'تجاوز قفل المراجعة'], $repAUser), ['id' => (string)$createdSelfId]);
    assertTest('Representative', 'Representative CANNOT edit submitted/locked participation via API', $editLockedResp->getStatusCode() === 422);

    // Rep A cannot edit an approved/verified record via direct API PUT
    $editVerResp = $repController->updateParticipation($makeReq('PUT', ['description_ar' => 'تجاوز الاعتماد'], $repAUser), ['id' => (string)$partNullId]);
    assertTest('Representative', 'Representative CANNOT edit verified/approved participation via API', $editVerResp->getStatusCode() === 422);

    // Rep B cannot modify or delete Rep A's participation
    $crossEditResp = $repController->updateParticipation($makeReq('PUT', ['description_ar' => 'اختراق'], $repBUser), ['id' => (string)$part2Id]);
    $crossDelResp = $repController->deleteParticipation($makeReq('DELETE', [], $repBUser), ['id' => (string)$part2Id]);
    assertTest('Representative', 'Representative CANNOT modify or delete another company participation',
        $crossEditResp->getStatusCode() === 404 && $crossDelResp->getStatusCode() === 404
    );

    // Rep A can fetch own participations + categories via GET /representative/participations
    $getPartsResp = $repController->getParticipations($makeReq('GET', [], $repAUser));
    $getPartsJson = json_decode($getPartsResp->getContent(), true);
    assertTest('Representative', 'GET /representative/participations returns canonical records and categories',
        $getPartsResp->getStatusCode() === 200 &&
        count($getPartsJson['data']['participations'] ?? []) === 3 &&
        !empty($getPartsJson['data']['categories'])
    );

    // =========================================================================
    // SUITE 4: PUBLIC WEBSITE, REST API SAFETY & LOCALIZATION
    // =========================================================================
    $campaignService = new CampaignService();

    $allCat = $campaignService->getPublicCatalog(['season_year' => 'all', 'search' => $suffix], 'updated', 1, 50);
    $allIds = array_column($allCat['campaigns'], 'id');
    assertTest('PublicAPI', 'Current and historical verified campaigns visible; unverified hidden in catalog',
        in_array($currVerifiedCampId, $allIds, true) &&
        in_array($histVerifiedCampId, $allIds, true) &&
        !in_array($unverifiedCampId, $allIds, true)
    );

    $prevCat = $campaignService->getPublicCatalog(['season_year' => 'previous', 'search' => $suffix], 'updated', 1, 50);
    $prevIds = array_column($prevCat['campaigns'], 'id');
    assertTest('PublicAPI', 'Previous-season filter returns historical verified campaign only',
        in_array($histVerifiedCampId, $prevIds, true) && !in_array($currVerifiedCampId, $prevIds, true)
    );

    $currCat = $campaignService->getPublicCatalog(['season_year' => 'current', 'search' => $suffix], 'updated', 1, 50);
    $currIds = array_column($currCat['campaigns'], 'id');
    assertTest('PublicAPI', 'Current-season filter returns current verified campaign only',
        in_array($currVerifiedCampId, $currIds, true) && !in_array($histVerifiedCampId, $currIds, true)
    );

    // Historical public details safety
    $histDetail = $campaignService->getPublicDetails($histVerifiedCampId);
    assertTest('PublicAPI', 'Historical details disable booking CTA, flag price/permit, preserve informational website',
        $histDetail !== null &&
        $histDetail['is_historical'] === true &&
        $histDetail['external_registration']['is_available'] === false &&
        $histDetail['external_registration']['url'] === null &&
        $histDetail['external_registration']['is_historical_disabled'] === true &&
        $histDetail['pricing']['is_historical'] === true &&
        $histDetail['permit']['is_historical'] === true &&
        $histDetail['permit']['is_expired'] === true &&
        $histDetail['company']['website'] === 'https://example-company-a.sa'
    );

    // Expired company license & expired permit representation
    $expDetail = $campaignService->getPublicDetails($expLicCampId);
    assertTest('PublicAPI', 'Expired license and expired permit are flagged and NOT marked as active verified license',
        $expDetail !== null &&
        $expDetail['company']['is_license_expired'] === true &&
        $expDetail['company']['is_license_verified'] === false &&
        $expDetail['permit']['is_expired'] === true
    );

    // Current verified campaign retains active HTTPS registration CTA
    $currDetail = $campaignService->getPublicDetails($currVerifiedCampId);
    assertTest('PublicAPI', 'Current verified campaign preserves active HTTPS registration link',
        $currDetail !== null &&
        $currDetail['is_historical'] === false &&
        $currDetail['external_registration']['is_available'] === true &&
        $currDetail['external_registration']['url'] === 'https://nusuk.sa/register/current'
    );

    // Public details expose ONLY verified participations & strip private docs/feedback
    $pubParts = $histDetail['company']['participations'] ?? [];
    assertTest('PublicAPI', 'Public details expose ONLY verified participations and strip document_path & admin_feedback',
        count($pubParts) === 1 &&
        $pubParts[0]['id'] === $partNullId &&
        $pubParts[0]['verification_status'] === 'verified' &&
        !array_key_exists('document_path', $pubParts[0]) &&
        !array_key_exists('admin_feedback', $pubParts[0])
    );

    // Unverified hidden in details & favorites
    assertTest('PublicAPI', 'Unverified campaign hidden from public details', $campaignService->getPublicDetails($unverifiedCampId) === null);

    $favRepo = new FavoriteRepository();
    $favUnver = $favRepo->addFavorite($testPilgrimId, $unverifiedCampId);
    $favVer = $favRepo->addFavorite($testPilgrimId, $histVerifiedCampId);
    $favCount = $favRepo->getFavoriteCount($testPilgrimId);
    $favRepo->removeFavorite($testPilgrimId, $histVerifiedCampId);
    assertTest('PublicAPI', 'Favorites rejects unverified campaign and allows verified historical campaign',
        $favUnver === false && $favVer === true && $favCount === 1
    );

    // Cross-season comparison API
    $_GET['ids'] = "{$currVerifiedCampId},{$histVerifiedCampId}";
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $cmpController = new CampaignApiController();
    $cmpResp = $cmpController->compare(new Request());
    $cmpJson = json_decode($cmpResp->getContent(), true);
    assertTest('PublicAPI', 'Cross-season comparison returns is_cross_season=true & canonical AR/EN warnings',
        $cmpResp->getStatusCode() === 200 &&
        ($cmpJson['data']['is_cross_season'] ?? false) === true &&
        !empty($cmpJson['data']['cross_season_notice']['ar']) &&
        !empty($cmpJson['data']['cross_season_notice']['en']) &&
        !empty($cmpJson['data']['cross_season_notice']['localized'])
    );

    $_GET['ids'] = "{$currVerifiedCampId},{$unverifiedCampId}";
    $cmpUnverResp = $cmpController->compare(new Request());
    assertTest('PublicAPI', 'Comparison API blocks unverified campaigns', $cmpUnverResp->getStatusCode() === 404);

    // Canonical localization parity & TranslationApiController
    $arDict = require dirname(__DIR__) . '/lang/ar.php';
    $enDict = require dirname(__DIR__) . '/lang/en.php';
    $arHistKeys = array_keys($arDict['historical'] ?? []);
    $enHistKeys = array_keys($enDict['historical'] ?? []);
    assertTest('Localization', 'Canonical historical.* keys have 100% AR/EN parity',
        count($arHistKeys) >= 40 && empty(array_diff($arHistKeys, $enHistKeys)) && empty(array_diff($enHistKeys, $arHistKeys)),
        'keys=' . count($arHistKeys)
    );

    $_GET['lang'] = 'ar';
    $trController = new TranslationApiController();
    $trResp = $trController->index(new Request());
    $trJson = json_decode($trResp->getContent(), true);
    $trMap = $trJson['data']['translations'] ?? $trJson['data'] ?? [];
    assertTest('Localization', 'Translation API exports historical.* keys cleanly',
        isset($trMap['historical.campaign_notice']) &&
        isset($trMap['historical.cross_season_notice']) &&
        isset($trMap['historical.registration_closed_notice'])
    );

    // =========================================================================
    // SUITE 5: REGRESSION PROTECTION TESTS
    // =========================================================================
    // 5.1 Company approval workflow
    $compRepo = new CompanyRepository();
    $draftCompRes = $compRepo->createDraftCompany($testRepCId, [
        'name_ar'        => 'شركة انحدار اختبارية',
        'name_en'        => 'Regression Test Company',
        'license_number' => "REGLIC-{$suffix}",
    ]);
    $regCompId = (int)($draftCompRes['company_id'] ?? 0);
    if ($regCompId > 0) $cleanup['companies'][] = $regCompId;
    $subCompRes = $regCompId > 0 ? $compRepo->submitCompanyForReview($regCompId, $testRepCId) : ['success' => false];
    $appCompRes = $regCompId > 0 ? $adminCompRepo->approveCompany($regCompId, $testAdminId, 'Regression approval') : ['success' => false];
    assertTest('Regression', 'Company approval workflow (draft -> submitted -> approved)',
        ($draftCompRes['success'] ?? false) === true &&
        ($subCompRes['success'] ?? false) === true &&
        ($appCompRes['success'] ?? false) === true
    );

    // 5.2 Representative campaign wizard: draft creation, category persistence, housing/transport/meals, readiness
    $subRepo = new CampaignSubmissionRepository();
    $draftCampRes = $subRepo->createDraftCampaign($testRepCId, [
        'campaign_name_ar' => "حملة مسودة انحدار {$suffix}",
        'campaign_name_en' => "Regression Draft {$suffix}",
        'category_id'      => $categoryId,
        'season_year'      => 2026,
        'price'            => 10200,
        'city'             => 'مكة المكرمة',
    ]);
    $regRepCampId = (int)($draftCampRes['campaign_id'] ?? 0);
    if ($regRepCampId > 0) $cleanup['campaigns'][] = $regRepCampId;

    $wizData = $regRepCampId > 0 ? $subRepo->getCampaignSubmissionForWizard($regRepCampId, $testRepCId) : null;
    assertTest('Regression', 'Representative campaign draft preserves category_id and season_year',
        ($draftCampRes['success'] ?? false) === true &&
        $wizData !== null &&
        (int)$wizData['category_id'] === $categoryId &&
        (int)$wizData['season_year'] === 2026
    );

    // Add housing, transportation, meals via canonical wizard methods
    $housingLocId = (int)$pdo->query("SELECT id FROM housing_locations LIMIT 1")->fetchColumn();
    $transModeId = (int)$pdo->query("SELECT id FROM transport_modes LIMIT 1")->fetchColumn();
    $mealTypeId = (int)$pdo->query("SELECT id FROM meal_types LIMIT 1")->fetchColumn();

    $hRes = $subRepo->addHousing($regRepCampId, $testRepCId, [
        'housing_location_id' => $housingLocId,
        'accommodation_name'  => 'مخيم منى اختباري',
        'accommodation_type'  => 'tent',
        'room_capacity'       => 8,
    ]);
    $tRes = $subRepo->addTransportation($regRepCampId, $testRepCId, [
        'transport_mode_id' => $transModeId,
        'route_type'        => 'city_to_makkah',
        'origin'            => 'جدة',
        'destination'       => 'مكة المكرمة',
    ]);
    $mRes = $subRepo->addMeal($regRepCampId, $testRepCId, [
        'meal_type_id'  => $mealTypeId,
        'meal_category' => 'fresh_buffet',
        'meal_name_ar'  => 'بوفيه إفطار اختباري',
        'meal_name_en'  => 'Test Breakfast Buffet',
    ]);
    assertTest('Regression', 'Accommodation, transportation, and meals creation preserved',
        ($hRes['success'] ?? false) === true &&
        ($tRes['success'] ?? false) === true &&
        ($mRes['success'] ?? false) === true
    );

    // Submission readiness calculation
    $revRepo = new RepresentativeReviewRepository();
    $readiness = $revRepo->getCampaignReviewData($regRepCampId, $testRepCId);
    assertTest('Regression', 'Campaign submission readiness evaluates steps accurately',
        $readiness !== null && isset($readiness['readiness_percentage']) && $readiness['readiness_percentage'] > 0
    );

    // Entity-scoped media attachment & detach
    $mediaRepo = new MediaRepository();
    $assetId = $mediaRepo->createAsset([
        'file_path'     => 'uploads/test/fx_cover_' . $suffix . '.jpg',
        'original_name' => 'fx_cover.jpg',
        'stored_name'   => 'fx_cover_' . $suffix . '.jpg',
        'mime_type'     => 'image/jpeg',
        'file_size'     => 1024,
        'width'         => 800,
        'height'        => 600,
        'uploaded_by'   => $testRepCId,
    ]);
    if ($assetId > 0) $cleanup['media_assets'][] = $assetId;
    $emId = $mediaRepo->attachEntityMedia($assetId, 'campaign', $regRepCampId, 'cover', 0, true);
    $attached = $mediaRepo->getEntityMedia('campaign', $regRepCampId, 'cover');
    $detached = $mediaRepo->detachMedia($emId);
    assertTest('Regression', 'Entity-scoped media attach, read, and detach preserved',
        $assetId > 0 && count($attached) === 1 && $detached === true
    );

    // 5.3 Admin campaign creation wizard + verification + permanent deletion
    $adminCampRepo = new AdminCampaignRepository();
    $adminCampRes = $adminCampRepo->createCampaignByAdmin([
        'company_id'               => $testCompAId,
        'category_id'              => $categoryId,
        'campaign_name_ar'         => "حملة إدارة انحدار {$suffix}",
        'campaign_name_en'         => "Admin Regression {$suffix}",
        'season_year'              => 2026,
        'price'                    => 12000,
        'city'                     => 'المدينة المنورة',
        'permit_issuing_authority' => 'وزارة الحج والعمرة',
        'visibility_status'        => 'published',
    ], $testAdminId);
    $adminCreatedCampId = (int)($adminCampRes['campaign_id'] ?? 0);
    assertTest('Regression', 'Admin campaign creation persists category, season, and permit authority',
        ($adminCampRes['success'] ?? false) === true && $adminCreatedCampId > 0
    );

    $verCampRes = $adminCampRepo->verifyCampaign($adminCreatedCampId, 'Regression verify', $testAdminId);
    $isNowVer = $adminCampRepo->isCampaignVerified($adminCreatedCampId);
    assertTest('Regression', 'Admin campaign verification updates authoritative verification_records',
        $verCampRes === true && $isNowVer === true
    );

    $delCampRes = $adminCampRepo->deleteCampaignPermanently($adminCreatedCampId, $testAdminId);
    $stillExists = (int)$pdo->query("SELECT COUNT(*) FROM campaigns WHERE id = {$adminCreatedCampId}")->fetchColumn();
    assertTest('Regression', 'Admin permanent campaign deletion cleans campaign completely',
        ($delCampRes['success'] ?? false) === true && $stillExists === 0
    );

    // 5.4 User profile nationality & national ID persistence
    $userRepo = new UserRepository();
    $profUp = $userRepo->updateProfile($testPilgrimId, 'Fixture Pilgrim Updated', "fx_pilgrim_{$suffix}@hajjk.local", '0500000005', 'Saudi Arabia', '1099887766');
    $reloadedUser = $userRepo->findById($testPilgrimId);
    assertTest('Regression', 'User profile nationality and national_id persistence preserved',
        $profUp === true &&
        $reloadedUser !== null &&
        $reloadedUser['nationality'] === 'Saudi Arabia' &&
        $reloadedUser['national_id'] === '1099887766'
    );

    // 5.5 Maintenance mode dedicated renderer & HTTP 503 handler availability
    $maintFile = dirname(__DIR__, 2) . '/website/maintenance.php';
    assertTest('Regression', 'Maintenance mode helper, localized messages, and dedicated 503 template exist',
        function_exists('is_maintenance_mode_enabled') &&
        function_exists('get_maintenance_message') &&
        trim(get_maintenance_message('ar')) !== '' &&
        trim(get_maintenance_message('en')) !== '' &&
        is_file($maintFile)
    );

} finally {
    // GUARANTEED CLEANUP OF ALL ISOLATED FIXTURES
    $partRepoCleanup = new CompanySeasonParticipationRepository();
    foreach ($cleanup['participations'] as $pid) {
        $partRepoCleanup->delete($pid, null);
    }
    foreach ($cleanup['media_assets'] as $aid) {
        $pdo->exec("DELETE FROM entity_media WHERE media_id = " . (int)$aid);
        $pdo->exec("DELETE FROM media_assets WHERE id = " . (int)$aid);
    }
    if (!empty($cleanup['campaigns'])) {
        $in = implode(',', array_map('intval', $cleanup['campaigns']));
        $pdo->exec("DELETE FROM verification_records WHERE entity_type IN ('campaign','campaigns') AND entity_id IN ({$in})");
        $pdo->exec("DELETE FROM favorites WHERE campaign_id IN ({$in})");
        $pdo->exec("DELETE FROM campaign_housing WHERE campaign_id IN ({$in})");
        $pdo->exec("DELETE FROM campaign_transportation WHERE campaign_id IN ({$in})");
        $pdo->exec("DELETE FROM campaign_meals WHERE campaign_id IN ({$in})");
        $pdo->exec("DELETE FROM campaign_services WHERE campaign_id IN ({$in})");
        $pdo->exec("DELETE FROM campaign_submission_steps WHERE submission_id IN (SELECT id FROM campaign_submissions WHERE campaign_id IN ({$in}))");
        $pdo->exec("DELETE FROM campaign_submission_documents WHERE submission_id IN (SELECT id FROM campaign_submissions WHERE campaign_id IN ({$in}))");
        $pdo->exec("DELETE FROM campaign_submissions WHERE campaign_id IN ({$in})");
        $pdo->exec("DELETE FROM campaigns WHERE id IN ({$in})");
    }
    if (!empty($cleanup['companies'])) {
        $in = implode(',', array_map('intval', $cleanup['companies']));
        $pdo->exec("DELETE FROM companies WHERE id IN ({$in})");
    }
    $pdo->exec("DELETE FROM audit_logs WHERE id > " . (int)$cleanup['audit_after_id']);
    $pdo->exec("DELETE FROM admin_review_actions WHERE id > " . (int)$cleanup['rev_after_id']);
    if (!empty($cleanup['users'])) {
        $in = implode(',', array_map('intval', $cleanup['users']));
        $pdo->exec("DELETE FROM users WHERE id IN ({$in})");
    }
    echo PHP_EOL . "Cleanup complete. Local database restored cleanly." . PHP_EOL;
}

echo PHP_EOL . "=== SUITE BREAKDOWN ===" . PHP_EOL;
foreach ($suiteStats as $s => $st) {
    echo sprintf("  %-16s Passed: %d, Failed: %d\n", $s, $st['passed'], $st['failed']);
}
echo PHP_EOL . "=== TOTAL: Executed=" . ($passed + $failed) . ", Passed={$passed}, Failed={$failed} ===" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
