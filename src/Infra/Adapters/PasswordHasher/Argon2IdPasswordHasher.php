<?php

namespace Battuta\Api\Infra\Adapters\PasswordHasher;

use Battuta\Api\Application\Shared\Contracts\PasswordHasherPort;

/**
 * Implementação de HasherPort usando password_* com Argon2id.
 */
final class Argon2IdPasswordHasher implements PasswordHasherPort
{
    /** @var array{memory_cost:int,time_cost:int,threads:int} */
    private array $defaults;

    public function __construct()
    {
        $this->defaults = [
            'memory_cost' => PASSWORD_ARGON2_DEFAULT_MEMORY_COST,
            'time_cost'   => PASSWORD_ARGON2_DEFAULT_TIME_COST,
            'threads'     => PASSWORD_ARGON2_DEFAULT_THREADS,
        ];
    }

    public function hash(string $plain, ?array $options = null): string
    {
        //usa as opções recebidas ou as defaults
        $opts = $this->mergeOptions($options);
        $hash = password_hash($plain, PASSWORD_ARGON2ID, $opts);
        if ($hash === false) {
            //falha improvável vinda da lib
            throw new \RuntimeException('Falha ao gerar hash Argon2id.');
        }
        return $hash;
    }

    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public function needsRehash(string $hash, ?array $options = null): bool
    {
        $opts = $this->mergeOptions($options);
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, $opts);
    }

    /** @return array{memory_cost:int,time_cost:int,threads:int} */
    public function defaultOptions(): array
    {
        return $this->defaults;
    }

    //mergeOptions é usado porque permite sobrescrever apenas parte das opções, mesclando com os padrões definidos
    //aceita um array parcial de opções e retorna todas preenchidas
    //não permite chaves desconhecidas
    private function mergeOptions(?array $options): array
    {
        //normaliza e mescla sem permitir chaves desconhecidas
        $merged = $this->defaults;
        if ($options) {
            if (array_key_exists('memory_cost', $options)) {
                $merged['memory_cost'] = (int)$options['memory_cost'];
            }
            if (array_key_exists('time_cost', $options)) {
                $merged['time_cost'] = (int)$options['time_cost'];
            }
            if (array_key_exists('threads', $options)) {
                $merged['threads'] = (int)$options['threads'];
            }
        }
        return $merged;
    }
}