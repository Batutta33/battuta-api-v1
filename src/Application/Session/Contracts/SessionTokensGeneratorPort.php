<?php

namespace Battuta\Api\Application\Session\Contracts;

interface SessionTokensGeneratorPort
{
    public function generateAccessToken(array $claims): string;
    public function generateRefreshToken(): string;
}