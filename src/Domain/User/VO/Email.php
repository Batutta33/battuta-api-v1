<?php
namespace Battuta\Api\Domain\User\VO;

use  Battuta\Api\Domain\Shared\Validators\EmailValidator;

final class Email
{
    private string $value;

    public function __construct(string $value)
    {
        $this->value = EmailValidator::normalize($value);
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