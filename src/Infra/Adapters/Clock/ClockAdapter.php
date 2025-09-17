<?php

namespace Battuta\Api\Infra\Adapters\Clock;

use Battuta\Api\Application\Shared\Contracts\ClockPort;

//adapter responsável por fornecer data e hora
//utilizado para garantir que toda manipulação de tempo na aplicação
class ClockAdapter implements ClockPort
{
    //retorna a data/hora atual em utc no formato "Y-m-d H:i:s"
    public function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    //retorna o timestamp unix atual
    public function timestamp(): int
    {
        return time();
    }

    //retorna a data/hora em utc no formato "Y-m-d H:i:s" para o timestamp informado
    public function datetime(int $timestamp): string
    {
        return gmdate('Y-m-d H:i:s', $timestamp);
    }
}
