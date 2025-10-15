<?php
// Adapter PDO para ProjectRepository.
//
// Responsável por hidratar o agregado Project a partir do schema `projects`,
// manter snapshots in-memory e executar inserts/updates seletivos por diff.
// Segue o padrão do PdoUserRepositoryAdapter.

namespace Battuta\Api\Infra\Adapters\ProjectRepository;

use PDO;
use Battuta\Api\Domain\project\Contracts\ProjectRepository;
use Battuta\Api\Domain\project\Project;
use Battuta\Api\Domain\project\VO\Uuid as ProjectUuid;
use Battuta\Api\Domain\project\VO\Name as ProjectName;
use Battuta\Api\Domain\project\VO\Description as ProjectDescription;
use Battuta\Api\Domain\project\VO\Status as ProjectStatus;

/**
 * Implementação de ProjectRepository com PDO.
 * - Hidrata Project com VOs
 * - Mantém snapshots para difs seletivos
 * - CRUD conforme tabela `projects`
 */
final class PdoProjectRepositoryAdapter implements ProjectRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Lista todos os projetos.
     * @return Project[]
     */
    public function findAll(): array
    {
        $st = $this->pdo->prepare(
            "SELECT p.id, p.uuid, p.id_customer, p.name, p.description, p.status, p.registered_at, p.updated_at FROM projects p"
        );
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    /** Busca projeto por UUID. */
    public function findByUuid(string $uuid): ?Project
    {
        $st = $this->pdo->prepare(
            "SELECT p.id, p.uuid, p.id_customer, p.name, p.description, p.status, p.registered_at, p.updated_at
             FROM projects p
             WHERE p.uuid = :uuid
             LIMIT 1"
        );
        $st->bindValue(':uuid', $uuid, PDO::PARAM_STR);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    /** Busca projeto por identificador (id ou uuid). */
    public function findByIdentifier(string $identifier): ?Project
    {
        $st = $this->pdo->prepare(
            "SELECT p.id, p.uuid, p.id_customer, p.name, p.description, p.status, p.registered_at, p.updated_at
             FROM projects p
             WHERE (p.id = :identifier_id OR p.uuid = :identifier_uuid)
             LIMIT 1"
        );
        $st->bindParam(':identifier_id', $identifier, PDO::PARAM_STR);
        $st->bindParam(':identifier_uuid', $identifier, PDO::PARAM_STR);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Lista projetos por status do enum.
     * @return Project[]
     */
    public function findByStatus(string $status): array
    {
        $st = $this->pdo->prepare(
            "SELECT p.id, p.uuid, p.id_customer, p.name, p.description, p.status, p.registered_at, p.updated_at
             FROM projects p
             WHERE p.status = :status
             ORDER BY p.name ASC"
        );
        $st->bindValue(':status', $status, PDO::PARAM_STR);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    /**
     * Reidrata Project a partir de linha do banco.
     */
    private function hydrate(array $r): Project
    {
        $uuid = ProjectUuid::fromString($r['uuid']);
        $name = ProjectName::fromString($r['name']);
        $description = isset($r['description']) && $r['description'] !== null && $r['description'] !== ''
            ? ProjectDescription::fromString($r['description'])
            : null;
        $status = ProjectStatus::fromString($r['status'] ?? ProjectStatus::PENDING);

        $aggregate = Project::rehydrate(
            id: (int)$r['id'],
            uuid: $uuid,
            idCustomer: isset($r['id_customer']) ? (int)$r['id_customer'] : null,
            name: $name,
            description: $description,
            status: $status,
            registeredAt: $r['registered_at'],
            updatedAt: $r['updated_at'] ?? null
        );

        $this->storeSnapshot($aggregate);
        return $aggregate;
    }

    /** Armazena snapshot serializável do estado atual do agregado. */
    private function storeSnapshot(Project $p): void
    {
        $key = $this->snapshotKey($p);
        $this->snapshots[$key] = [
            'id' => $p->id(),
            'uuid' => $p->uuid()->value(),
            'id_customer' => $p->idCustomer(),
            'name' => $p->name()->value(),
            'description' => $p->description()?->value(),
            'status' => $p->status()->value(),
            'registered_at' => $p->registeredAt(),
            'updated_at' => $p->updatedAt(),
        ];
    }

    /** Chave do snapshot (id se existir, senão uuid). */
    private function snapshotKey(Project $p): string
    {
        return $p->id() ? 'id:' . $p->id() : 'uuid:' . $p->uuid()->value();
    }

    /** Obtém snapshot previamente armazenado (ou null). */
    private function getSnapshotFor(Project $p): ?array
    {
        $key = $this->snapshotKey($p);
        return $this->snapshots[$key] ?? null;
    }

    /** Inserção de novo projeto. */
    private function create(Project $p): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO projects (uuid, id_customer, name, description, status, registered_at, updated_at)
             VALUES (:uuid, :id_customer, :name, :description, :status, :registered_at, :updated_at)"
        );
        $now = date('Y-m-d H:i:s');
        $st->bindValue(':uuid', $p->uuid()->value(), PDO::PARAM_STR);
        if ($p->idCustomer() === null) {
            $st->bindValue(':id_customer', null, PDO::PARAM_NULL);
        } else {
            $st->bindValue(':id_customer', $p->idCustomer(), PDO::PARAM_INT);
        }
        $st->bindValue(':name', $p->name()->value(), PDO::PARAM_STR);
        $desc = $p->description()?->value();
        if ($desc === null) {
            $st->bindValue(':description', null, PDO::PARAM_NULL);
        } else {
            $st->bindValue(':description', $desc, PDO::PARAM_STR);
        }
        $st->bindValue(':status', $p->status()->value(), PDO::PARAM_STR);
        $st->bindValue(':registered_at', $p->registeredAt(), PDO::PARAM_STR);
        $st->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $st->execute();

        $id = (int)$this->pdo->lastInsertId();
        $this->snapshots['id:' . $id] = [
            'id' => $id,
            'uuid' => $p->uuid()->value(),
            'id_customer' => $p->idCustomer(),
            'name' => $p->name()->value(),
            'description' => $desc,
            'status' => $p->status()->value(),
            'registered_at' => $p->registeredAt(),
            'updated_at' => $now,
        ];
    }

    /** Update seletivo com base no diff de snapshot. */
    private function update(Project $p, ?array $snapshot): void
    {
        $id = (int)$p->id();
        $current = [
            'id_customer' => $p->idCustomer(),
            'name' => $p->name()->value(),
            'description' => $p->description()?->value(),
            'status' => $p->status()->value(),
        ];
        $changes = [];
        if ($snapshot === null) {
            $changes = array_keys($current);
        } else {
            foreach ($current as $field => $value) {
                if (($snapshot[$field] ?? null) !== $value) {
                    $changes[] = $field;
                }
            }
        }

        if (!empty($changes)) {
            $sets = [];
            $params = [];
            foreach ($changes as $f) {
                $sets[] = "$f = :$f";
                $params[":$f"] = $current[$f];
            }
            $params[':updated_at'] = date('Y-m-d H:i:s');
            $sql = 'UPDATE projects SET ' . implode(', ', $sets) . ', updated_at = :updated_at WHERE id = :id';
            $st = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) {
                if (($k === ':description' || $k === ':id_customer') && $v === null) {
                    $st->bindValue($k, null, PDO::PARAM_NULL);
                } else {
                    $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
                }
            }
            $st->bindValue(':id', $id, PDO::PARAM_INT);
            $st->execute();
        }

        $this->snapshots['id:' . $id] = array_merge($snapshot ?? [], $current, [
            'id' => $id,
            'uuid' => $p->uuid()->value(),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Decide entre insert ou update seletivo. */
    public function save(Project $project): void
    {
        $snapshot = $this->getSnapshotFor($project);
        if ($project->id() === null) {
            $this->create($project);
            return;
        }
        $this->update($project, $snapshot);
    }
}