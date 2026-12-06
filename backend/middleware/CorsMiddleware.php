<?php
declare(strict_types=1);

namespace HajjPlatform\Middleware;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;

class CorsMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        // Respond to preflight OPTIONS requests immediately
        if ($request->getMethod() === 'OPTIONS') {
            $response = new Response();
            $this->applyHeaders($request, $response);
            $response->setStatusCode(204);
            return $response;
        }

        $response = $next($request);
        $this->applyHeaders($request, $response);
        return $response;
    }

    private function applyHeaders(Request $request, Response $response): void
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $allowedOrigins = $config['allowed_origins'] ?? ['*'];
        $origin = $request->getHeader('origin');

        if (in_array('*', $allowedOrigins, true)) {
            $response->setHeader('Access-Control-Allow-Origin', '*');
        } elseif ($origin !== null && $origin !== '') {
            $normalizedOrigin = rtrim(strtolower($origin), '/');
            foreach ($allowedOrigins as $allowed) {
                if ($normalizedOrigin === rtrim(strtolower((string)$allowed), '/')) {
                    $response->setHeader('Access-Control-Allow-Origin', $origin);
                    $response->setHeader('Vary', 'Origin');
                    break;
                }
            }
        }

        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept-Language');
        $response->setHeader('Access-Control-Max-Age', '86400');
    }
}
