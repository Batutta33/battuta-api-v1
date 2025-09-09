<?php

namespace Contabipro\ApiV1\Infra\Adapters\SessionRepository;

use PDO;
use Contabipro\ApiV1\Contracts\Session\SessionRepository;

/**
 * Implementação PDO do SessionRepository.
 *
 * Responsável por registrar e atualizar sessões (auth) e
 * registrar eventos explícitos de auditoria (auth_events).
 */
final class PdoSessionRepositoryAdapter implements SessionRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Registra novo login na tabela auth e insere evento LOGIN em auth_events.
     */
    public function registerSession(
        int     $userId,
        string  $userUuid,
        string  $rdi,
        string  $tokenHash,
        int     $sessver,
        string  $issuedAt,
        string  $expiresAt,
        ?string $ip,
        ?string $device,
        ?string $userAgent
    ): int {
        $sqlAuth = "
        INSERT INTO 
        auth (sub, rdi, token_hash, sessver, rotations, issued_at, expires_at, user_agent, user_ip, device, status, registered_at)
        VALUES (:sub, :rdi, :tok, :sv, 0, :iat, :exp,:ua, :ip, :device, 'ACTIVE', NOW())";
        $st = $this->pdo->prepare($sqlAuth);
        $st->bindParam(':sub', $userUuid, PDO::PARAM_STR);
        $st->bindParam(':rdi', $rdi, PDO::PARAM_STR);
        $st->bindParam(':tok', $tokenHash, PDO::PARAM_STR);
        $st->bindParam(':sv', $sessver, PDO::PARAM_INT);
        $st->bindParam(':iat', $issuedAt, PDO::PARAM_STR);
        $st->bindParam(':exp', $expiresAt, PDO::PARAM_STR);
        $st->bindParam(':ua', $userAgent, PDO::PARAM_STR);
        $st->bindParam(':ip', $ip, PDO::PARAM_STR);
        $st->bindParam(':device', $device, PDO::PARAM_STR);
        $st->execute();
        $sessionId = (int)$this->pdo->lastInsertId();

        $sqlEvt = "INSERT INTO auth_events (sub, rdi, event, user_agent, user_ip, registered_at)
                   VALUES (:sub, :rdi, 'LOGIN', :ua, :ip, NOW())";
        $st = $this->pdo->prepare($sqlEvt);
        $st->bindParam(':sub', $userUuid, PDO::PARAM_STR);
        $st->bindParam(':rdi', $rdi, PDO::PARAM_STR);
        $st->bindParam(':ua', $userAgent, PDO::PARAM_STR);
        $st->bindParam(':ip', $ip, PDO::PARAM_STR);
        $st->execute();

        return $sessionId;
    }

    /**
     * Atualiza sessão existente (rdi, hash, issued/exp) e incrementa rotations.
     */
    public function registerSessionRotation(
        string $sub,
        string $oldRdi,
        string $newRdi,
        string $newTokenHash,
        string $issuedAt,
        string $expiresAt,
        ?string $ip,
        ?string $device,
        ?string $userAgent
    ): void {
        $sql = "UPDATE auth
                SET rdi = :newrdi,
                    token_hash = :tok,
                    rotations = rotations + 1,
                    issued_at = :iat,
                    expires_at = :exp,
                    device = :device,
                    user_agent = :ua,
                    user_ip = :ip
                WHERE sub = :sub AND rdi = :oldrdi AND status = 'ACTIVE'";
        $st = $this->pdo->prepare($sql);
        $st->bindParam(':newrdi', $newRdi, PDO::PARAM_STR);
        $st->bindParam(':tok', $newTokenHash, PDO::PARAM_STR);
        $st->bindParam(':iat', $issuedAt, PDO::PARAM_STR);
        $st->bindParam(':exp', $expiresAt, PDO::PARAM_STR);
        $st->bindParam(':device', $device, PDO::PARAM_STR);
        $st->bindParam(':ua', $userAgent, PDO::PARAM_STR);
        $st->bindParam(':ip', $ip, PDO::PARAM_STR);
        $st->bindParam(':sub', $sub, PDO::PARAM_STR);
        $st->bindParam(':oldrdi', $oldRdi, PDO::PARAM_STR);
        $st->execute();
    }

    /**
     * Insere um evento arbitrário em auth_events (ex.: LOGOUT).
     */
    public function registerEvent(
        string $sub,
        string $rdi,
        string $event,
        ?string $ip,
        ?string $userAgent
    ): void {
        $sqlEvt = "INSERT INTO auth_events (sub, rdi, event, user_agent, user_ip, registered_at)
                   VALUES (:sub, :rdi, :evt, :ua, :ip, NOW())";
        $st = $this->pdo->prepare($sqlEvt);
        $st->bindParam(':sub', $sub, PDO::PARAM_STR);
        $st->bindParam(':rdi', $rdi, PDO::PARAM_STR);
        $st->bindParam(':evt', $event, PDO::PARAM_STR);
        $st->bindParam(':ua', $userAgent, PDO::PARAM_STR);
        $st->bindParam(':ip', $ip, PDO::PARAM_STR);
        $st->execute();
    }

    /**
     * Revoga uma sessão definindo status='REVOKED' e registrando o motivo em details.
     * A revogação é aplicada apenas na sessão ativa correspondente ao par (sub, rdi).
     */
    public function revokeSession(
        string $sub,
        string $rdi,
        string $reason
    ): void {
        $sql = "UPDATE auth
                SET status = 'REVOKED',
                    details = :details
                WHERE sub = :sub AND rdi = :rdi AND status = 'ACTIVE'";
        $st = $this->pdo->prepare($sql);
        $st->bindParam(':details', $reason, PDO::PARAM_STR);
        $st->bindParam(':sub', $sub, PDO::PARAM_STR);
        $st->bindParam(':rdi', $rdi, PDO::PARAM_STR);
        $st->execute();
    }
}
