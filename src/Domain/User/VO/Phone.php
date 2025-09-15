<?php

namespace Battuta\Api\Domain\User\VO;

use Buttuta\Api\Domain\Shared\Validators\PhoneValidator;

final class Phone
{
    private string $e164;

    public function __construct(string $raw)
    {
        $this->e164 = PhoneValidator::normalize($raw);
    }

    public function value(): string
    {
        return $this->e164;
    }

    public function equals(Phone $other): bool
    {
        return $this->e164 === $other->e164;
    }
}