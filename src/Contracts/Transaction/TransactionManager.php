<?php
namespace Contabipro\ApiV1\Contracts\Transaction;

/**
 * Abstração de transações no boundary da Application.
 * Repositórios NÃO devem abrir/fechar transações.
 */
interface TransactionManager
{
    /** Inicia (ou aninha via SAVEPOINT) uma transação. */
    public function begin(): void;

    /** Confirma a transação (ou libera SAVEPOINT se aninhada). */
    public function commit(): void;

    /** Desfaz a transação (ou volta ao SAVEPOINT se aninhada). */
    public function rollback(): void;

    /**
     * Executa o callback DENTRO de uma transação.
     * - Se já houver transação ativa, usa SAVEPOINT (aninhada).
     * - Dá commit ao final ou rollback caso ocorra Throwable.
     *
     * @param callable $fn Callback executado dentro da transação
     * @return mixed Retorno do callback
     */
    public function within(callable $fn): mixed;
}