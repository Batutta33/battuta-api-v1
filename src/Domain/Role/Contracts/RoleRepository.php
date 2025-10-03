<?php
namespace Battuta\Api\Domain\Role\Contracts;

use Battuta\Api\Domain\Role\RoleDefinition;

interface RoleRepository
{
    /** Lista todas as roles do sistema */
    public function findAll(): array; // RoleDefinition[]
}