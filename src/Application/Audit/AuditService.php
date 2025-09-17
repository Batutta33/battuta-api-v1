<?php

namespace Battuta\Api\Application\Audit;

use Battuta\Api\Application\Audit\Contracts\AuditPort;

/**
 * Serviço de aplicação para registrar eventos no AuditRepository.
 * Mantém a montagem do payload JSON no mesmo padrão da aplicação,
 * agora utilizando os campos details e context separadamente.
 */
final class AuditService
{
    private ?array $defaultContext = null;
    public function __construct(private AuditPort $repo, private bool $verbose) {}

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

    //vincula contexto padrão desta requisição (definido no endpoint/middleware)
    public function bindContext(array $ctx): void
    {
        $this->defaultContext = $ctx;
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
        // se endpoint/method não forem passados explicitamente, usa do contexto padrão
        $ctxBase = $this->defaultContext ?? [];
        $endpoint = $endpoint ?? ($ctxBase['uri'] ?? null);
        $method   = $method   ?? ($ctxBase['method'] ?? null);

        $this->repo->log(
            $level,
            $definition,
            $details,
            $endpoint,
            $method,
            $script ?? '',
            $line !== null ? (string) $line : '',
            $this->mergeCtx($this->defaultContext, $context)
        );
    }

    //mescla contexto padrão com contexto extra e retorna json normalizado
    private function mergeCtx(?array $base, array $extra): ?string
    {
        $final = ($base ?? []) + ($extra ?? []);
        if (!$final) {
            return null;
        }
        return json_encode($final, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
