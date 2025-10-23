<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectKit;

interface ProjectKitRepository
{
    /** 
     * Lista kits de projeto por projeto.
     * @param int $projectId ID do projeto
     * @return ProjectKit[] 
     */
    public function listByProject(int $projectId): array;

    /** 
     * Busca kit por identificador.
     * @param int $id ID do kit
     * @return ProjectKit|null
     */
    public function findById(int $id): ?ProjectKit;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectKit $projectKit Agregado a ser persistido
     */
    public function save(ProjectKit $projectKit): void;

    /** 
     * Remove kit por ID.
     * @param int $id ID do kit
     */
    public function deleteById(int $id): void;
}