<?php

namespace Battuta\Api\Domain\Project\Contracts;

use Battuta\Api\Domain\Project\Model\ProjectRevenda;

interface ProjectRevendaRepository
{
    /** 
     * Lista revendas de projeto por projeto.
     * @param int $projectId ID do projeto
     * @return ProjectRevenda[] 
     */
    public function listByProject(int $projectId): array;

    /** 
     * Busca revenda por identificador.
     * @param int $id ID da revenda
     * @return ProjectRevenda|null
     */
    public function findById(int $id): ?ProjectRevenda;

    /** 
     * Persiste o agregado (insert ou update seletivo).
     * @param ProjectRevenda $projectRevenda Agregado a ser persistido
     */
    public function save(ProjectRevenda $projectRevenda): void;

    /** 
     * Remove revenda por ID.
     * @param int $id ID da revenda
     */
    public function deleteById(int $id): void;
}