<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal regex-based router. No framework dependency — routes are registered
 * as (method, pattern, handler) and matched in registration order.
 *
 * Patterns use {param} placeholders, e.g. "/aktuelles/{slug}".
 */
final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:callable, regex:string, params:array<int,string>}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function any(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable $handler): void
    {
        // Normalize the pattern the same way dispatch() normalizes incoming paths,
        // so a registered "/ar/" matches an incoming "/ar" request.
        $pattern = '/' . trim($pattern, '/');
        if ($pattern !== '/') {
            $pattern = rtrim($pattern, '/');
        }

        // Literal parts are quoted (so the dot in "/leistungen.html" only matches a dot);
        // {param} placeholders become one path segment.
        $paramNames = [];
        $regex = '';
        foreach (preg_split('#(\{[a-zA-Z_][a-zA-Z0-9_]*\})#', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if (preg_match('#^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$#', $part, $m)) {
                $paramNames[] = $m[1];
                $regex .= '([^/]+)';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }
        $regex = '#^' . $regex . '$#u';

        $this->routes[] = [
            'method'  => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'regex'   => $regex,
            'params'  => $paramNames,
        ];
    }

    /**
     * Dispatch the given method/path. Returns true if a route matched and was handled.
     */
    public function dispatch(string $method, string $path): bool
    {
        // HEAD must behave exactly like GET minus the body (RFC 9110). Crawlers and
        // uptime checks use it; without this they would all get a 404.
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                array_shift($matches);
                $args = array_combine($route['params'], $matches) ?: [];
                call_user_func($route['handler'], $args);
                return true;
            }
        }

        return false;
    }
}
