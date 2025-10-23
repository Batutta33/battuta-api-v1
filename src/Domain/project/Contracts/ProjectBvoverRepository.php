<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectBvover;

interface ProjectBvoverRepository
{
    /** 
     * Lista bvovers de projeto por projeto.
     * @param int $projectId ID do projeto
     * @return ProjectBvover[] 
     */
    public function listByProject(int $projectId): array;

    /** 
     * Busca bvover por identificador.
     * @param int $id ID do bvover
     * @return ProjectBvover|null
     */
    public function findById(int $id): ?ProjectBvover;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectBvover $projectBvover Agregado a ser persistido
     */
    public function save(ProjectBvover $projectBvover): void;

    /** 
     * Remove bvover por ID.
     * @param int $id ID do bvover
     */
    public function deleteById(int $id): void;
}