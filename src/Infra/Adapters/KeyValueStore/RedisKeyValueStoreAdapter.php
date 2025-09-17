<?php
namespace Battuta\Api\Infra\Adapters\KeyValueStore;

use Battuta\Api\Infra\Adapters\KeyValueStore\Contracts\KeyValueStorePort;
use Redis;

/**
 * Adapter Redis para a porta K/V.
 */
final class RedisKeyValueStoreAdapter implements KeyValueStorePort
{
    public function __construct(private Redis $redis) {}

    public function get(string $key): mixed
    {
        $val = $this->redis->get($key);
        return $val === false ? null : $val;
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 0): void
    {
        $json = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_SLASHES);
        if ($ttlSeconds > 0) {
            $this->redis->setex($key, $ttlSeconds, $json);
        } else {
            $this->redis->set($key, $json);
        }
    }

    public function incr(string $key): int
    {
        return (int)$this->redis->incr($key);
    }

    public function del(string $key): void
    {
        $this->redis->del($key);
    }

    public function exists(string $key): bool
    {
        return (bool)$this->redis->exists($key);
    }
}