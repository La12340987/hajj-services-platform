<?php
declare(strict_types=1);

use HajjPlatform\Core\Response;

function json_response(array $data, int $statusCode = 200): Response
{
    $response = new Response();
    return $response->json($data, $statusCode);
}

function json_success(mixed $data = null, string $message = 'Success', int $statusCode = 200, array $meta = []): Response
{
    $payload = [
        'success' => true,
        'message' => $message,
        'data' => $data,
        'meta' => array_merge([
            'timestamp' => date('c'),
            'locale' => \HajjPlatform\Lang\I18n::getLocale()
        ], $meta)
    ];

    return json_response($payload, $statusCode);
}

function json_error(string $message = 'Error', int $statusCode = 400, array $errors = [], array $meta = []): Response
{
    $payload = [
        'success' => false,
        'message' => $message,
        'errors' => $errors,
        'meta' => array_merge([
            'timestamp' => date('c'),
            'locale' => \HajjPlatform\Lang\I18n::getLocale()
        ], $meta)
    ];

    return json_response($payload, $statusCode);
}
