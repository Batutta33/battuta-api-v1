<?php
namespace Contabipro\ApiV1\Domain\Dfe\DTO;

/**
 * Wrapper de resultado: ok + data (DTO específico) + erros.
 */
final class DfeResult
{
    /**
     * @param object|null $data  Instância de DfeNfeResult|DfeNfseResult|DfeGtinResult
     * @param array<int, array<string, string|null>> $errors
     */
    public function __construct(
        public bool $ok,
        public ?object $data = null,
        public array $errors = []
    ) {}

    /** Sucesso com DTO específico */
    public static function success(?object $data = null): self
    {
        return new self(true, $data, []);
    }

    /** Falha com lista padronizada de erros */
    public static function failure(array $errors): self
    {
        return new self(false, null, $errors);
    }
}