<?php
namespace Contabipro\ApiV1\Contracts\Session;

interface SessionRepository
{
    public function registerLogin(
        int $userId,
        string $userUuid,
        string $rdi,
        string $tokenSha256,
        int $sessver,
        string $issuedAt,   // UTC 'Y-m-d H:i:s'
        string $expiresAt,  // UTC 'Y-m-d H:i:s'
        ?string $ip,
        ?string $userAgent
    ): int;

    /** Rotaciona o refresh token (atualiza rdi/token_sha256, incrementa rotations) e registra evento ROTATE */
    public function registerRotation(
        string $sub,
        string $oldRdi,
        string $newRdi,
        string $newTokenSha256,
        string $issuedAt,   // UTC
        string $expiresAt,  // UTC
        ?string $ip,
        ?string $userAgent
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