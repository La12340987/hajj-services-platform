<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Phase 1 Functional Gap Closure Test Suite
 * Tests Tasks 01, 02, 03, 05, 06, 07, and 08 end-to-end against local MariaDB
 * with isolated fixtures and guaranteed `finally` teardown.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Database;
use HajjPlatform\Core\Request;
use HajjPlatform\Controllers\ReviewApiController;
use HajjPlatform\Controllers\AuthApiController;
use HajjPlatform\Controllers\RepresentativeApiController;
use HajjPlatform\Repositories\AdminReviewRepository;
use HajjPlatform\Repositories\AdminAuditLogRepository;
use HajjPlatform\Repositories\AdminCampaignRepository;
use HajjPlatform\Repositories\CompanySeasonParticipationRepository;
use HajjPlatform\Repositories\RepresentativeServicesRepository;
use HajjPlatform\Repositories\ServiceRepository;
use HajjPlatform\Repositories\TokenRepository;
use HajjPlatform\Repositories\UserRepository;
use HajjPlatform\Services\AdminServiceCatalogService;
use HajjPlatform\Services\AuthService;

$db = Database::getConnection();
$passed = 0;
$failed = 0;
$results = [];

function assertTest(string $group, string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed, $results;
    if ($condition) {
        $passed++;
        $results[] = "PASS [{$group}] {$name}";
        echo "  [PASS] ({$group}) {$name}\n";
    } else {
        $failed++;
        $msg = "FAIL [{$group}] {$name}" . ($detail !== '' ? " — {$detail}" : '');
        $results[] = $msg;
        echo "  [FAIL] ({$group}) {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

$suffix = bin2hex(random_bytes(4));
$testIp = '198.51.100.' . random_int(10, 240);
$_SERVER['REMOTE_ADDR'] = $testIp;
$_SERVER['HTTP_USER_AGENT'] = 'HajjkPhase1TestRunner/1.0';

$captureFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "hajjk_mail_capture_{$suffix}.jsonl";
putenv("HAJJK_MAIL_CAPTURE_FILE={$captureFile}");

$createdUserIds = [];
$createdCompanyIds = [];
$createdCampaignIds = [];
$createdParticipationIds = [];
$createdServiceIds = [];
$createdReviewIds = [];
$createdAuditIds = [];
$originalReviewsEnabled = null;

try {
    // Resolve canonical role IDs from `roles.name`
    $roles = [];
    foreach ($db->query("SELECT id, name FROM roles")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $roles[$r['name']] = (int)$r['id'];
    }

    // Helper to create test user
    $createUser = function (string $roleName, string $tag, string $plainPass = 'TestPass123') use ($db, $roles, $suffix, &$createdUserIds): array {
        $email = "p1_{$tag}_{$suffix}@example.test";
        $phone = '05' . str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
        $stmt = $db->prepare("
            INSERT INTO users (role_id, full_name, email, phone, password, is_active, approval_status, created_at, updated_at)
            VALUES (:rid, :name, :email, :phone, :pwd, 1, 'approved', NOW(), NOW())
        ");
        $stmt->execute([
            ':rid'   => $roles[$roleName],
            ':name'  => "Test {$tag} User",
            ':email' => $email,
            ':phone' => $phone,
            ':pwd'   => password_hash($plainPass, PASSWORD_DEFAULT),
        ]);
        $id = (int)$db->lastInsertId();
        $createdUserIds[] = $id;
        return (new UserRepository())->findById($id);
    };

    $adminUser = $createUser('admin', 'admin');
    $pilgrim1 = $createUser('pilgrim', 'pilgrim1');
    $pilgrim2 = $createUser('pilgrim', 'pilgrim2');
    $rep1 = $createUser('campaign_representative', 'rep1');
    $rep2 = $createUser('campaign_representative', 'rep2');

    // Create 2 approved companies owned by rep1 and rep2
    $createCompany = function (int $repId, string $tag) use ($db, $suffix, &$createdCompanyIds): int {
        $stmt = $db->prepare("
            INSERT INTO companies (representative_id, name_ar, name_en, license_number, license_status, approval_status, created_at, updated_at)
            VALUES (:rep, :ar, :en, :lic, 'verified', 'approved', NOW(), NOW())
        ");
        $stmt->execute([
            ':rep' => $repId,
            ':ar'  => "شركة اختبار {$tag}",
            ':en'  => "Test Company {$tag}",
            ':lic' => "P1-LIC-{$tag}-{$suffix}",
        ]);
        $cid = (int)$db->lastInsertId();
        $createdCompanyIds[] = $cid;
        return $cid;
    };

    $comp1 = $createCompany((int)$rep1['id'], 'A');
    $comp2 = $createCompany((int)$rep2['id'], 'B');

    $catId = (int)$db->query("SELECT id FROM campaign_categories ORDER BY id ASC LIMIT 1")->fetchColumn();

    // Create 1 Published+Verified campaign and 1 Published+Unverified campaign
    $createCampaign = function (int $companyId, string $tag, bool $verified) use ($db, $catId, $adminUser, $suffix, &$createdCampaignIds): int {
        $stmt = $db->prepare("
            INSERT INTO campaigns (
                company_id, category_id, campaign_name_ar, campaign_name_en, slug,
                season_year, price, visibility_status, verification_summary, created_at, updated_at
            ) VALUES (
                :co, :cat, :ar, :en, :slug,
                2027, 12500, 'published', :ver, NOW(), NOW()
            )
        ");
        $stmt->execute([
            ':co'   => $companyId,
            ':cat'  => $catId,
            ':ar'   => "حملة اختبار {$tag}",
            ':en'   => "Test Campaign {$tag}",
            ':slug' => "p1-camp-{$tag}-{$suffix}",
            ':ver'  => $verified ? 'verified' : 'unverified',
        ]);
        $campId = (int)$db->lastInsertId();
        $createdCampaignIds[] = $campId;

        if ($verified) {
            $vr = $db->prepare("
                INSERT INTO verification_records (entity_type, entity_id, field_name, status, is_current, verified_by, verified_at, created_at)
                VALUES ('campaign', :eid, 'overall', 'verified', 1, :admin, NOW(), NOW())
            ");
            $vr->execute([':eid' => $campId, ':admin' => (int)$adminUser['id']]);
        }
        return $campId;
    };

    $verifiedCampId = $createCampaign($comp1, 'verified', true);
    $unverifiedCampId = $createCampaign($comp1, 'unverified', false);

    // =========================================================================
    // 1. TASK 01 — CAMPAIGN REVIEWS & RATINGS
    // =========================================================================
    echo "\n=== TASK 01: CAMPAIGN REVIEWS & RATINGS ===\n";
    $revController = new ReviewApiController();
    $adminRevRepo = new AdminReviewRepository();

    $origSetting = $db->query("SELECT `value` FROM settings WHERE `key` = 'reviews_enabled' LIMIT 1")->fetchColumn();
    $originalReviewsEnabled = $origSetting !== false ? (string)$origSetting : '1';
    $db->exec("UPDATE settings SET `value` = '1' WHERE `key` = 'reviews_enabled'");

    // 1.1 Eligible pilgrim submits review -> 201 pending_moderation
    $req = new Request();
    $req->setUser($pilgrim1);
    $req->setParsedBody([
        'rating'       => 5,
        'review_title' => 'تنظيم رائع ومريح',
        'review_text'  => 'كانت الخدمات منظمة للغاية والمخيمات نظيفة ومجهزة بالكامل.',
    ]);
    $res = $revController->store($req, ['id' => (string)$verifiedCampId]);
    $body = json_decode($res->getContent(), true);
    $reviewId = (int)($body['data']['review']['id'] ?? 0);
    if ($reviewId > 0) $createdReviewIds[] = $reviewId;
    assertTest('Reviews', 'Eligible pilgrim submits review (201, pending_moderation, unverified exp)',
        $res->getStatusCode() === 201 &&
        ($body['data']['review']['status'] ?? '') === 'pending_moderation' &&
        ($body['data']['review']['is_verified_experience'] ?? true) === false,
        $res->getContent()
    );

    // 1.2 Duplicate review rejected -> 409
    $resDup = $revController->store($req, ['id' => (string)$verifiedCampId]);
    assertTest('Reviews', 'Duplicate review by same pilgrim rejected (409)', $resDup->getStatusCode() === 409, $resDup->getContent());

    // 1.3 Rating out of range (0 / 6) & short comment rejected -> 422
    $reqBad = new Request();
    $reqBad->setUser($pilgrim2);
    $reqBad->setParsedBody(['rating' => 6, 'review_text' => 'قصير']);
    $resBad = $revController->store($reqBad, ['id' => (string)$verifiedCampId]);
    assertTest('Reviews', 'Invalid rating & short comment rejected (422)', $resBad->getStatusCode() === 422);

    // 1.4 Representative reviewing own campaign rejected -> 403
    $reqRep = new Request();
    $reqRep->setUser($rep1);
    $reqRep->setParsedBody(['rating' => 5, 'review_text' => 'محاولة تقييم ذاتي غير مسموح بها لحملتنا.']);
    $resRep = $revController->store($reqRep, ['id' => (string)$verifiedCampId]);
    assertTest('Reviews', 'Representative reviewing own campaign denied (403)', $resRep->getStatusCode() === 403);

    // 1.5 Pending review hidden publicly & excluded from rating average
    $reqPub = new Request();
    $resPub1 = $revController->index($reqPub, ['id' => (string)$verifiedCampId]);
    $pubBody1 = json_decode($resPub1->getContent(), true);
    assertTest('Reviews', 'Pending review hidden publicly and excluded from aggregation',
        $resPub1->getStatusCode() === 200 &&
        count($pubBody1['data']['items'] ?? []) === 0 &&
        ($pubBody1['data']['summary']['approved_count'] ?? -1) === 0 &&
        array_key_exists('average_rating', $pubBody1['data']['summary'] ?? []) &&
        $pubBody1['data']['summary']['average_rating'] === null
    );

    // 1.6 Admin approves review -> appears publicly with masked name (no private email/phone) & updates average
    $approvedOk = $adminRevRepo->updateStatus($reviewId, 'approved', (int)$adminUser['id'], $testIp, 'test');
    $resPub2 = $revController->index($reqPub, ['id' => (string)$verifiedCampId]);
    $pubBody2 = json_decode($resPub2->getContent(), true);
    $firstItem = $pubBody2['data']['items'][0] ?? [];
    assertTest('Reviews', 'Approved review publicly visible with masked name and accurate aggregation',
        $approvedOk &&
        count($pubBody2['data']['items'] ?? []) === 1 &&
        ($pubBody2['data']['summary']['approved_count'] ?? 0) === 1 &&
        (float)($pubBody2['data']['summary']['average_rating'] ?? 0) === 5.0 &&
        !isset($firstItem['email']) && !isset($firstItem['phone']) && !isset($firstItem['user_id'])
    );

    // 1.7 Another user attempting to edit/delete review rejected -> 403
    $reqOther = new Request();
    $reqOther->setUser($pilgrim2);
    $reqOther->setParsedBody(['rating' => 1, 'review_text' => 'محاولة تعديل تقييم شخص آخر غير مصرح بها.']);
    $resOtherEdit = $revController->update($reqOther, ['id' => (string)$reviewId]);
    $resOtherDel = $revController->destroy($reqOther, ['id' => (string)$reviewId]);
    assertTest('Reviews', 'Non-owner update and delete denied (403)',
        $resOtherEdit->getStatusCode() === 403 && $resOtherDel->getStatusCode() === 403
    );

    // 1.8 Pilgrim edits own approved review -> returns to pending_moderation & disappears publicly
    $reqEdit = new Request();
    $reqEdit->setUser($pilgrim1);
    $reqEdit->setParsedBody([
        'rating'       => 4,
        'review_title' => 'تحديث التقييم',
        'review_text'  => 'تحديث موضوعي لملاحظات التجربة يتطلب إعادة مراجعة إدارية.',
    ]);
    $resEdit = $revController->update($reqEdit, ['id' => (string)$reviewId]);
    $editBody = json_decode($resEdit->getContent(), true);
    $resPub3 = $revController->index($reqPub, ['id' => (string)$verifiedCampId]);
    $pubBody3 = json_decode($resPub3->getContent(), true);
    assertTest('Reviews', 'Material edit returns review to pending_moderation and hides until re-approved',
        $resEdit->getStatusCode() === 200 &&
        ($editBody['data']['review']['status'] ?? '') === 'pending_moderation' &&
        count($pubBody3['data']['items'] ?? []) === 0
    );

    // 1.9 Unverified campaign reviews blocked publicly (404)
    $resUnver = $revController->index($reqPub, ['id' => (string)$unverifiedCampId]);
    assertTest('Reviews', 'Unverified campaign reviews not exposed publicly (404)', $resUnver->getStatusCode() === 404);

    // 1.10 Disabled reviews setting blocks new submission (403)
    $db->exec("UPDATE settings SET `value` = '0' WHERE `key` = 'reviews_enabled'");
    $reqDis = new Request();
    $reqDis->setUser($pilgrim2);
    $reqDis->setParsedBody(['rating' => 5, 'review_text' => 'محاولة إرسال تقييم أثناء تعطيل الميزة.']);
    $resDis = $revController->store($reqDis, ['id' => (string)$verifiedCampId]);
    $db->exec("UPDATE settings SET `value` = '1' WHERE `key` = 'reviews_enabled'");
    assertTest('Reviews', 'Platform reviews_enabled=0 setting blocks submissions (403)', $resDis->getStatusCode() === 403);

    // 1.11 Owner deletes own review -> 200
    $reqDelOwn = new Request();
    $reqDelOwn->setUser($pilgrim1);
    $resDelOwn = $revController->destroy($reqDelOwn, ['id' => (string)$reviewId]);
    assertTest('Reviews', 'Owner deletes own review successfully (200)', $resDelOwn->getStatusCode() === 200);

    // =========================================================================
    // 2. TASK 02 — FUNCTIONAL PASSWORD RECOVERY
    // =========================================================================
    echo "\n=== TASK 02: PASSWORD RECOVERY ===\n";
    $authController = new AuthApiController();
    $authService = new AuthService();
    $tokenRepo = new TokenRepository();

    // Issue an active API token for pilgrim1 to test post-reset revocation
    $issuedToken = $tokenRepo->createToken((int)$pilgrim1['id'], 'pre_reset_device');
    $preResetTokenValidBefore = $tokenRepo->findValidToken($issuedToken['token']) !== null;

    // 2.1 Valid reset request -> 200, NO raw_token in API response, email captured locally
    $reqForgot = new Request();
    $reqForgot->setParsedBody(['email' => $pilgrim1['email']]);
    $resForgot = $authController->forgotPassword($reqForgot);
    $forgotJson = $resForgot->getContent();
    $forgotData = json_decode($forgotJson, true);
    $capturedLines = is_file($captureFile) ? file($captureFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    $capturedMail = !empty($capturedLines) ? json_decode($capturedLines[count($capturedLines) - 1], true) : null;
    $extractedToken = '';
    if (!empty($capturedMail['reset_url'])) {
        parse_str((string)parse_url((string)$capturedMail['reset_url'], PHP_URL_QUERY), $qParts);
        $extractedToken = (string)($qParts['token'] ?? '');
    }
    assertTest('PasswordRecovery', 'Valid reset request returns 200 without leaking raw_token & dispatches isolated test email',
        $resForgot->getStatusCode() === 200 &&
        !str_contains($forgotJson, 'raw_token') &&
        ($extractedToken === '' || !str_contains($forgotJson, $extractedToken)) &&
        strlen($extractedToken) === 64,
        $forgotJson
    );

    // 2.2 Unknown email receives identical non-enumerating 200 response
    $reqUnknown = new Request();
    $reqUnknown->setParsedBody(['email' => "nonexistent_{$suffix}@example.test"]);
    $resUnknown = $authController->forgotPassword($reqUnknown);
    $unknownData = json_decode($resUnknown->getContent(), true);
    assertTest('PasswordRecovery', 'Unknown email receives identical non-enumerating response (200)',
        $resUnknown->getStatusCode() === 200 &&
        ($unknownData['message'] ?? '') === ($forgotData['message'] ?? 'diff')
    );

    // 2.3 Invalid token rejected (422)
    $reqInvalidTok = new Request();
    $reqInvalidTok->setParsedBody([
        'email'                 => $pilgrim1['email'],
        'token'                 => str_repeat('a', 64),
        'password'              => 'NewSecurePass99',
        'password_confirmation' => 'NewSecurePass99',
    ]);
    $resInvalidTok = $authController->resetPassword($reqInvalidTok);
    assertTest('PasswordRecovery', 'Invalid reset token rejected (422)', $resInvalidTok->getStatusCode() === 422);

    // 2.4 Expired token rejected (422)
    $db->prepare("UPDATE password_reset_tokens SET created_at = DATE_SUB(NOW(), INTERVAL 3 HOUR) WHERE email = :e")
       ->execute([':e' => $pilgrim1['email']]);
    $reqExpTok = new Request();
    $reqExpTok->setParsedBody([
        'email'                 => $pilgrim1['email'],
        'token'                 => $extractedToken,
        'password'              => 'NewSecurePass99',
        'password_confirmation' => 'NewSecurePass99',
    ]);
    $resExpTok = $authController->resetPassword($reqExpTok);
    assertTest('PasswordRecovery', 'Expired reset token (>2h) rejected (422)', $resExpTok->getStatusCode() === 422);

    // 2.5 Fresh token reset succeeds, revokes pre-existing API tokens, enforces single-use, rejects old password
    $resForgot2 = $authController->forgotPassword($reqForgot);
    $capturedLines = file($captureFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $capturedMail2 = json_decode($capturedLines[count($capturedLines) - 1], true);
    parse_str((string)parse_url((string)$capturedMail2['reset_url'], PHP_URL_QUERY), $qParts2);
    $freshToken = (string)($qParts2['token'] ?? '');

    $reqResetOk = new Request();
    $reqResetOk->setParsedBody([
        'email'                 => $pilgrim1['email'],
        'token'                 => $freshToken,
        'password'              => 'NewSecurePass99',
        'password_confirmation' => 'NewSecurePass99',
    ]);
    $resResetOk = $authController->resetPassword($reqResetOk);
    $preResetTokenInvalidAfter = $tokenRepo->findValidToken($issuedToken['token']) === null;
    assertTest('PasswordRecovery', 'Valid reset succeeds (200) and revokes existing API tokens',
        $resResetOk->getStatusCode() === 200 && $preResetTokenValidBefore && $preResetTokenInvalidAfter
    );

    // 2.6 Single-use token enforcement -> second attempt fails (422)
    $resReuse = $authController->resetPassword($reqResetOk);
    assertTest('PasswordRecovery', 'Single-use token cannot be reused (422)', $resReuse->getStatusCode() === 422);

    // 2.7 Old password rejected, new password accepted
    $loginOld = $authService->login($pilgrim1['email'], 'TestPass123');
    $loginNew = $authService->login($pilgrim1['email'], 'NewSecurePass99');
    assertTest('PasswordRecovery', 'Previous password rejected and new password accepted',
        !$loginOld['success'] && $loginNew['success']
    );

    // 2.8 Rate limiting triggers 429 after 5 requests from same IP/email
    // (We already made 3 requests above from $testIp: forgot1, unknown, forgot2 -> 2 more hit 5, 6th triggers 429)
    $authController->forgotPassword($reqUnknown);
    $authController->forgotPassword($reqUnknown);
    $resRateLimited = $authController->forgotPassword($reqUnknown);
    assertTest('PasswordRecovery', 'Rate limiting blocks excessive requests (429)', $resRateLimited->getStatusCode() === 429);

    // =========================================================================
    // 3. TASK 03 — SECURE HISTORICAL PARTICIPATION DOCUMENT DOWNLOAD & PREVIEW
    // =========================================================================
    echo "\n=== TASK 03: PRIVATE PARTICIPATION DOCUMENTS ===\n";
    $partRepo = new CompanySeasonParticipationRepository();
    $repController = new RepresentativeApiController();

    $pRes = $partRepo->create([
        'company_id'           => $comp1,
        'season_year'          => 2024,
        'category_id'          => $catId,
        'supporting_reference' => 'MINISTRY-CERT-2024',
        'description_ar'       => 'مشاركة موثقة لموسم 2024',
        'review_status'        => 'draft',
    ], (int)$rep1['id']);
    $partId = (int)($pRes['id'] ?? 0);
    if ($partId > 0) $createdParticipationIds[] = $partId;

    // Create a genuine minimal valid PDF file for upload
    $tmpPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "hajjk_test_{$suffix}.pdf";
    $pdfContent = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    file_put_contents($tmpPdf, $pdfContent);

    $attachRes = $partRepo->attachDocument($partId, $comp1, (int)$rep1['id'], [
        'name'     => 'official_cert.pdf',
        'tmp_name' => $tmpPdf,
        'size'     => strlen($pdfContent),
        'error'    => UPLOAD_ERR_OK,
    ]);
    @unlink($tmpPdf);
    assertTest('PrivateDocs', 'PDF supporting document attached to private storage', !empty($attachRes['success']));

    // 3.1 Authorized Admin downloads PDF with exact bytes & safe headers
    $reqAdminDoc = new Request();
    $reqAdminDoc->setUser($adminUser);
    $resAdminDoc = $repController->downloadParticipationDocument($reqAdminDoc, ['id' => (string)$partId]);
    assertTest('PrivateDocs', 'Authorized Admin retrieves exact PDF content (200)',
        $resAdminDoc->getStatusCode() === 200 && $resAdminDoc->getContent() === $pdfContent
    );

    // 3.2 Authorized owner Representative retrieves PDF
    $reqOwnerDoc = new Request();
    $reqOwnerDoc->setUser($rep1);
    $resOwnerDoc = $repController->downloadParticipationDocument($reqOwnerDoc, ['id' => (string)$partId]);
    assertTest('PrivateDocs', 'Authorized owner Representative retrieves exact PDF (200)',
        $resOwnerDoc->getStatusCode() === 200 && $resOwnerDoc->getContent() === $pdfContent
    );

    // 3.3 Cross-company Representative denied (403)
    $reqCrossDoc = new Request();
    $reqCrossDoc->setUser($rep2);
    $resCrossDoc = $repController->downloadParticipationDocument($reqCrossDoc, ['id' => (string)$partId]);
    assertTest('PrivateDocs', 'Cross-company Representative denied access (403)', $resCrossDoc->getStatusCode() === 403);

    // 3.4 Unauthenticated access denied (401)
    $reqGuestDoc = new Request();
    $resGuestDoc = $repController->downloadParticipationDocument($reqGuestDoc, ['id' => (string)$partId]);
    assertTest('PrivateDocs', 'Unauthenticated document download denied (401)', $resGuestDoc->getStatusCode() === 401);

    // 3.5 Public API serialization NEVER leaks document_path
    $publicSerialized = $partRepo->getByCompanyId($comp1, true);
    $leaksPath = false;
    foreach ($publicSerialized as $sp) {
        if (array_key_exists('document_path', $sp)) {
            $leaksPath = true;
        }
    }
    assertTest('PrivateDocs', 'Public API participation serialization does NOT expose private document_path', !$leaksPath);

    // 3.6 Path traversal strictly rejected
    $trav1 = $partRepo->resolveSafePhysicalPath('../../config/app.php', $comp1);
    $trav2 = $partRepo->resolveSafePhysicalPath("participations/{$comp2}/evil.pdf", $comp1);
    $trav3 = $partRepo->resolveSafePhysicalPath("participations/{$comp1}/../{$comp2}/evil.pdf", $comp1);
    assertTest('PrivateDocs', 'Path traversal and cross-company path references strictly rejected',
        $trav1 === null && $trav2 === null && $trav3 === null
    );

    // 3.7 Missing physical file handled safely (404, no filesystem path exposed)
    $db->prepare("UPDATE company_season_participations SET document_path = :p WHERE id = :id")
       ->execute([':p' => "participations/{$comp1}/does_not_exist.pdf", ':id' => $partId]);
    $resMissing = $repController->downloadParticipationDocument($reqAdminDoc, ['id' => (string)$partId]);
    assertTest('PrivateDocs', 'Missing physical file returns safe 404 without exposing filesystem path',
        $resMissing->getStatusCode() === 404 && !str_contains($resMissing->getContent(), 'private_documents')
    );

    // Restore valid path and test document removal on editable record
    $db->prepare("UPDATE company_season_participations SET document_path = :p WHERE id = :id")
       ->execute([':p' => $attachRes['document_path'], ':id' => $partId]);
    $resRemoveDoc = $repController->removeParticipationDocument($reqOwnerDoc, ['id' => (string)$partId]);
    assertTest('PrivateDocs', 'Editable participation document removed cleanly (200)', $resRemoveDoc->getStatusCode() === 200);

    // =========================================================================
    // 4. TASKS 05 & 06 — PUBLIC & ADMIN ADDITIONAL SERVICES
    // =========================================================================
    echo "\n=== TASKS 05 & 06: PUBLIC & ADMIN SERVICES ===\n";
    $adminSrvService = new AdminServiceCatalogService();
    $pubSrvRepo = new ServiceRepository();
    $adminCampRepo = new AdminCampaignRepository();
    $repSrvRepo = new RepresentativeServicesRepository();

    // 4.1 Admin creates new service -> visible in canonical catalogs immediately
    $srvCode = "p1_zamzam_{$suffix}";
    $srvCreate = $adminSrvService->createService([
        'code'           => $srvCode,
        'name_ar'        => "توزيع مياه زمزم مبردة {$suffix}",
        'name_en'        => "Chilled Zamzam Water {$suffix}",
        'description_ar' => 'توفير عبوات زمزم يومياً للحجاج',
        'description_en' => 'Daily chilled Zamzam bottles for pilgrims',
        'category'       => 'amenities',
        'icon'           => 'droplet',
        'is_active'      => '1',
    ], (int)$adminUser['id'], $testIp, 'test');
    $newSrvId = (int)($srvCreate['id'] ?? 0);
    if ($newSrvId > 0) $createdServiceIds[] = $newSrvId;

    $adminCampServices = array_column($adminCampRepo->getAllServices(), 'id');
    $repPlatformServices = array_column($repSrvRepo->getAllPlatformServices(), 'id');
    assertTest('Services', 'Newly created active service appears across Admin and Representative canonical catalogs',
        !empty($srvCreate['success']) &&
        in_array($newSrvId, array_map('intval', $adminCampServices), true) &&
        in_array($newSrvId, array_map('intval', $repPlatformServices), true)
    );

    // 4.2 Duplicate service code rejected
    $srvDup = $adminSrvService->createService([
        'code'     => $srvCode,
        'name_ar'  => "خدمة مكررة {$suffix}",
        'name_en'  => "Duplicate Service {$suffix}",
        'category' => 'general',
    ], (int)$adminUser['id']);
    assertTest('Services', 'Duplicate service code prevented', empty($srvDup['success']));

    // 4.3 Link service to both Verified campaign & Unverified campaign -> Public listing exposes ONLY verified campaign!
    $db->prepare("INSERT INTO campaign_services (campaign_id, service_id, is_included, details_ar, created_at) VALUES (:c1, :s1, 1, 'تفاصيل موثقة', NOW()), (:c2, :s2, 1, 'تفاصيل غير موثقة', NOW())")
       ->execute([':c1' => $verifiedCampId, ':s1' => $newSrvId, ':c2' => $unverifiedCampId, ':s2' => $newSrvId]);

    $pubListing = $pubSrvRepo->paginatePublishedCampaignServices(['service_id' => $newSrvId], 1, 12);
    $listedCampIds = array_map(fn($row) => (int)$row['campaign_id'], $pubListing['items']);
    assertTest('Services', 'Public services listing enforces Published + Verified visibility rule',
        in_array($verifiedCampId, $listedCampIds, true) && !in_array($unverifiedCampId, $listedCampIds, true)
    );

    // 4.4 Referenced service deletion strictly rejected (409)
    $delRef = $adminSrvService->deleteService($newSrvId, (int)$adminUser['id'], $testIp, 'test');
    assertTest('Services', 'Deletion of campaign-referenced service rejected (409)',
        empty($delRef['success']) && (int)($delRef['code'] ?? 0) === 409
    );

    // 4.5 Safe deactivation hides service from new selection dropdowns while preserving campaign_services rows
    $deact = $adminSrvService->toggleActive($newSrvId, false, (int)$adminUser['id'], $testIp, 'test');
    $adminCampServicesAfter = array_map('intval', array_column($adminCampRepo->getAllServices(), 'id'));
    $stillLinked = (int)$db->query("SELECT COUNT(*) FROM campaign_services WHERE service_id = {$newSrvId}")->fetchColumn();
    assertTest('Services', 'Safe deactivation hides service from new campaign creation while preserving links',
        !empty($deact['success']) && !in_array($newSrvId, $adminCampServicesAfter, true) && $stillLinked === 2
    );

    // 4.6 Unreferenced service can be edited and deleted cleanly
    $srvTemp = $adminSrvService->createService([
        'code'     => "p1_temp_{$suffix}",
        'name_ar'  => "خدمة مؤقتة {$suffix}",
        'name_en'  => "Temp Service {$suffix}",
        'category' => 'general',
    ], (int)$adminUser['id']);
    $tempSrvId = (int)($srvTemp['id'] ?? 0);
    if ($tempSrvId > 0) $createdServiceIds[] = $tempSrvId;
    $updTemp = $adminSrvService->updateService($tempSrvId, [
        'code'     => "p1_temp_{$suffix}",
        'name_ar'  => "خدمة مؤقتة معدلة {$suffix}",
        'name_en'  => "Updated Temp Service {$suffix}",
        'category' => 'guidance',
        'is_active'=> '1',
    ], (int)$adminUser['id']);
    $delTemp = $adminSrvService->deleteService($tempSrvId, (int)$adminUser['id']);
    assertTest('Services', 'Unreferenced service edited and deleted cleanly',
        !empty($updTemp['success']) && !empty($delTemp['success'])
    );

    // =========================================================================
    // 5. TASK 07 — ADMIN AUDIT LOGS INTERFACE & METADATA REDACTION
    // =========================================================================
    echo "\n=== TASK 07: ADMIN AUDIT LOGS & REDACTION ===\n";
    $auditRepo = new AdminAuditLogRepository();

    // Insert a synthetic audit row containing sensitive keys to verify strict redaction
    $db->prepare("
        INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at)
        VALUES (:actor, :act, 'security_test', 999, :ov, :nv, :ip, 'test', NOW())
    ")->execute([
        ':actor' => (int)$adminUser['id'],
        ':act'   => "p1_redact_test_{$suffix}",
        ':ov'    => json_encode([
            'password'      => 'SuperSecret123',
            'raw_token'     => str_repeat('f', 64),
            'document_path' => 'participations/10/secret.pdf',
            'safe_field'    => 'visible_ok',
        ]),
        ':nv'    => json_encode([
            'nested' => [
                'session_id' => 'sess_abc123',
                'authorization' => 'Bearer topsecret',
            ],
            'status' => 'checked',
        ]),
        ':ip' => $testIp,
    ]);
    $createdAuditIds[] = (int)$db->lastInsertId();

    $dbToday = (string)$db->query("SELECT CURDATE()")->fetchColumn();
    $auditPage = $auditRepo->paginate([
        'action'    => "p1_redact_test_{$suffix}",
        'actor_id'  => (string)$adminUser['id'],
        'date_from' => $dbToday,
        'date_to'   => $dbToday,
    ], 1, 10);

    $firstAudit = $auditPage['items'][0] ?? null;
    $sanitizedOld = $firstAudit['sanitized_old_values'] ?? [];
    $sanitizedNew = $firstAudit['sanitized_new_values'] ?? [];
    assertTest('AuditLogs', 'Audit log filtering, pagination, and recursive sensitive-field redaction work accurately',
        ($auditPage['total'] ?? 0) === 1 &&
        ($sanitizedOld['password'] ?? '') === '[REDACTED]' &&
        ($sanitizedOld['raw_token'] ?? '') === '[REDACTED]' &&
        ($sanitizedOld['document_path'] ?? '') === '[REDACTED]' &&
        ($sanitizedOld['safe_field'] ?? '') === 'visible_ok' &&
        ($sanitizedNew['nested']['session_id'] ?? '') === '[REDACTED]' &&
        ($sanitizedNew['nested']['authorization'] ?? '') === '[REDACTED]' &&
        !isset($firstAudit['old_values']) && !isset($firstAudit['new_values'])
    );

    // Confirm strictly read-only repository (no delete/update/truncate methods)
    $refClass = new ReflectionClass(AdminAuditLogRepository::class);
    $mutatingMethods = array_filter(
        array_map(fn($m) => strtolower($m->getName()), $refClass->getMethods()),
        fn($n) => str_contains($n, 'delete') || str_contains($n, 'update') || str_contains($n, 'truncate') || str_contains($n, 'purge')
    );
    assertTest('AuditLogs', 'AdminAuditLogRepository is strictly read-only (zero mutating methods)', empty($mutatingMethods));

    // Confirm website/admin/audit-logs/index.php enforces Admin bootstrap (`require_role('admin')`)
    $auditPageSrc = file_get_contents(dirname(__DIR__, 2) . '/website/admin/audit-logs/index.php') ?: '';
    assertTest('AuditLogs', 'Admin Audit Logs page enforces shared Admin bootstrap and has no delete/edit forms',
        str_contains($auditPageSrc, "require_once dirname(__DIR__) . '/bootstrap.php'") &&
        !str_contains(strtolower($auditPageSrc), 'method="post"')
    );

    // =========================================================================
    // 6. TASK 08 — ROUTE CONTRACT & MIGRATION ASSET ACCURACY CHECK
    // =========================================================================
    echo "\n=== TASK 08: ROUTE CONTRACT & MIGRATION CHECK ===\n";
    $manifestPath = dirname(__DIR__, 2) . '/deployment/academic_historical_expansion_manifest.md';
    if (is_file($manifestPath)) {
        $manifestSrc = file_get_contents($manifestPath) ?: '';
        assertTest('Manifest', 'Deployment manifest uses canonical /campaigns/compare & documents secure GET document route',
            !str_contains($manifestSrc, '/api/v1/compare?ids=') &&
            str_contains($manifestSrc, '/api/v1/campaigns/compare') &&
            str_contains($manifestSrc, 'GET /api/v1/representative/participations/{id}/document') &&
            str_contains($manifestSrc, '20261205_000001_phase1_functional_closure.sql')
        );
    } else {
        $apiIndexSrc = file_get_contents(dirname(__DIR__, 2) . '/api/v1/index.php') ?: '';
        $migFile = dirname(__DIR__) . '/migrations/20261205_000001_phase1_functional_closure.sql';
        assertTest('Manifest', 'API router defines canonical /campaigns/compare & secure participation document route + migration exists',
            str_contains($apiIndexSrc, '/campaigns/compare') &&
            str_contains($apiIndexSrc, '/representative/participations/{id}/document') &&
            is_file($migFile)
        );
    }

} finally {
    // Guaranteed cleanup of ALL isolated fixtures
    if ($originalReviewsEnabled !== null) {
        $db->prepare("UPDATE settings SET `value` = :v WHERE `key` = 'reviews_enabled'")
           ->execute([':v' => $originalReviewsEnabled]);
    }
    if (!empty($createdParticipationIds)) {
        $in = implode(',', array_map('intval', $createdParticipationIds));
        $db->exec("DELETE FROM company_season_participations WHERE id IN ({$in})");
    }
    if (!empty($createdReviewIds)) {
        $in = implode(',', array_map('intval', $createdReviewIds));
        $db->exec("DELETE FROM reviews WHERE id IN ({$in})");
    }
    if (!empty($createdCampaignIds)) {
        $in = implode(',', array_map('intval', $createdCampaignIds));
        $db->exec("DELETE FROM campaign_services WHERE campaign_id IN ({$in})");
        $db->exec("DELETE FROM verification_records WHERE entity_type IN ('campaign','campaigns') AND entity_id IN ({$in})");
        $db->exec("DELETE FROM campaigns WHERE id IN ({$in})");
    }
    if (!empty($createdServiceIds)) {
        $in = implode(',', array_map('intval', $createdServiceIds));
        $db->exec("DELETE FROM campaign_services WHERE service_id IN ({$in})");
        $db->exec("DELETE FROM services WHERE id IN ({$in})");
    }
    if (!empty($createdCompanyIds)) {
        $in = implode(',', array_map('intval', $createdCompanyIds));
        $db->exec("DELETE FROM companies WHERE id IN ({$in})");
        foreach ($createdCompanyIds as $cid) {
            $dir = dirname(__DIR__) . '/storage/private_documents/participations/' . $cid;
            if (is_dir($dir)) {
                foreach (glob($dir . '/*') ?: [] as $f) {
                    @unlink($f);
                }
                @rmdir($dir);
            }
        }
    }
    if (!empty($createdAuditIds)) {
        $in = implode(',', array_map('intval', $createdAuditIds));
        $db->exec("DELETE FROM audit_logs WHERE id IN ({$in})");
    }
    $db->prepare("DELETE FROM audit_logs WHERE ip_address = :ip")->execute([':ip' => $testIp]);
    if (!empty($createdUserIds)) {
        $in = implode(',', array_map('intval', $createdUserIds));
        $emails = $db->query("SELECT email FROM users WHERE id IN ({$in})")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($emails as $em) {
            $db->prepare("DELETE FROM password_reset_tokens WHERE email = :e")->execute([':e' => $em]);
        }
        $db->exec("DELETE FROM personal_access_tokens WHERE tokenable_id IN ({$in})");
        $db->exec("DELETE FROM notifications WHERE recipient_user_id IN ({$in})");
        $db->exec("DELETE FROM audit_logs WHERE actor_user_id IN ({$in})");
        $db->exec("DELETE FROM admin_review_actions WHERE admin_user_id IN ({$in})");
        $db->exec("DELETE FROM users WHERE id IN ({$in})");
    }
    // Also clean any admin notifications generated during review submission test
    $db->exec("DELETE FROM notifications WHERE type = 'review_submitted' AND entity_type = 'reviews' AND entity_id NOT IN (SELECT id FROM reviews)");
    if (is_file($captureFile)) {
        @unlink($captureFile);
    }
}

echo "\n=============================================\n";
echo "PHASE 1 FUNCTIONAL SUMMARY: Executed=" . ($passed + $failed) . " | Passed={$passed} | Failed={$failed}\n";
echo "=============================================\n";
exit($failed > 0 ? 1 : 0);
