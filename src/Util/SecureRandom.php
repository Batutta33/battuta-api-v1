<?php
namespace Contabipro\ApiV1\Util;

final class SecureRandom
{
    /** Gera string aleatória segura (hex) com $bytes bytes. */
    public static function hex(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }
}