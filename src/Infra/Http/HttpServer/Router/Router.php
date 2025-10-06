<?php

namespace Battuta\Api\Infra\Http\HttpServer\Router;

use Battuta\Api\Infra\Http\HttpServer\Router\Route;

class Router
{
    public function __construct(
        private array $routes // Route[]
    )
    {
    }

    public function match(string $path, string $method = 'GET'): ?Route
    {
        $normalized = rtrim($path, '/');
        if ($normalized === '') {
            $normalized = '/';
        }

        $method = strtoupper($method);

        /** @var Route $route */
        foreach ($this->routes as $route) {
            if (!in_array($method, (array)$route->guard['methods'], true)) {
                continue;
            }

            // Tenta casar o path com variáveis
            $params = $this->matchWithParams($route->path, $normalized);

            if ($params !== null) {
                $route->params = $params;
                return $route;
            }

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

    private function matchWithParams(string $path, string $uri): ?array
    {
        $patternParts = explode('/', trim($path, '/'));
        $uriParts = explode('/', trim($uri, '/'));

        if (count($patternParts) !== count($uriParts)) {
            return null;
        }

        $params = [];
        foreach ($patternParts as $i => $part) {
            if (preg_match('/^:(.+)$/', $part, $matches)) {
                // É um placeholder :id, :userId, etc
                $params[$matches[1]] = $uriParts[$i];
            } elseif ($part !== $uriParts[$i]) {
                return null;
            }
        }

        return $params;
    }
}
