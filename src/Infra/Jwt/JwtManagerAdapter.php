<?php
namespace Battuta\Api\Infra\Jwt;

use Battuta\Api\Infra\Jwt\Contracts\JwtManagerPort;
/**
 * Implementação HS256 sem libs externas.
 * Métodos de alto nível: generateToken() e getPayload().
 */
final class JwtManagerAdapter implements JwtManagerPort
{
    public function __construct(private string $secret) {}

    public function generateToken(array $payload): string
    {
        $headerJson  = json_encode(['typ' => 'JWT', 'alg' => 'HS256'], JSON_UNESCAPED_SLASHES);
        $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);

        $h64 = $this->b64($headerJson);
        $p64 = $this->b64($payloadJson);
        $sig = hash_hmac('sha256', "$h64.$p64", $this->secret, true);
        $s64 = $this->b64($sig);

        return "$h64.$p64.$s64";
    }

    public function getPayload(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new \RuntimeException('JWT inválido (partes).');
        }
        [$h64, $p64, $s64] = $parts;

        $calc = hash_hmac('sha256', "$h64.$p64", $this->secret, true);
        $sig  = $this->ub64($s64);
        if (!hash_equals($calc, $sig)) {
            throw new \RuntimeException('Assinatura inválida.');
        }

        $payload = json_decode($this->ub64($p64), true, flags: JSON_THROW_ON_ERROR);

        return $payload;
    }

    private function b64(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
    private function ub64(string $b64): string
    {
        $pad = strlen($b64) % 4;
        if ($pad) { $b64 .= str_repeat('=', 4 - $pad); }
        return base64_decode(strtr($b64, '-_', '+/')) ?: '';
    }
}