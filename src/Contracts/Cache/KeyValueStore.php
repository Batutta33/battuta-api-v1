<?php
namespace Contabipro\ApiV1\Contracts\Cache;

/**
 * Porta mínima para K/V (Redis, Memcached, etc).
 */
interface KeyValueStore
{
    public function get(string $key): mixed;
    public function set(string $key, mixed $value, int $ttlSeconds = 0): void;
    public function incr(string $key): int;
    public function del(string $key): void;
    public function exists(string $key): bool;
}