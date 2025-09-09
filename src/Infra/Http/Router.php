<?php

namespace Contabipro\ApiV1\Infra\Http;

class Router
{
    public function __construct(
        private array $routes // Route[]
    ) {}

    public function match(string $path): ?Route
    {
        $normalized = rtrim($path, '/');
        if ($normalized === '') {
            $normalized = '/';
        }

        foreach ($this->routes as $route) {
            $candidate = rtrim($route->path, '/');
            if ($candidate === '') {
                $candidate = '/';
            }
            if ($candidate === $normalized) {
                return $route;
            }
        }
        return null;
    }
}
