<?php

namespace Battuta\Api\Infra\Adapters\RoleRepository;

use PDO;
use Battuta\Api\Domain\Role\Contracts\RoleRepository;
use Battuta\Api\Domain\Role\RoleDefinition;

final class PdoRoleRepositoryAdapter implements RoleRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Lista todas as roles do sistema.
     * Retorna apenas colunas necessárias, ordenadas por código.
     *
     * @return RoleDefinition[]
     */
    public function findAll(): array
    {
        $st = $this->pdo->prepare(
            "SELECT role, `group`, description, status FROM roles ORDER BY role ASC"
        );
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $result[] = RoleDefinition::from(
                $r['role'] ?? '',
                $r['description'] ?? null,
                $r['status'] ?? 'ACTIVE',
                $r['group'] ?? null
            );
        }
        return $result;
    }
}