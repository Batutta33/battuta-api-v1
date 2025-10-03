<?php

namespace Battuta\Api\Infra\Adapters\UserRepository;

use DateTimeZone;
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

final class PdoUserRepositoryAdapter implements UserRepository
{
    //snapshot in-memory para diferenciar update x insert e atualizar apenas campos alterados
    private array $snapshots = [];

    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(): array
    {
        // Buscar dados do usuário por ID ou UUID
        $st = $this->pdo->prepare(
            "SELECT u.id, u.uuid, u.name, u.status, u.email, u.mobile, u.password, u.registered_at, u.updated_at
             FROM users u"
        );
        $st->execute();
        $users = $st->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($users as $userData) {
            $result[] = $this->hydrateUser($userData);
        }

        return $result;
    }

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
        $user = $st->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        return $this->hydrateUser($user);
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
        $user = $st->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        return $this->hydrateUser($user);
    }

    public function findByStatus(string $status): array
    {
        // Buscar usuários por status
        $st = $this->pdo->prepare(
            "SELECT u.id, u.uuid, u.name, u.status, u.email, u.mobile, u.password, u.registered_at, u.updated_at
             FROM users u
             WHERE u.status = :status
             ORDER BY u.name ASC"
        );
        $st->bindParam(':status', $status, PDO::PARAM_STR);
        $st->execute();
        $users = $st->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($users as $userData) {
            $result[] = $this->hydrateUser($userData);
        }

        return $result;
    }

    /**
     * Reidrata o agregado User a partir dos dados do banco
     */
    private function hydrateUser(array $user): User
    {
        // Verificar se o usuário está ativo (opcional - pode ser removido se a regra for do domínio)
        // if (($user['status'] ?? '') !== 'ACTIVE') {
        //     throw new ApplicationException(
        //         'Conta inativa', 
        //         'Sua conta está desativada no momento. Entre em contato com o suporte.', 
        //         'user_inactive'
        //     );
        // }

        // Criar VOs a partir dos dados brutos
        $uuid = Uuid::fromString($user['uuid']);
        $name = Fullname::fromString($user['name']);
        $email = Email::fromString($user['email']);
        $mobile = Phone::fromString($user['mobile']);
        $password = PasswordHash::fromHash($user['password']);

        // Converter timestamps para DateTimeImmutable
        $registeredAt = new DateTimeImmutable($user['registered_at']);
        $updatedAt = !empty($user['updated_at']) ? new DateTimeImmutable($user['updated_at']) : null;

        // Buscar roles do usuário
        $roles = $this->getUserRoles($user['id']);

        $aggregate = User::rehydrate(
            id: (int)$user['id'],
            uuid: $uuid,
            name: $name,
            email: $email,
            mobile: $mobile,
            password: $password,
            status: $user['status'],
            registeredAt: $registeredAt,
            updatedAt: $updatedAt,
            roles: $roles
        );

        //armazenar snapshot do estado carregado
        $this->storeSnapshot($aggregate);

        return $aggregate;
    }

    /**
     * Busca os roles de um usuário
     * @return Role[]
     */
    private function getUserRoles(int $userId): array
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

    //cria um snapshot simples e serializável do agregado
    private function storeSnapshot(User $user): void
    {
        $key = $this->snapshotKey($user);
        $this->snapshots[$key] = [
            'id' => $user->id(),
            'uuid' => $user->uuid()->value(),
            'name' => $user->name()->value(),
            'email' => $user->email()->value(),
            'mobile' => $user->mobile()?->value(),
            'password' => $user->password()->value(),
            'status' => $user->status(),
            'registered_at' => $user->registeredAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $user->updatedAt()?->format('Y-m-d H:i:s'),
            'roles' => array_map(fn($r) => $r->code(), $user->roles()),
        ];
    }

    //obtém a chave do snapshot (id se existir, senão uuid)
    private function snapshotKey(User $user): string
    {
        return $user->id() ? 'id:' . $user->id() : 'uuid:' . $user->uuid()->value();
    }

    //retorna snapshot previamente armazenado (ou null)
    private function getSnapshotFor(User $user): ?array
    {
        $key = $this->snapshotKey($user);
        return $this->snapshots[$key] ?? null;
    }

    //persiste o agregado: insert se não tiver id; update seletivo se tiver
    public function save(User $user): void
    {
        $snapshot = $this->getSnapshotFor($user);

        if ($user->id() === null) {
            //insert novo cadastro
            $st = $this->pdo->prepare(
                "INSERT INTO users (uuid, name, status, email, mobile, password, registered_at, updated_at)
                 VALUES (:uuid, :name, :status, :email, :mobile, :password, :registered_at, :updated_at)"
            );
            $now = new DateTimeImmutable();
            $uuid = $user->uuid()->value();
            $name = $user->name()->value();
            $status = $user->status();
            $email = $user->email()->value();
            $mobile = $user->mobile()?->value();
            $password = $user->password()->value();
            $registeredAt = $user->registeredAt()->format('Y-m-d H:i:s');
            $updatedAt = $now->format('Y-m-d H:i:s');

            $st->bindParam(':uuid', $uuid, PDO::PARAM_STR);
            $st->bindParam(':name', $name, PDO::PARAM_STR);
            $st->bindParam(':status', $status, PDO::PARAM_STR);
            $st->bindParam(':email', $email, PDO::PARAM_STR);
            $st->bindParam(':mobile', $mobile, $mobile === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $st->bindParam(':password', $password, PDO::PARAM_STR);
            $st->bindParam(':registered_at', $registeredAt, PDO::PARAM_STR);
            $st->bindParam(':updated_at', $updatedAt, PDO::PARAM_STR);
            $st->execute();

            $userId = (int)$this->pdo->lastInsertId();

            //sincronizar roles
            $this->syncUserRoles($userId, array_map(fn($r) => $r->code(), $user->roles()));

            //cria snapshot pós-inserção
            $this->snapshots['id:' . $userId] = [
                'id' => $userId,
                'uuid' => $uuid,
                'name' => $name,
                'email' => $email,
                'mobile' => $mobile,
                'password' => $password,
                'status' => $status,
                'registered_at' => $registeredAt,
                'updated_at' => $updatedAt,
                'roles' => array_map(fn($r) => $r->code(), $user->roles()),
            ];

            return;
        }

        //update seletivo com base no snapshot
        $userId = (int)$user->id();
        $changes = [];
        $params = [];

        $current = [
            'name' => $user->name()->value(),
            'email' => $user->email()->value(),
            'mobile' => $user->mobile()?->value(),
            'password' => $user->password()->value(),
            'status' => $user->status(),
        ];

        if ($snapshot === null) {
            //se não houver snapshot (ex.: agregado criado em memória), atualiza tudo necessário
            $changes = array_keys($current);
        } else {
            foreach ($current as $field => $value) {
                if (($snapshot[$field] ?? null) !== $value) {
                    $changes[] = $field;
                }
            }
        }

        if (!empty($changes)) {
            $sets = [];
            foreach ($changes as $field) {
                $sets[] = "$field = :$field";
                $params[":$field"] = $current[$field];
            }
            $params[':updated_at'] = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
            $sql = 'UPDATE users SET ' . implode(', ', $sets) . ', updated_at = :updated_at WHERE id = :id';
            $st = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) {
                if ($k === ':mobile' && $v === null) {
                    $st->bindValue($k, null, PDO::PARAM_NULL);
                } else {
                    $st->bindValue($k, $v, PDO::PARAM_STR);
                }
            }
            $st->bindValue(':id', $userId, PDO::PARAM_INT);
            $st->execute();
        }

        //sincronizar roles (ativa novas, desativa as removidas)
        $newRoles = array_map(fn($r) => $r->code(), $user->roles());
        $this->syncUserRoles($userId, $newRoles, $snapshot['roles'] ?? []);

        //atualiza snapshot pós-update
        $this->snapshots['id:' . $userId] = array_merge($snapshot ?? [], $current, [
            'id' => $userId,
            'uuid' => $user->uuid()->value(),
            'updated_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'roles' => $newRoles,
        ]);
    }

    //sincroniza users_roles com base nas roles atuais do agregado
    //se uma role deixar de existir => desativar; se nova existir => ativar ou criar
    private function syncUserRoles(int $userId, array $newRoleCodes, array $oldRoleCodes = []): void
    {
        $new = array_values(array_unique($newRoleCodes));
        $old = array_values(array_unique($oldRoleCodes));

        $toAdd = array_diff($new, $old);
        $toRemove = array_diff($old, $new);

        //desativar vínculos removidos
        if (!empty($toRemove)) {
            $in = implode(',', array_fill(0, count($toRemove), '?'));
            $sql = "UPDATE users_roles ur
                    JOIN roles r ON r.id = ur.id_role
                    SET ur.status = 'INACTIVE'
                    WHERE ur.id_user = ? AND r.role IN ($in) AND ur.status <> 'INACTIVE'";
            $st = $this->pdo->prepare($sql);
            $i = 1;
            $st->bindValue($i++, $userId, PDO::PARAM_INT);
            foreach ($toRemove as $code) {
                $st->bindValue($i++, $code, PDO::PARAM_STR);
            }
            $st->execute();
        }

        //ativar ou criar vínculos adicionados
        foreach ($toAdd as $code) {
            $roleId = $this->getOrCreateRoleId($code);

            //tentar reativar vínculo existente
            $st = $this->pdo->prepare(
                "UPDATE users_roles SET status = 'ACTIVE'
                 WHERE id_user = :uid AND id_role = :rid AND status = 'INACTIVE'"
            );
            $st->bindValue(':uid', $userId, PDO::PARAM_INT);
            $st->bindValue(':rid', $roleId, PDO::PARAM_INT);
            $st->execute();

            if ($st->rowCount() === 0) {
                //criar novo vínculo
                $ins = $this->pdo->prepare(
                    "INSERT INTO users_roles (id_user, id_role, status)
                     VALUES (:uid, :rid, 'ACTIVE')"
                );
                $ins->bindValue(':uid', $userId, PDO::PARAM_INT);
                $ins->bindValue(':rid', $roleId, PDO::PARAM_INT);
                $ins->execute();
            }
        }
    }

    //obtém id da role pelo code; cria se não existir
    private function getOrCreateRoleId(string $code): int
    {
        $st = $this->pdo->prepare("SELECT id FROM roles WHERE role = :code LIMIT 1");
        $st->bindValue(':code', $code, PDO::PARAM_STR);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row && isset($row['id'])) {
            return (int)$row['id'];
        }

        //criar role ativa mínima
        $ins = $this->pdo->prepare(
            "INSERT INTO roles (role, status) VALUES (:code, 'ACTIVE')"
        );
        $ins->bindValue(':code', $code, PDO::PARAM_STR);
        $ins->execute();
        return (int)$this->pdo->lastInsertId();
    }
}
