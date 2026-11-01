<?php
declare(strict_types=1);

namespace HajjPlatform\Middleware;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\TokenRepository;
use HajjPlatform\Repositories\UserRepository;

class AuthMiddleware implements MiddlewareInterface
{
    private TokenRepository $tokenRepo;
    private UserRepository $userRepo;

    public function __construct(?TokenRepository $tokenRepo = null, ?UserRepository $userRepo = null)
    {
        $this->tokenRepo = $tokenRepo ?? new TokenRepository();
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    public function handle(Request $request, callable $next): Response
    {
        $bearerToken = $request->getBearerToken();

        if ($bearerToken !== null && $bearerToken !== '') {
            $tokenRecord = $this->tokenRepo->findValidToken($bearerToken);
            if ($tokenRecord) {
                $user = $this->userRepo->findById((int)$tokenRecord['tokenable_id']);
                if ($user && (int)($user['is_active'] ?? 0) === 1) {
                    $this->tokenRepo->updateLastUsed((int)$tokenRecord['id']);
                    $request->setUser($user);
                }
            }
        } elseif (Session::has('user_id')) {
            $userId = (int)Session::get('user_id');
            $user = $this->userRepo->findById($userId);
            if ($user && (int)($user['is_active'] ?? 0) === 1) {
                $request->setUser($user);
            }
        }

        return $next($request);
    }
}

