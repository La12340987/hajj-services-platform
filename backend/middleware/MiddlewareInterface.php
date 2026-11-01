<?php
declare(strict_types=1);

namespace HajjPlatform\Middleware;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;

interface MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response;
}
