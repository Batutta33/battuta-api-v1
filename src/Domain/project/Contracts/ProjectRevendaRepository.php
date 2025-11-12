<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectResale;

interface ProjectResaleRepository
{
    /** 
     * Lista listResale de projeto por projeto.
     * @param int $projectId ID do projeto
     * @return ProjectResale[] 
     */
    public function listByProject(int $projectId): array;

    /** 
     * Busca resale por identificador.
     * @param int $id ID da resale
     * @return ProjectResale|null
     */
    public function findById(int $id): ?ProjectResale;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectResale $projectResale Agregado a ser persistido
     */
    public function save(ProjectResale $projectResale): void;

    /** 
     * Remove resale por ID.
     * @param int $id ID da resale
     */
    public function deleteById(int $id): void;
}
