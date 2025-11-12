<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectCostExtra;

interface ProjectCostExtraRepository
{
    /** 
     * Lista custos extras por handling.
     * @param int $handlingId ID do handling
     * @return ProjectCostExtra[] 
     */
    public function listByHandling(int $handlingId): array;

    /** 
     * Lista todos os custos extras.
     * @return ProjectCostExtra[] 
     */
    public function listAll(): array;

    /** 
     * Busca custo extra por identificador.
     * @param int $id ID do custo extra
     * @return ProjectCostExtra|null
     */
    public function findById(int $id): ?ProjectCostExtra;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectCostExtra $projectCostExtra Agregado a ser persistido
     */
    public function save(ProjectCostExtra $projectCostExtra): void;

    /** 
     * Remove custo extra por ID.
     * @param int $id ID do custo extra
     */
    public function deleteById(int $id): void;
}
