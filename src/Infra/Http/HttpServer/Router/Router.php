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
        $patternParts = trim($path, '/') === '' ? [] : explode('/', trim($path, '/'));
        $uriParts = trim($uri, '/') === '' ? [] : explode('/', trim($uri, '/'));

        $patternCount = count($patternParts);
        $uriCount = count($uriParts);

        $optionalLastParam = null;
        if ($patternCount > 0) {
            $lastPart = $patternParts[$patternCount - 1];
            if (preg_match('/^:(.+)$/', $lastPart, $matches)) {
                $optionalLastParam = $matches[1];
            }
        }

        if ($patternCount !== $uriCount) {
            if ($optionalLastParam === null || $patternCount - 1 !== $uriCount) {
                return null;
            }
        }

        $params = [];
        foreach ($patternParts as $i => $part) {
            if (!array_key_exists($i, $uriParts)) {
                if ($optionalLastParam !== null && $i === $patternCount - 1) {
                    // Parâmetro final pode ser omitido, apenas segue sem adicionar.
                    continue;
                }
                return null;
            }

            $segment = $uriParts[$i];
            if (preg_match('/^:(.+)$/', $part, $matches)) {
                if ($segment === '') {
                    return null;
                }
                // É um placeholder :id, :userId, etc
                $params[$matches[1]] = $segment;
            } elseif ($part !== $segment) {
                return null;
            }
        }

        return $params;
    }
}