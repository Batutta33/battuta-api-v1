<?php
namespace Battuta\Api\Infra\Adapters\ProjectRevendaRepository;

use PDO;
use Battuta\Api\Domain\Project\Contracts\ProjectRevendaRepository;
use Battuta\Api\Domain\Project\ProjectRevenda;

/**
 * Implementação de ProjectRevendaRepository com PDO.
 * - Hidrata ProjectRevenda
 * - Mantém snapshots para diffs seletivos
 * - CRUD conforme tabela `project_revenda`
 */
final class PdoProjectRevendaRepositoryAdapter implements ProjectRevendaRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo) {}

    /** Lista revendas de projeto por projeto. */
    public function listByProject(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, quantity, quantity_extra, cost_unitary, cost_freight_in, cost_freight_in_percent, cost_taxes, cost_extra, cost_total, selling_unitary, selling_freight_out, selling_freight_out_percent, selling_taxes, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_revenda 
             WHERE id_project = :project_id
             ORDER BY registered_at DESC"
        );
        $st->bindParam(':project_id', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    /** Busca revenda por identificador. */
    public function findById(int $id): ?ProjectRevenda
    {
        $st = $this->pdo->prepare(
            "SELECT id, id_project, id_kit, quantity, quantity_extra, cost_unitary, cost_freight_in, cost_freight_in_percent, cost_taxes, cost_extra, cost_total, selling_unitary, selling_freight_out, selling_freight_out_percent, selling_taxes, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at
             FROM project_revenda 
             WHERE id = :id 
             LIMIT 1"
        );
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    /** Persiste o agregado (insert ou update seletivo). */
    public function save(ProjectRevenda $projectRevenda): void
    {
        $id = $projectRevenda->getId();
        if ($id === null) {
            $this->insert($projectRevenda);
        } else {
            $this->update($projectRevenda);
        }
    }

    /** Remove revenda por ID. */
    public function deleteById(int $id): void
    {
        $st = $this->pdo->prepare("DELETE FROM project_revenda WHERE id = :id");
        $st->bindParam(':id', $id, PDO::PARAM_INT);
        $st->execute();
        // Remove snapshot se existir
        unset($this->snapshots[$id]);
    }

    /** Reidrata ProjectRevenda a partir de linha do banco. */
    private function hydrate(array $r): ProjectRevenda
    {
        $aggregate = ProjectRevenda::rehydrate(
            (int)$r['id'],
            (int)$r['id_project'],
            $r['id_kit'] ? (int)$r['id_kit'] : null,
            $r['quantity'] ? (int)$r['quantity'] : null,
            $r['quantity_extra'] ? (int)$r['quantity_extra'] : null,
            $r['cost_unitary'] ? (float)$r['cost_unitary'] : null,
            $r['cost_freight_in'] ? (float)$r['cost_freight_in'] : null,
            $r['cost_freight_in_percent'] ? (float)$r['cost_freight_in_percent'] : null,
            $r['cost_taxes'] ? (float)$r['cost_taxes'] : null,
            $r['cost_extra'] ? (float)$r['cost_extra'] : null,
            $r['cost_total'] ? (float)$r['cost_total'] : null,
            $r['selling_unitary'] ? (float)$r['selling_unitary'] : null,
            $r['selling_freight_out'] ? (float)$r['selling_freight_out'] : null,
            $r['selling_freight_out_percent'] ? (float)$r['selling_freight_out_percent'] : null,
            $r['selling_taxes'] ? (float)$r['selling_taxes'] : null,
            $r['selling_total'] ? (float)$r['selling_total'] : null,
            $r['result_unitary'] ? (float)$r['result_unitary'] : null,
            $r['result_total'] ? (float)$r['result_total'] : null,
            $r['result_cm'] ? (float)$r['result_cm'] : null,
            $r['status'],
            $r['registered_at'],
            $r['updated_at']
        );
        // Salva snapshot para diff posterior
        $this->snapshots[$aggregate->getId()] = $this->extractData($aggregate);
        return $aggregate;
    }

    /** Insere nova revenda. */
    private function insert(ProjectRevenda $projectRevenda): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO project_revenda (id_project, id_kit, quantity, quantity_extra, cost_unitary, cost_freight_in, cost_freight_in_percent, cost_taxes, cost_extra, cost_total, selling_unitary, selling_freight_out, selling_freight_out_percent, selling_taxes, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at)
             VALUES (:id_project, :id_kit, :quantity, :quantity_extra, :cost_unitary, :cost_freight_in, :cost_freight_in_percent, :cost_taxes, :cost_extra, :cost_total, :selling_unitary, :selling_freight_out, :selling_freight_out_percent, :selling_taxes, :selling_total, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
        );
        $data = $this->extractData($projectRevenda);
        $st->execute($data);
    }

    /** Atualiza revenda existente com diff seletivo. */
    private function update(ProjectRevenda $projectRevenda): void
    {
        $id = $projectRevenda->getId();
        $currentData = $this->extractData($projectRevenda);
        $snapshot = $this->snapshots[$id] ?? [];
        // Calcula diff
        $changes = [];
        foreach ($currentData as $field => $value) {
            if (!isset($snapshot[$field]) || $snapshot[$field] !== $value) {
                $changes[$field] = $value;
            }
        }
        if (empty($changes)) {
            return; // Nenhuma mudança
        }
        // Monta SQL dinâmico
        $setParts = [];
        foreach (array_keys($changes) as $field) {
            $setParts[] = "$field = :$field";
        }
        $sql = "UPDATE project_revenda SET " . implode(', ', $setParts) . " WHERE id = :id";
        $changes[':id'] = $id;
        $st = $this->pdo->prepare($sql);
        $st->execute($changes);
        // Atualiza snapshot
        $this->snapshots[$id] = $currentData;
    }

    /** Extrai dados do agregado para persistência. */
    private function extractData(ProjectRevenda $projectRevenda): array
    {
        return [
            ':id_project' => $projectRevenda->getIdProject(),
            ':id_kit' => $projectRevenda->getIdKit(),
            ':quantity' => $projectRevenda->getQuantity(),
            ':quantity_extra' => $projectRevenda->getQuantityExtra(),
            ':cost_unitary' => $projectRevenda->getCostUnitary(),
            ':cost_freight_in' => $projectRevenda->getCostFreightIn(),
            ':cost_freight_in_percent' => $projectRevenda->getCostFreightInPercent(),
            ':cost_taxes' => $projectRevenda->getCostTaxes(),
            ':cost_extra' => $projectRevenda->getCostExtra(),
            ':cost_total' => $projectRevenda->getCostTotal(),
            ':selling_unitary' => $projectRevenda->getSellingUnitary(),
            ':selling_freight_out' => $projectRevenda->getSellingFreightOut(),
            ':selling_freight_out_percent' => $projectRevenda->getSellingFreightOutPercent(),
            ':selling_taxes' => $projectRevenda->getSellingTaxes(),
            ':selling_total' => $projectRevenda->getSellingTotal(),
            ':result_unitary' => $projectRevenda->getResultUnitary(),
            ':result_total' => $projectRevenda->getResultTotal(),
            ':result_cm' => $projectRevenda->getResultCm(),
            ':status' => $projectRevenda->getStatus(),
            ':registered_at' => $projectRevenda->getRegisteredAt(),
            ':updated_at' => $projectRevenda->getUpdatedAt()
        ];
    }
}
