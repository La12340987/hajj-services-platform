<?php
declare(strict_types=1);

use HajjPlatform\Core\Session;

function e(?string $value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function csrf_token(): string
{
    return Session::getCsrfToken();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    return Session::verifyCsrfToken($token);
}

function csrf_verify(?string $token): bool
{
    return verify_csrf($token);
}
