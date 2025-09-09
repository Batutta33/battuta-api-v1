<?php
namespace Battuta\Api\Infra\Http;

final class Route
{
    public function __construct(
        public string $path,
        public string $handlerClass,
        public array  $guard = []
    ) {}
}