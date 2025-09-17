<?php

namespace Battuta\Api\Domain\Shared\Validators;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class CpfValidator
{
    //normaliza e valida CPF; retorna somente os 11 dígitos
    public static function normalize(string $raw): string
    {
        //remove tudo que não é dígito
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        //cpf deve ter 11 dígitos
        if (strlen($digits) !== 11) {
            throw new DomainException(
                'CPF inválido.',
                'O CPF deve conter 11 dígitos numéricos.',
                'cpf_invalid'
            );
        }

        //rejeita sequências repetidas (ex.: 00000000000, 11111111111, ...)
        if (preg_match('/^(\d)\1{10}$/', $digits)) {
            throw new DomainException(
                'CPF inválido.',
                'O CPF informado não pode ter todos os dígitos iguais.',
                'cpf_invalid'
            );
        }

        //valida dígitos verificadores
        if (!self::isValidCheckDigits($digits)) {
            throw new DomainException(
                'CPF inválido.',
                'Os dígitos verificadores do CPF não conferem.',
                'cpf_invalid'
            );
        }

        //retorna em formato canônico (11 dígitos)
        return $digits;
    }

    private static function isValidCheckDigits(string $digits): bool
    {
        //primeiro DV (posição 10)
        $sum = 0;
        for ($i = 0, $weight = 10; $i < 9; $i++, $weight--) {
            $sum += (int)$digits[$i] * $weight;
        }
        $dv1 = ($sum * 10) % 11;
        $dv1 = ($dv1 === 10) ? 0 : $dv1;
        if ((int)$digits[9] !== $dv1) {
            return false;
        }

        //segundo DV (posição 11)
        $sum = 0;
        for ($i = 0, $weight = 11; $i < 10; $i++, $weight--) {
            $sum += (int)$digits[$i] * $weight;
        }
        $dv2 = ($sum * 10) % 11;
        $dv2 = ($dv2 === 10) ? 0 : $dv2;

        return (int)$digits[10] === $dv2;
    }
}