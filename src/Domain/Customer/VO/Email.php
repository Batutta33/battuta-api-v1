<?php

namespace Battuta\Api\Domain\Customer\VO;

use Battuta\Api\Domain\Shared\Validators\EmailValidator;

/**
 * VO de Email do representante do cliente.
 *
 * - Imutável e comparável por valor
 * - Normaliza para minúsculas e valida formato
 */
final class Email
{
    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        // A normalização já valida e lança DomainException em caso inválido
        $normalized = EmailValidator::normalize($value);
        return new self($normalized);
    }

    /** Retorna o valor do e-mail (normalizado). */
    public function value(): string { return $this->value; }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}