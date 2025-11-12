<?php

namespace Battuta\Api\Domain\User\VO;

use Battuta\Api\Domain\Shared\Validators\UuidValidator;

final class Uuid
{
    private string $value;

    private function __construct(string $uuid)
    {
        $this->value = UuidValidator::normalize($uuid);
    }

    // cria a partir de string
    public static function fromString(string $uuid): self
    {
        return new self($uuid);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(Uuid $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}