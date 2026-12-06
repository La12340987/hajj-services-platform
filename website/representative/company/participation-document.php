<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Representative Secure Historical Participation Document Preview & Download
 * Strictly enforces Representative authentication, approved status, company ownership,
 * path containment, safe MIME types, and no-store caching.
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';

use HajjPlatform\Repositories\CompanySeasonParticipationRepository;

$user = require_role('campaign_representative');

$partId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$forceDownload = isset($_GET['download']) && (string)$_GET['download'] === '1';

if ($partId <= 0) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo __('historical.participations_document_not_found');
    exit;
}

$repo = new CompanySeasonParticipationRepository();
$resolved = $repo->resolveAuthorizedDocument($partId, $user, true);

if (empty($resolved['success'])) {
    http_response_code((int)($resolved['code'] ?? 403));
    header('Content-Type: text/plain; charset=utf-8');
    echo (string)($resolved['message'] ?? __('historical.participations_document_forbidden'));
    exit;
}

$disposition = $forceDownload ? 'attachment' : 'inline';
$safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string)$resolved['filename']);

if (ob_get_level() > 0) {
    ob_end_clean();
}

http_response_code(200);
header('Content-Type: ' . $resolved['mime']);
header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
header('Content-Length: ' . $resolved['size']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

readfile((string)$resolved['path']);
exit;
