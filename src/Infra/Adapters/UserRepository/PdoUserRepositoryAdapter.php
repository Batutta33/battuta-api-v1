<?php

namespace Contabipro\ApiV1\Infra\Adapters\UserRepository;

use PDO;
use Contabipro\ApiV1\Contracts\User\UserRepository;
use Contabipro\ApiV1\Application\DTO\UserData;
use Contabipro\ApiV1\Application\DTO\CompanyData;

final class PdoUserRepositoryAdapter implements UserRepository
{
    public function __construct(private PDO $pdo) {}

    public function findByUsername(string $identifier): ?UserData
    {
        //buscar dados do usuário com id ou uuid
        $st = $this->pdo->prepare(
            "SELECT u.id, u.uuid, u.name, u.status, u.email, u.mobile, u.password
             FROM users u
             WHERE (u.email = :identifier_email OR u.mobile = :identifier_mobile)
             LIMIT 1"
        );
        $st->bindParam(':identifier_email', $identifier, \PDO::PARAM_STR);
        $st->bindParam(':identifier_mobile', $identifier, \PDO::PARAM_STR);
        $st->execute();
        $user = $st->fetch(PDO::FETCH_ASSOC);
        if (!$user) return null;

        if (($user['status'] ?? '') !== 'ACTIVE') {
            throw new \RuntimeException('Usuário inativo.');
        }

        //retornar DTO 
        return new UserData(
            id: $user['id'],
            uuid: $user['uuid'],
            email: $user['email'],
            mobile: $user['mobile'],
            name: (string)$user['name'],
            password: (string)$user['password'],
        );
    }

    public function findByIdentifier(string $identifier): ?UserData
    {
        $st = $this->pdo->prepare(
            "SELECT u.id, u.uuid, u.name, u.status, u.email, u.mobile, u.password
             FROM users u
             WHERE (u.id = :identifier_id OR u.uuid = :identifier_uuid)
             LIMIT 1"
        );
        $st->bindParam(':identifier_id', $identifier, \PDO::PARAM_STR);
        $st->bindParam(':identifier_uuid', $identifier, \PDO::PARAM_STR);
        $st->execute();
        $user = $st->fetch(PDO::FETCH_ASSOC);
        if (!$user) return null;

        if (($user['status'] ?? '') !== 'ACTIVE') {
            throw new \RuntimeException('Usuário inativo.');
        }

        //retornar DTO 
        return new UserData(
            id: $user['id'],
            uuid: $user['uuid'],
            email: $user['email'],
            mobile: $user['mobile'],
            name: (string)$user['name'],
            password: (string)$user['password'],
        );
    }

    /** @inheritDoc */
    public function getCompaniesById(string $id): array
    {
        // aceitar apenas id de usuário para reduzir consultas
        $st = $this->pdo->prepare(
            "SELECT c.id, c.name, c.brand_name, c.status
             FROM access a
             INNER JOIN companies c ON c.id = a.id_company
             WHERE a.id_user = :id
               AND (c.status = 'ACTIVE' OR c.status IS NULL)"
        );
        $st->bindParam(':id', $id, \PDO::PARAM_INT);
        $st->execute();

        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(
            fn($r) => new CompanyData(
                id: (int)$r['id'],
                name: (string)$r['name'],
                brandName: (string)$r['brand_name'],
                status: (string)$r['status'],
            ),
            $rows
        );
    }

    /** @inheritDoc */
    public function getRolesById(string $id): array
    {
        // aceitar apenas id de usuário para reduzir consultas
        $st = $this->pdo->prepare(
"SELECT r.role
             FROM users_roles ur
             INNER JOIN roles r ON r.id = ur.id_role
             WHERE ur.id_user = :id
               AND (ur.status = 'ACTIVE' OR ur.status IS NULL)
               AND (r.status  = 'ACTIVE' OR r.status  IS NULL)"
        );
        $st->bindParam(':id', $id);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];
    }

    /**
     * Define uma nova senha para o usuário.
     * Recebe a senha em texto plano, gera o hash (Argon2id) e atualiza no DB.
     *
     * @param int $userId        ID do usuário (tabela users)
     * @param string $plainPassword Senha em texto plano
     */
    public function setPassword(int $userId, string $plainPassword, ?array $opts = null): void
    {
        // Opções de hash (padrões do PHP, sobrescrevíveis via $opts)
        $opts = $opts ?? [
            'memory_cost' => PASSWORD_ARGON2_DEFAULT_MEMORY_COST,
            'time_cost'   => PASSWORD_ARGON2_DEFAULT_TIME_COST,
            'threads'     => PASSWORD_ARGON2_DEFAULT_THREADS,
        ];

        // Gerar hash seguro (Argon2id)
        $hash = password_hash($plainPassword, PASSWORD_ARGON2ID, $opts);
        if ($hash === false) {
            throw new \RuntimeException('Falha ao gerar hash da senha.');
        }

        // Atualizar a coluna password na tabela users
        $st = $this->pdo->prepare("UPDATE users SET password = :hash WHERE id = :id");
        $st->bindParam(':hash', $hash);
        $st->bindParam(':id', $userId, \PDO::PARAM_INT);
        $st->execute();

        // Opcional: conferir se algum registro foi afetado
        if ($st->rowCount() === 0) {
            // Nenhuma linha alterada (id inexistente?) — levantar exceção para o chamador tratar
            throw new \RuntimeException('Usuário não encontrado para atualização de senha.');
        }
    }


    
}
