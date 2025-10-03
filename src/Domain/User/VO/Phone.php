<?php

namespace Battuta\Api\Domain\User\VO;

use Battuta\Api\Domain\Shared\Validators\PhoneValidator;

final class Phone
{
    private string $e164;

    private function __construct(string $raw)
    {
        $this->e164 = PhoneValidator::normalize($raw);
    }

    //fábrica explícita para normalizar/validar no ponto de criação
    public static function fromString(string $raw): self
    {
        return new self($raw);
    }

    public function value(): string
    {
        return $this->e164;
    }

    public function isEmpty(): bool
    {
        return $this->e164 === '';
    }

    public function equals(Phone $other): bool
    {
        return $this->e164 === $other->e164;
    }
}