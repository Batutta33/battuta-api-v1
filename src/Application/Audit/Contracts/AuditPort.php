<?php
namespace Battuta\Api\Application\Contracts;

/**
 * Porta de auditoria genérica (registro em `logs`).
 */
interface AuditPort
{
    /**
     * Registra uma linha na tabela `logs`.
     *
     * @param string      $type    Tipo do log.
     * @param string      $message Mensagem principal do log.
     * @param string|null $details Detalhes adicionais do log.
     * @param string|null $context Contexto adicional do log, em formato JSON.
     * @param string|null $script  Nome do script onde ocorreu o log.
     * @param string|null $line    Linha do script onde ocorreu o log.
     */
    public function log(
        string $type,
        string $message,
        ?string $details = null,
        ?string $context = null,
        ?string $script = null,
        ?string $line = null
    ): void;
}