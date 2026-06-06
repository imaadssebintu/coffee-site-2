<?php

namespace App;

/**
 * Simple Router — maps URI patterns to view files.
 * Supports static routes and parameterized patterns like /shop/{username}.
 */
class Router
{
    /** @var array<string, string> Static routes: uri => view_path */
    private array $routes = [];

    /** @var array<array{pattern: string, paramName: string, view: string}> Dynamic routes with regex */
    private array $dynamicRoutes = [];

    /**
     * Register a static route.
     */
    public function get(string $uri, string $view): self
    {
        $this->routes[$uri] = $view;
        return $this;
    }

    /**
     * Register a parameterized route.
     * Example pattern: /shop/{username}
     * The captured value will be stored in $_GET[$paramName].
     */
    public function getWithParam(string $pattern, string $paramName, string $view): self
    {
        $this->dynamicRoutes[] = compact('pattern', 'paramName', 'view');
        return $this;
    }

    /**
     * Resolve the current request URI to a view file.
     * Returns the view path if found, or null for 404.
     */
    public function resolve(string $uri): ?string
    {
        // Normalize: remove query string
        $path = parse_url($uri, PHP_URL_PATH);
        $path = rtrim($path, '/') ?: '/';

        // 1. Check static routes
        if (isset($this->routes[$path])) {
            return $this->routes[$path];
        }

        // 2. Check dynamic (parameterized) routes
        foreach ($this->dynamicRoutes as $dr) {
            $regex = preg_replace('/\{[a-z_]+\}/', '([a-zA-Z0-9_-]+)', $dr['pattern']);
            $regex = '#^' . $regex . '$#';

            if (preg_match($regex, $path, $matches)) {
                $_GET[$dr['paramName']] = $matches[1];
                return $dr['view'];
            }
        }

        return null; // 404
    }
}
