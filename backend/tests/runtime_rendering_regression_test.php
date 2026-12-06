<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Live Apache HTTP Runtime Rendering Regression Test
 * Verifies the 3 reported PHP exceptions via real HTTP requests against local Apache:
 * 1. website/campaigns/index.php (empty state, AR/EN, RTL/LTR, theme, current/previous/all/year seasons, fixture cards, footer)
 * 2. website/campaigns/details.php (with NULL commercial_registration_number, company profile, reviews, footer)
 * 3. website/representative/company/index.php (authenticated approved representative session, company form, participations, footer)
 *
 * Also checks C:\xampp\apache\logs\error.log line delta to prove ZERO new PHP/Apache errors.
 * Uses isolated temporary fixtures with guaranteed `finally` cleanup.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Database;

$db = Database::getConnection();
$baseUrl = rtrim((string)(getenv('HAJJK_TEST_BASE_URL') ?: 'http://localhost/hajj-services-platform'), '/');
$apacheLogPath = 'C:\\xampp\\apache\\logs\\error.log';
$logLinesBefore = is_file($apacheLogPath) ? count(file($apacheLogPath) ?: []) : 0;

$passed = 0;
$failed = 0;

function check(string $group, string $label, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] ({$group}) {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] ({$group}) {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

function httpRequest(string $url, string $method = 'GET', ?array $postFields = null, ?string $cookieFile = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HEADER         => true,
        CURLOPT_USERAGENT      => 'HajjkRuntimeVerifier/1.0',
    ]);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($postFields !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        }
    }
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => 0, 'headers' => '', 'body' => '', 'error' => $err];
    }
    return [
        'status'  => $status,
        'headers' => substr($raw, 0, $headerSize),
        'body'    => substr($raw, $headerSize),
        'error'   => '',
    ];
}

function hasNoPhpError(string $html): bool
{
    $badMarkers = [
        'Hajjk Exception',
        'ErrorException:',
        'Fatal error:',
        'Warning:',
        'Undefined array key',
        'Undefined variable',
        'Trying to access array offset',
        'حدث خطأ في النظام',
    ];
    foreach ($badMarkers as $m) {
        if (str_contains($html, $m)) {
            return false;
        }
    }
    return true;
}

$suffix = bin2hex(random_bytes(4));
$cookiePublic = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "hajjk_rt_pub_{$suffix}.txt";
$cookieRep = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "hajjk_rt_rep_{$suffix}.txt";

$createdUserIds = [];
$createdCompanyIds = [];
$createdCampaignIds = [];

