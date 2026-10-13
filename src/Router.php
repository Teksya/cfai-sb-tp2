<?php

declare(strict_types=1);

namespace App;

final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes[] = ['GET', $path, $handler];
    }

    public function post(string $path, array $handler): void
    {
        $this->routes[] = ['POST', $path, $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->pathFrom($uri);

        foreach ($this->routes as [$routeMethod, $pattern, [$controller, $action]]) {
            $regex = '#^' . preg_replace('#\{\w+\}#', '([^/]+)', $pattern) . '$#';

            if ($routeMethod === $method && preg_match($regex, $path, $matches)) {
                (new $controller())->$action(...array_slice($matches, 1));
                return;
            }
        }

        $this->notFound($path);
    }

    private function pathFrom(string $uri): string
    {
        $path = substr(parse_url($uri, PHP_URL_PATH) ?? '/', strlen(BASE_PATH));

        return rtrim($path, '/') ?: '/';
    }

    private function notFound(string $path): void
    {
        if (str_starts_with($path, '/api/')) {
            json(['error' => 'Route introuvable.'], 404);
        }

        http_response_code(404);
        view('errors/404', ['title' => 'Page introuvable']);
    }
}
