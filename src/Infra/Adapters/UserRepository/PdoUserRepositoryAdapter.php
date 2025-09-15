<?php

namespace Battuta\Api\Infra\Adapters\UserRepository;

use PDO;
use Battuta\Api\Contracts\User\UserRepository;
use Battuta\Api\Application\DTO\UserData;
use Battuta\Api\Application\DTO\CompanyData;
use Battuta\Api\Application\Shared\Exception\ApplicationException;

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
            throw new ApplicationException('Conta inativa', 'Sua conta está desativada no momento. Entre em contato com o suporte.', 'user_inactive');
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
            throw new ApplicationException('Conta inativa', 'Sua conta está desativada no momento. Entre em contato com o suporte.', 'user_inactive');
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
}
