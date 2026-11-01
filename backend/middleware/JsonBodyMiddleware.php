<?php
declare(strict_types=1);

namespace HajjPlatform\Middleware;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;

class JsonBodyMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $contentType = $request->getHeader('content-type') ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if (!empty($raw)) {
                $decoded = json_decode($raw, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $res = new Response();
                    return $res->json([
                        'success' => false,
                        'message' => 'Malformed JSON payload provided: ' . json_last_error_msg()
                    ], 400);
                }
                $request->setParsedBody($decoded);
            }
        }

        return $next($request);
    }
}
