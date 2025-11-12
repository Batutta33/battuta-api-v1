<?php

namespace Battuta\Api\Domain\Project\VO;

final class ExtraCostType
{
    private const UNIT = 'UNIT';
    private const TOTAL = 'TOTAL';

    private string $value;

    private function __construct(string $value)
    {
        $allowed = [self::UNIT, self::TOTAL];
        if (!in_array($value, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid ExtraCostType: ' . $value);
        }
        $this->value = $value;
    }

    public static function fromString(string $value): self
    {
        return new self(strtoupper($value));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function isUnit(): bool
    {
        return $this->value === self::UNIT;
    }

    public function isTotal(): bool
    {
        return $this->value === self::TOTAL;
    }
}