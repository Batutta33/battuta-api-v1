<?php
// Adapter PDO para ProjectLogisticaRepository.

namespace Battuta\Api\Infra\Adapters\ProjectLogisticaRepository;

use PDO;
use Battuta\Api\Domain\Project\Contracts\ProjectLogisticaRepository;
use Battuta\Api\Domain\Project\ProjectLogistica;

final class PdoProjectLogisticaRepositoryAdapter implements ProjectLogisticaRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo) {}

    public function listByKit(int $kitId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, description, origin_city, origin_state, destination_city, destination_state, cargo_description, cargo_height, cargo_width, cargo_depth, cargo_weight, cost_freight, selling_freight, markup_percent, unitary_result, total_result, result_cm, status, registered_at, updated_at
             FROM project_logistica WHERE id_kit = :kit_id ORDER BY registered_at DESC"
        );
        $st->bindParam(':kit_id', $kitId, PDO::PARAM_INT);
        $st->execute();
        
        $result = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    public function findById(int $id): ?ProjectLogistica
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, description, origin_city, origin_state, destination_city, destination_state, cargo_description, cargo_height, cargo_width, cargo_depth, cargo_weight, cost_freight, selling_freight, markup_percent, unitary_result, total_result, result_cm, status, registered_at, updated_at
             FROM project_logistica WHERE id = :id LIMIT 1"
        );
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    public function save(ProjectLogistica $projectLogistica): void
    {
        $projectLogistica->id() === null ? $this->insert($projectLogistica) : $this->update($projectLogistica);
    }

    public function deleteById(int $id): void
    {
        $st = $this->pdo->prepare("DELETE FROM project_logistica WHERE id = :id");
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        unset($this->snapshots[$id]);
    }

    private function hydrate(array $r): ProjectLogistica
    {
        $aggregate = ProjectLogistica::rehydrate(
            (int)$r['id'],
            $r['id_project'] ? (int)$r['id_project'] : null,
            $r['id_kit'] ? (int)$r['id_kit'] : null,
            $r['description'],
            $r['origin_city'],
            $r['origin_state'],
            $r['destination_city'],
            $r['destination_state'],
            $r['cargo_description'],
            $r['cargo_height'] ? (float)$r['cargo_height'] : null,
            $r['cargo_width'] ? (float)$r['cargo_width'] : null,
            $r['cargo_depth'] ? (float)$r['cargo_depth'] : null,
            $r['cargo_weight'] ? (float)$r['cargo_weight'] : null,
            $r['cost_freight'] ? (float)$r['cost_freight'] : null,
            $r['selling_freight'] ? (float)$r['selling_freight'] : null,
            $r['markup_percent'] ? (float)$r['markup_percent'] : null,
            $r['unitary_result'] ? (float)$r['unitary_result'] : null,
            $r['total_result'] ? (float)$r['total_result'] : null,
            $r['result_cm'] ? (float)$r['result_cm'] : null,
            $r['status'],
            $r['registered_at'],
            $r['updated_at']
        );
        $this->snapshots[$aggregate->id()] = $this->extractData($aggregate);
        return $aggregate;
    }

    private function insert(ProjectLogistica $projectLogistica): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO project_logistica (id_project, id_kit, description, origin_city, origin_state, destination_city, destination_state, cargo_description, cargo_height, cargo_width, cargo_depth, cargo_weight, cost_freight, selling_freight, markup_percent, unitary_result, total_result, result_cm, status, registered_at, updated_at)
             VALUES (:id_project, :id_kit, :description, :origin_city, :origin_state, :destination_city, :destination_state, :cargo_description, :cargo_height, :cargo_width, :cargo_depth, :cargo_weight, :cost_freight, :selling_freight, :markup_percent, :unitary_result, :total_result, :result_cm, :status, :registered_at, :updated_at)"
        );
        $st->execute($this->extractData($projectLogistica));
    }

    private function update(ProjectLogistica $projectLogistica): void
    {
        $id = $projectLogistica->id();
        $currentData = $this->extractData($projectLogistica);
        $snapshot = $this->snapshots[$id] ?? [];
        
        $changes = array_filter($currentData, fn($value, $field) => !isset($snapshot[$field]) || $snapshot[$field] !== $value, ARRAY_FILTER_USE_BOTH);
        
        if (empty($changes)) return;
        
        $setParts = array_map(fn($field) => "$field = :$field", array_keys($changes));
        $sql = "UPDATE project_logistica SET " . implode(', ', $setParts) . " WHERE id = :id";
        $changes[':id'] = $id;
        
        $st = $this->pdo->prepare($sql);
        $st->execute($changes);
        $this->snapshots[$id] = $currentData;
    }

    private function extractData(ProjectLogistica $projectLogistica): array
    {
        return [
            ':id_project' => $projectLogistica->idProject(),
            ':id_kit' => $projectLogistica->idKit(),
            ':description' => $projectLogistica->description(),
            ':origin_city' => $projectLogistica->originCity(),
            ':origin_state' => $projectLogistica->originState(),
            ':destination_city' => $projectLogistica->destinationCity(),
            ':destination_state' => $projectLogistica->destinationState(),
            ':cargo_description' => $projectLogistica->cargoDescription(),
            ':cargo_height' => $projectLogistica->cargoHeight(),
            ':cargo_width' => $projectLogistica->cargoWidth(),
            ':cargo_depth' => $projectLogistica->cargoDepth(),
            ':cargo_weight' => $projectLogistica->cargoWeight(),
            ':cost_freight' => $projectLogistica->costFreight(),
            ':selling_freight' => $projectLogistica->sellingFreight(),
            ':markup_percent' => $projectLogistica->markupPercent(),
            ':unitary_result' => $projectLogistica->resultUnitary(),
            ':total_result' => $projectLogistica->resultTotal(),
            ':result_cm' => $projectLogistica->resultCm(),
            ':status' => $projectLogistica->status(),
            ':registered_at' => $projectLogistica->registeredAt(),
            ':updated_at' => $projectLogistica->updatedAt()
        ];
    }
}