<?php

namespace Battuta\Api\Application\Audit;

use Battuta\Api\Contracts\Audit\AuditRepository;

/**
 * Serviço de aplicação para registrar eventos no AuditRepository.
 * Mantém a montagem do payload JSON no mesmo padrão da aplicação,
 * agora utilizando os campos details e context separadamente.
 */
final class AuditService
{
    public function __construct(private AuditRepository $repo, private bool $verbose) {}

    /**
     * Registra erro (nível ERROR).
     *
     * @param string      $definition Definição principal
     * @param string      $details    Detalhes do evento
     * @param string|null $endpoint   Endpoint onde ocorreu
     * @param string|null $method     Método HTTP
     * @param string|null $script     Script onde ocorreu
     * @param int|null    $line       Linha
     * @param array       $context    Dados adicionais de contexto (serão json_encode)
     */
    public function error(
        string $definition,
        string $details,
        ?string $endpoint = null,
        ?string $method = null,
        ?string $script = null,
        ?int $line = null,
        array $context = []
    ): void {
        $this->log('ERROR', $definition, $details, $endpoint, $method, $script, $line, $context);
    }

    /**
     * Registra aviso (nível WARNING).
     */
    public function warning(
        string $definition,
        string $details,
        ?string $endpoint = null,
        ?string $method = null,
        ?string $script = null,
        ?int $line = null,
        array $context = []
    ): void {
        if ($this->verbose) $this->log('WARNING', $definition, $details, $endpoint, $method, $script, $line, $context);
    }

    /**
     * Registra informação (nível INFO).
     */
    public function info(
        string $definition,
        string $details,
        ?string $endpoint = null,
        ?string $method = null,
        ?string $script = null,
        ?int $line = null,
        array $context = []
    ): void {
        if ($this->verbose) $this->log('INFO', $definition, $details, $endpoint, $method, $script, $line, $context);
    }

    /**
     * Método base para registrar eventos seguindo o contrato do AuditRepository.
     */
    private function log(
        string $level,
        string $definition,
        string $details,
        ?string $endpoint,
        ?string $method,
        ?string $script,
        ?int $line,
        array $context = []
    ): void {
        $this->repo->log(
            $level,
            $definition,
            $details,
            $endpoint,
            $method,
            $script ?? '',
            $line !== null ? (string) $line : '',
            !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : null
        );
    }
}
