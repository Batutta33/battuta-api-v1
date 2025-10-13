<?php
namespace Battuta\Api\Infra\Adapters\Audit;

use PDO;
use Battuta\Api\Application\Audit\Contracts\AuditPort;

/**
 * Implementação via PDO para registro na tabela `logs`.
 * Observação: alguns ambientes usam coluna `message` em vez de `definition`.
 * Este adapter grava em `message` quando `definition` não existir.
 */
final class PdoAuditPortAdapter implements AuditPort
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
        // Tenta inserir em `definition`; se falhar por coluna inexistente, usa `message`.
        try {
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
            return;
        } catch (\PDOException $e) {
            // 42S22: coluna não encontrada
            if ($e->getCode() !== '42S22') {
                throw $e;
            }
        }

        // Fallback: usa coluna `message` no lugar de `definition`.
        $sql2 = "INSERT INTO logs (level, message, details, endpoint, method, script, line, context, registered_at)
                 VALUES (:level, :message, :details, :endpoint, :method, :script, :line, :context, NOW())";
        $st2 = $this->pdo->prepare($sql2);
        $st2->execute([
            'level'    => $level,
            'message'  => $definition,
            'details'  => $details,
            'endpoint' => $endpoint,
            'method'   => $method,
            'script'   => $script,
            'line'     => $line,
            'context'  => $context,
        ]);
    }
}