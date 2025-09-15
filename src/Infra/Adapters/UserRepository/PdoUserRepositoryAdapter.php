<?php

namespace Battuta\Api\Infra\Adapters\UserRepository;

use PDO;
use DateTimeImmutable;
use Battuta\Api\Domain\User\Contracts\UserRepository;
use Battuta\Api\Domain\User\User;
use Battuta\Api\Domain\User\VO\Uuid;
use Battuta\Api\Domain\User\VO\Email;
use Battuta\Api\Domain\User\VO\Fullname;
use Battuta\Api\Domain\User\VO\Phone;
use Battuta\Api\Domain\User\VO\PasswordHash;
use Battuta\Api\Domain\User\VO\Role;
use Battuta\Api\Application\Shared\Exception\ApplicationException;

final class PdoUserRepositoryAdapter implements UserRepository
{
    public function __construct(private PDO $pdo) {}

    public function findByUsername(string $username): ?User
    {
        // Buscar dados do usuário por email ou telefone
        $st = $this->pdo->prepare(
            "SELECT u.id, u.uuid, u.name, u.status, u.email, u.mobile, u.password, u.registered_at, u.updated_at
             FROM users u
             WHERE (u.email = :identifier_email OR u.mobile = :identifier_mobile)
             LIMIT 1"
        );
        $st->bindParam(':identifier_email', $username, PDO::PARAM_STR);
        $st->bindParam(':identifier_mobile', $username, PDO::PARAM_STR);
        $st->execute();
        $userData = $st->fetch(PDO::FETCH_ASSOC);
        
        if (!$userData) {
            return null;
        }

        return $this->hydrateUser($userData);
    }

    public function findByIdentifier(string $identifier): ?User
    {
        // Buscar dados do usuário por ID ou UUID
        $st = $this->pdo->prepare(
            "SELECT u.id, u.uuid, u.name, u.status, u.email, u.mobile, u.password, u.registered_at, u.updated_at
             FROM users u
             WHERE (u.id = :identifier_id OR u.uuid = :identifier_uuid)
             LIMIT 1"
        );
        $st->bindParam(':identifier_id', $identifier, PDO::PARAM_STR);
        $st->bindParam(':identifier_uuid', $identifier, PDO::PARAM_STR);
        $st->execute();
        $userData = $st->fetch(PDO::FETCH_ASSOC);
        
        if (!$userData) {
            return null;
        }

        return $this->hydrateUser($userData);
    }

    /**
     * Reidrata o agregado User a partir dos dados do banco
     */
    private function hydrateUser(array $userData): User
    {
        // Verificar se o usuário está ativo (opcional - pode ser removido se a regra for do domínio)
        if (($userData['status'] ?? '') !== 'ACTIVE') {
            throw new ApplicationException(
                'Conta inativa', 
                'Sua conta está desativada no momento. Entre em contato com o suporte.', 
                'user_inactive'
            );
        }

        // Criar VOs a partir dos dados brutos
        $uuid = Uuid::fromString($userData['uuid']);
        $name = new Fullname($userData['name']);
        $email = new Email($userData['email']);
        $mobile = !empty($userData['mobile']) ? new Phone($userData['mobile']) : null;
        $password = PasswordHash::fromHash($userData['password']);
        
        // Converter timestamps para DateTimeImmutable
        $registeredAt = new DateTimeImmutable($userData['registered_at']);
        $updatedAt = !empty($userData['updated_at']) ? new DateTimeImmutable($userData['updated_at']) : null;

        // Buscar roles do usuário
        $roles = $this->findUserRoles($userData['id']);

        // Reidratar o agregado User usando o método estático
        return User::rehydrate(
            id: (int)$userData['id'],
            uuid: $uuid,
            name: $name,
            email: $email,
            mobile: $mobile,
            password: $password,
            status: $userData['status'],
            registeredAt: $registeredAt,
            updatedAt: $updatedAt,
            roles: $roles
        );
    }

    /**
     * Busca os roles de um usuário
     * @return Role[]
     */
    private function findUserRoles(int $userId): array
    {
        try {
            // Buscar roles conforme schema real: roles.role e users_roles com id_user/id_role
            $st = $this->pdo->prepare(
                "SELECT r.role, r.description 
                 FROM roles r
                 INNER JOIN users_roles ur ON ur.id_role = r.id
                 WHERE ur.id_user = :user_id 
                   AND r.status = 'ACTIVE' 
                   AND ur.status = 'ACTIVE'"
            );
            $st->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $st->execute();
            $rolesData = $st->fetchAll(PDO::FETCH_ASSOC);

            $roles = [];
            foreach ($rolesData as $roleData) {
                $roles[] = Role::fromCode(
                    $roleData['role'], 
                    $roleData['description'] ?? null
                );
            }

            return $roles;
        } catch (\Exception $e) {
            // Se não existir a estrutura de roles, retornar array vazio
            // Isso permite que o código funcione mesmo sem as tabelas de roles
            return [];
        }
    }
}

