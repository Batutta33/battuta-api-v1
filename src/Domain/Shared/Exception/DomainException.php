<?php
namespace Contabipro\ApiV1\Domain\Shared\Exception;

/**
 * Exceção de domínio genérica que permite carregar
 * motivo (reason), mensagem e detalhes amigáveis.
 */
final class DomainException extends \RuntimeException
{
    private string $reason;
    private string $details;

    public function __construct(
        string $reason,
        string $message,   // mensagem amigável para o usuário
        string $details,   // detalhes amigáveis para o usuário
        int $code = 422,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->reason  = $reason;
        $this->details = $details;
    }

    /** Identificador da causa do erro (ex.: user_inactive). */
    public function reason(): string
    {
        return $this->reason;
    }

    /** Texto amigável detalhado para exibição ao usuário. */
    public function details(): string
    {
        return $this->details;
    }
}