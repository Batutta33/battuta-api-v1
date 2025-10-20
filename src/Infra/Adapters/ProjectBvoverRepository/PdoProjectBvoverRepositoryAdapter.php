<?php
// Adapter PDO para ProjectBvoverRepository.

namespace Battuta\Api\Infra\Adapters\ProjectBvoverRepository;

use PDO;
use Battuta\Api\Domain\Project\Contracts\ProjectBvoverRepository;
use Battuta\Api\Domain\Project\ProjectBvover;

final class PdoProjectBvoverRepositoryAdapter implements ProjectBvoverRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo) {}

    public function listByProject(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, product_name, product_details, quantity, cost_unitary, cost_bv_percent, cost_total, selling_over, selling_unitary, selling_retention_percent, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_bvover WHERE id_project = :project_id ORDER BY registered_at DESC"
        );
        $st->bindParam(':project_id', $projectId, PDO::PARAM_INT);
        $st->execute();
        
        $result = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    public function findById(int $id): ?ProjectBvover
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, product_name, product_details, quantity, cost_unitary, cost_bv_percent, cost_total, selling_over, selling_unitary, selling_retention_percent, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_bvover WHERE id = :id LIMIT 1"
        );
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    public function save(ProjectBvover $projectBvover): void
    {
        $projectBvover->id() === null ? $this->insert($projectBvover) : $this->update($projectBvover);
    }

    public function deleteById(int $id): void
    {
        $st = $this->pdo->prepare("DELETE FROM project_bvover WHERE id = :id");
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        unset($this->snapshots[$id]);
    }

    private function hydrate(array $r): ProjectBvover
    {
        $aggregate = ProjectBvover::rehydrate(
            isset($r['id']) ? (int)$r['id'] : null,
            isset($r['id_project']) ? (int)$r['id_project'] : null,
            isset($r['id_kit']) ? (int)$r['id_kit'] : null,
            $r['product_name'] ?? null,
            $r['product_details'] ?? null,
            isset($r['quantity']) ? (int)$r['quantity'] : null,
            isset($r['cost_unitary']) ? (float)$r['cost_unitary'] : null,
            isset($r['cost_bv_percent']) ? (float)$r['cost_bv_percent'] : null,
            isset($r['cost_total']) ? (float)$r['cost_total'] : null,
            isset($r['selling_over']) ? (float)$r['selling_over'] : null,
            isset($r['selling_unitary']) ? (float)$r['selling_unitary'] : null,
            isset($r['selling_retention_percent']) ? (float)$r['selling_retention_percent'] : null,
            isset($r['selling_total']) ? (float)$r['selling_total'] : null,
            isset($r['result_unitary']) ? (float)$r['result_unitary'] : null,
            isset($r['result_total']) ? (float)$r['result_total'] : null,
            isset($r['result_cm']) ? (float)$r['result_cm'] : null,
            $r['status'] ?? null,
            $r['registered_at'],
            $r['updated_at'] ?? null
        );
        $this->snapshots[$aggregate->id()] = $this->extractData($aggregate);
        return $aggregate;
    }

    private function insert(ProjectBvover $projectBvover): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO project_bvover (id_project, id_kit, product_name, product_details, quantity, cost_unitary, cost_bv_percent, cost_total, selling_over, selling_unitary, selling_retention_percent, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at)
             VALUES (:id_project, :id_kit, :product_name, :product_details, :quantity, :cost_unitary, :cost_bv_percent, :cost_total, :selling_over, :selling_unitary, :selling_retention_percent, :selling_total, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
        );
        $st->execute($this->extractData($projectBvover));
    }

    private function update(ProjectBvover $projectBvover): void
    {
        $id = $projectBvover->id();
        $currentData = $this->extractData($projectBvover);
        $snapshot = $this->snapshots[$id] ?? [];
        
        $changes = array_filter($currentData, fn($value, $field) => !isset($snapshot[$field]) || $snapshot[$field] !== $value, ARRAY_FILTER_USE_BOTH);
        
        if (empty($changes)) return;
        
        $setParts = array_map(fn($field) => "$field = :$field", array_keys($changes));
        $sql = "UPDATE project_bvover SET " . implode(', ', $setParts) . " WHERE id = :id";
        $changes[':id'] = $id;
        
        $st = $this->pdo->prepare($sql);
        $st->execute($changes);
        $this->snapshots[$id] = $currentData;
    }

    private function extractData(ProjectBvover $projectBvover): array
    {
        return [
            ':id_project' => $projectBvover->idProject(),
            ':id_kit' => $projectBvover->idKit(),
            ':product_name' => $projectBvover->productName(),
            ':product_details' => $projectBvover->productDetails(),
            ':quantity' => $projectBvover->quantity(),
            ':cost_unitary' => $projectBvover->costUnitary(),
            ':cost_bv_percent' => $projectBvover->costBvPercent(),
            ':cost_total' => $projectBvover->costTotal(),
            ':selling_over' => $projectBvover->sellingOver(),
            ':selling_unitary' => $projectBvover->sellingUnitary(),
            ':selling_retention_percent' => $projectBvover->sellingRetentionPercent(),
            ':selling_total' => $projectBvover->sellingTotal(),
            ':result_unitary' => $projectBvover->resultUnitary(),
            ':result_total' => $projectBvover->resultTotal(),
            ':result_cm' => $projectBvover->resultCm(),
            ':status' => $projectBvover->status(),
            ':registered_at' => $projectBvover->registeredAt(),
            ':updated_at' => $projectBvover->updatedAt()
        ];
    }
}