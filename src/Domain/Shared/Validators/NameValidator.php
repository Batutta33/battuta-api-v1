<?php

namespace Battuta\Api\Domain\Shared\Validators;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class NameValidator
{
    //normaliza e valida nome simples;
    public static function normalize(string $raw): string
    {
        //trim e colapsa espaços internos
        $norm = trim(preg_replace('/\s+/u', ' ', $raw) ?? '');

        $len = mb_strlen($norm);
        if ($len < 2 || $len > 255) {
            throw new DomainException(
                'Nome inválido.',
                'Informe nome (entre 2 e 255 caracteres). Ex.: Kit Sementinha.',
                'name_invalid'
            );
        }

        return $norm;
    }
}