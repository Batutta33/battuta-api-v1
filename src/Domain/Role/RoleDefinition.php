<?php
namespace Battuta\Api\Domain\Role;

use Battuta\Api\Domain\Shared\Exception\DomainException;

/**
 * Entidade de domínio para definição de Role (papel/permissão).
 * Representa a linha da tabela `roles` com código, rótulo e status.
 */
final class RoleDefinition
{
    private string $code;
    private ?string $label;
    private string $status; // ACTIVE | INACTIVE
    private ?string $group;

    private function __construct(string $code, ?string $label, string $status, ?string $group = null)
    {
        $norm = strtoupper(trim($code));

        if ($norm === '' || !preg_match('/^[A-Z0-9_\-:]{2,50}$/', $norm)) {
            throw new DomainException(
                'Papel inválido.',
                'Código do papel deve conter letras, números, hífen ou underline (2 a 50 caracteres).',
                'role_invalid'
            );
        }

        $st = strtoupper(trim($status));
        if (!in_array($st, ['ACTIVE', 'INACTIVE'], true)) {
            throw new DomainException(
                'Status inválido.',
                'Status deve ser ACTIVE ou INACTIVE.',
                'invalid_status'
            );
        }

        $this->code = $norm;
        $this->label = $label ? trim($label) : null;
        $this->status = $st;
        $this->group = $group ? trim($group) : null;
    }

    public static function from(string $code, ?string $label, string $status, ?string $group = null): self
    {
        return new self($code, $label, $status, $group);
    }

    public function code(): string { return $this->code; }
    public function label(): ?string { return $this->label; }
    public function status(): string { return $this->status; }
    public function group(): ?string { return $this->group; }
}