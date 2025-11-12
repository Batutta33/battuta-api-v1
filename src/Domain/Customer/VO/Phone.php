<?php

namespace Battuta\Api\Domain\Customer\VO;

use Battuta\Api\Domain\Shared\Validators\PhoneValidator;

/**
 * VO de Phone do representante do cliente.
 *
 * - Imutável
 * - Normaliza o número e valida formato
 */
final class Phone
{
    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        // A normalização já valida e lança DomainException em caso inválido
        $normalized = PhoneValidator::normalize($value);
        return new self($normalized);
    }

    /** Retorna o telefone (normalizado). */
    public function value(): string { return $this->value; }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}