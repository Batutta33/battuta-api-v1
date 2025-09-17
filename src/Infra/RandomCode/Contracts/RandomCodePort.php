<?php

namespace Battuta\Api\Infra\RandomCode\Contracts;

//contrato interno de infra para geração de códigos aleatórios
interface RandomCodePort
{
    //gera string aleatória hex de tamanho especificado
    public function generate(int $length): string;
}