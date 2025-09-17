<?php

namespace Battuta\Api\Application\Shared\Contracts;

//porta compartilhada de relógio do sistema
interface ClockPort
{
    //retorna data e hora atuais em utc
    public function now(): string;

    //retorna timestamp unix atual
    public function timestamp(): int;

    public function datetime(int $timestamp): string;
}
