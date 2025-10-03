<?php

namespace Battuta\Api\Application\Session\Contracts;

/**
 * contrato de gerenciamento de sessão baseado em store volátil (ex.: redis)
 *
 * foco: operações usadas pelo oldUserService (auth/refresh)
 */
interface SessionManagementPort
{
    //obtém a versão de sessão (sessver) atual do usuário (0 se ausente)
    public function getSessionVersion(string $userUuid): int;

    //garante que exista uma versão de sessão; cria com valor 1 se ausente e retorna o valor vigente
    public function ensureSessionVersion(string $userUuid): int;

    //armazena o registro de refresh com ttl
    //exp é epoch absoluto; ttlSeconds é o ttl em segundos para o store
    public function putRefresh(
        string $rdi,
        string $hash,
        string $sub,
        int $sessver,
        int $exp,
        ?string $device,
        int $ttlSeconds
    ): void;

    //obtém o registro do refresh (ou null se ausente)
    //retorna estrutura: ['hash'=>string,'sub'=>string,'sessver'=>int,'exp'=>int,'device'=>?string]
    public function getRefresh(string $rdi): ?array;

    //revoga um refresh (remove do store)
    public function revokeRefresh(string $rdi): void;
}