<?php
declare(strict_types=1);

namespace Tour\Core;

use LogicException;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler, array $middleware = []): void
    {
        $names = [];
        $parts = [];
        foreach (explode('/', trim($path, '/')) as $part) {
            if (str_starts_with($part, ':')) {
                $name = substr($part, 1);
                if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) || in_array($name, $names, true)) {
                    throw new LogicException('Invalid route parameter.');
                }
                $names[] = $name;
                $parts[] = '(?P<' . $name . '>[^/]+)';
            } else {
                $parts[] = preg_quote($part, '~');
            }
        }
        $this->routes[] = [
            'method' => strtoupper($method), 'path' => $path, 'pattern' => '~^/' . implode('/', $parts) . '$~D',
            'parameter_count' => count($names),
            'handler' => $handler, 'middleware' => $middleware,
        ];
    }

    public function definitions(): array
    {
        return array_map(static fn (array $route): array => [
            'method' => $route['method'], 'path' => $route['path'],
        ], $this->routes);
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        $routes = $this->routes;
        // Match literal routes before parameter routes such as /items/:id.
        usort($routes, static fn (array $a, array $b): int => $a['parameter_count'] <=> $b['parameter_count']);
        foreach ($routes as $route) {
            if (!preg_match($route['pattern'], $request->path, $matches)) {
                continue;
            }
            $allowed[] = $route['method'];
            if ($route['method'] === 'GET') {
                $allowed[] = 'HEAD';
            }
            $method = $request->method === 'HEAD' ? 'GET' : $request->method;
            if ($method !== $route['method']) {
                continue;
            }
            $params = array_filter($matches, static fn ($key) => is_string($key), ARRAY_FILTER_USE_KEY);
            $request = $request->withParams($params);
            $next = $route['handler'];
            foreach (array_reverse($route['middleware']) as $middleware) {
                $following = $next;
                $next = static fn (Request $r): Response => $middleware($r, $following);
            }
            return $next($request);
        }
        if ($allowed !== []) {
            $allow = implode(', ', array_unique($allowed));
            throw new HttpException(405, 'method_not_allowed', 'Method not allowed.', [], ['Allow' => $allow]);
        }
        throw new HttpException(404, 'not_found', 'Route not found.');
    }
}