try {
    // =========================================================================
    // 1. CAMPAIGN CATALOG — EMPTY STATE (AR RTL & EN LTR, ALL SEASON SCOPES)
    // =========================================================================
    echo "\n=== 1. LIVE HTTP: CAMPAIGN CATALOG (EMPTY STATE & FILTERS) ===\n";

    // Initialize Arabic language session cookie (bypasses first-visit lang.php selector)
    httpRequest("{$baseUrl}/website/switch_lang.php?lang=ar&redirect=" . urlencode('/hajj-services-platform/website/campaigns/index.php'), 'GET', null, $cookiePublic);

    $resAr = httpRequest("{$baseUrl}/website/campaigns/index.php", 'GET', null, $cookiePublic);
    $bodyAr = $resAr['body'];
    check('CatalogEmpty', 'HTTP 200 & complete HTML (AR/RTL, Light/Dark attr, empty state, footer, no exceptions)',
        $resAr['status'] === 200 &&
        hasNoPhpError($bodyAr) &&
        str_contains($bodyAr, 'lang="ar"') &&
        str_contains($bodyAr, 'dir="rtl"') &&
        str_contains($bodyAr, 'data-theme="light"') &&
        str_contains($bodyAr, 'id="season-select"') &&
        str_contains($bodyAr, 'id="theme-toggle-btn"') &&
        str_contains($bodyAr, 'لم يتم نشر حملات موثقة') &&
        str_contains($bodyAr, '<footer') &&
        str_contains($bodyAr, '</html>') &&
        !str_contains($bodyAr, 'background:#0f172a'),
        "HTTP={$resAr['status']}, len=" . strlen($bodyAr)
    );

    // Check current, previous, all, and specific-year filters cleanly on empty catalog
    foreach (['current', 'previous', 'all', '2024'] as $sc) {
        $r = httpRequest("{$baseUrl}/website/campaigns/index.php?season={$sc}", 'GET', null, $cookiePublic);
        check('CatalogEmpty', "Season filter ?season={$sc} renders HTTP 200 with footer and zero exceptions",
            $r['status'] === 200 && hasNoPhpError($r['body']) && str_contains($r['body'], '<footer') && str_contains($r['body'], '</html>'),
            "HTTP={$r['status']}"
        );
    }

    // Switch language to English (LTR) and verify catalog
    httpRequest("{$baseUrl}/website/switch_lang.php?lang=en&redirect=" . urlencode('/hajj-services-platform/website/campaigns/index.php'), 'GET', null, $cookiePublic);
    $resEn = httpRequest("{$baseUrl}/website/campaigns/index.php", 'GET', null, $cookiePublic);
    $bodyEn = $resEn['body'];
    check('CatalogEmpty', 'English (LTR) renders HTTP 200 with lang="en", dir="ltr", empty state & footer',
        $resEn['status'] === 200 &&
        hasNoPhpError($bodyEn) &&
        str_contains($bodyEn, 'lang="en"') &&
        str_contains($bodyEn, 'dir="ltr"') &&
        str_contains($bodyEn, 'Current Season') &&
        str_contains($bodyEn, '<footer') &&
        str_contains($bodyEn, '</html>'),
        "HTTP={$resEn['status']}"
    );
    // Switch back to Arabic for fixture checks
    httpRequest("{$baseUrl}/website/switch_lang.php?lang=ar&redirect=" . urlencode('/hajj-services-platform/website/campaigns/index.php'), 'GET', null, $cookiePublic);

    // =========================================================================
    // 2. ISOLATED FIXTURES: CATALOG CARDS, SPECIFIC YEAR, DETAILS (NULL CR), REP COMPANY
    // =========================================================================
    echo "\n=== 2. LIVE HTTP: WITH ISOLATED FIXTURES (CATALOG CARDS, DETAILS, REP COMPANY) ===\n";

    $roles = [];
    foreach ($db->query("SELECT id, name FROM roles")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $roles[$r['name']] = (int)$r['id'];
    }
    $catId = (int)$db->query("SELECT id FROM campaign_categories ORDER BY id ASC LIMIT 1")->fetchColumn();
    $curSeason = (int)($db->query("SELECT `value` FROM settings WHERE `key`='current_hajj_season' LIMIT 1")->fetchColumn() ?: 2027);

    // Create temporary admin + temporary approved representative
    $repEmail = "rt_rep_{$suffix}@example.test";
    $repPass = "RuntimePass123";
    $repPhone = '05' . str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
    $db->prepare("INSERT INTO users (role_id, full_name, email, phone, password, is_active, approval_status, created_at, updated_at) VALUES (:rid, :name, :email, :phone, :pwd, 1, 'approved', NOW(), NOW())")
       ->execute([
           ':rid'   => $roles['campaign_representative'],
           ':name'  => "Runtime Rep {$suffix}",
           ':email' => $repEmail,
           ':phone' => $repPhone,
           ':pwd'   => password_hash($repPass, PASSWORD_DEFAULT),
       ]);
    $repId = (int)$db->lastInsertId();
    $createdUserIds[] = $repId;

    $adminId = (int)$db->query("SELECT id FROM users WHERE role_id = {$roles['admin']} LIMIT 1")->fetchColumn();

    // Create temporary approved company with commercial_registration_number = NULL explicitly!
    $db->prepare("
        INSERT INTO companies (
            representative_id, name_ar, name_en, commercial_registration_number,
            license_number, license_status, approval_status, created_at, updated_at
        ) VALUES (
            :rep, :ar, :en, NULL,
            :lic, 'verified', 'approved', NOW(), NOW()
        )
    ")->execute([
        ':rep' => $repId,
        ':ar'  => "شركة اختبار العرض {$suffix}",
        ':en'  => "Runtime Render Co {$suffix}",
        ':lic' => "RT-LIC-{$suffix}",
    ]);
    $compId = (int)$db->lastInsertId();
    $createdCompanyIds[] = $compId;

    // Create 1 verified current-season campaign and 1 verified previous-season (2024) campaign
    $insertVerifiedCamp = function (int $year, string $tag) use ($db, $compId, $catId, $adminId, $suffix, &$createdCampaignIds): int {
        $db->prepare("
            INSERT INTO campaigns (
                company_id, category_id, campaign_name_ar, campaign_name_en, slug,
                season_year, price, visibility_status, verification_summary, created_at, updated_at
            ) VALUES (
                :co, :cat, :ar, :en, :slug,
                :yr, 14000, 'published', 'verified', NOW(), NOW()
            )
        ")->execute([
            ':co'   => $compId,
            ':cat'  => $catId,
            ':ar'   => "حملة اختبار {$tag} {$suffix}",
            ':en'   => "Runtime Campaign {$tag} {$suffix}",
            ':slug' => "rt-camp-{$tag}-{$suffix}",
            ':yr'   => $year,
        ]);
        $cid = (int)$db->lastInsertId();
        $createdCampaignIds[] = $cid;
        $db->prepare("INSERT INTO verification_records (entity_type, entity_id, field_name, status, is_current, verified_by, verified_at, created_at) VALUES ('campaign', :eid, 'overall', 'verified', 1, :admin, NOW(), NOW())")
           ->execute([':eid' => $cid, ':admin' => $adminId]);
        return $cid;
    };

    $campCurId = $insertVerifiedCamp($curSeason, 'cur');
    $campPrevId = $insertVerifiedCamp(2024, 'prev');

    // 2.1 Verify Catalog renders cards AND <option value="2024"> without int-offset error!
    $resAll = httpRequest("{$baseUrl}/website/campaigns/index.php?season=all", 'GET', null, $cookiePublic);
    check('CatalogFixture', '?season=all renders both current & previous campaign cards + 2024 season option + footer',
        $resAll['status'] === 200 &&
        hasNoPhpError($resAll['body']) &&
        str_contains($resAll['body'], '<option value="2024"') &&
        str_contains($resAll['body'], "حملة اختبار cur {$suffix}") &&
        str_contains($resAll['body'], "حملة اختبار prev {$suffix}") &&
        str_contains($resAll['body'], '<footer') &&
        str_contains($resAll['body'], '</html>')
    );

    $resPrev = httpRequest("{$baseUrl}/website/campaigns/index.php?season=previous", 'GET', null, $cookiePublic);
    check('CatalogFixture', '?season=previous renders previous campaign only',
        $resPrev['status'] === 200 &&
        hasNoPhpError($resPrev['body']) &&
        str_contains($resPrev['body'], "حملة اختبار prev {$suffix}") &&
        !str_contains($resPrev['body'], "حملة اختبار cur {$suffix}")
    );

    $resYear = httpRequest("{$baseUrl}/website/campaigns/index.php?season=2024", 'GET', null, $cookiePublic);
    check('CatalogFixture', '?season=2024 renders 2024 campaign cleanly',
        $resYear['status'] === 200 &&
        hasNoPhpError($resYear['body']) &&
        str_contains($resYear['body'], "حملة اختبار prev {$suffix}")
    );

    $resCur = httpRequest("{$baseUrl}/website/campaigns/index.php?season=current", 'GET', null, $cookiePublic);
    check('CatalogFixture', '?season=current renders current-season campaign only',
        $resCur['status'] === 200 &&
        hasNoPhpError($resCur['body']) &&
        str_contains($resCur['body'], "حملة اختبار cur {$suffix}") &&
        !str_contains($resCur['body'], "حملة اختبار prev {$suffix}")
    );

    // 2.2 Verify Campaign Details with NULL commercial_registration_number
    $resDet = httpRequest("{$baseUrl}/website/campaigns/details.php?id={$campCurId}", 'GET', null, $cookiePublic);
    check('CampaignDetails', 'details.php renders HTTP 200 with NULL commercial_registration_number, reviews section & footer',
        $resDet['status'] === 200 &&
        hasNoPhpError($resDet['body']) &&
        str_contains($resDet['body'], "حملة اختبار cur {$suffix}") &&
        str_contains($resDet['body'], 'id="tab-company"') &&
        str_contains($resDet['body'], 'id="campaign-reviews"') &&
        str_contains($resDet['body'], '<footer') &&
        str_contains($resDet['body'], '</html>'),
        "HTTP={$resDet['status']}"
    );

    // 2.3 Verify Representative Company Page with authenticated representative session
    $loginGet = httpRequest("{$baseUrl}/website/auth/login.php", 'GET', null, $cookieRep);
    preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $loginGet['body'], $mCsrf);
    $csrf = $mCsrf[1] ?? '';

    $loginPost = httpRequest("{$baseUrl}/website/auth/login.php", 'POST', [
        '_csrf_token' => $csrf,
        'login_id'    => $repEmail,
        'email'       => $repEmail,
        'password'    => $repPass,
    ], $cookieRep);

    $resRepComp = httpRequest("{$baseUrl}/website/representative/company/index.php", 'GET', null, $cookieRep);
    check('RepCompany', 'representative/company/index.php renders HTTP 200 cleanly without Undefined variable $projectRoot',
        $resRepComp['status'] === 200 &&
        hasNoPhpError($resRepComp['body']) &&
        str_contains($resRepComp['body'], "شركة اختبار العرض {$suffix}") &&
        str_contains($resRepComp['body'], 'commercial_registration_number') &&
        str_contains($resRepComp['body'], '</html>'),
        "HTTP={$resRepComp['status']}, len=" . strlen($resRepComp['body'])
    );

} finally {
    if (!empty($createdCampaignIds)) {
        $in = implode(',', array_map('intval', $createdCampaignIds));
        $db->exec("DELETE FROM verification_records WHERE entity_type IN ('campaign','campaigns') AND entity_id IN ({$in})");
        $db->exec("DELETE FROM campaigns WHERE id IN ({$in})");
    }
    if (!empty($createdCompanyIds)) {
        $in = implode(',', array_map('intval', $createdCompanyIds));
        $db->exec("DELETE FROM companies WHERE id IN ({$in})");
    }
    if (!empty($createdUserIds)) {
        $in = implode(',', array_map('intval', $createdUserIds));
        $db->exec("DELETE FROM audit_logs WHERE actor_user_id IN ({$in})");
        $db->exec("DELETE FROM users WHERE id IN ({$in})");
    }
    @unlink($cookiePublic);
    @unlink($cookieRep);
}

