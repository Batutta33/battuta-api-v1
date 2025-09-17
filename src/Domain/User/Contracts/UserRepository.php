<?php
namespace Battuta\Api\Domain\User\Contracts;
use Battuta\Api\Domain\User\User;

interface UserRepository
{
    /** Busca usuário por username (email ou telefone) */
    public function findByUsername(string $username): ?User;

    /** Busca usuário por identificador (id ou uuid) */
    public function findByIdentifier(string $identifier): ?User;

    /** Busca usuário por identificador (id ou uuid) */
    public function save(User $user): void;
}