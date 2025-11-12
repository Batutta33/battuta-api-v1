<?php
// namespace do domínio seguindo a estrutura de pastas
namespace Battuta\Api\Domain\User;

use Battuta\Api\Domain\Shared\Exception\DomainException;


use Battuta\Api\Domain\User\VO\Email;
use Battuta\Api\Domain\User\VO\Role;
use Battuta\Api\Domain\User\VO\PasswordHash;
use Battuta\Api\Domain\User\VO\Phone;
use Battuta\Api\Domain\User\VO\Uuid;
use Battuta\Api\Domain\User\VO\Fullname;

/**
 * entidade/aggregate root User
 *
 * // por que faz sentido no DDD
 * - representa o usuário como agregado principal (AR) do contexto de identidade
 * - mantém invariantes locais (status, email válido, regras de troca de senha, papéis)
 * - não conhece infraestrutura (sem PDO/HTTP), apenas VOs e tipos do domínio
 *
 * // mapeamento com o schema
 * - tabela `users` (id, uuid, name, email, mobile, password, status, updatedAt, registered_at)
 * - relação N:N com `roles` via `users_roles` (lista de papéis do usuário)
 * - relação 1:N com `auth`/`auth_events` por `sub = users.uuid` (tokens e eventos de autenticação)
 *   essas relações informam o design mas não são navegadas aqui para não acoplar a outras agregações
 */
final class User
{
    // identidade técnica (auto-incremento) – usada apenas como detalhe de persistência
    private ?int $id;

    // identidade de negócio (uuid) – usada para integrações e FKs (auth e auth_events)
    private Uuid $uuid;

    // dados pessoais modelados por VOs ou tipos primitivos conforme necessidade
    private Fullname $name;        // nome completo como VO
    private Email $email;          // garante formato e normalização
    private Phone $mobile;        // pode ser nulo conforme schema

    // credenciais guardadas como VO para encapsular políticas de senha (hash, algoritmo, etc.)
    private PasswordHash $password;

    // status do usuário segundo o schema (ACTIVE/INACTIVE)
    private string $status; // "ACTIVE" | "INACTIVE"

    // marcações de tempo conforme schema
    private string $registeredAt;
    private ?string $updatedAt;

    // coleção de papéis ligados via users_roles (id_role) – VO Role no domínio
    /** @var Role[] */
    private array $roles = [];

    // construtor fechado para garantir criação consistente via fábricas
    private function __construct(
        ?int $id,
        Uuid $uuid,
        Fullname $name,
        Email $email,
        Phone $mobile,
        PasswordHash $password,
        string $status,
        string $registeredAt,
        ?string $updatedAt,
        array $roles
    ) {
        // validação de status segundo o enum do schema
        if (!in_array($status, ['ACTIVE', 'INACTIVE'], true)) {
            throw new DomainException(
                'Status de usuário inválido.',
                'Status deve ser ACTIVE ou INACTIVE.',
                'user_status_invalid'
            );
        }

        $this->id = $id;
        $this->uuid = $uuid;
        $this->name = $name;
        $this->email = $email;
        $this->mobile = $mobile;
        $this->password = $password;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
        $this->setRoles($roles); // normaliza array de Role e evita duplicatas
    }

    // fábrica para registrar novo usuário (fluxo de criação)
    public static function register(Uuid $uuid, Fullname $name, Email $email, Phone $mobile, PasswordHash $password, ?string $when = null): self
    {
        // por padrão, novos usuários ficam ativos conforme schema (DEFAULT 'ACTIVE')
        $status = 'ACTIVE';
        return new self(
            id: null,
            uuid: $uuid,
            name: $name,
            email: $email,
            mobile: $mobile,
            password: $password,
            status: $status,
            registeredAt: $when ?? date('Y-m-d H:i:s'),
            updatedAt: null,
            roles: []
        );
    }

