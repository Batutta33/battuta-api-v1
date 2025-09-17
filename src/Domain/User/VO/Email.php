<?php
namespace Battuta\Api\Domain\User\VO;

use  Battuta\Api\Domain\Shared\Validators\EmailValidator;

final class Email
{
    private string $value;

    private function __construct(string $value)
    {
        $this->value = EmailValidator::normalize($value);
    }

    //fábrica explícita para normalizar/validar no ponto de criação
    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(Email $other): bool
    {
        return $this->value === $other->value;
    }
}