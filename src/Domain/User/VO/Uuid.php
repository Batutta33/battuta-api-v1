<?php

namespace Battuta\Api\Domain\User\VO;

use Buttuta\Api\Domain\Shared\Validators\UuidValidator;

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

    // gera uuid v4 simples sem dependências externas
    public static function generate(): self
    {
        $data = random_bytes(16);
        // ajusta versão (0100 = v4)
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        // ajusta variant (10xx)
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        $hex = bin2hex($data);
        $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split($hex, 4));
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