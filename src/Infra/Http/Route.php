<?php
namespace Contabipro\ApiV1\Infra\Http;

final class Route
{
    public function __construct(
        public string $path,
        public string $handlerClass,
        public array  $guard = []
    ) {}
}