<?php

namespace Battuta\Api\Infra\Uuid\Contracts;

//contrato interno de infra para geração de uuids
interface UuidGeneratorPort
{
    //gera uuid versão 4 (aleatório)
    public function v4(): string;

    //gera uuid versão 7 (ordenável por tempo)
    public function v7(): string;
}