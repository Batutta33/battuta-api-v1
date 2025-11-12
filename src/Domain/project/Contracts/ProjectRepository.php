<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Project;
use Battuta\Api\Domain\Project\DTO\ProjectFilter;

interface ProjectRepository
{
    /** 
     * Lista projetos com filtros opcionais.
     * @param ProjectFilter|null $filter Critérios de busca
     * @return Project[] 
     */
    public function list(?ProjectFilter $filter = null): array;

    /** 
     * Busca projeto por identificador (id ou uuid).
     * @param string $identifier ID numérico ou UUID
     * @return Project|null
     */
    public function findByIdentifier(string $identifier): ?Project;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param Project $project Agregado a ser persistido
     */
    public function save(Project $project): void;
}