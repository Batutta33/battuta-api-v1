<?php
// Adapter PDO para ProjectKitRepository.

namespace Battuta\Api\Infra\Adapters\ProjectKitRepository;

use PDO;
use Battuta\Api\Domain\Project\Contracts\ProjectKitRepository;
use Battuta\Api\Domain\Project\ProjectKit;

final class PdoProjectKitRepositoryAdapter implements ProjectKitRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo) {}

    public function listByProject(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, name, quantity, cost, cost_extra, cost_total, selling, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_kit WHERE id_project = :project_id ORDER BY registered_at DESC"
        );
        $st->bindParam(':project_id', $projectId, PDO::PARAM_INT);
        $st->execute();
        
        $result = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    public function findById(int $id): ?ProjectKit
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, name, quantity, cost, cost_extra, cost_total, selling, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_kit WHERE id = :id LIMIT 1"
        );
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    public function save(ProjectKit $projectKit): void
    {
        $projectKit->id() === null ? $this->insert($projectKit) : $this->update($projectKit);
    }

    public function deleteById(int $id): void
    {
        $st = $this->pdo->prepare("DELETE FROM project_kit WHERE id = :id");
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        unset($this->snapshots[$id]);
    }

    private function hydrate(array $r): ProjectKit
    {
        $aggregate = ProjectKit::rehydrate(
            $r['id'] ? (int)$r['id'] : null,
            $r['id_project'] ? (int)$r['id_project'] : null,
            $r['id_kit'] ? (int)$r['id_kit'] : null,
            $r['name'],
            $r['quantity'] ? (int)$r['quantity'] : null,
            $r['cost'] ? (float)$r['cost'] : null,
            $r['cost_extra'] ? (float)$r['cost_extra'] : null,
            $r['cost_total'] ? (float)$r['cost_total'] : null,
            $r['selling'] ? (float)$r['selling'] : null,
            $r['result_unitary'] ? (float)$r['result_unitary'] : null,
            $r['result_total'] ? (float)$r['result_total'] : null,
            $r['result_cm'] ? (float)$r['result_cm'] : null,
            $r['status'],
            $r['registered_at'],
            $r['updated_at']
        );
        
        if ($aggregate->id()) {
            $this->snapshots[$aggregate->id()] = $this->extractData($aggregate);
        }
        
        return $aggregate;
    }

    private function insert(ProjectKit $projectKit): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO project_kit (id_project, id_kit, name, quantity, cost, cost_extra, cost_total, selling, result_unitary, result_total, result_cm, status, registered_at, updated_at)
             VALUES (:id_project, :id_kit, :name, :quantity, :cost, :cost_extra, :cost_total, :selling, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
        );
        $st->execute($this->extractData($projectKit));
    }

    private function update(ProjectKit $projectKit): void
    {
        $id = $projectKit->id();
        $currentData = $this->extractData($projectKit);
        $snapshot = $this->snapshots[$id] ?? [];
        
        $changes = array_filter($currentData, fn($value, $field) => !isset($snapshot[$field]) || $snapshot[$field] !== $value, ARRAY_FILTER_USE_BOTH);
        
        if (empty($changes)) return;
        
        $setParts = array_map(fn($field) => "$field = :$field", array_keys($changes));
        $sql = "UPDATE project_kit SET " . implode(', ', $setParts) . " WHERE id = :id";
        $changes[':id'] = $id;
        
        $st = $this->pdo->prepare($sql);
        $st->execute($changes);
        $this->snapshots[$id] = $currentData;
    }

    private function extractData(ProjectKit $projectKit): array
    {
        return [
            ':id_project' => $projectKit->idProject(),
            ':id_kit' => $projectKit->idKit(),
            ':name' => $projectKit->name(),
            ':quantity' => $projectKit->quantity(),
            ':cost' => $projectKit->cost(),
            ':cost_extra' => $projectKit->costExtra(),
            ':cost_total' => $projectKit->costTotal(),
            ':selling' => $projectKit->selling(),
            ':result_unitary' => $projectKit->resultUnitary(),
            ':result_total' => $projectKit->resultTotal(),
            ':result_cm' => $projectKit->resultCm(),
            ':status' => $projectKit->status(),
            ':registered_at' => $projectKit->registeredAt(),
            ':updated_at' => $projectKit->updatedAt()
        ];
    }
}