<?php

namespace Battuta\Api\Infra\RandomCode;

use Battuta\Api\Infra\RandomCode\Contracts\RandomCodePort;

//adapter interno que implementa a geração de códigos hex aleatórios
final class RandomCodeAdapter implements RandomCodePort
{
    public function generate(int $length): string
    {
        //calcula bytes necessários
        $bytes = intdiv($length, 2) + ($length % 2);
        $hex = bin2hex(random_bytes($bytes));
        return substr($hex, 0, $length);
    }
}