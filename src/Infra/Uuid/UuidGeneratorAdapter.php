<?php

namespace Battuta\Api\Infra\Uuid;

use Battuta\Api\Infra\Uuid\Contracts\UuidGeneratorPort;

/**
 * Gera UUID v7 (RFC 9562).
 * Ordenável por tempo e único.
 */
final class UuidGeneratorAdapter implements UuidGeneratorPort
{

    public function v4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public function v7(): string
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
