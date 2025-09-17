<?php
namespace Battuta\Api\Application\Audit\Contracts;

/**
 * Porta de auditoria genérica (registro em `logs`).
 */
interface AuditPort
{
    /**
     * Registra uma linha na tabela `logs`.
     *
     * @param string      $level      Nível do log (INFO, WARNING, ERROR).
     * @param string      $definition Definição ou chave do evento.
     * @param string|null $details    Detalhes adicionais do log.
     * @param string|null $endpoint   Endpoint associado (se houver).
     * @param string|null $method     Método HTTP (se aplicável).
     * @param string|null $script     Nome do script onde ocorreu o log.
     * @param string|null $line       Linha do script onde ocorreu o log.
     * @param string|null $context    Contexto adicional do log em JSON.
     */
    public function log(
        string $level,
        string $definition,
        ?string $details = null,
        ?string $endpoint = null,
        ?string $method = null,
        ?string $script = null,
        ?string $line = null,
        ?string $context = null
    ): void;
}