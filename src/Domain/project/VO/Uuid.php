<?php
// VO Uuid do Project: valida e gera UUID v4.
namespace Battuta\Api\Domain\Project\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;
use Battuta\Api\Domain\Shared\Validators\UuidValidator;

final class Uuid
{
    private string $value;

    private function __construct(string $value)
    {
        if (empty(trim($value)) || !UuidValidator::isValid($value)) {
            throw new DomainException(
                'UUID inválido.',
                'Identificador deve ser um UUID v4 válido.',
                'invalid_uuid'
            );
        }
        
        $this->value = UuidValidator::normalize($value);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
    public function value(): string { return $this->value; }
    public function equals(self $other): bool { return $this->value === $other->value; }
    public function __toString(): string { return $this->value; }
}