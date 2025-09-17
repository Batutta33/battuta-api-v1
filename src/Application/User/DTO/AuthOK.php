<?php

namespace Battuta\Api\Application\User\DTO;

/**
 * dto de resultado do login/autenticação
 * contém os dados que o endpoint usará para montar resposta e cookie
 */
final class AuthOK
{
    public function __construct(
        public string $accessToken,
        public string $refreshToken,
        public int $refreshExp
    ) {}
}