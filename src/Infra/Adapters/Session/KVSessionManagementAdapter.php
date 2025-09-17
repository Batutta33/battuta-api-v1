<?php

namespace Battuta\Api\Infra\Adapters\Session;

use Battuta\Api\Application\Session\Contracts\SessionManagementPort;
use Battuta\Api\Infra\Adapters\KeyValueStore\Contracts\KeyValueStorePort;

final class KVSessionManagementAdapter implements SessionManagementPort
{
    public function __construct(private KeyValueStorePort $kv) {}

    public function getSessionVersion(string $userUuid): int
    {
        $key = $this->keySessver($userUuid);
        $val = $this->kv->get($key);
        return $val === null ? 0 : (int)$val;
    }

    public function ensureSessionVersion(string $userUuid): int
    {
        $key = $this->keySessver($userUuid);
        $val = $this->kv->get($key);
        if ($val === null) {
            //inicializa com 1
            $this->kv->set($key, '1');
            return 1;
        }
        return (int)$val;
    }

    public function putRefresh(
        string $rdi,
        string $hash,
        string $sub,
        int $sessver,
        int $exp,
        ?string $device,
        int $ttlSeconds
    ): void {
        $key = $this->keyRefresh($rdi);
        $ttl = $ttlSeconds > 0 ? $ttlSeconds : max(1, $exp - time());
        $payload = json_encode([
            'hash'    => $hash,
            'sub'     => $sub,
            'sessver' => $sessver,
            'exp'     => $exp,
            'device'  => $device,
        ], JSON_THROW_ON_ERROR);
        //grava com ttl
        $this->kv->set($key, (string)$payload, $ttl);
    }

    public function getRefresh(string $rdi): ?array
    {
        $key = $this->keyRefresh($rdi);
        $json = $this->kv->get($key);
        if ($json === null) {
            return null;
        }
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        //normaliza tipos
        return [
            'hash'    => (string)($data['hash'] ?? ''),
            'sub'     => (string)($data['sub'] ?? ''),
            'sessver' => (int)($data['sessver'] ?? 0),
            'exp'     => (int)($data['exp'] ?? 0),
            'device'  => isset($data['device']) ? (string)$data['device'] : null,
        ];
    }

    public function revokeRefresh(string $rdi): void
    {
        $key = $this->keyRefresh($rdi);
        $this->kv->del($key);
    }

    //chaves
    private function keySessver(string $userUuid): string
    {
        return 'sessver:' . $userUuid;
    }

    private function keyRefresh(string $rdi): string
    {
        return 'refresh:' . $rdi;
    }
}