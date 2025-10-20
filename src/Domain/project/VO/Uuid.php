<?php
// VO Uuid do Project: valida e gera UUID v4.
namespace Battuta\Api\Domain\project\VO;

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

    public static function generate(): self
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        $hex = bin2hex($data);
        $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split($hex, 4));
        return new self($uuid);
    }

    public function value(): string { return $this->value; }
    public function equals(self $other): bool { return $this->value === $other->value; }
    public function __toString(): string { return $this->value; }
}