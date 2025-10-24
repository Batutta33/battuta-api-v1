<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectLogistics;

interface ProjectLogisticsRepository
{
    /** 
     * Lista logísticas por kit.
     * @param int $kitId ID do kit
     * @return ProjectLogistics[] 
     */
    public function listByKit(int $kitId): array;

    /** 
     * Busca logística por identificador.
     * @param int $id ID da logística
     * @return ProjectLogistics|null
     */
    public function findById(int $id): ?ProjectLogistics;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectLogistics $projectLogistics Agregado a ser persistido
     */
    public function save(ProjectLogistics $projectLogistics): void;

    /** 
     * Remove logística por ID.
     * @param int $id ID da logística
     */
    public function deleteById(int $id): void;
}
