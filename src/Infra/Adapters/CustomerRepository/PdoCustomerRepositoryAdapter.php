<?php

namespace Battuta\Api\Infra\Adapters\CustomerRepository;

use PDO;
use Battuta\Api\Domain\Customer\Contracts\CustomerRepository;
use Battuta\Api\Domain\Customer\Customer;
use Battuta\Api\Domain\Customer\VO\Uuid;
use Battuta\Api\Domain\Customer\VO\Cnpj;
use Battuta\Api\Domain\Customer\VO\Name;
use Battuta\Api\Domain\Customer\VO\Phone;
use Battuta\Api\Domain\Customer\VO\Email;

/**
 * Adapter PDO para CustomerRepository.
 *
 * - Hidrata o agregado Customer a partir do schema `customers`
 * - Mantém snapshots in-memory para updates seletivos por diff
 * - Segue padrão do PdoUserRepositoryAdapter
 */
final class PdoCustomerRepositoryAdapter implements CustomerRepository
{
    private array $snapshots = [];

    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(): array
    {
        // Seleciona todos os campos necessários para reidratar o agregado
        $st = $this->pdo->prepare(
            "SELECT id, uuid, cnpj, name, brand_name, representative_name, representative_phone, representative_email, representative_department, status, registered_at, ` updated_at` AS updated_at FROM customers"
        );
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($row) => $this->hydrateCustomer($row), $rows);
    }

    /**
     * Busca por identificador (id numérico ou uuid).
     */
    public function findByIdentifier(string $identifier): ?Customer
    {
        // Usa filtro flexível: id OU uuid
        $st = $this->pdo->prepare(
            "SELECT id, uuid, cnpj, name, brand_name, representative_name, representative_phone, representative_email, representative_department, status, registered_at, ` updated_at` AS updated_at
             FROM customers
             WHERE (id = :identifier_id OR uuid = :identifier_uuid)
             LIMIT 1"
        );
        $st->bindParam(':identifier_id', $identifier, PDO::PARAM_STR);
        $st->bindParam(':identifier_uuid', $identifier, PDO::PARAM_STR);
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        return $this->hydrateCustomer($row);
    }

    public function findByStatus(string $status): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, uuid, cnpj, name, brand_name, representative_name, representative_phone, representative_email, representative_department, status, registered_at, ` updated_at` AS updated_at
             FROM customers
             WHERE status = :status"
        );
        $st->bindParam(':status', $status, PDO::PARAM_STR);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($row) => $this->hydrateCustomer($row), $rows);
    }

    /**
     * Constrói o agregado Customer a partir dos dados da linha.
     */
    private function hydrateCustomer(array $row): Customer
    {
        $uuid = Uuid::fromString($row['uuid']);
        $cnpj = Cnpj::fromString($row['cnpj']);
        $name = Name::fromString($row['name']);
        $brand = !empty($row['brand_name']) ? Name::fromString($row['brand_name']) : null;
        $repName = !empty($row['representative_name']) ? Name::fromString($row['representative_name']) : null;
        $repPhone = !empty($row['representative_phone']) ? Phone::fromString($row['representative_phone']) : null;
        $repEmail = !empty($row['representative_email']) ? Email::fromString($row['representative_email']) : null;
        $repDept = !empty($row['representative_department']) ? Name::fromString($row['representative_department']) : null;

        $registeredAt = $row['registered_at'];
        $updatedAt = !empty($row['updated_at']) ? $row['updated_at'] : null;

        $customer = Customer::rehydrate(
            $uuid,
            $cnpj,
            $name,
            $brand,
            $repName,
            $repPhone,
            $repEmail,
            $repDept,
            $row['status'],
            $registeredAt,
            $updatedAt
        );

        // Armazena snapshot indexado por id e por uuid
        $this->storeSnapshot($row['id'], $customer);
        return $customer;
    }

    /**
     * Cria e guarda um snapshot serializável do agregado.
     */
    private function storeSnapshot(int $id, Customer $c): void
    {
        $key = 'id:' . $id;
        $snapshot = [
            'id' => $id,
            'uuid' => $c->uuid()->value(),
            'cnpj' => $c->cnpj()->value(),
            'name' => $c->name()->value(),
            'brand_name' => $c->brandName()?->value(),
            'representative_name' => $c->representativeName()?->value(),
            'representative_phone' => $c->representativePhone()?->value(),
            'representative_email' => $c->representativeEmail()?->value(),
            'representative_department' => $c->representativeDepartment()?->value(),
            'status' => $c->status(),
            'registered_at' => $c->registeredAt(),
            'updated_at' => $c->updatedAt(),
        ];
        $this->snapshots[$key] = $snapshot;
        // Mantém também chave por uuid para updates sem id
        $this->snapshots['uuid:' . $c->uuid()->value()] = $snapshot;
    }

    /** Recupera snapshot por uuid (quando id pode não estar disponível). */
    private function getSnapshotFor(Customer $c): ?array
    {
        // Use uuid as key if no ID present
        return $this->snapshots['uuid:' . $c->uuid()->value()] ?? null;
    }

    public function create(Customer $c): void
    {
        // Insert inicial com todos os campos; nulls tratados via bind correto
        $st = $this->pdo->prepare(
            "INSERT INTO customers (uuid, cnpj, name, brand_name, representative_name, representative_phone, representative_email, representative_department, status, registered_at, ` updated_at`)
             VALUES (:uuid, :cnpj, :name, :brand_name, :representative_name, :representative_phone, :representative_email, :representative_department, :status, :registered_at, :updated_at)"
        );
        $now = date('Y-m-d H:i:s');
        $st->bindValue(':uuid', $c->uuid()->value(), PDO::PARAM_STR);
        $st->bindValue(':cnpj', $c->cnpj()->value(), PDO::PARAM_STR);
        $st->bindValue(':name', $c->name()->value(), PDO::PARAM_STR);
        $st->bindValue(':brand_name', $c->brandName()?->value(), $c->brandName()?->value() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue(':representative_name', $c->representativeName()?->value(), $c->representativeName()?->value() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue(':representative_phone', $c->representativePhone()?->value(), $c->representativePhone()?->value() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue(':representative_email', $c->representativeEmail()?->value(), $c->representativeEmail()?->value() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue(':representative_department', $c->representativeDepartment()?->value(), $c->representativeDepartment()?->value() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue(':status', $c->status(), PDO::PARAM_STR);
        $st->bindValue(':registered_at', $c->registeredAt(), PDO::PARAM_STR);
        $st->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $st->execute();

        $id = (int)$this->pdo->lastInsertId();
        $this->storeSnapshot($id, $c);
    }

    /**
     * Atualiza apenas campos alterados (diff snapshot x estado atual).
     */
    public function update(Customer $c, ?array $snapshot): void
    {
        $changes = [];
        $current = [
            'cnpj' => $c->cnpj()->value(),
            'name' => $c->name()->value(),
            'brand_name' => $c->brandName()?->value(),
            'representative_name' => $c->representativeName()?->value(),
            'representative_phone' => $c->representativePhone()?->value(),
            'representative_email' => $c->representativeEmail()?->value(),
            'representative_department' => $c->representativeDepartment()?->value(),
            'status' => $c->status(),
        ];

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
            foreach ($changes as $field) {
                $sets[] = "$field = :$field";
                $params[":$field"] = $current[$field];
            }
            $params[':updated_at'] = date('Y-m-d H:i:s');
            $sql = 'UPDATE customers SET ' . implode(', ', $sets) . ', ` updated_at` = :updated_at WHERE uuid = :uuid';
            $st = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) {
                if (in_array($k, [':brand_name', ':representative_name', ':representative_phone', ':representative_email', ':representative_department'], true) && $v === null) {
                    $st->bindValue($k, null, PDO::PARAM_NULL);
                } else {
                    $st->bindValue($k, $v, PDO::PARAM_STR);
                }
            }
            $st->bindValue(':uuid', $c->uuid()->value(), PDO::PARAM_STR);
            $st->execute();
        }
    }

    /** Decide entre create ou update com base em existência prévia. */
    public function save(Customer $c): void
    {
        $snapshot = $this->getSnapshotFor($c);
        // We use uuid presence to decide insert/update; attempt to find by identifier
        $existing = $this->findByIdentifier($c->uuid()->value());
        if ($existing === null) {
            $this->create($c);
            return;
        }
        $this->update($c, $snapshot);
    }
}