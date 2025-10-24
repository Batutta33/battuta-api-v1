<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectLogistcs;

interface ProjectLogistcsRepository
{
    /** 
     * Lista logísticas por kit.
     * @param int $kitId ID do kit
     * @return ProjectLogistcs[] 
     */
    public function listByKit(int $kitId): array;

    /** 
     * Busca logística por identificador.
     * @param int $id ID da logística
     * @return ProjectLogistcs|null
     */
    public function findById(int $id): ?ProjectLogistcs;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectLogistcs $projectLogistcs Agregado a ser persistido
     */
    public function save(ProjectLogistcs $projectLogistcs): void;

    /** 
     * Remove logística por ID.
     * @param int $id ID da logística
     */
    public function deleteById(int $id): void;
}
