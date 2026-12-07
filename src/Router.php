<?php

declare(strict_types=1);

namespace App;

final class Router
{
    /** @var list<array{method: string, pattern: string, handler: callable}> */
    private array $routes = [];
    private array $guards = [];

    public function __construct(private $notFound)
    {
    }

    /** A path may contain {name} parts, for example /shop/{slug}. */
    public function add(string $method, string $path, callable $handler): void
    {
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[A-Za-z0-9_-]+)', $path) . '$#';
        $this->routes[] = ['method' => $method, 'pattern' => $pattern, 'handler' => $handler];
    }

    public function before(callable $guard): void
    {
        $this->guards[] = $guard;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rtrim((string) parse_url($uri, PHP_URL_PATH), '/') ?: '/';
        foreach ($this->guards as $guard) {
            $guard($method, $path);
        }
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $path, $matches) === 1) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                ($route['handler'])(...array_values($params));
                return;
            }
        }
        ($this->notFound)();
    }
}
