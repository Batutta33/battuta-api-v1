<?php
// VO Name do Project: nome simples 2–255, letras/números/espaço/hífen/underline.
namespace Battuta\Api\Domain\project\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class Name
{
    private string $value;

    private function __construct(string $value)
    {
        $norm = trim($value);
        if ($norm === '' || mb_strlen($norm) < 2 || mb_strlen($norm) > 255 || !preg_match('/^[A-Za-z0-9_\- ]+$/u', $norm)) {
            throw new DomainException(
                'Nome do projeto inválido.',
                'Use 2 a 255 caracteres: letras, números, espaço, hífen ou underline.',
                'invalid_project_name'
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