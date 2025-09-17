<?php

namespace Battuta\Api\Application\Shared\DTO;

final class ContextData
{
    public function __construct(
        public ?string $ip = null,
        public ?string $ua = null,
        public ?string $device = null,
        /** @var array<string,mixed> */
        public array $extras = [],
    ) {}
}