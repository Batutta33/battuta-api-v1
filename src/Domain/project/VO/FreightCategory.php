<?php

namespace Battuta\Api\Domain\Project\VO;

final class FreightCategory
{
    private const ENTRADA = 'ENTRADA';
    private const SAIDA = 'SAIDA';
    private const INTERNO = 'INTERNO';

    private string $value;

    private function __construct(string $value)
    {
        $allowed = [self::ENTRADA, self::SAIDA, self::INTERNO];
        if (!in_array($value, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid FreightCategory: ' . $value);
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

    public function isEntry(): bool
    {
        return $this->value === self::ENTRADA;
    }

    public function isExit(): bool
    {
        return $this->value === self::SAIDA;
    }

    public function isInternal(): bool
    {
        return $this->value === self::INTERNO;
    }
}