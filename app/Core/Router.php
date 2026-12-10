<?php
namespace App\Core;

class Router {
    private array $routes = [];

    public function get(string $path, $handler): void {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, $handler): void {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, $handler): void {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler
        ];
    }

    public function dispatch(): void {
        $method = Request::method();
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        $uri = $this->resolvePath();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->executeHandler($route['handler'], $params);
                return;
            }
        }

        // 404 Not Found
        http_response_code(404);
        Response::render('public/404', ['title' => 'Page Not Found', 'path' => $uri], 'layouts/public');
    }

    private function resolvePath(): string {
        // 1. Check if route is provided via query parameter ?route=... or ?page=...
        if (!empty($_GET['route'])) {
            $path = '/' . ltrim($_GET['route'], '/');
            return rtrim($path, '/') ?: '/';
        }
        if (!empty($_GET['page'])) {
            $path = '/' . ltrim($_GET['page'], '/');
            return rtrim($path, '/') ?: '/';
        }

        // 2. Parse from REQUEST_URI
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = parse_url($uri, PHP_URL_PATH);

        // Strip base folder if present (e.g. /Aavishkar/...)
        $scriptName = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptName = str_replace('\\', '/', $scriptName);
        if ($scriptName !== '/' && $scriptName !== '/api' && $scriptName !== '.' && strpos($uri, $scriptName) === 0) {
            $uri = substr($uri, strlen($scriptName));
        }

        // Strip index.php or api/index.php if present
        $uri = preg_replace('#^/(api/)?index\.php#', '', $uri);

        $uri = '/' . ltrim($uri, '/');
        $uri = rtrim($uri, '/') ?: '/';

        return $uri;
    }

    private function executeHandler($handler, array $params = []): void {
        if (is_callable($handler)) {
            call_user_func_array($handler, array_values($params));
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = new $class();
            call_user_func_array([$controller, $method], array_values($params));
            return;
        }

        throw new \Exception("Invalid route handler");
    }
}
