<?php
declare(strict_types=1);

$bootstrapPath = dirname(__DIR__, 2) . '/backend/bootstrap.php';
if (!is_file($bootstrapPath)) {
    $bootstrapPath = dirname(__DIR__, 3) . '/backend/bootstrap.php';
}
require_once $bootstrapPath;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Router;
use HajjPlatform\Middleware\CorsMiddleware;
use HajjPlatform\Middleware\JsonBodyMiddleware;
use HajjPlatform\Middleware\AuthMiddleware;
use HajjPlatform\Controllers\HealthController;
use HajjPlatform\Controllers\MetaController;
use HajjPlatform\Controllers\TranslationApiController;
use HajjPlatform\Controllers\LanguageApiController;
use HajjPlatform\Controllers\CampaignApiController;
use HajjPlatform\Controllers\AccommodationApiController;
use HajjPlatform\Controllers\TransportationApiController;
use HajjPlatform\Controllers\MealApiController;
use HajjPlatform\Controllers\AuthApiController;
use HajjPlatform\Controllers\FavoriteApiController;
use HajjPlatform\Controllers\NotificationApiController;
use HajjPlatform\Controllers\GuideApiController;
use HajjPlatform\Controllers\ContactApiController;
use HajjPlatform\Controllers\ServiceApiController;
use HajjPlatform\Controllers\RepresentativeApiController;
use HajjPlatform\Controllers\ReviewApiController;

$request = new Request();

$router = new Router('/api/v1');

$router->addMiddleware(new CorsMiddleware());
$router->addMiddleware(new JsonBodyMiddleware());
$router->addMiddleware(new AuthMiddleware());


$router->get('/health', [HealthController::class, 'check']);
$router->get('/meta/config', [MetaController::class, 'config']);
$router->get('/translations', [TranslationApiController::class, 'index']);
$router->get('/languages', [LanguageApiController::class, 'index']);


$router->post('/auth/login', [AuthApiController::class, 'login']);
$router->post('/auth/register', [AuthApiController::class, 'register']);
$router->post('/auth/logout', [AuthApiController::class, 'logout']);
$router->post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword']);
$router->post('/auth/reset-password', [AuthApiController::class, 'resetPassword']);
$router->get('/auth/me', [AuthApiController::class, 'me']);
$router->put('/auth/me', [AuthApiController::class, 'updateProfile']);
$router->post('/auth/avatar', [AuthApiController::class, 'updateAvatar']);
$router->post('/auth/change-password', [AuthApiController::class, 'changePassword']);


$router->get('/favorites', [FavoriteApiController::class, 'index']);
$router->post('/favorites/{campaignId}', [FavoriteApiController::class, 'store']);
$router->delete('/favorites/{campaignId}', [FavoriteApiController::class, 'destroy']);


$router->get('/notifications/unread-count', [NotificationApiController::class, 'unreadCount']);
$router->get('/notifications', [NotificationApiController::class, 'index']);
$router->post('/notifications/read-all', [NotificationApiController::class, 'markAllRead']);
$router->post('/notifications/{id}/read', [NotificationApiController::class, 'markRead']);


$router->get('/guide', [GuideApiController::class, 'articles']);
$router->get('/guide/categories', [GuideApiController::class, 'categories']);
$router->get('/guide/faqs', [GuideApiController::class, 'faqs']);
$router->get('/guide/articles', [GuideApiController::class, 'articles']);
$router->get('/guide/articles/{slug}', [GuideApiController::class, 'show']);


$router->post('/contact', [ContactApiController::class, 'submit']);


