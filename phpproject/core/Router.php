<?php
namespace Core;

class Router {
    private array $routes = [];

    public function get(string $path, string $handler, array $middleware = []): void {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, string $handler, array $middleware = []): void {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, string $handler, array $middleware = []): void {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, string $handler, array $middleware = []): void {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, string $handler, array $middleware): void {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', rtrim($path, '/') ?: '/');
        $pattern = "#^" . $pattern . "$#";
        $this->routes[$method][] = [
            'pattern'    => $pattern,
            'path'       => rtrim($path, '/') ?: '/',
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $uri, string $method): void {
        $parsedUri = parse_url($uri, PHP_URL_PATH);
        $parsedUri = rtrim($parsedUri, '/') ?: '/';

        // Check routes for method
        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $route) {
                if (preg_match($route['pattern'], $parsedUri, $matches)) {
                    // Extract named route params
                    $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                    // Run middleware
                    foreach ($route['middleware'] as $middlewareClass) {
                        $middlewareInstance = new $middlewareClass();
                        $middlewareInstance->handle();
                    }

                    [$controllerClass, $action] = explode('@', $route['handler']);
                    $fullControllerClass = "Controllers\\{$controllerClass}";

                    if (class_exists($fullControllerClass)) {
                        $controller = new $fullControllerClass();
                        if (method_exists($controller, $action)) {
                            $controller->$action($params);
                            return;
                        }
                    }
                }
            }
        }

        // 404 handler
        if (str_starts_with($parsedUri, '/api/')) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'status_code' => 404,
                'message' => 'API endpoint not found',
                'data' => null
            ]);
            exit;
        }

        http_response_code(404);
        require __DIR__ . '/../views/errors/404.php';
        exit;
    }
}
