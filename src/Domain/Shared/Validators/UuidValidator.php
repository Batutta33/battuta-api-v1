<?php

namespace Battuta\Api\Domain\Shared\Validators;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class UuidValidator
{
    //valida se o UUID está em formato válido
    public static function isValid(string $raw): bool
    {
        //remove espaços e chaves opcionais
        $v = trim($raw);
        $v = trim($v, "{} \t\n\r\0\x0B");

        //se vier só com hex (32 chars), formata como 8-4-4-4-12
        if (preg_match('/^[0-9A-Fa-f]{32}$/', $v)) {
            $v = sprintf(
                '%s-%s-%s-%s-%s',
                substr($v, 0, 8),
                substr($v, 8, 4),
                substr($v, 12, 4),
                substr($v, 16, 4),
                substr($v, 20, 12)
            );
        }

        $v = strtolower($v);

        //valida canônico: versão 1-7 e variant 8,9,a,b
        $canonical = '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-7][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
        return preg_match($canonical, $v) === 1;
    }

    //normaliza e valida UUID; retorna em formato canônico hifenizado e lowercase
    public static function normalize(string $raw): string
    {
        //remove espaços e chaves opcionais
        $v = trim($raw);
        $v = trim($v, "{} \t\n\r\0\x0B");

        //se vier só com hex (32 chars), formata como 8-4-4-4-12
        if (preg_match('/^[0-9A-Fa-f]{32}$/', $v)) {
            $v = sprintf(
                '%s-%s-%s-%s-%s',
                substr($v, 0, 8),
                substr($v, 8, 4),
                substr($v, 12, 4),
                substr($v, 16, 4),
                substr($v, 20, 12)
            );
        }

        $v = strtolower($v);

        //valida canônico: versão 1-7 e variant 8,9,a,b
        $canonical = '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-7][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
        if (!preg_match($canonical, $v)) {
            throw new DomainException(
                'UUID inválido.',
                'Informe um identificador no formato UUID válido (ex.: 123e4567-e89b-12d3-a456-426614174000).',
                'uuid_invalid'
            );
        }

        return $v;
    }
}