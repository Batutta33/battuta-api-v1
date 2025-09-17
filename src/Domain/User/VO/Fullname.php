<?php

namespace Battuta\Api\Domain\User\VO;

use Battuta\Api\Domain\Shared\Validators\FullnameValidator;

final class Fullname
{
    private string $value;

    private function __construct(string $raw)
    {
        //normaliza e valida usando o validator compartilhado
        $this->value = FullnameValidator::normalize($raw);
    }

    //fábrica explícita para normalizar/validar no ponto de criação
    public static function fromString(string $raw): self
    {
        return new self($raw);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(Fullname $other): bool
    {
        return $this->value === $other->value;
    }
}