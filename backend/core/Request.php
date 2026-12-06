<?php
declare(strict_types=1);

namespace HajjPlatform\Core;

class Request
{
    private string $method;
    private string $uri;
    private string $path;
    private array $queryParams;
    private array $parsedBody = [];
    private array $headers = [];
    private array $serverParams;

    public function __construct()
    {
        $this->serverParams = $_SERVER;
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->uri = $_SERVER['REQUEST_URI'] ?? '/';
        
        $path = parse_url($this->uri, PHP_URL_PATH) ?? '/';
        $this->path = rawurldecode($path);
        
        $this->queryParams = $_GET;
        $this->headers = $this->captureHeaders();

        if (in_array($this->method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $contentType = $this->getHeader('content-type') ?? '';
            if (str_contains($contentType, 'application/json')) {
                $raw = file_get_contents('php://input');
                if (!empty($raw)) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $this->parsedBody = $decoded;
                    }
                }
            } else {
                $this->parsedBody = $_POST;
            }
        }
    }

    private function captureHeaders(): array
    {
        $headers = [];
        if (function_exists('apache_request_headers')) {
            $apacheHeaders = apache_request_headers();
            if (is_array($apacheHeaders)) {
                foreach ($apacheHeaders as $key => $val) {
                    $headers[strtolower((string)$key)] = (string)$val;
                }
            }
        }

        foreach ($this->serverParams as $key => $val) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$headerName] = $val;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH', 'CONTENT_MD5'], true)) {
                $headerName = strtolower(str_replace('_', '-', $key));
                $headers[$headerName] = $val;
            }
        }

        if (!isset($headers['authorization'])) {
            if (!empty($this->serverParams['REDIRECT_HTTP_AUTHORIZATION'])) {
                $headers['authorization'] = $this->serverParams['REDIRECT_HTTP_AUTHORIZATION'];
            } elseif (!empty($this->serverParams['HTTP_AUTHORIZATION'])) {
                $headers['authorization'] = $this->serverParams['HTTP_AUTHORIZATION'];
            }
        }

        return $headers;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    public function getQuery(string $key, mixed $default = null): mixed
    {
        return $this->queryParams[$key] ?? $default;
    }

    public function getParsedBody(): array
    {
        return $this->parsedBody;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->parsedBody[$key] ?? $this->queryParams[$key] ?? $default;
    }

    public function getHeader(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function setParsedBody(array $body): void
    {
        $this->parsedBody = $body;
    }

    private ?array $user = null;

    public function setUser(?array $user): void
    {
        $this->user = $user;
    }

    public function getUser(): ?array
    {
        return $this->user;
    }

    public function getUserId(): ?int
    {
        return isset($this->user['id']) ? (int)$this->user['id'] : null;
    }

    public function getBearerToken(): ?string
    {
        $header = $this->getHeader('authorization');
        if ($header && preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public function getClientIp(): string
    {
        return (string)($this->serverParams['HTTP_X_FORWARDED_FOR'] ?? $this->serverParams['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function getUserAgent(): string
    {
        return (string)($this->serverParams['HTTP_USER_AGENT'] ?? '');
    }
}
