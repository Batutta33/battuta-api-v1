<?php

namespace Battuta\Api\Domain\Shared\Validators;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class FullnameValidator
{
    //normaliza e valida nome completo; exige ao menos dois termos (nome e sobrenome)
    public static function normalize(string $raw): string
    {
        //trim e colapsa espaços internos
        $value = trim(preg_replace('/\s+/u', ' ', $raw) ?? '');

        //mínimo razoável e máximo (evita entradas vazias/absurdas)
        $len = mb_strlen($value);
        if ($len < 5 || $len > 120) {
            throw new DomainException(
                'Nome completo inválido.',
                'Informe nome e sobrenome (entre 5 e 120 caracteres). Ex.: Maria Silva.',
                'fullname_invalid'
            );
        }

        //deve conter pelo menos um espaço (nome e sobrenome)
        if (mb_strpos($value, ' ') === false) {
            throw new DomainException(
                'Nome completo inválido.',
                'Informe pelo menos nome e sobrenome. Ex.: João Pereira.',
                'fullname_invalid'
            );
        }

        //valida cada parte: apenas letras (Unicode), permite hífen/apóstrofo entre letras
        $parts = preg_split('/\s+/u', $value) ?: [];
        if (count($parts) < 2) {
            throw new DomainException(
                'Nome completo inválido.',
                'Informe ao menos duas palavras (nome e sobrenome).',
                'fullname_invalid'
            );
        }

        foreach ($parts as $p) {
            //permite partículas comuns curtas (de, da, do, das, dos)
            $lower = mb_strtolower($p);
            $isParticle = in_array($lower, ['e','de','da','do','das','dos','di','du','del','della','van','von','bin','al'], true);

            if (!preg_match('/^\p{L}+(?:[\'\'’\-]\p{L}+)?$/u', $p)) {
                throw new DomainException(
                    'Nome completo inválido.',
                    'Use apenas letras, espaços e hífen/apóstrofo entre letras. Ex.: Ana Maria D’Ávila.',
                    'fullname_invalid'
                );
            }

            //evita partes de 1 caractere, exceto partículas
            if (mb_strlen($p) === 1 && !$isParticle) {
                throw new DomainException(
                    'Nome completo inválido.',
                    'Cada parte do nome deve ter pelo menos 2 letras (exceto partículas como "de", "da").',
                    'fullname_invalid'
                );
            }
        }

        return $value;
    }
}
