<?php

namespace Battuta\Api\Domain\Shared\Validators;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class PhoneValidator
{
    //normaliza telefone genérico (fixo ou móvel) em E.164
    public static function normalize(string $raw): string
    {
        //se string vazia, retorna vazia (permite telefone opcional)
        if (trim($raw) === '') {
            return '';
        }

        //remove caracteres não numéricos (exceto +) e normaliza
        $clean = preg_replace('/[^\d+]/', '', $raw) ?? '';

        //garante prefixo +
        if ($clean === '' || $clean[0] !== '+') {
            $clean = '+' . ltrim($clean, '+');
        }

        //valida e164: + seguido de 8 a 15 dígitos (ITU-T E.164)
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $clean)) {
            throw new DomainException(
                'Telefone inválido.',
                'Digite o número com código do país e DDD (ex.: +55 11 91234-5678).',
                'phone_invalid'
            );
        }

        return $clean;
    }

    //normaliza e valida que é telefone móvel (heurística genérica por país)
    public static function normalizeMobile(string $raw): string
    {
        $e164 = self::normalize($raw);

        //remove o + e deixa só dígitos
        $digits = substr($e164, 1);

        //heurística: DDI tem 1-3 dígitos; primeiro dígito nacional >=6 costuma indicar móvel
        $isMobile = false;
        for ($ccLen = 1; $ccLen <= 3; $ccLen++) {
            if (strlen($digits) <= $ccLen) {
                break;
            }
            $firstNational = $digits[$ccLen];
            if ($firstNational >= '6') {
                $isMobile = true;
                break;
            }
        }

        if (!$isMobile) {
            throw new DomainException(
                'Telefone celular inválido.',
                'Informe um número de celular com código do país e DDD (ex.: +55 11 91234-5678).',
                'phone_mobile_invalid'
            );
        }

        return $e164;
    }

    //normaliza e valida que é telefone fixo (heurística genérica por país)
    public static function normalizeFixed(string $raw): string
    {
        $e164 = self::normalize($raw);

        $digits = substr($e164, 1);

        //heurística: DDI 1-3 dígitos; primeiro dígito nacional entre 2 e 5 sugere fixo
        $isFixed = false;
        for ($ccLen = 1; $ccLen <= 3; $ccLen++) {
            if (strlen($digits) <= $ccLen) {
                break;
            }
            $firstNational = $digits[$ccLen];
            if ($firstNational >= '2' && $firstNational <= '5') {
                $isFixed = true;
                break;
            }
        }

        if (!$isFixed) {
            throw new DomainException(
                'Telefone fixo inválido.',
                'Informe um número de telefone fixo com código do país e DDD (ex.: +55 11 3456-7890).',
                'phone_fixed_invalid'
            );
        }

        return $e164;
    }
}
