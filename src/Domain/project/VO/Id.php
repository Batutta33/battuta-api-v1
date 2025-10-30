<?php

namespace Battuta\Api\Domain\Project\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class Id
{
    private string $value;

    private function __construct(string $value)
    {
        if (empty(trim($value))) {
            throw new DomainException(
                'Id inválido.',
                'Identificador não foi informado ou é inválido.',
                'invalid_id'
            );
        }

        $this->value = $value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}