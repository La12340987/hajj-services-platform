<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Representative Documents: Secure Download & Preview Handler
 *
 * Enforces strict representative ownership check (Zero IDOR).
 * Prevents directory traversal attacks.
 * Verifies physical file integrity.
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\RepresentativeDocumentsRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$docId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($docId <= 0) {
    http_response_code(400);
    die('معرف المستند غير صالح.');
}

$isPreview = isset($_GET['preview']) && $_GET['preview'] === '1';

$docRepo = new RepresentativeDocumentsRepository();
$document = $docRepo->getDocumentByIdAndRep($docId, $repUserId);

if (!$document) {
    http_response_code(404);
    die('المستند غير موجود أو ليس لديك تصريح للوصول إليه.');
}

$storedPath = (string)$document['stored_path'];
$realPath = RepresentativeDocumentsRepository::resolveSafeAbsolutePath($storedPath);

if (!$realPath || !file_exists($realPath) || !is_readable($realPath)) {
    http_response_code(404);
    die('ملف المستند غير موجود على خادم التخزين.');
}

$mimeType = (string)$document['mime_type'];
$originalName = (string)$document['original_filename'];
$fileSize = filesize($realPath);

// Prevent output buffering interference
if (ob_get_level()) {
    ob_end_clean();
}

// Disallow inline preview for non-safe MIME types
$inlineAllowed = in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true);
$disposition = ($isPreview && $inlineAllowed) ? 'inline' : 'attachment';

// Sanitize filename for header
$safeFilename = str_replace(['"', "\r", "\n"], '', $originalName);
if (empty($safeFilename)) {
    $safeFilename = 'document';
}
$encodedFilename = rawurlencode($safeFilename);

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header("Content-Disposition: {$disposition}; filename=\"{$safeFilename}\"; filename*=UTF-8''{$encodedFilename}");
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . $fileSize);
header('X-Content-Type-Options: nosniff');

readfile($realPath);
exit;
