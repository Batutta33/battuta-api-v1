<?php

namespace Battuta\Api\Application\Session\Contracts;

//porta de configurações específicas de sessão
interface SessionSettingsPort
{
    //ttl do access token em segundos
    public function getAccessTokenTtl(): int;

    //ttl do refresh token em segundos
    public function getRefreshTokenTtl(): int;
}
