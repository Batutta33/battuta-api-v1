<?php
namespace Contabipro\ApiV1\Contracts\User;
use Contabipro\ApiV1\Application\DTO\UserData;

interface UserRepository
{
    /** Busca usuário por username (email ou telefone) */
    public function findByUsername(string $username): ?UserData;

    /** Busca usuário por identificador (id ou uuid) */
    public function findByIdentifier(string $identifier): ?UserData;

    /** Retorna lista de empresas (CompanyData[]) a partir do id do usuário */
    public function getCompaniesById(string $id): array;

    /** Retorna lista de roles (array de strings) a partir do id do usuário */
    public function getRolesById(string $id): array;

    /** Define uma nova senha (recebe a senha em texto plano, faz o hash e salva).
     *  $opts segue o formato do password_hash Argon2id (memory_cost, time_cost, threads) e é opcional.
     */
    public function setPassword(int $userId, string $plainPassword, ?array $opts = null): void;
}