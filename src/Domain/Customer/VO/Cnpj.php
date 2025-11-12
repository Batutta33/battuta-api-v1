<?php

namespace Battuta\Api\Domain\Customer\VO;

use Battuta\Api\Domain\Shared\Validators\CnpjValidator;

/**
 * VO de CNPJ do cliente.
 *
 * - Normaliza máscara e valida dígitos
 */
final class Cnpj
{
    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        // A normalização já valida e lança DomainException em caso inválido
        $normalized = CnpjValidator::normalize($value);
        return new self($normalized);
    }

    /** Retorna o CNPJ (normalizado, sem máscara). */
    public function value(): string { return $this->value; }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}