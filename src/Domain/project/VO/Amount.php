<?php

namespace Battuta\Api\Domain\Project\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class Amount
{
    private float $value;
    private string $field;

    private function __construct(?float $value, string $field)
    {
        if ($value === null || $value < 0) {
            throw new DomainException(
                'Campo inválido',
                'O campo ' . $field . ' não pode ser menor que zero. ',
                'amount_invalid_' . mb_strtolower($field)
            );
        }

        $this->value = $value;
        $this->field = $field;
    }

    public static function fromSelling(?float $value, string $field = 'Valor'): self
    {
        return new self($value, $field);
    }

    public static function fromCost(?float $value, string $field = 'Custo'): self
    {
        return new self($value, $field);
    }

    public static function fromPercentage(?float $value, string $field = 'de Porcentagem'): self
    {
        return new self($value, $field);
    }

    public static function fromOptional(?float $value, string $field = 'Valor'): self
    {
        return new self($value ?? 0, $field);
    }

    public function value(): float
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return abs($this->value - $other->value) < 0.00001;
    }

    public function __toString(): string
    {
        return (string)$this->value;
    }
}
