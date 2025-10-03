<?php
namespace Battuta\Api\Domain\User\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class Role
{
    private string $code;       // ex.: ADMIN, SALES_MANAGER
    private ?string $label;     // opcional, para exibir (pode vir da Infra)

    private function __construct(string $code, ?string $label)
    {
        $norm = strtoupper(trim($code));

        // validação simples e human friendly
        if ($norm === '' || !preg_match('/^[A-Z0-9_\-:]{2,50}$/', $norm)) {
            throw new DomainException(
                'Papel inválido.',
                'Código do papel deve conter letras, números, hífen ou underline (2 a 50 caracteres).',
                'role_invalid'
            );
        }

        $this->code = $norm;
        $this->label = $label ? trim($label) : null;
    }

    public static function fromCode(string $code, ?string $label = null): self
    {
        return new self($code, $label);
    }

    public function code(): string { return $this->code; }
    public function label(): ?string { return $this->label; }

    public function equals(Role $other): bool
    {
        return $this->code === $other->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}