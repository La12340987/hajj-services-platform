<?php
declare(strict_types=1);

// Boot application foundation
require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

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
use HajjPlatform\Controllers\GuideApiController;
use HajjPlatform\Controllers\ContactApiController;
use HajjPlatform\Controllers\ServiceApiController;

// Create request instance
$request = new Request();

// Initialize router with /api/v1 prefix
$router = new Router('/api/v1');

// Register global API middlewares
$router->addMiddleware(new CorsMiddleware());
$router->addMiddleware(new JsonBodyMiddleware());
$router->addMiddleware(new AuthMiddleware());

// ==========================================
// 1. Foundation & Meta Endpoints
// ==========================================
$router->get('/health', [HealthController::class, 'check']);
$router->get('/meta/config', [MetaController::class, 'config']);
$router->get('/translations', [TranslationApiController::class, 'index']);
$router->get('/languages', [LanguageApiController::class, 'index']);

// ==========================================
// 2. Authentication & Profile Endpoints
// ==========================================
$router->post('/auth/login', [AuthApiController::class, 'login']);
$router->post('/auth/register', [AuthApiController::class, 'register']);
$router->post('/auth/logout', [AuthApiController::class, 'logout']);
$router->get('/auth/me', [AuthApiController::class, 'me']);
$router->put('/auth/me', [AuthApiController::class, 'updateProfile']);

// ==========================================
// 3. Pilgrim Favorites Endpoints (Authenticated)
// ==========================================
$router->get('/favorites', [FavoriteApiController::class, 'index']);
$router->post('/favorites/{campaignId}', [FavoriteApiController::class, 'store']);
$router->delete('/favorites/{campaignId}', [FavoriteApiController::class, 'destroy']);

// ==========================================
// 4. Hajj Guide Endpoints (Public CMS)
// ==========================================
$router->get('/guide/categories', [GuideApiController::class, 'categories']);
$router->get('/guide/articles', [GuideApiController::class, 'articles']);
$router->get('/guide/articles/{slug}', [GuideApiController::class, 'show']);

// ==========================================
// 5. Contact Inquiries Endpoint
// ==========================================
$router->post('/contact', [ContactApiController::class, 'submit']);

// ==========================================
// 6. Public Catalog & Comparison Endpoints
// ==========================================
$router->get('/campaigns/compare', [CampaignApiController::class, 'compare']);
$router->get('/campaigns/filters', [CampaignApiController::class, 'filters']);
$router->get('/campaigns', [CampaignApiController::class, 'index']);
$router->get('/campaigns/{id}', [CampaignApiController::class, 'show']);
$router->get('/campaigns/{id}/services', [ServiceApiController::class, 'byCampaign']);
$router->get('/services', [ServiceApiController::class, 'index']);
$router->get('/accommodations', [AccommodationApiController::class, 'index']);
$router->get('/transportation', [TransportationApiController::class, 'index']);
$router->get('/meals', [MealApiController::class, 'index']);

// Dispatch request and send response
$response = $router->dispatch($request);
$response->send();