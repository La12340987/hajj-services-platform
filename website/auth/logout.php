<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

use HajjPlatform\Services\AuthService;

$authService = new AuthService();
$authService->logout();

redirect(base_url('website/auth/login.php?logged_out=1'));