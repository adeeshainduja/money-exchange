<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{string, string, array, callable, string[]}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable|array $handler, array $gates = []): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $gates];
    }

    public function dispatch(Request $req): never
    {
        $method = $req->method();
        $path = $req->path();
        $pathMatched = false;

        foreach ($this->routes as [$m, $regex, $handler, $gates]) {
            if (!preg_match($regex, $path, $match)) {
                continue;
            }
            $pathMatched = true;
            if ($m !== $method) {
                continue;
            }
            $req->params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($gates as $gate) {
                Auth::gate($gate, $req);
            }
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $handler = [new $class(), $action];
            }
            // Handlers return the `data` payload; they call Response::ok($data, 201) themselves for non-200.
            Response::ok($handler($req));
        }

        if ($pathMatched) {
            throw new ApiException('METHOD_NOT_ALLOWED', 'Method not allowed', 405);
        }
        throw ApiException::notFound('Endpoint not found');
    }
}