$router->get('/campaigns/compare', [CampaignApiController::class, 'compare']);
$router->get('/campaigns/filters', [CampaignApiController::class, 'filters']);
$router->get('/campaigns', [CampaignApiController::class, 'index']);
$router->get('/campaigns/{id}', [CampaignApiController::class, 'show']);
$router->get('/campaigns/{id}/services', [ServiceApiController::class, 'byCampaign']);
$router->get('/campaigns/{id}/reviews', [ReviewApiController::class, 'index']);
$router->post('/campaigns/{id}/reviews', [ReviewApiController::class, 'store']);
$router->put('/reviews/{id}', [ReviewApiController::class, 'update']);
$router->delete('/reviews/{id}', [ReviewApiController::class, 'destroy']);
$router->get('/services', [ServiceApiController::class, 'index']);
$router->get('/accommodations', [AccommodationApiController::class, 'index']);
$router->get('/accommodation', [AccommodationApiController::class, 'index']);
$router->get('/transportation', [TransportationApiController::class, 'index']);
$router->get('/meals', [MealApiController::class, 'index']);


$router->get('/representative/dashboard', [RepresentativeApiController::class, 'dashboard']);
$router->get('/representative/reviews', [RepresentativeApiController::class, 'reviews']);
$router->get('/representative/status', [RepresentativeApiController::class, 'status']);
$router->get('/representative/company', [RepresentativeApiController::class, 'getCompany']);
$router->post('/representative/company', [RepresentativeApiController::class, 'saveCompany']);
$router->post('/representative/company/submit', [RepresentativeApiController::class, 'submitCompany']);
$router->get('/representative/participations', [RepresentativeApiController::class, 'getParticipations']);
$router->post('/representative/participations', [RepresentativeApiController::class, 'addParticipation']);
$router->put('/representative/participations/{id}', [RepresentativeApiController::class, 'updateParticipation']);
$router->post('/representative/participations/{id}/submit', [RepresentativeApiController::class, 'submitParticipation']);
$router->get('/representative/participations/{id}/document', [RepresentativeApiController::class, 'downloadParticipationDocument']);
$router->post('/representative/participations/{id}/document', [RepresentativeApiController::class, 'uploadParticipationDocument']);
$router->delete('/representative/participations/{id}/document', [RepresentativeApiController::class, 'removeParticipationDocument']);
$router->delete('/representative/participations/{id}', [RepresentativeApiController::class, 'deleteParticipation']);
$router->get('/representative/campaigns/meta', [RepresentativeApiController::class, 'wizardMeta']);
$router->post('/representative/campaigns', [RepresentativeApiController::class, 'createDraft']);
$router->get('/representative/campaigns/{id}/wizard', [RepresentativeApiController::class, 'wizardShow']);
$router->put('/representative/campaigns/{id}/basic', [RepresentativeApiController::class, 'updateBasic']);
$router->post('/representative/campaigns/{id}/media', [RepresentativeApiController::class, 'uploadMedia']);
$router->delete('/representative/campaigns/{id}/media/{mediaId}', [RepresentativeApiController::class, 'deleteMedia']);
$router->post('/representative/campaigns/{id}/housing', [RepresentativeApiController::class, 'addHousing']);
$router->delete('/representative/campaigns/{id}/housing/{housingId}', [RepresentativeApiController::class, 'deleteHousing']);
$router->post('/representative/campaigns/{id}/transportation', [RepresentativeApiController::class, 'addTransportation']);
$router->delete('/representative/campaigns/{id}/transportation/{transId}', [RepresentativeApiController::class, 'deleteTransportation']);
$router->post('/representative/campaigns/{id}/meals', [RepresentativeApiController::class, 'addMeal']);
$router->delete('/representative/campaigns/{id}/meals/{mealId}', [RepresentativeApiController::class, 'deleteMeal']);
$router->post('/representative/campaigns/{id}/services', [RepresentativeApiController::class, 'saveServices']);
$router->delete('/representative/campaigns/{id}/services/{serviceLinkId}', [RepresentativeApiController::class, 'deleteService']);
$router->post('/representative/campaigns/{id}/documents', [RepresentativeApiController::class, 'uploadDocument']);
$router->delete('/representative/campaigns/{id}/documents/{docId}', [RepresentativeApiController::class, 'deleteDocument']);
$router->post('/representative/campaigns/{id}/submit', [RepresentativeApiController::class, 'submitForReview']);

$response = $router->dispatch($request);
$response->send();