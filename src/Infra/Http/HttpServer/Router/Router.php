<?php

namespace Battuta\Api\Infra\Http\HttpServer\Router;
use Battuta\Api\Infra\Http\HttpServer\Router\Route;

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
