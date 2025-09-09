<?php
namespace Battuta\Api\Contracts\Session;

interface Jwt
{
    public function generateToken(array $payload): string;
    /** @return array<string,mixed> */
    public function getPayload(string $jwt): array;
}