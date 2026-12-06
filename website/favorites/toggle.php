<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/FavoriteRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\FavoriteRepository;

$isRtl = I18n::isRtl();
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

// Check authentication
if (!auth_check()) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'require_login' => true,
            'login_url' => base_url('website/auth/login.php?redirect=' . urlencode(current_url())),
            'error' => $isRtl ? 'يرجى تسجيل الدخول أولاً لإضافة الحملات إلى المفضلة.' : 'Please log in to save campaigns to your favorites.'
        ]);
        exit;
    }
    redirect(base_url('website/auth/login.php?redirect=' . urlencode($_SERVER['HTTP_REFERER'] ?? 'website/favorites/index.php')));
}

$user = auth();
$userId = (int)$user['id'];

// Method Guard
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// CSRF verification
$csrfToken = (string)($_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf($csrfToken)) {
    if ($isAjax) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى تحديث الصفحة والمحاولة مجدداً.' : 'Security session expired, please refresh and try again.'
        ]);
        exit;
    }
    Session::set('favorite_flash', [
        'type' => 'danger',
        'message' => $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى المحاولة مجدداً.' : 'Security session expired. Please try again.'
    ]);
    $returnUrl = (string)($_POST['return_url'] ?? $_SERVER['HTTP_REFERER'] ?? 'website/favorites/index.php');
    redirect(getSafeRedirectUrl($returnUrl, 'website/favorites/index.php'));
}

$campaignId = (int)($_POST['campaign_id'] ?? 0);
if ($campaignId <= 0) {
    if ($isAjax) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Invalid campaign ID']);
        exit;
    }
    redirect(base_url('website/favorites/index.php'));
}

$favRepo = new FavoriteRepository();
$isCurrentlyFav = $favRepo->isFavorite($userId, $campaignId);

if ($isCurrentlyFav) {
    $favRepo->removeFavorite($userId, $campaignId);
    $isFav = false;
    $msg = $isRtl ? 'تمت إزالة الحملة من المفضلة.' : 'Campaign removed from favorites.';
} else {
    $added = $favRepo->addFavorite($userId, $campaignId);
    if (!$added) {
        if ($isAjax) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => $isRtl ? 'الحملة غير متاحة أو غير منشورة حالياً.' : 'Campaign is not currently available or published.'
            ]);
            exit;
        }
        redirect(base_url('website/favorites/index.php'));
    }
    $isFav = true;
    $msg = $isRtl ? 'تمت إضافة الحملة إلى المفضلة بنجاح.' : 'Campaign added to favorites.';
}

$totalFavs = $favRepo->getFavoriteCount($userId);

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'     => true,
        'is_favorite' => $isFav,
        'total_count' => $totalFavs,
        'campaign_id' => $campaignId,
        'message'     => $msg,
    ]);
    exit;
}

Session::set('favorite_flash', [
    'type' => 'success',
    'message' => $msg
]);
$returnUrl = (string)($_POST['return_url'] ?? $_SERVER['HTTP_REFERER'] ?? 'website/favorites/index.php');
redirect(getSafeRedirectUrl($returnUrl, 'website/favorites/index.php'));

