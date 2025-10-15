<?php

namespace Battuta\Api\Domain\project\Contracts;

use Battuta\Api\Domain\project\Project;

interface ProjectRepository
{
    /** Lista todos os projetos. @return Project[] */
    public function findAll(): array;

    /** Busca por UUID. */
    public function findByUuid(string $uuid): ?Project;

    /** Busca projeto por identificador (id ou uuid). */
    public function findByIdentifier(string $identifier): ?Project;

    /** Lista por status do enum. @return Project[] */
    public function findByStatus(string $status): array;

    /** Persiste o agregado (insert ou update seletivo). */
    public function save(Project $project): void;
}