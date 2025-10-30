<?php

namespace Battuta\Api\Domain\Project\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;
use Battuta\Api\Domain\Shared\Validators\RequiredValueValidator;

final class Quantity
{
    private int $value;
    private string $field;

    private function __construct(int $value, string $field, bool $optional)
    {
        if (!$optional && $value < 0) {
            throw new DomainException(
                'Campo inválido',
                'O campo ' . $field . ' não pode ser menor que zero. ',
                'quantity_invalid'
            );
        }

        $this->value = $value;
        $this->field = $field;
    }

    public static function fromNumber(int $value = 0, string $field = 'Quantidade', bool $optional = false): self
    {
        return new self($value, $field, $optional);
    }

    public function value(): float
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string)$this->value;
    }
}
