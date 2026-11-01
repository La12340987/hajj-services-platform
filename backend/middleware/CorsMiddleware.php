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
            $this->applyHeaders($response);
            $response->setStatusCode(204);
            return $response;
        }

        $response = $next($request);
        $this->applyHeaders($response);
        return $response;
    }

    private function applyHeaders(Response $response): void
    {
        $response->setHeader('Access-Control-Allow-Origin', '*');
        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept-Language');
        $response->setHeader('Access-Control-Max-Age', '86400');
    }
}
