<?php
// Adapter PDO para ProjectRepository.
//
// Responsável por hidratar o agregado Project a partir do schema `projects`,
// manter snapshots in-memory e executar inserts/updates seletivos por diff.
// Segue o padrão do PdoUserRepositoryAdapter.

namespace Battuta\Api\Infra\Adapters\ProjectRepository;

use PDO;
use Battuta\Api\Domain\Project\Contracts\ProjectRepository;
use Battuta\Api\Domain\Project\Project;
use Battuta\Api\Domain\Project\DTO\ProjectFilter;
use Battuta\Api\Domain\Project\VO\Uuid as ProjectUuid;
use Battuta\Api\Domain\Project\VO\Name as ProjectName;
use Battuta\Api\Domain\Project\VO\Description as ProjectDescription;
use Battuta\Api\Domain\Project\VO\Status as ProjectStatus;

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
     * Lista projetos com filtros opcionais.
     * @param ProjectFilter|null $filter Critérios de busca
     * @return Project[]
     */
    public function list(?ProjectFilter $filter = null): array
    {
        $sql = "SELECT p.id, p.uuid, p.id_customer, p.name, p.description, p.status, p.registered_at, p.updated_at FROM projects p";
        $params = [];
        $conditions = [];

        if ($filter) {
            // Filtros por identificadores
            if ($filter->id !== null) {
                $conditions[] = "p.id = :id";
                $params[':id'] = $filter->id;
            }
            if ($filter->uuid !== null) {
                $conditions[] = "p.uuid = :uuid";
                $params[':uuid'] = $filter->uuid;
            }
            if ($filter->idCustomer !== null) {
                $conditions[] = "p.id_customer = :id_customer";
                $params[':id_customer'] = $filter->idCustomer;
            }

            // Filtros textuais
            if ($filter->name !== null) {
                $conditions[] = "p.name LIKE :name";
                $params[':name'] = '%' . $filter->name . '%';
            }
            if ($filter->description !== null) {
                $conditions[] = "p.description LIKE :description";
                $params[':description'] = '%' . $filter->description . '%';
            }
            if ($filter->search !== null) {
                $conditions[] = "(p.name LIKE :search OR p.description LIKE :search)";
                $params[':search'] = '%' . $filter->search . '%';
            }

            // Filtros de status
            if ($filter->status !== null) {
                $conditions[] = "p.status = :status";
                $params[':status'] = $filter->status;
            }
            if ($filter->statusIn !== null && !empty($filter->statusIn)) {
                $placeholders = [];
                foreach ($filter->statusIn as $i => $status) {
                    $key = ":status_in_$i";
                    $placeholders[] = $key;
                    $params[$key] = $status;
                }
                $conditions[] = "p.status IN (" . implode(',', $placeholders) . ")";
            }

            // Filtros de data
            if ($filter->registeredFrom !== null) {
                $conditions[] = "p.registered_at >= :registered_from";
                $params[':registered_from'] = $filter->registeredFrom;
            }
            if ($filter->registeredTo !== null) {
                $conditions[] = "p.registered_at <= :registered_to";
                $params[':registered_to'] = $filter->registeredTo;
            }
            if ($filter->updatedFrom !== null) {
                $conditions[] = "p.updated_at >= :updated_from";
                $params[':updated_from'] = $filter->updatedFrom;
            }
            if ($filter->updatedTo !== null) {
                $conditions[] = "p.updated_at <= :updated_to";
                $params[':updated_to'] = $filter->updatedTo;
            }

            // Filtros de listas
            if ($filter->idsIn !== null && !empty($filter->idsIn)) {
                $placeholders = [];
                foreach ($filter->idsIn as $i => $id) {
                    $key = ":id_in_$i";
                    $placeholders[] = $key;
                    $params[$key] = $id;
                }
                $conditions[] = "p.id IN (" . implode(',', $placeholders) . ")";
            }
            if ($filter->uuidsIn !== null && !empty($filter->uuidsIn)) {
                $placeholders = [];
                foreach ($filter->uuidsIn as $i => $uuid) {
                    $key = ":uuid_in_$i";
                    $placeholders[] = $key;
                    $params[$key] = $uuid;
                }
                $conditions[] = "p.uuid IN (" . implode(',', $placeholders) . ")";
            }
            if ($filter->customerIdsIn !== null && !empty($filter->customerIdsIn)) {
                $placeholders = [];
                foreach ($filter->customerIdsIn as $i => $customerId) {
                    $key = ":customer_id_in_$i";
                    $placeholders[] = $key;
                    $params[$key] = $customerId;
                }
                $conditions[] = "p.id_customer IN (" . implode(',', $placeholders) . ")";
            }

            // Filtro de projetos ativos
            if ($filter->activeOnly === true) {
                $conditions[] = "p.status != 'DELETED'";
            }
        }

        // Aplicar condições WHERE
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        // Aplicar ordenação
        if ($filter && $filter->orderBy !== null) {
            $sql .= " ORDER BY " . $filter->orderBy;
        } else {
            $sql .= " ORDER BY p.registered_at DESC";
        }

        // Aplicar paginação
        if ($filter && $filter->limit !== null) {
            $sql .= " LIMIT " . (int)$filter->limit;
            if ($filter->offset !== null) {
                $sql .= " OFFSET " . (int)$filter->offset;
            }
        }

        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $result[] = $this->hydrate($r);
        }
        return $result;
    }

    /** Busca projeto por identificador (id ou uuid). */
    public function findByIdentifier(string $identifier): ?Project
    {
        // Verificar se é UUID (formato) ou ID numérico
        if (is_numeric($identifier)) {
            $sql = "SELECT p.id, p.uuid, p.id_customer, p.name, p.description, p.status, p.registered_at, p.updated_at
                    FROM projects p
                    WHERE p.id = :id
                    LIMIT 1";
            $st = $this->pdo->prepare($sql);
            $st->bindValue(':id', (int)$identifier, PDO::PARAM_INT);
        } else {
            $sql = "SELECT p.id, p.uuid, p.id_customer, p.name, p.description, p.status, p.registered_at, p.updated_at
                    FROM projects p
                    WHERE p.uuid = :uuid
                    LIMIT 1";
            $st = $this->pdo->prepare($sql);
            $st->bindValue(':uuid', $identifier, PDO::PARAM_STR);
        }
        
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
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
            : ProjectDescription::fromString('');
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
        // Forçar update simples sem verificação de mudanças
        $id = (int)$p->id();
        
        $sql = 'UPDATE projects SET 
                    id_customer = :id_customer, 
                    name = :name, 
                    description = :description, 
                    status = :status, 
                    updated_at = :updated_at 
                WHERE id = :id';
        
        $st = $this->pdo->prepare($sql);
        
        // Bind cada parâmetro individualmente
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
        $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        
        $st->execute();

        // Atualizar snapshot
        $this->snapshots['id:' . $id] = [
            'id' => $id,
            'uuid' => $p->uuid()->value(),
            'id_customer' => $p->idCustomer(),
            'name' => $p->name()->value(),
            'description' => $desc,
            'status' => $p->status()->value(),
            'registered_at' => $p->registeredAt(),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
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