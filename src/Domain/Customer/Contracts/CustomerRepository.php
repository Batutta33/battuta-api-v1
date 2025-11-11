<?php

namespace Battuta\Api\Domain\Customer\Contracts;

use Battuta\Api\Domain\Customer\Customer;

/**
 * Contrato de repositório para Clientes.
 *
 * Define operações básicas de consulta e persistência do agregado Customer.
 */
interface CustomerRepository
{
    /**
     * Lista todos os clientes.
     * @return Customer[]
     */
    public function findAll(): array;

    /**
     * Busca cliente por identificador (id numérico ou uuid).
     * @return Customer|null
     */
    public function findByIdentifier(string $identifier): ?Customer;

    /**
     * Busca clientes por status (ACTIVE/INACTIVE).
     * @return Customer[]
     */
    public function findByStatus(string $status): array;

    /**
     * Persiste cliente (create/update de acordo com existência prévia).
     */
    public function save(Customer $customer): void;
}