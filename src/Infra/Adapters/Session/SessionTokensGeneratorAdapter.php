<?php

namespace Battuta\Api\Infra\Adapters\Session;

use Battuta\Api\Application\Session\Contracts\SessionTokensGeneratorPort;
use Battuta\Api\Infra\Jwt\Contracts\JwtManagerPort;
use Battuta\Api\Infra\RandomCode\Contracts\RandomCodePort;

//gera tokens de sessão (access e refresh)
final class SessionTokensGeneratorAdapter implements SessionTokensGeneratorPort
{
    //jwt manager interno de infra
    public function __construct(private JwtManagerPort $jwt, private RandomCodePort $randomCode) {}

    //gera access token (jwt) com payload mínimo
    public function generateAccessToken(array $claims): string
    {
        $now = time();
        $payload = array_merge([
            'iat' => $now,
            'nbf' => $now,
        ], $claims);
        return $this->jwt->generateToken($payload);
    }

    //gera refresh token opaco (hex 64 chars)
    public function generateRefreshToken(): string
    {
        return $this->randomCode->generate(64);
    }
}