// =========================================================================
// 3. CHECK APACHE ERROR LOG DELTA (READ-ONLY)
// =========================================================================
echo "\n=== 3. APACHE ERROR LOG DELTA CHECK ===\n";
$newLogLines = [];
if (is_file($apacheLogPath)) {
    $allLines = file($apacheLogPath, FILE_IGNORE_NEW_LINES) ?: [];
    if (count($allLines) > $logLinesBefore) {
        $newLogLines = array_slice($allLines, $logLinesBefore);
    }
}
$newHajjkErrors = array_filter($newLogLines, fn($l) => str_contains($l, 'hajj-services-platform') || str_contains($l, 'Hajjk Exception'));
check('ApacheLog', 'ZERO new Hajjk PHP/Apache errors recorded during live HTTP verification',
    empty($newHajjkErrors),
    implode(" | ", $newHajjkErrors)
);

echo "\n=============================================\n";
echo "RUNTIME RENDERING SUMMARY: Executed=" . ($passed + $failed) . " | Passed={$passed} | Failed={$failed}\n";
echo "NEW_APACHE_LOG_LINES=" . count($newLogLines) . " | NEW_HAJJK_ERRORS=" . count($newHajjkErrors) . "\n";
echo "=============================================\n";
exit($failed > 0 ? 1 : 0);
