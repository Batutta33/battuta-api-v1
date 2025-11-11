<?php

namespace Battuta\Api\Domain\Customer\VO;

use Battuta\Api\Domain\Shared\Validators\NameValidator;

/**
 * VO de Name usado para diversos campos do cliente.
 *
 * - Normaliza espaços/maiúsculas
 * - Garante não-vazio após normalização
 */
final class Name
{
    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        $normalized = NameValidator::normalize($value);
        if ($normalized === '') {
            throw new \InvalidArgumentException('Invalid name');
        }
        return new self($normalized);
    }

    /** Retorna o nome (normalizado). */
    public function value(): string { return $this->value; }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}