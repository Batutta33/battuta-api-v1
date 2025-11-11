<?php

namespace Battuta\Api\Domain\Customer\VO;

use Battuta\Api\Domain\Shared\Validators\UuidValidator;

/**
 * VO de UUID do cliente.
 *
 * - Valida formato (v4) e mantém imutabilidade
 */
final class Uuid
{
    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        if (!UuidValidator::isValid($value)) {
            throw new \InvalidArgumentException('Invalid UUID');
        }
        return new self($value);
    }

    /** Retorna o UUID. */
    public function value(): string { return $this->value; }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}