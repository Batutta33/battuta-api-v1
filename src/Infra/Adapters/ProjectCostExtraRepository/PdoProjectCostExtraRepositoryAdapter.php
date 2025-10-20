<?php
// Adapter PDO para ProjectCostExtraRepository.

namespace Battuta\Api\Infra\Adapters\ProjectCostExtraRepository;

use PDO;
use Battuta\Api\Domain\Project\Contracts\ProjectCostExtraRepository;
use Battuta\Api\Domain\Project\ProjectCostExtra;

final class PdoProjectCostExtraRepositoryAdapter implements ProjectCostExtraRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo) {}

    public function listByManuseio(int $manuseioId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_revenda, id_kit, id_manuseio, type, name, cost, registered_at, updated_at
             FROM project_cost_extra WHERE id_manuseio = :manuseio_id ORDER BY registered_at DESC"
        );
        $st->bindParam(':manuseio_id', $manuseioId, PDO::PARAM_INT);
        $st->execute();
        
        $result = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    public function listAll(): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_revenda, id_kit, id_manuseio, type, name, cost, registered_at, updated_at
             FROM project_cost_extra ORDER BY registered_at DESC"
        );
        $st->execute();
        
        $result = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    public function findById(int $id): ?ProjectCostExtra
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_revenda, id_kit, id_manuseio, type, name, cost, registered_at, updated_at
             FROM project_cost_extra WHERE id = :id LIMIT 1"
        );
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    public function save(ProjectCostExtra $projectCostExtra): void
    {
        $projectCostExtra->id() === null ? $this->insert($projectCostExtra) : $this->update($projectCostExtra);
    }

    public function deleteById(int $id): void
    {
        $st = $this->pdo->prepare("DELETE FROM project_cost_extra WHERE id = :id");
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        unset($this->snapshots[$id]);
    }

    private function hydrate(array $r): ProjectCostExtra
    {
        $aggregate = ProjectCostExtra::rehydrate(
            (int)$r['id'], 
            $r['id_revenda'] ? (int)$r['id_revenda'] : null,
            $r['id_kit'] ? (int)$r['id_kit'] : null,
            $r['id_manuseio'] ? (int)$r['id_manuseio'] : null, 
            $r['type'],
            $r['name'], 
            (float)$r['cost'], 
            $r['registered_at'], 
            $r['updated_at']
        );
        $this->snapshots[$aggregate->id()] = $this->extractData($aggregate);
        return $aggregate;
    }

    private function insert(ProjectCostExtra $projectCostExtra): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO project_cost_extra (id_revenda, id_kit, id_manuseio, type, name, cost, registered_at, updated_at)
             VALUES (:id_revenda, :id_kit, :id_manuseio, :type, :name, :cost, :registered_at, :updated_at)"
        );
        $st->execute($this->extractData($projectCostExtra));
    }

    private function update(ProjectCostExtra $projectCostExtra): void
    {
        $id = $projectCostExtra->id();
        $currentData = $this->extractData($projectCostExtra);
        $snapshot = $this->snapshots[$id] ?? [];
        
        $changes = array_filter($currentData, fn($value, $field) => !isset($snapshot[$field]) || $snapshot[$field] !== $value, ARRAY_FILTER_USE_BOTH);
        
        if (empty($changes)) return;
        
        $setParts = array_map(fn($field) => "$field = :$field", array_keys($changes));
        $sql = "UPDATE project_cost_extra SET " . implode(', ', $setParts) . " WHERE id = :id";
        $changes[':id'] = $id;
        
        $st = $this->pdo->prepare($sql);
        $st->execute($changes);
        $this->snapshots[$id] = $currentData;
    }

    private function extractData(ProjectCostExtra $projectCostExtra): array
    {
        return [
            ':id_revenda' => $projectCostExtra->idRevenda(),
            ':id_kit' => $projectCostExtra->idKit(),
            ':id_manuseio' => $projectCostExtra->idManuseio(),
            ':type' => $projectCostExtra->type(),
            ':name' => $projectCostExtra->name(),
            ':cost' => $projectCostExtra->cost(),
            ':registered_at' => $projectCostExtra->registeredAt(),
            ':updated_at' => $projectCostExtra->updatedAt()
        ];
    }
}