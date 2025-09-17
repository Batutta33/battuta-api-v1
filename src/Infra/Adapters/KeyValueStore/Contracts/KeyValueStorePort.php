<?php
namespace Battuta\Api\Infra\Adapters\KeyValueStore\Contracts;

/**
 * Porta interna (Infra) para K/V (Redis, Memcached, etc).
 */
interface KeyValueStorePort
{
    public function get(string $key): mixed;
    public function set(string $key, mixed $value, int $ttlSeconds = 0): void;
    public function incr(string $key): int;
    public function del(string $key): void;
    public function exists(string $key): bool;
}