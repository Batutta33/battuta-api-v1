<?php
namespace Contabipro\ApiV1\Domain\Shared\Exception;

/**
 * Exceção de domínio genérica que permite carregar
 * motivo (reason), mensagem e detalhes amigáveis.
 */
final class DomainException extends \RuntimeException {
    public function __construct(
        private string $reason,
        string $message,
        private string $details,
        int $code = 422,
        ?\Throwable $previous = null
    ) { parent::__construct($message, $code, $previous); }
    public function reason(): string { return $this->reason; }
    public function details(): string { return $this->details; }
}