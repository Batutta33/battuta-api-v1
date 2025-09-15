<?php

namespace Battuta\Api\Domain\Shared\Validators;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class EmailValidator
{
    public static function normalize(string $raw): string
    {
        //remove espaços e normaliza para lowercase
        $value = strtolower(trim($raw));

        //valida formato básico RFC
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException(
                'E-mail inválido.',
                'Forneça um endereço de e-mail válido.',
                'email_invalid'
            );
        }

        return $value;
    }
}
