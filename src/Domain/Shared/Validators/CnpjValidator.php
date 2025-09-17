<?php

namespace Battuta\Api\Domain\Shared\Validators;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class CnpjValidator
{
    //normaliza e valida CNPJ (numérico tradicional ou alfanumérico novo)
    public static function normalize(string $raw): string
    {
        //remove tudo que não é dígito/letra e normaliza para maiúsculas
        $value = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $raw) ?? '');

        //14 posições fixas
        if (strlen($value) !== 14) {
            throw new DomainException(
                'CNPJ inválido.',
                'O CNPJ deve conter exatamente 14 caracteres (letras e números).',
                'cnpj_invalid'
            );
        }

        //formato: 12 primeiras posições alfanuméricas, 2 últimas numéricas
        if (!preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $value)) {
            throw new DomainException(
                'CNPJ inválido.',
                'Informe 12 caracteres iniciais (letras ou números) e 2 dígitos finais.',
                'cnpj_invalid'
            );
        }

        //evita sequência de 14 caracteres iguais (ex.: AAAAAAAAAAAAAA, 00000000000000)
        if (preg_match('/^(.)\1{13}$/', $value)) {
            throw new DomainException(
                'CNPJ inválido.',
                'O CNPJ informado não pode ter todos os caracteres iguais.',
                'cnpj_invalid'
            );
        }

        //validação dos dígitos verificadores
        $base12 = substr($value, 0, 12);
        $dv1Calc = self::isValidCheckDigits($base12);
        $dv1In   = (int) $value[12];

        if ($dv1Calc !== $dv1In) {
            throw new DomainException(
                'CNPJ inválido.',
                'Os dígitos verificadores do CNPJ não conferem.',
                'cnpj_invalid'
            );
        }

        $base13  = $base12 . (string) $dv1Calc;
        $dv2Calc = self::isValidCheckDigits($base13);
        $dv2In   = (int) $value[13];

        if ($dv2Calc !== $dv2In) {
            throw new DomainException(
                'CNPJ inválido.',
                'Os dígitos verificadores do CNPJ não conferem.',
                'cnpj_invalid'
            );
        }

        //retorna em formato canônico (14 chars, sem máscara, maiúsculo)
        return $value;
    }

    //calcula um DV (módulo 11) para a string base (12 ou 13 caracteres)
    private static function isValidCheckDigits(string $base): int
    {
        //pesos cíclicos 2..9 aplicados da direita para a esquerda
        $sum   = 0;
        $weight = 2;

        for ($i = strlen($base) - 1; $i >= 0; $i--) {
            $sum += self::charValue($base[$i]) * $weight;
            $weight = ($weight === 9) ? 2 : $weight + 1;
        }

        //mesma fórmula usada hoje: ((10 * soma) % 11) % 10
        return ((10 * $sum) % 11) % 10;
    }

    //converte caractere [0-9A-Z] para valor numérico: ord(c) - 48
    private static function charValue(string $c): int
    {
        //pré-condição garantida pelo regex: c ∈ [0-9A-Z]
        return ord($c) - 48;
    }
}