    // fábrica para reidratar a entidade a partir da persistência (ORM/adapter chama isto)
    public static function rehydrate(
        ?int $id,
        Uuid $uuid,
        Fullname $name,
        Email $email,
        Phone $mobile,
        PasswordHash $password,
        string $status,
        string $registeredAt,
        ?string $updatedAt,
        array $roles
    ): self {
        return new self($id, $uuid, $name, $email, $mobile, $password, $status, $registeredAt, $updatedAt, $roles);
    }

    // comportamento: alterar nome (somente se houver mudança)
    public function changeName(Fullname $newName): void
    {
        if ($this->name->equals($newName)) {
            return;
        }
        $this->name = $newName;
        $this->touch();
    }

    // comportamento: alterar email (VO já valida formato)
    public function changeEmail(Email $newEmail): void
    {
        if ($this->email->equals($newEmail)) {
            return; // evita alteração redundante
        }
        $this->email = $newEmail;
        $this->touch();
    }

    // comportamento: alterar telefone (pode ser nulo no schema)
    public function changeMobile(Phone $newMobile): void
    {
        // se ambos nulos ou iguais, nada a fazer
        if (($this->mobile === null && $newMobile === null) || ($this->mobile && $newMobile && $this->mobile->equals($newMobile))) {
            return;
        }
        $this->mobile = $newMobile;
        $this->touch();
    }

    // comportamento: trocar senha (hash já calculado fora via porta PasswordHasher)
    public function changePassword(PasswordHash $newHash): void
    {
        if ($this->password->equals($newHash)) {
            throw new DomainException(
                'Senha inválida.',
                'A nova senha não pode ser igual à atual.',
                'password_same_as_current'
            );
        }
        $this->password = $newHash;
        $this->touch();
    }

    // comportamento: ativar/desativar respeitando enum
    public function activate(): void
    {
        if ($this->status === 'ACTIVE') {
            return;
        }
        $this->status = 'ACTIVE';
        $this->touch();
    }

    public function deactivate(): void
    {
        if ($this->status === 'INACTIVE') {
            return;
        }
        $this->status = 'INACTIVE';
        $this->touch();
    }

    // papéis (roles) — VO Role no domínio (users_roles ↔ roles)
    public function assignRole(Role $role): void
    {
        foreach ($this->roles as $r) {
            if ($r->equals($role)) {
                return; // já possui
            }
        }
        $this->roles[] = $role;
        $this->touch();
    }

    public function revokeRole(Role $role): void
    {
        $before = count($this->roles);
        $this->roles = array_values(array_filter($this->roles, fn(Role $r) => !$r->equals($role)));
        if (count($this->roles) !== $before) {
            $this->touch();
        }
    }

    public function hasRole(Role $role): bool
    {
        foreach ($this->roles as $r) {
            if ($r->equals($role)) {
                return true;
            }
        }
        return false;
    }

    /** @param Role[] $roles */
    public function setRoles(array $roles): void
    {
        // normaliza entrada garantindo instâncias Role e removendo duplicatas
        $unique = [];
        foreach ($roles as $role) {
            if (!$role instanceof Role) {
                throw new \InvalidArgumentException('roles deve conter apenas Role');
            }
            $key = (string)$role; // usa __toString do VO Role
            $unique[$key] = $role;
        }
        $this->roles = array_values($unique);
    }

    // utilitário interno para atualizar updatedAt
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    // getters necessários para Application/Adapters
    public function id(): ?int
    {
        return $this->id;
    }
    public function uuid(): Uuid
    {
        return $this->uuid;
    }
    public function name(): Fullname
    {
        return $this->name;
    }
    public function email(): Email
    {
        return $this->email;
    }
    public function mobile(): Phone
    {
        return $this->mobile;
    }
    public function password(): PasswordHash
    {
        return $this->password;
    }
    public function status(): string
    {
        return $this->status;
    }
    public function registeredAt(): string
    {
        return $this->registeredAt;
    }
    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }
    /** @return Role[] */
    public function roles(): array
    {
        return $this->roles;
    }
}
