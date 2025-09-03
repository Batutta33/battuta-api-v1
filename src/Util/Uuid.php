<?php
namespace Contabipro\ApiV1\Util;

/**
 * Gera UUID v7 (RFC 9562).
 * Ordenável por tempo e único.
 */
final class Uuid
{
    public static function v7(): string
    {
        $ms = (int) floor(microtime(true) * 1000);
        $time = str_pad(dechex($ms), 12, '0', STR_PAD_LEFT);

        $randA = random_int(0, 0x0fff); // 12 bits
        $randB = random_int(0, 0x3fff); // 14 bits (variante)
        $randC = bin2hex(random_bytes(8)); // 64 bits

        $ver = dechex((0x7 << 12) | $randA);
        $var = dechex((0x2 << 14) | $randB);

        return sprintf(
            '%08s-%04s-%04s-%04s-%012s',
            substr($time, 0, 8),
            substr($time, 8, 4),
            $ver,
            $var,
            substr($randC, 0, 12)
        );
    }
}