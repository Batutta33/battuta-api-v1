<?php
namespace Battuta\Api\Infra\Adapters\AuditRepository;

use PDO;
use Battuta\Api\Contracts\Audit\AuditRepository;

/**
 * Implementação via PDO para registro na tabela `logs`.
 * Campos (ver schema): id, level, definition, details, endpoint, method, script, line, context, registered_at
 */
final class PdoAuditRepositoryAdapter implements AuditRepository
{
    public function __construct(private PDO $pdo) {}

    public function log(
        string $level,
        string $definition,
        ?string $details = null,
        ?string $endpoint = null,
        ?string $method = null,
        ?string $script = null,
        ?string $line = null,
        ?string $context = null
    ): void {
        $sql = "INSERT INTO logs (level, definition, details, endpoint, method, script, line, context, registered_at)
                VALUES (:level, :definition, :details, :endpoint, :method, :script, :line, :context, NOW())";
        $st = $this->pdo->prepare($sql);
        $st->execute([
            'level'      => $level,
            'definition' => $definition,
            'details'    => $details,
            'endpoint'   => $endpoint,
            'method'     => $method,
            'script'     => $script,
            'line'       => $line,
            'context'    => $context,
        ]);
    }
}