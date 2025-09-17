<?php
namespace Battuta\Api\Application\Session\Contracts;

interface SessionRegisterPort
{
    public function registerSession(
        int $userId,
        string $userUuid,
        string $rdi,
        string $tokenSha256,
        int $sessver,
        string $issuedAt,   // UTC 'Y-m-d H:i:s'
        string $expiresAt,  // UTC 'Y-m-d H:i:s'
        ?string $ip,
        ?string $userAgent,
        ?string $device,
    ): int;

    /** Rotaciona a sessão (atualiza rdi/token_sha256, incrementa rotations) e registra evento ROTATE */
    public function registerSessionRotation(
        string $sub,
        string $oldRdi,
        string $newRdi,
        string $newTokenSha256,
        string $issuedAt,   // UTC
        string $expiresAt,  // UTC
        ?string $ip,
        ?string $userAgent,
        ?string $device,
    ): void;

    /**
     * Revoga uma sessão específica, alterando o status para 'REVOKED' e gravando um motivo em details.
     * Observação: a revogação é feita com base em sub (uuid do usuário) + rdi atuais da sessão.
     */
    public function registerSessionRevocation(
        string $sub,
        string $rdi,
        string $reason
    ): void;

    /** Anexa um evento arbitrário em auth_events (ex.: LOGOUT, FORCED_LOGOUT, REFRESH, etc.) */
    public function registerEvent(
        string $sub,
        string $rdi,
        string $event,
        ?string $ip,
        ?string $userAgent
    ): void;
}