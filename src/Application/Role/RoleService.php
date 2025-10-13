<?php
namespace Battuta\Api\Application\Role;

use Battuta\Api\Domain\Role\Contracts\RoleRepository;

final class RoleService
{
    public function __construct(private RoleRepository $roles) {}

    /**
     * Lista todas as roles disponíveis no sistema.
     */
    public function listAll(): array
    {
        return $this->roles->findAll();
    }
}