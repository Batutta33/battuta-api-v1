<?php
namespace Contabipro\ApiV1\Infra\Adapters\AuditRepository;

use PDO;
use Contabipro\ApiV1\Contracts\Audit\AuditRepository;

/**
 * Implementação via PDO para registro na tabela `logs`.
 * Campos (ver schema): id, type, message, details, context, script, line, registered_at
 */
final class PdoAuditRepositoryAdapter implements AuditRepository
{
    public function __construct(private PDO $pdo) {}

    public function log(
        string $type,
        string $message,
        ?string $details = null,
        ?string $context = null,
        ?string $script = null,
        ?string $line = null
    ): void {
        $sql = "INSERT INTO logs (type, message, details, context, script, line, registered_at)
                VALUES (:type, :message, :details, :context, :script, :line, NOW())";
        $st = $this->pdo->prepare($sql);
        $st->execute([
            'type'     => $type,
            'message'  => $message,
            'details'  => $details,
            'context'  => $context,
            'script'   => $script,
            'line'     => $line,
        ]);
    }
}