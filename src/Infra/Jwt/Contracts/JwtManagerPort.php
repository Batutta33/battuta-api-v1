<?php
namespace Battuta\Api\Infra\Jwt\Contracts;

interface JwtManagerPort
{
    public function generateToken(array $payload): string;
    /** @return array<string,mixed> */
    public function getPayload(string $jwt): array;
}