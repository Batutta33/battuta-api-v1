<?php

namespace Battuta\Api\Infra\Http\HttpServer\Router;


final class Route
{
    public function __construct(
        public string $path,
        public string $handlerClass,
        public array  $guard = [],
        public array  $params = [], // :id
    ) {}
}
