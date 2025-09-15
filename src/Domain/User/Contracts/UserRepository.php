<?php
namespace Battuta\Api\Domain\User\Contracts;
use Battuta\Api\Application\User\DTO\UserData;

interface UserRepository
{
    /** Busca usuário por username (email ou telefone) */
    public function findByUsername(string $username): ?UserData;

    /** Busca usuário por identificador (id ou uuid) */
    public function findByIdentifier(string $identifier): ?UserData;
}