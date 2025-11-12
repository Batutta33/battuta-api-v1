<?php

namespace Battuta\Api\Application\Customer;

use Battuta\Api\Domain\Customer\Contracts\CustomerRepository;
use Battuta\Api\Domain\Customer\Customer;
use Battuta\Api\Domain\Customer\VO\Uuid;
use Battuta\Api\Domain\Customer\VO\Cnpj;
use Battuta\Api\Domain\Customer\VO\Name;
use Battuta\Api\Domain\Customer\VO\Phone;
use Battuta\Api\Domain\Customer\VO\Email;
use Battuta\Api\Application\Shared\Contracts\ClockPort;
use Battuta\Api\Application\Shared\Exception\ApplicationException;
use Battuta\Api\Infra\Uuid\Contracts\UuidGeneratorPort;
use Battuta\Api\Application\Customer\DTO\CreateCustomerOK;

/**
 * Serviço de aplicação para Clientes.
 *
 * Centraliza regras de criação, listagem e alteração de status do
 * agregado Customer, coordenando VOs e persistência via repositório.
 */
final class CustomerService
{
    public function __construct(
        private CustomerRepository $customers,
        private ClockPort          $clock,
        private UuidGeneratorPort  $uuidGenerator
    ) {}

    /**
     * Cria um novo cliente.
     *
     * @param string      $cnpj      CNPJ do cliente
     * @param string      $name      Razão social / nome do cliente
     * @param string|null $brandName Nome fantasia (opcional)
     * @param string|null $repName   Nome do representante (opcional)
     * @param string|null $repPhone  Telefone do representante (opcional)
     * @param string|null $repEmail  Email do representante (opcional)
     * @param string|null $repDept   Departamento do representante (opcional)
     * @return CreateCustomerOK DTO com dados básicos do cliente criado
     */
    public function createCustomer(
        string  $cnpj,
        string  $name,
        ?string $brandName,
        ?string $repName,
        ?string $repPhone,
        ?string $repEmail,
        ?string $repDept
    ): CreateCustomerOK {
        // Gera identificador e normaliza VOs
        $uuid = Uuid::fromString($this->uuidGenerator->v4());
        $cnpjVO = Cnpj::fromString($cnpj);
        $nameVO = Name::fromString($name);
        $brandVO = !empty($brandName) ? Name::fromString($brandName) : null;
        $repNameVO = !empty($repName) ? Name::fromString($repName) : null;
        $repPhoneVO = !empty($repPhone) ? Phone::fromString($repPhone) : null;
        $repEmailVO = !empty($repEmail) ? Email::fromString($repEmail) : null;
        $repDeptVO = !empty($repDept) ? Name::fromString($repDept) : null;

        // Momento de registro
        $registeredAt = $this->clock->datetime($this->clock->timestamp());

        // Constrói agregado inicial com status ACTIVE
        $customer = Customer::rehydrate(
            $uuid,
            $cnpjVO,
            $nameVO,
            $brandVO,
            $repNameVO,
            $repPhoneVO,
            $repEmailVO,
            $repDeptVO,
            'ACTIVE',
            $registeredAt,
            null
        );

        // Persiste no repositório
        $this->customers->save($customer);

        // Retorna DTO com informações essenciais
        return new CreateCustomerOK(
            $uuid->value(),
            $cnpjVO->value(),
            $nameVO->value()
        );
    }

    /** Lista todos os clientes. */
    public function listCustomers(): array
    {
        return $this->customers->findAll();
    }

    /** Lista clientes com status ACTIVE. */
    public function activeList(): array
    {
        return $this->customers->findByStatus('ACTIVE');
    }

    /** Lista clientes com status INACTIVE. */
    public function inactiveList(): array
    {
        return $this->customers->findByStatus('INACTIVE');
    }

    /**
     * Busca cliente por identificador (id numérico ou uuid).
     *
     * Retorna null se não encontrado; endpoints podem tratar 404.
     */
    public function findByIdentifier(string $identifier): ?Customer
    {
        return $this->customers->findByIdentifier($identifier);
    }

    /** Desativa cliente e atualiza registro. */
    public function deactivateCustomer(string $identifier): void
    {
        $customer = $this->customers->findByIdentifier($identifier);
        if (!$customer) {
            throw new ApplicationException('Cliente não encontrado', 'Não foi possível localizar o cliente especificado.', 'customer_not_found');
        }
        // Aplica status INACTIVE carimbando data/hora
        $customer->deactivate($this->clock->datetime($this->clock->timestamp()));
        $this->customers->save($customer);
    }

    /** Ativa cliente e atualiza registro. */
    public function activateCustomer(string $identifier): void
    {
        $customer = $this->customers->findByIdentifier($identifier);
        if (!$customer) {
            throw new ApplicationException('Cliente não encontrado', 'Não foi possível localizar o cliente especificado.', 'customer_not_found');
        }
        // Aplica status ACTIVE carimbando data/hora
        $customer->activate($this->clock->datetime($this->clock->timestamp()));
        $this->customers->save($customer);
    }

    /**
     * Edita dados do cliente de forma parcial.
     *
     * Aceita identificador (`id` numérico ou `uuid`) e quaisquer campos
     * opcionais para atualização. Campos não enviados permanecem inalterados.
     */
    public function editCustomer(
        string  $identifier,
        ?string $cnpj,
        ?string $name,
        ?string $brandName,
        ?string $repName,
        ?string $repPhone,
        ?string $repEmail,
        ?string $repDept,
        ?string $status
    ): Customer {
        $existing = $this->customers->findByIdentifier($identifier);
        if (!$existing) {
            throw new ApplicationException('Cliente não encontrado', 'Não foi possível localizar o cliente especificado.', 'customer_not_found');
        }

        // Constrói novos VOs apenas para campos enviados; demais mantém atuais
        $cnpjVO = $cnpj !== null ? Cnpj::fromString($cnpj) : $existing->cnpj();
        $nameVO = $name !== null ? Name::fromString($name) : $existing->name();
        $brandVO = $brandName !== null
            ? (!empty($brandName) ? Name::fromString($brandName) : null)
            : $existing->brandName();
        $repNameVO = $repName !== null
            ? (!empty($repName) ? Name::fromString($repName) : null)
            : $existing->representativeName();
        $repPhoneVO = $repPhone !== null
            ? (!empty($repPhone) ? Phone::fromString($repPhone) : null)
            : $existing->representativePhone();
        $repEmailVO = $repEmail !== null
            ? (!empty($repEmail) ? Email::fromString($repEmail) : null)
            : $existing->representativeEmail();
        $repDeptVO = $repDept !== null
            ? (!empty($repDept) ? Name::fromString($repDept) : null)
            : $existing->representativeDepartment();

        $newStatus = $status !== null ? strtoupper($status) : $existing->status();
        // Data/hora da edição
        $updatedAt = $this->clock->datetime($this->clock->timestamp());

        // Reidrata um agregado com os campos atualizados e updatedAt ajustado
        $updated = Customer::rehydrate(
            $existing->uuid(),
            $cnpjVO,
            $nameVO,
            $brandVO,
            $repNameVO,
            $repPhoneVO,
            $repEmailVO,
            $repDeptVO,
            $newStatus,
            $existing->registeredAt(),
            $updatedAt
        );

        // Persiste alterações (diff via snapshot do repositório)
        $this->customers->save($updated);

        return $updated;
    }
}