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
use Battuta\Api\Domain\Project\Model\ProjectKit;
use Battuta\Api\Domain\Project\Model\ProjectHandling;
use Battuta\Api\Domain\Project\Model\ProjectLogistcs;
use Battuta\Api\Domain\Project\Model\ProjectFreight;
use Battuta\Api\Domain\Project\Model\ProjectBvover;
use Battuta\Api\Domain\Project\Model\ProjectResale;
use Battuta\Api\Domain\Project\Model\ProjectCostExtra;

/**
 * Implementação de ProjectRepository com PDO.
 * - Hidrata Project com VOs
 * - Mantém snapshots para difs seletivos
 * - CRUD conforme tabela `projects`
 */
final class PdoProjectRepositoryAdapter implements ProjectRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo) {}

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
            $sql .= " ORDER BY " . $this->sanitizeOrderBy($filter->orderBy);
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

        $projectId = (int)$r['id'];
        // Carrega coleções do agregado
        $kits = $this->loadKits($projectId);
        $listHandling = $this->loadListHandling($projectId);
        $handlings = $this->loadHandlings($projectId);
        $listLogistcs = $this->loadlistLogistcs($projectId);
        $freights = $this->loadFreights($projectId);
        $bvovers = $this->loadBvovers($projectId);
        $listResale = $this->loadListResale($projectId);

        // IDs para custos extras
        $kitIds = array_values(array_filter(array_map(fn($k) => method_exists($k, 'id') ? $k->id() : null, $kits), fn($v) => $v !== null));
        $handlingIds = array_values(array_filter(array_map(fn($m) => method_exists($m, 'id') ? $m->id() : null, $listHandling), fn($v) => $v !== null));
        $resaleIds = array_values(array_filter(array_map(fn($r) => method_exists($r, 'getId') ? $r->getId() : (method_exists($r, 'id') ? $r->id() : null), $listResale), fn($v) => $v !== null));
        $extraCosts = $this->loadExtraCostsFor($kitIds, $handlingIds, $resaleIds);

        $aggregate = Project::rehydrate(
            id: $projectId,
            uuid: $uuid,
            idCustomer: isset($r['id_customer']) ? (int)$r['id_customer'] : null,
            name: $name,
            description: $description,
            status: $status,
            registeredAt: $r['registered_at'],
            updatedAt: $r['updated_at'] ?? null,
            kits: $kits,
            listHandling: $listHandling,
            listLogistcs: $listLogistcs,
            bvovers: $bvovers,
            listResale: $listResale,
            extraCosts: $extraCosts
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
            'kits' => $this->serializeCollection($p->kits()),
            'listHandling' => $this->serializeCollection($p->listHandling()),
            'listLogistcs' => $this->serializeCollection($p->listLogistcs()),
            'bvovers' => $this->serializeCollection($p->bvovers()),
            'listResale' => $this->serializeCollection($p->listResale()),
            'extraCosts' => $this->serializeCollection($p->extraCosts()),
        ];
    }

    /** Serializa uma coleção para o snapshot. */
    private function serializeCollection(array $collection): array
    {
        $result = [];
        foreach ($collection as $item) {
            if (method_exists($item, 'toArray')) {
                $result[] = $item->toArray();
            } else {
                // Fallback para objetos sem método toArray
                $result[] = $this->objectToArray($item);
            }
        }
        return $result;
    }

    /** Converte um objeto para array usando reflexão. */
    private function objectToArray($object): array
    {
        if (!is_object($object)) {
            return [];
        }

        $result = [];
        $reflection = new \ReflectionClass($object);

        // Obter propriedades públicas
        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $result[$property->getName()] = $property->getValue($object);
        }

        // Tentar obter dados através de métodos getter
        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $methodName = $method->getName();

            // Verificar se é um getter (sem parâmetros e começa com get/is/has)
            if (
                $method->getNumberOfParameters() === 0 &&
                (strpos($methodName, 'get') === 0 ||
                    strpos($methodName, 'is') === 0 ||
                    strpos($methodName, 'has') === 0 ||
                    // Incluir métodos específicos dos modelos
                    in_array($methodName, ['id', 'idProject', 'idKit', 'name', 'quantity', 'cost', 'status', 'registeredAt', 'updatedAt']))
            ) {

                $value = $method->invoke($object);
                // Converter nome do método para snake_case
                $key = $this->camelToSnake($methodName);
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /** Converte camelCase para snake_case. */
    private function camelToSnake(string $input): string
    {
        // Remove prefixos get/is/has
        $input = preg_replace('/^(get|is|has)/', '', $input);

        // Converte para snake_case
        return strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $input));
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

    /** Sanitiza ORDER BY para evitar injection; permite apenas colunas conhecidas e direções ASC/DESC. */
    private function sanitizeOrderBy(string $orderBy): string
    {
        $allowedColumns = ['id', 'uuid', 'id_customer', 'name', 'status', 'registered_at', 'updated_at'];
        $parts = preg_split('/\s+/', trim($orderBy));
        $col = $parts[0] ?? 'registered_at';
        $dir = strtoupper($parts[1] ?? 'DESC');
        if (!in_array($col, $allowedColumns, true)) {
            $col = 'registered_at';
        }
        if ($dir !== 'ASC' && $dir !== 'DESC') {
            $dir = 'DESC';
        }
        return 'p.' . $col . ' ' . $dir;
    }

    /** Utilitário: obtém valor de uma coluna com fallback de nomes alternativos. */
    private function col(array $row, string ...$names): mixed
    {
        foreach ($names as $n) {
            if (array_key_exists($n, $row)) {
                return $row[$n];
            }
        }
        return null;
    }

    /** Carrega kits do projeto. */
    private function loadKits(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM project_kit WHERE id_project = :pid ORDER BY registered_at ASC"
        );
        $st->bindValue(':pid', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectKit::rehydrate(
                $this->col($r, 'id'),
                $this->col($r, 'id_project'),
                $this->col($r, 'id_kit'),
                $this->col($r, 'name'),
                $this->col($r, 'quantity'),
                $this->col($r, 'cost'),
                $this->col($r, 'cost_extra'),
                $this->col($r, 'cost_total'),
                $this->col($r, 'selling'),
                $this->col($r, 'result_unitary'),
                $this->col($r, 'result_total'),
                $this->col($r, 'result_cm'),
                $this->col($r, 'status'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Carrega listHandling do projeto. */
    private function loadListHandling(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM project_handling WHERE id_project = :pid ORDER BY registered_at ASC"
        );
        $st->bindValue(':pid', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectHandling::rehydrate(
                $this->col($r, 'id'),
                $this->col($r, 'id_project'),
                $this->col($r, 'id_kit'),
                $this->col($r, 'description'),
                $this->col($r, 'quantity'),
                $this->col($r, 'cost_labour'),
                $this->col($r, 'cost_unitary'),
                $this->col($r, 'cost_extra'),
                $this->col($r, 'cost_total'),
                $this->col($r, 'selling_unitary'),
                $this->col($r, 'selling_total'),
                $this->col($r, 'result_unitary'),
                $this->col($r, 'result_total'),
                $this->col($r, 'result_cm'),
                (string)($this->col($r, 'status') ?? 'PENDING'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Carrega handlings do projeto. */
    private function loadHandlings(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM project_handling WHERE id_project = :pid ORDER BY registered_at ASC"
        );
        $st->bindValue(':pid', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectHandling::rehydrate(
                $this->col($r, 'id'),
                $this->col($r, 'id_project'),
                $this->col($r, 'id_kit'),
                $this->col($r, 'description'),
                $this->col($r, 'quantity'),
                $this->col($r, 'cost_labour'),
                $this->col($r, 'cost_unitary'),
                $this->col($r, 'cost_extra'),
                $this->col($r, 'cost_total'),
                $this->col($r, 'selling_unitary'),
                $this->col($r, 'selling_total'),
                $this->col($r, 'result_unitary'),
                $this->col($r, 'result_total'),
                $this->col($r, 'result_cm'),
                (string)($this->col($r, 'status') ?? 'PENDING'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Carrega logísticas do projeto. */
    private function loadlistLogistcs(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM project_logistics WHERE id_project = :pid ORDER BY registered_at ASC"
        );
        $st->bindValue(':pid', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectLogistcs::rehydrate(
                $this->col($r, 'id'),
                $this->col($r, 'id_project'),
                $this->col($r, 'id_kit'),
                $this->col($r, 'description'),
                $this->col($r, 'selling_freight'),
                $this->col($r, 'markup_percent'),
                $this->col($r, 'result_unitary'),
                $this->col($r, 'result_total'),
                $this->col($r, 'result_cm'),
                (string)($this->col($r, 'status') ?? 'PENDING'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Carrega freights do projeto. */
    private function loadFreights(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT f.* FROM project_freight f 
             WHERE (
                f.id_logistics IN (SELECT l.id FROM project_logistics l WHERE l.id_project = :pid_l)
                OR f.id_resale IN (SELECT r.id FROM project_resale r WHERE r.id_project = :pid_r)
             )
             ORDER BY f.registered_at ASC"
        );
        $st->bindValue(':pid_l', $projectId, PDO::PARAM_INT);
        $st->bindValue(':pid_r', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectFreight::rehydrate(
                $this->col($r, 'id'),
                $this->col($r, 'id_logistics'),
                $this->col($r, 'id_resale'),
                $this->col($r, 'description'),
                $this->col($r, 'origin_city'),
                $this->col($r, 'origin_state'),
                $this->col($r, 'origin_zip'),
                $this->col($r, 'destination_city'),
                $this->col($r, 'destination_state'),
                $this->col($r, 'destination_zip'),
                $this->col($r, 'cargo_description'),
                $this->col($r, 'cargo_height'),
                $this->col($r, 'cargo_width'),
                $this->col($r, 'cargo_depth'),
                $this->col($r, 'cargo_weight'),
                $this->col($r, 'cost_freight'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Carrega bvovers do projeto. */
    private function loadBvovers(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM project_bvover WHERE id_project = :pid ORDER BY registered_at ASC"
        );
        $st->bindValue(':pid', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectBvover::rehydrate(
                $this->col($r, 'id'),
                $this->col($r, 'id_project'),
                $this->col($r, 'id_kit'),
                $this->col($r, 'product_name'),
                $this->col($r, 'product_details'),
                $this->col($r, 'quantity'),
                $this->col($r, 'cost_unitary'),
                $this->col($r, 'cost_bv_percent'),
                $this->col($r, 'cost_total'),
                $this->col($r, 'selling_over'),
                $this->col($r, 'selling_unitary'),
                $this->col($r, 'selling_retention_percent'),
                $this->col($r, 'selling_total'),
                $this->col($r, 'result_unitary'),
                $this->col($r, 'result_total'),
                $this->col($r, 'result_cm'),
                $this->col($r, 'status'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Carrega listResale do projeto. */
    private function loadListResale(int $projectId): array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM project_resale WHERE id_project = :pid ORDER BY registered_at ASC"
        );
        $st->bindValue(':pid', $projectId, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectResale::rehydrate(
                $this->col($r, 'id'),
                (int)$this->col($r, 'id_project'),
                $this->col($r, 'id_kit'),
                $this->col($r, 'quantity'),
                $this->col($r, 'quantity_extra'),
                $this->col($r, 'cost_unitary'),
                $this->col($r, 'cost_freight_in'),
                $this->col($r, 'cost_freight_in_percent'),
                $this->col($r, 'cost_taxes'),
                $this->col($r, 'cost_extra'),
                $this->col($r, 'cost_total'),
                $this->col($r, 'selling_unitary'),
                $this->col($r, 'selling_freight_out'),
                $this->col($r, 'selling_freight_out_percent'),
                $this->col($r, 'selling_taxes'),
                $this->col($r, 'selling_total'),
                $this->col($r, 'result_unitary'),
                $this->col($r, 'result_total'),
                $this->col($r, 'result_cm'),
                $this->col($r, 'status'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Carrega custos extras relacionados a kits/listHandling/listResale do projeto. */
    private function loadExtraCostsFor(array $kitIds, array $handlingIds, array $resaleIds): array
    {
        $conditions = [];
        $params = [];
        if (!empty($kitIds)) {
            $placeholders = [];
            foreach ($kitIds as $i => $id) {
                $ph = ":kit_$i";
                $placeholders[] = $ph;
                $params[$ph] = $id;
            }
            $conditions[] = 'id_kit IN (' . implode(',', $placeholders) . ')';
        }
        if (!empty($handlingIds)) {
            $placeholders = [];
            foreach ($handlingIds as $i => $id) {
                $ph = ":handling_$i";
                $placeholders[] = $ph;
                $params[$ph] = $id;
            }
            $conditions[] = 'id_handling IN (' . implode(',', $placeholders) . ')';
        }
        if (!empty($resaleIds)) {
            $placeholders = [];
            foreach ($resaleIds as $i => $id) {
                $ph = ":resale_$i";
                $placeholders[] = $ph;
                $params[$ph] = $id;
            }
            $conditions[] = 'id_resale IN (' . implode(',', $placeholders) . ')';
        }
        if (empty($conditions)) {
            return [];
        }
        $sql = 'SELECT id, id_resale, id_kit, id_handling, type, name, cost, registered_at, updated_at FROM project_cost_extra WHERE ' . implode(' OR ', $conditions) . ' ORDER BY registered_at ASC';
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, (int)$v, PDO::PARAM_INT);
        }
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[] = ProjectCostExtra::rehydrate(
                $this->col($r, 'id'),
                $this->col($r, 'id_resale'),
                $this->col($r, 'id_kit'),
                $this->col($r, 'id_handling'),
                $this->col($r, 'type'),
                (string)$this->col($r, 'name'),
                (float)$this->col($r, 'cost'),
                (string)$this->col($r, 'registered_at'),
                $this->col($r, 'updated_at')
            );
        }
        return $out;
    }

    /** Inserção de novo projeto. */
    private function create(Project $p): void
    {
        $st = $this->pdo->prepare(
            "INSERT INTO projects (uuid, id_customer, name, description, status, registered_at, updated_at)
             VALUES (:uuid, :id_customer, :name, :description, :status, :registered_at, :updated_at)"
        );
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
        $st->bindValue(':updated_at', null, PDO::PARAM_NULL);
        $st->execute();

        $id = (int)$this->pdo->lastInsertId();

        // Definir o ID no projeto para poder criar o snapshot completo
        $reflection = new \ReflectionClass($p);
        $idProperty = $reflection->getProperty('id');
        $idProperty->setAccessible(true);
        $idProperty->setValue($p, $id);

        // Criar snapshot completo incluindo coleções
        $this->storeSnapshot($p);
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

        // Atualizar snapshot completo incluindo coleções
        $this->storeSnapshot($p);
    }

    /** Decide entre insert ou update seletivo. */
    public function save(Project $project): void
    {
        $snapshot = $this->getSnapshotFor($project);

        if ($project->id() === null) {
            $this->create($project);
            // Após criar o projeto, o ID já foi definido no objeto pelo método create()
            $this->saveCollections($project, $project->id());
            return;
        }

        $this->update($project, $snapshot);
        // Salvar as coleções também no update
        $this->saveCollections($project, $project->id());
    }

    /** Salva todas as coleções do projeto. */
    private function saveCollections(Project $project, int $projectId): void
    {
        $this->saveKits($project->kits(), $projectId);
        $this->saveListHandling($project->listHandling(), $projectId);
        $this->saveHandlings($project->handlings(), $projectId);
        $this->savelistLogistcs($project->listLogistcs(), $projectId);
        $this->saveFreights($project->freights(), $projectId);
        $this->saveBvovers($project->bvovers(), $projectId);
        $this->saveListResale($project->listResale(), $projectId);
        $this->saveExtraCosts($project->extraCosts(), $projectId);
    }

    /** Salva kits do projeto. */
    private function saveKits(array $kits, int $projectId): void
    {
        foreach ($kits as $kit) {
            if ($kit->id() === null) {
                // Insert novo kit
                $st = $this->pdo->prepare(
                    "INSERT INTO project_kit (id_project, id_kit, name, quantity, cost, cost_extra, cost_total, selling, result_unitary, result_total, result_cm, status, registered_at, updated_at)
                     VALUES (:id_project, :id_kit, :name, :quantity, :cost, :cost_extra, :cost_total, :selling, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_project', $projectId, PDO::PARAM_INT);
                $st->bindValue(':id_kit', $kit->idKit(), PDO::PARAM_INT);
                $st->bindValue(':name', $kit->name(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $kit->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost', $kit->cost(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $kit->costExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $kit->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling', $kit->selling(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $kit->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $kit->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $kit->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $kit->status(), PDO::PARAM_STR);
                $st->bindValue(':registered_at', $kit->registeredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $kit->updatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update kit existente
                $st = $this->pdo->prepare(
                    "UPDATE project_kit SET id_kit = :id_kit, name = :name, quantity = :quantity, cost = :cost, cost_extra = :cost_extra, cost_total = :cost_total, selling = :selling, result_unitary = :result_unitary, result_total = :result_total, result_cm = :result_cm, status = :status, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $kit->id(), PDO::PARAM_INT);
                $st->bindValue(':id_kit', $kit->idKit(), PDO::PARAM_INT);
                $st->bindValue(':name', $kit->name(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $kit->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost', $kit->cost(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $kit->costExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $kit->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling', $kit->selling(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $kit->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $kit->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $kit->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $kit->status(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }

    /** Salva listHandling do projeto. */
    private function saveListHandling(array $listHandling, int $projectId): void
    {
        foreach ($listHandling as $handling) {
            if ($handling->id() === null) {
                // Insert novo handling
                $st = $this->pdo->prepare(
                    "INSERT INTO project_handling (id_project, id_kit, description, quantity, cost_labour, cost_unitary, cost_extra, cost_total, selling_unitary, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at)
                     VALUES (:id_project, :id_kit, :description, :quantity, :cost_labour, :cost_unitary, :cost_extra, :cost_total, :selling_unitary, :selling_total, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_project', $projectId, PDO::PARAM_INT);
                $st->bindValue(':id_kit', $handling->idKit(), PDO::PARAM_INT);
                $st->bindValue(':description', $handling->description(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $handling->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost_labour', $handling->costLabour(), PDO::PARAM_STR);
                $st->bindValue(':cost_unitary', $handling->costUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $handling->costExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $handling->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $handling->sellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $handling->sellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $handling->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $handling->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $handling->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $handling->status(), PDO::PARAM_STR);
                $st->bindValue(':registered_at', $handling->registeredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $handling->updatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update handling existente
                $st = $this->pdo->prepare(
                    "UPDATE project_handling SET id_kit = :id_kit, description = :description, quantity = :quantity, cost_labour = :cost_labour, cost_unitary = :cost_unitary, cost_extra = :cost_extra, cost_total = :cost_total, selling_unitary = :selling_unitary, selling_total = :selling_total, result_unitary = :result_unitary, result_total = :result_total, result_cm = :result_cm, status = :status, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $handling->id(), PDO::PARAM_INT);
                $st->bindValue(':id_kit', $handling->idKit(), PDO::PARAM_INT);
                $st->bindValue(':description', $handling->description(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $handling->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost_labour', $handling->costLabour(), PDO::PARAM_STR);
                $st->bindValue(':cost_unitary', $handling->costUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $handling->costExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $handling->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $handling->sellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $handling->sellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $handling->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $handling->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $handling->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $handling->status(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }

    /** Salva logísticas do projeto. */
    private function savelistLogistcs(array $listLogistcs, int $projectId): void
    {
        foreach ($listLogistcs as $logistcs) {
            if ($logistcs->id() === null) {
                // Insert nova logística
                $st = $this->pdo->prepare(
                    "INSERT INTO project_logistcs (id_project, id_kit, description, cost_freight, selling_freight, markup_percent, result_unitary, result_total, result_cm, status, registered_at, updated_at)
                     VALUES (:id_project, :id_kit, :description, :cost_freight, :selling_freight, :markup_percent, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_project', $projectId, PDO::PARAM_INT);
                $st->bindValue(':id_kit', $logistcs->idKit(), PDO::PARAM_INT);
                $st->bindValue(':description', $logistcs->description(), PDO::PARAM_STR);
                $st->bindValue(':cost_freight', $logistcs->costFreight(), PDO::PARAM_STR);
                $st->bindValue(':selling_freight', $logistcs->sellingFreight(), PDO::PARAM_STR);
                $st->bindValue(':markup_percent', $logistcs->markupPercent(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $logistcs->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $logistcs->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $logistcs->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $logistcs->status(), PDO::PARAM_STR);
                $st->bindValue(':registered_at', $logistcs->registeredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $logistcs->updatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update logística existente
                $st = $this->pdo->prepare(
                    "UPDATE project_logistcs SET description = :description, cost_freight = :cost_freight, selling_freight = :selling_freight, markup_percent = :markup_percent, result_unitary = :result_unitary, result_total = :result_total, result_cm = :result_cm, status = :status, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $logistcs->id(), PDO::PARAM_INT);
                $st->bindValue(':description', $logistcs->description(), PDO::PARAM_STR);
                $st->bindValue(':cost_freight', $logistcs->costFreight(), PDO::PARAM_STR);
                $st->bindValue(':selling_freight', $logistcs->sellingFreight(), PDO::PARAM_STR);
                $st->bindValue(':markup_percent', $logistcs->markupPercent(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $logistcs->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $logistcs->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $logistcs->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $logistcs->status(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }

    /** Salva bvovers do projeto. */
    private function saveBvovers(array $bvovers, int $projectId): void
    {
        foreach ($bvovers as $bvover) {
            if ($bvover->id() === null) {
                // Insert novo bvover
                $st = $this->pdo->prepare(
                    "INSERT INTO project_bvover (id_project, id_kit, product_name, product_details, quantity, cost_unitary, cost_bv_percent, cost_total, selling_over, selling_unitary, selling_retention_percent, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at)
                     VALUES (:id_project, :id_kit, :product_name, :product_details, :quantity, :cost_unitary, :cost_bv_percent, :cost_total, :selling_over, :selling_unitary, :selling_retention_percent, :selling_total, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_project', $projectId, PDO::PARAM_INT);
                $st->bindValue(':id_kit', $bvover->idKit(), PDO::PARAM_INT);
                $st->bindValue(':product_name', $bvover->productName(), PDO::PARAM_STR);
                $st->bindValue(':product_details', $bvover->productDetails(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $bvover->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost_unitary', $bvover->costUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_bv_percent', $bvover->costBvPercent(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $bvover->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_over', $bvover->sellingOver(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $bvover->sellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_retention_percent', $bvover->sellingRetentionPercent(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $bvover->sellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $bvover->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $bvover->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $bvover->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $bvover->status(), PDO::PARAM_STR);
                $st->bindValue(':registered_at', $bvover->registeredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $bvover->updatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update bvover existente
                $st = $this->pdo->prepare(
                    "UPDATE project_bvover SET id_kit = :id_kit, product_name = :product_name, product_details = :product_details, quantity = :quantity, cost_unitary = :cost_unitary, cost_bv_percent = :cost_bv_percent, cost_total = :cost_total, selling_over = :selling_over, selling_unitary = :selling_unitary, selling_retention_percent = :selling_retention_percent, selling_total = :selling_total, result_unitary = :result_unitary, result_total = :result_total, result_cm = :result_cm, status = :status, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $bvover->id(), PDO::PARAM_INT);
                $st->bindValue(':id_kit', $bvover->idKit(), PDO::PARAM_INT);
                $st->bindValue(':product_name', $bvover->productName(), PDO::PARAM_STR);
                $st->bindValue(':product_details', $bvover->productDetails(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $bvover->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost_unitary', $bvover->costUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_bv_percent', $bvover->costBvPercent(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $bvover->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_over', $bvover->sellingOver(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $bvover->sellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_retention_percent', $bvover->sellingRetentionPercent(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $bvover->sellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $bvover->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $bvover->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $bvover->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $bvover->status(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }

    /** Salva listResale do projeto. */
    private function saveListResale(array $listResale, int $projectId): void
    {
        foreach ($listResale as $resale) {
            if ($resale->getId() === null) {
                // Insert nova resale
                $st = $this->pdo->prepare(
                    "INSERT INTO project_resale (id_project, id_kit, quantity, quantity_extra, cost_unitary, cost_freight_in, cost_freight_in_percent, cost_taxes, cost_extra, cost_total, selling_unitary, selling_freight_out, selling_freight_out_percent, selling_taxes, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at)
                     VALUES (:id_project, :id_kit, :quantity, :quantity_extra, :cost_unitary, :cost_freight_in, :cost_freight_in_percent, :cost_taxes, :cost_extra, :cost_total, :selling_unitary, :selling_freight_out, :selling_freight_out_percent, :selling_taxes, :selling_total, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_project', $projectId, PDO::PARAM_INT);
                $st->bindValue(':id_kit', $resale->getIdKit(), PDO::PARAM_INT);
                $st->bindValue(':quantity', $resale->getQuantity(), PDO::PARAM_INT);
                $st->bindValue(':quantity_extra', $resale->getQuantityExtra(), PDO::PARAM_INT);
                $st->bindValue(':cost_unitary', $resale->getCostUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_freight_in', $resale->getCostFreightIn(), PDO::PARAM_STR);
                $st->bindValue(':cost_freight_in_percent', $resale->getCostFreightInPercent(), PDO::PARAM_STR);
                $st->bindValue(':cost_taxes', $resale->getCostTaxes(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $resale->getCostExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $resale->getCostTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $resale->getSellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_freight_out', $resale->getSellingFreightOut(), PDO::PARAM_STR);
                $st->bindValue(':selling_freight_out_percent', $resale->getSellingFreightOutPercent(), PDO::PARAM_STR);
                $st->bindValue(':selling_taxes', $resale->getSellingTaxes(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $resale->getSellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $resale->getResultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $resale->getResultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $resale->getResultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $resale->getStatus(), PDO::PARAM_STR);
                $st->bindValue(':registered_at', $resale->getRegisteredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $resale->getUpdatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update resale existente
                $st = $this->pdo->prepare(
                    "UPDATE project_resale SET id_kit = :id_kit, quantity = :quantity, quantity_extra = :quantity_extra, cost_unitary = :cost_unitary, cost_freight_in = :cost_freight_in, cost_freight_in_percent = :cost_freight_in_percent, cost_taxes = :cost_taxes, cost_extra = :cost_extra, cost_total = :cost_total, selling_unitary = :selling_unitary, selling_freight_out = :selling_freight_out, selling_freight_out_percent = :selling_freight_out_percent, selling_taxes = :selling_taxes, selling_total = :selling_total, result_unitary = :result_unitary, result_total = :result_total, result_cm = :result_cm, status = :status, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $resale->getId(), PDO::PARAM_INT);
                $st->bindValue(':id_kit', $resale->getIdKit(), PDO::PARAM_INT);
                $st->bindValue(':quantity', $resale->getQuantity(), PDO::PARAM_INT);
                $st->bindValue(':quantity_extra', $resale->getQuantityExtra(), PDO::PARAM_INT);
                $st->bindValue(':cost_unitary', $resale->getCostUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_freight_in', $resale->getCostFreightIn(), PDO::PARAM_STR);
                $st->bindValue(':cost_freight_in_percent', $resale->getCostFreightInPercent(), PDO::PARAM_STR);
                $st->bindValue(':cost_taxes', $resale->getCostTaxes(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $resale->getCostExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $resale->getCostTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $resale->getSellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_freight_out', $resale->getSellingFreightOut(), PDO::PARAM_STR);
                $st->bindValue(':selling_freight_out_percent', $resale->getSellingFreightOutPercent(), PDO::PARAM_STR);
                $st->bindValue(':selling_taxes', $resale->getSellingTaxes(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $resale->getSellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $resale->getResultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $resale->getResultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $resale->getResultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $resale->getStatus(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }

    /** Salva custos extras do projeto. */
    private function saveExtraCosts(array $extraCosts, int $projectId): void
    {
        foreach ($extraCosts as $extraCost) {
            if ($extraCost->id() === null) {
                // Insert novo custo extra
                $st = $this->pdo->prepare(
                    "INSERT INTO project_cost_extra (id_kit, id_handling, id_resale, description, cost, registered_at, updated_at)
                     VALUES (:id_kit, :id_handling, :id_resale, :description, :cost, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_kit', $extraCost->idKit(), PDO::PARAM_INT);
                $st->bindValue(':id_handling', $extraCost->idHandling(), PDO::PARAM_INT);
                $st->bindValue(':id_resale', $extraCost->idResale(), PDO::PARAM_INT);
                $st->bindValue(':description', $extraCost->description(), PDO::PARAM_STR);
                $st->bindValue(':cost', $extraCost->cost(), PDO::PARAM_STR);
                $st->bindValue(':registered_at', $extraCost->registeredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $extraCost->updatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update custo extra existente
                $st = $this->pdo->prepare(
                    "UPDATE project_cost_extra SET id_kit = :id_kit, id_handling = :id_handling, id_resale = :id_resale, description = :description, cost = :cost, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $extraCost->id(), PDO::PARAM_INT);
                $st->bindValue(':id_kit', $extraCost->idKit(), PDO::PARAM_INT);
                $st->bindValue(':id_handling', $extraCost->idHandling(), PDO::PARAM_INT);
                $st->bindValue(':id_resale', $extraCost->idResale(), PDO::PARAM_INT);
                $st->bindValue(':description', $extraCost->description(), PDO::PARAM_STR);
                $st->bindValue(':cost', $extraCost->cost(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }

    /** Salva handlings do projeto. */
    private function saveHandlings(array $handlings, int $projectId): void
    {
        foreach ($handlings as $handling) {
            if ($handling->id() === null) {
                // Insert novo handling
                $st = $this->pdo->prepare(
                    "INSERT INTO project_handling (id_project, id_kit, description, quantity, cost_labour, cost_unitary, cost_extra, cost_total, selling_unitary, selling_total, result_unitary, result_total, result_cm, status, registered_at, updated_at)
                     VALUES (:id_project, :id_kit, :description, :quantity, :cost_labour, :cost_unitary, :cost_extra, :cost_total, :selling_unitary, :selling_total, :result_unitary, :result_total, :result_cm, :status, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_project', $projectId, PDO::PARAM_INT);
                $st->bindValue(':id_kit', $handling->idKit(), PDO::PARAM_INT);
                $st->bindValue(':description', $handling->description(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $handling->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost_labour', $handling->costLabour(), PDO::PARAM_STR);
                $st->bindValue(':cost_unitary', $handling->costUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $handling->costExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $handling->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $handling->sellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $handling->sellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $handling->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $handling->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $handling->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $handling->status(), PDO::PARAM_STR);
                $st->bindValue(':registered_at', $handling->registeredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $handling->updatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update handling existente
                $st = $this->pdo->prepare(
                    "UPDATE project_handling SET id_kit = :id_kit, description = :description, quantity = :quantity, cost_labour = :cost_labour, cost_unitary = :cost_unitary, cost_extra = :cost_extra, cost_total = :cost_total, selling_unitary = :selling_unitary, selling_total = :selling_total, result_unitary = :result_unitary, result_total = :result_total, result_cm = :result_cm, status = :status, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $handling->id(), PDO::PARAM_INT);
                $st->bindValue(':id_kit', $handling->idKit(), PDO::PARAM_INT);
                $st->bindValue(':description', $handling->description(), PDO::PARAM_STR);
                $st->bindValue(':quantity', $handling->quantity(), PDO::PARAM_INT);
                $st->bindValue(':cost_labour', $handling->costLabour(), PDO::PARAM_STR);
                $st->bindValue(':cost_unitary', $handling->costUnitary(), PDO::PARAM_STR);
                $st->bindValue(':cost_extra', $handling->costExtra(), PDO::PARAM_STR);
                $st->bindValue(':cost_total', $handling->costTotal(), PDO::PARAM_STR);
                $st->bindValue(':selling_unitary', $handling->sellingUnitary(), PDO::PARAM_STR);
                $st->bindValue(':selling_total', $handling->sellingTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_unitary', $handling->resultUnitary(), PDO::PARAM_STR);
                $st->bindValue(':result_total', $handling->resultTotal(), PDO::PARAM_STR);
                $st->bindValue(':result_cm', $handling->resultCm(), PDO::PARAM_STR);
                $st->bindValue(':status', $handling->status(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }

    /** Salva freights do projeto. */
    private function saveFreights(array $freights, int $projectId): void
    {
        foreach ($freights as $freight) {
            if ($freight->id() === null) {
                // Insert novo freight
                $st = $this->pdo->prepare(
                    "INSERT INTO project_freight (id_project, id_logistics, id_resale, description, origin_city, origin_state, origin_zip, destination_city, destination_state, destination_zip, cargo_description, cargo_height, cargo_width, cargo_depth, cargo_weight, cost_freight, registered_at, updated_at)
                     VALUES (:id_project, :id_logistics, :id_resale, :description, :origin_city, :origin_state, :origin_zip, :destination_city, :destination_state, :destination_zip, :cargo_description, :cargo_height, :cargo_width, :cargo_depth, :cargo_weight, :cost_freight, :registered_at, :updated_at)"
                );
                $st->bindValue(':id_project', $projectId, PDO::PARAM_INT);
                $st->bindValue(':id_logistics', $freight->idLogistics(), PDO::PARAM_INT);
                $st->bindValue(':id_resale', $freight->idResale(), PDO::PARAM_INT);
                $st->bindValue(':description', $freight->description(), PDO::PARAM_STR);
                $st->bindValue(':origin_city', $freight->originCity(), PDO::PARAM_STR);
                $st->bindValue(':origin_state', $freight->originState(), PDO::PARAM_STR);
                $st->bindValue(':origin_zip', $freight->originZip(), PDO::PARAM_STR);
                $st->bindValue(':destination_city', $freight->destinationCity(), PDO::PARAM_STR);
                $st->bindValue(':destination_state', $freight->destinationState(), PDO::PARAM_STR);
                $st->bindValue(':destination_zip', $freight->destinationZip(), PDO::PARAM_STR);
                $st->bindValue(':cargo_description', $freight->cargoDescription(), PDO::PARAM_STR);
                $st->bindValue(':cargo_height', $freight->cargoHeight());
                $st->bindValue(':cargo_width', $freight->cargoWidth());
                $st->bindValue(':cargo_depth', $freight->cargoDepth());
                $st->bindValue(':cargo_weight', $freight->cargoWeight());
                $st->bindValue(':cost_freight', $freight->costFreight());
                $st->bindValue(':registered_at', $freight->registeredAt(), PDO::PARAM_STR);
                $st->bindValue(':updated_at', $freight->updatedAt(), PDO::PARAM_STR);
                $st->execute();
            } else {
                // Update freight existente
                $st = $this->pdo->prepare(
                    "UPDATE project_freight SET id_logistics = :id_logistics, id_resale = :id_resale, description = :description, origin_city = :origin_city, origin_state = :origin_state, origin_zip = :origin_zip, destination_city = :destination_city, destination_state = :destination_state, destination_zip = :destination_zip, cargo_description = :cargo_description, cargo_height = :cargo_height, cargo_width = :cargo_width, cargo_depth = :cargo_depth, cargo_weight = :cargo_weight, cost_freight = :cost_freight, updated_at = :updated_at
                     WHERE id = :id"
                );
                $st->bindValue(':id', $freight->id(), PDO::PARAM_INT);
                $st->bindValue(':id_logistics', $freight->idLogistics(), PDO::PARAM_INT);
                $st->bindValue(':id_resale', $freight->idResale(), PDO::PARAM_INT);
                $st->bindValue(':description', $freight->description(), PDO::PARAM_STR);
                $st->bindValue(':origin_city', $freight->originCity(), PDO::PARAM_STR);
                $st->bindValue(':origin_state', $freight->originState(), PDO::PARAM_STR);
                $st->bindValue(':origin_zip', $freight->originZip(), PDO::PARAM_STR);
                $st->bindValue(':destination_city', $freight->destinationCity(), PDO::PARAM_STR);
                $st->bindValue(':destination_state', $freight->destinationState(), PDO::PARAM_STR);
                $st->bindValue(':destination_zip', $freight->destinationZip(), PDO::PARAM_STR);
                $st->bindValue(':cargo_description', $freight->cargoDescription(), PDO::PARAM_STR);
                $st->bindValue(':cargo_height', $freight->cargoHeight());
                $st->bindValue(':cargo_width', $freight->cargoWidth());
                $st->bindValue(':cargo_depth', $freight->cargoDepth());
                $st->bindValue(':cargo_weight', $freight->cargoWeight());
                $st->bindValue(':cost_freight', $freight->costFreight());
                $st->bindValue(':updated_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);
                $st->execute();
            }
        }
    }
}
