<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectHandling;

interface ProjectHandlingRepository
{
    /** 
     * Lista listHandling de projeto por projeto.
     * @param int $projectId ID do projeto
     * @return ProjectHandling[] 
     */
    public function listByProject(int $projectId): array;

    /** 
     * Busca handling por identificador.
     * @param int $id ID do handling
     * @return ProjectHandling|null
     */
    public function findById(int $id): ?ProjectHandling;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectHandling $projectHandling Agregado a ser persistido
     */
    public function save(ProjectHandling $projectHandling): void;

    /** 
     * Remove handling por ID.
     * @param int $id ID do handling
     */
    public function deleteById(int $id): void;
}
