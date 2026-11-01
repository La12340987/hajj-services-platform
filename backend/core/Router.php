<?php
declare(strict_types=1);

namespace HajjPlatform\Core;

class Router
{
    private array $routes = [];
    private array $middleware = [];
    private string $basePath = '';

    public function __construct(string $basePath = '')
    {
        $this->basePath = '/' . trim($basePath, '/');
    }

    public function addMiddleware(callable|string|object $middleware): self
    {
        $this->middleware[] = $middleware;
        return $this;
    }

    public function get(string $pattern, callable|array $handler): self
    {
        return $this->addRoute('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): self
    {
        return $this->addRoute('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable|array $handler): self
    {
        return $this->addRoute('PUT', $pattern, $handler);
    }

    public function delete(string $pattern, callable|array $handler): self
    {
        return $this->addRoute('DELETE', $pattern, $handler);
    }

    private function addRoute(string $method, string $pattern, callable|array $handler): self
    {
        $cleanPattern = '/' . trim($pattern, '/');
        $full = ($this->basePath !== '/' ? $this->basePath : '') . $cleanPattern;

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $full === '' ? '/' : $full,
            'handler' => $handler
        ];
        return $this;
    }

    public function dispatch(Request $request): Response
    {
        $requestMethod = $request->getMethod();
        $rawPath = '/' . trim($request->getPath(), '/');

        // Normalize subfolder paths: if path contains $this->basePath, extract from $this->basePath
        $normalizedPath = $rawPath;
        if ($this->basePath !== '' && $this->basePath !== '/') {
            $pos = strpos($rawPath, $this->basePath);
            if ($pos !== false) {
                $normalizedPath = substr($rawPath, $pos);
            }
        }

        return $this->runMiddleware($request, 0, function (Request $req) use ($requestMethod, $normalizedPath) {
            foreach ($this->routes as $route) {
                if ($route['method'] !== $requestMethod) {
                    continue;
                }

                $params = [];
                if ($this->matchPattern($route['pattern'], $normalizedPath, $params)) {
                    $handler = $route['handler'];
                    
                    if (is_array($handler) && count($handler) === 2) {
                        [$class, $method] = $handler;
                        $controller = new $class();
                        $result = $controller->$method($req, $params);
                    } elseif (is_callable($handler)) {
                        $result = $handler($req, $params);
                    } else {
                        throw new \RuntimeException('Invalid route handler specified.');
                    }

                    if ($result instanceof Response) {
                        return $result;
                    }

                    $response = new Response();
                    if (is_array($result)) {
                        return $response->json($result);
                    }
                    return $response->setContent((string)$result);
                }
            }

            // Route Not Found (Adjustment #9: Standardized JSON 404 response)
            $response = new Response();
            return $response->json([
                'success' => false,
                'message' => 'API endpoint not found',
                'meta' => [
                    'requested_method' => $requestMethod,
                    'requested_path' => $normalizedPath,
                    'timestamp' => date('c'),
                    'locale' => \HajjPlatform\Lang\I18n::getLocale()
                ]
            ], 404);
        });
    }

    private function matchPattern(string $pattern, string $path, array &$params): bool
    {
        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (preg_match($regex, $path, $matches)) {
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return true;
        }

        return false;
    }

    private function runMiddleware(Request $request, int $index, callable $target): Response
    {
        if ($index >= count($this->middleware)) {
            return $target($request);
        }

        $mw = $this->middleware[$index];
        $instance = is_string($mw) ? new $mw() : $mw;

        return $instance->handle($request, function (Request $req) use ($index, $target) {
            return $this->runMiddleware($req, $index + 1, $target);
        });
    }
}
