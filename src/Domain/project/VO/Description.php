<?php
// VO Description do Project: texto opcional com sanitização básica e limite.
namespace Battuta\Api\Domain\Project\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class Description
{
    private string $value;

    private function __construct(string $value)
    {
        $norm = trim($value);
        if ($norm !== '' && mb_strlen($norm) < 3) {
            throw new DomainException(
                'Descrição inválida.',
                'Descrição deve ter pelo menos 3 caracteres quando preenchida.',
                'invalid_description'
            );
        }
        $this->value = $norm;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string { return $this->value; }
    public function equals(self $other): bool { return $this->value === $other->value; }
    public function __toString(): string { return $this->value; }
}