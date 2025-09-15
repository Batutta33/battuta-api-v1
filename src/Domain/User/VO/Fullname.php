<?php

namespace Battuta\Api\Domain\User\VO;

use Buttuta\Api\Domain\Shared\Validators\FullnameValidator;

final class Fullname
{
    private string $value;

    public function __construct(string $raw)
    {
        //normaliza e valida usando o validator compartilhado
        $this->value = FullnameValidator::normalize($raw);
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