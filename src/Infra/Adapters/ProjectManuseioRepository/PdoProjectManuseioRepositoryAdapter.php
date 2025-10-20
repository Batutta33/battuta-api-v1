<?php
// Adapter PDO para ProjectManuseioRepository.

namespace Battuta\Api\Infra\Adapters\ProjectManuseioRepository;

use PDO;
use Battuta\Api\Domain\Project\Contracts\ProjectManuseioRepository;
use Battuta\Api\Domain\Project\ProjectManuseio;

final class PdoProjectManuseioRepositoryAdapter implements ProjectManuseioRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo) {}

    public function listByProject(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, description, quantity, cost_labour, cost_unitary, cost_extra, cost_total, selling_unitary, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_manuseio WHERE id_project = :project_id ORDER BY registered_at DESC"
        );
        $st->bindParam(':project_id', $projectId, PDO::PARAM_INT);
        $st->execute();
        
        $result = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    public function findById(int $id): ?ProjectManuseio
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, description, quantity, cost_labour, cost_unitary, cost_extra, cost_total, selling_unitary, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_manuseio WHERE id = :id LIMIT 1"
        );
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    public function save(ProjectManuseio $projectManuseio): void
    {
        $projectManuseio->id() === null ? $this->insert($projectManuseio) : $this->update($projectManuseio);
    }

    public function deleteById(int $id): void
    {
        $st = $this->pdo->prepare("DELETE FROM project_manuseio WHERE id = :id");
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        unset($this->snapshots[$id]);
    }

    private function hydrate(array $r): ProjectManuseio
    {
        $aggregate = ProjectManuseio::rehydrate(
            (int)$r['id'], 
            $r['id_project'] ? (int)$r['id_project'] : null, 
            $r['id_kit'] ? (int)$r['id_kit'] : null, 
            $r['description'], 
            $r['quantity'] ? (int)$r['quantity'] : null,
            $r['cost_labour'] ? (float)$r['cost_labour'] : null, 
            $r['cost_unitary'] ? (float)$r['cost_unitary'] : null, 
            $r['cost_extra'] ? (float)$r['cost_extra'] : null, 
            $r['cost_total'] ? (float)$r['cost_total'] : null,
            $r['selling_unitary'] ? (float)$r['selling_unitary'] : null, 
            $r['selling_total'] ? (float)$r['selling_total'] : null, 
            $r['result_unitary'] ? (float)$r['result_unitary'] : null,
            $r['result_total'] ? (float)$r['result_total'] : null, 
            $r['result_cm'] ? (float)$r['result_cm'] : null, 
            $r['status'], 
            $r['registered_at'], 
            $r['updated_at']
        );
        $this->snapshots[$aggregate->id()] = $this->extractData($aggregate);
        return $aggregate;
    }

    private function insert(ProjectManuseio $projectManuseio): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO project_manuseio (id_project, id_kit, description, quantity, cost_labour, cost_unitary, cost_extra, cost_total, selling_unitary, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at)
             VALUES (:id_project, :id_kit, :description, :quantity, :cost_labour, :cost_unitary, :cost_extra, :cost_total, :selling_unitary, :selling_total, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
        );
        $st->execute($this->extractData($projectManuseio));
    }

    private function update(ProjectManuseio $projectManuseio): void
    {
        $id = $projectManuseio->id();
        $currentData = $this->extractData($projectManuseio);
        $snapshot = $this->snapshots[$id] ?? [];
        
        $changes = array_filter($currentData, fn($value, $field) => !isset($snapshot[$field]) || $snapshot[$field] !== $value, ARRAY_FILTER_USE_BOTH);
        
        if (empty($changes)) return;
        
        $setParts = array_map(fn($field) => "$field = :$field", array_keys($changes));
        $sql = "UPDATE project_manuseio SET " . implode(', ', $setParts) . " WHERE id = :id";
        $changes[':id'] = $id;
        
        $st = $this->pdo->prepare($sql);
        $st->execute($changes);
        $this->snapshots[$id] = $currentData;
    }

    private function extractData(ProjectManuseio $projectManuseio): array
    {
        return [
            ':id_project' => $projectManuseio->idProject(),
            ':id_kit' => $projectManuseio->idKit(),
            ':description' => $projectManuseio->description(),
            ':quantity' => $projectManuseio->quantity(),
            ':cost_labour' => $projectManuseio->costLabour(),
            ':cost_unitary' => $projectManuseio->costUnitary(),
            ':cost_extra' => $projectManuseio->costExtra(),
            ':cost_total' => $projectManuseio->costTotal(),
            ':selling_unitary' => $projectManuseio->sellingUnitary(),
            ':selling_total' => $projectManuseio->sellingTotal(),
            ':result_unitary' => $projectManuseio->resultUnitary(),
            ':result_total' => $projectManuseio->resultTotal(),
            ':result_cm' => $projectManuseio->resultCm(),
            ':status' => $projectManuseio->status(),
            ':registered_at' => $projectManuseio->registeredAt(),
            ':updated_at' => $projectManuseio->updatedAt()
        ];
    }
}