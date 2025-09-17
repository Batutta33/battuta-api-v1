<?php
namespace Battuta\Api\Infra\Adapters\Transaction;

use PDO;
use Battuta\Api\Application\Shared\Contracts\TransactionManagerPort;

/**
 * Gerenciador de transações baseado em PDO com suporte a SAVEPOINT para aninhamento.
 *
 * Padrão: a Application controla o boundary transacional.
 * Repositórios não chamam begin/commit/rollback.
 */
final class PdoTransactionManagerAdapter implements TransactionManagerPort
{
    private int $depth = 0; // nível de aninhamento

    public function __construct(private PDO $pdo)
    {
    }

    /** Inicia transação ou cria SAVEPOINT quando já houver uma aberta. */
    public function begin(): void
    {
        if ($this->depth === 0) {
            $this->pdo->beginTransaction();
        } else {
            // SAVEPOINT para transações aninhadas
            $this->pdo->exec("SAVEPOINT sp_{$this->depth}");
        }
        $this->depth++;
    }

    /** Confirma transação ou libera SAVEPOINT quando aninhada. */
    public function commit(): void
    {
        $this->depth--;
        if ($this->depth === 0) {
            // Confirma somente no nível raiz
            if ($this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
        } else {
            // Libera o savepoint correspondente
            $this->pdo->exec("RELEASE SAVEPOINT sp_{$this->depth}");
        }
    }

    /** Desfaz transação ou volta ao SAVEPOINT quando aninhada. */
    public function rollback(): void
    {
        $this->depth--;
        if ($this->depth < 0) {
            $this->depth = 0;
        }

        if ($this->depth === 0) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        } else {
            $this->pdo->exec("ROLLBACK TO SAVEPOINT sp_{$this->depth}");
        }
    }

    /** Executa o callback dentro de uma transação, com commit/rollback automáticos. */
    public function within(callable $fn): mixed
    {
        $this->begin();
        try {
            // Passa o PDO como conveniência caso o callback queira usá-lo diretamente
            $result = $fn($this->pdo);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e; // Propaga para o chamador (endpoint/service faz o mapping)
        }
    }
}