<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectManuseio;

interface ProjectManuseioRepository
{
    /** 
     * Lista manuseios de projeto por projeto.
     * @param int $projectId ID do projeto
     * @return ProjectManuseio[] 
     */
    public function listByProject(int $projectId): array;

    /** 
     * Busca manuseio por identificador.
     * @param int $id ID do manuseio
     * @return ProjectManuseio|null
     */
    public function findById(int $id): ?ProjectManuseio;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectManuseio $projectManuseio Agregado a ser persistido
     */
    public function save(ProjectManuseio $projectManuseio): void;

    /** 
     * Remove manuseio por ID.
     * @param int $id ID do manuseio
     */
    public function deleteById(int $id): void;
}