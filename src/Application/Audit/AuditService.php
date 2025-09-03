<?php

namespace Contabipro\ApiV1\Application\Audit;

use Contabipro\ApiV1\Contracts\Audit\AuditRepository;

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
     * @param string      $title     Título curto do evento
     * @param string      $message   Mensagem principal
     * @param array       $context   Dados adicionais de contexto (serão json_encode)
     * @param string|null $file      Arquivo onde ocorreu
     * @param int|null    $line      Linha
     */
    public function error(string $title, string $message, array $context = [], ?string $file = null, ?int $line = null): void
    {
        $this->log('ERROR', $title, $message, $context, $file, $line);
    }

    /**
     * Registra aviso (nível WARNING).
     */
    public function warning(string $title, string $message, array $context = [], ?string $file = null, ?int $line = null): void
    {
        if (!$this->verbose) $this->log('WARNING', $title, $message, $context, $file, $line);
    }

    /**
     * Registra informação (nível INFO).
     */
    public function info(string $title, string $message, array $context = [], ?string $file = null, ?int $line = null): void
    {
        if (!$this->verbose) $this->log('INFO', $title, $message, $context, $file, $line);
    }

    /**
     * Método base para registrar eventos seguindo o contrato do AuditRepository.
     */
    private function log(string $level, string $title, string $message, array $context, ?string $file, ?int $line): void
    {
        $this->repo->log(
            $level,
            $title,
            $message,
            !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : null,
            $file ?? '',
            $line !== null ? (string) $line : ''
        );
    }
}
