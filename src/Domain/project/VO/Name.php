<?php
// VO Name do Project: nome simples 2–255, letras/números/espaço/hífen/underline.
namespace Battuta\Api\Domain\Project\VO;


use Battuta\Api\Domain\Shared\Validators\NameValidator;

final class Name
{
    private string $value;

    private function __construct(string $value)
    {

        $this->value = NameValidator::normalize($value);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}