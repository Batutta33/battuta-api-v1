<?php

namespace Battuta\Api\Infra\Adapters\Session;

use Battuta\Api\Application\Session\Contracts\SessionSettingsPort;

// adapter simples: lê apenas variáveis em segundos e retorna ints
final class EnvSessionSettingsAdapter implements SessionSettingsPort
{
    // ttl do access token (segundos)
    public function getAccessTokenTtl(): int
    {
        // 10 minutos = 60 * 10
        return self::readPositiveInt('SESSION_ACCESS_TTL_SECONDS', (60 * 10));
    }

    // ttl do refresh token (segundos, janela de reuso/rotação)
    public function getRefreshTokenTtl(): int
    {
        // 3 dias = 60 * 60 * 24 * 3
        return self::readPositiveInt('SESSION_REFRESH_TTL_SECONDS', (60 * 60 * 24 * 3));
    }

    // ===== internals =====

    private static function readPositiveInt(string $key, int $default): int
    {
        $raw = self::env($key);
        if ($raw === null) {
            return $default;
        }

        // aceita "12345" (string numérica) e int; rejeita outros formatos
        if (is_numeric($raw)) {
            $val = (int)$raw;
            if ($val > 0) {
                return $val;
            }
        }

        // se inválido, retorna default
        return $default;
    }

    private static function env(string $key): ?string
    {
        if (array_key_exists($key, $_ENV)) {
            $val = $_ENV[$key];
            return $val === '' ? null : (string)$val;
        }
        $val = getenv($key);
        return $val === false || $val === '' ? null : (string)$val;
    }
}