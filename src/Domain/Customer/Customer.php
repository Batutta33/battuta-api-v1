<?php

namespace Battuta\Api\Domain\Customer;

use Battuta\Api\Domain\Customer\VO\Uuid;
use Battuta\Api\Domain\Customer\VO\Name;
use Battuta\Api\Domain\Customer\VO\Cnpj;
use Battuta\Api\Domain\Customer\VO\Email;
use Battuta\Api\Domain\Customer\VO\Phone;

/**
 * Agregado de Cliente.
 *
 * Responsável por concentrar os dados principais do cliente,
 * incluindo CNPJ, razão social, dados do representante e status
 * (ACTIVE/INACTIVE). Oferece fábricas de criação (register) e
 * reidratação (rehydrate) para reconstrução a partir do armazenamento
 * persistente.
 */
final class Customer
{
    private function __construct(
        private Uuid $uuid,
        private Cnpj $cnpj,
        private Name $name,
        private ?Name $brandName,
        private ?Name $representativeName,
        private ?Phone $representativePhone,
        private ?Email $representativeEmail,
        private ?Name $representativeDepartment,
        private string $status,
        private string $registeredAt,
        private ?string $updatedAt,
    ) {}

    /**
     * Cria um novo cliente (registro inicial) com dados fornecidos.
     *
     * Observação: status é validado e normalizado, e o updatedAt
     * fica nulo até que ocorra alguma alteração posterior.
     */
    public static function register(
        Uuid $uuid,
        Cnpj $cnpj,
        Name $name,
        ?Name $brandName,
        ?Name $representativeName,
        ?Phone $representativePhone,
        ?Email $representativeEmail,
        ?Name $representativeDepartment,
        string $status,
        string $registeredAt,
    ): self {
        self::assertValidStatus($status);

        return new self(
            $uuid,
            $cnpj,
            $name,
            $brandName,
            $representativeName,
            $representativePhone,
            $representativeEmail,
            $representativeDepartment,
            $status,
            $registeredAt,
            null
        );
    }

    /**
     * Reidrata o cliente a partir de dados persistidos.
     *
     * Útil para carregar o agregado vindo do banco.
     */
    public static function rehydrate(
        Uuid $uuid,
        Cnpj $cnpj,
        Name $name,
        ?Name $brandName,
        ?Name $representativeName,
        ?Phone $representativePhone,
        ?Email $representativeEmail,
        ?Name $representativeDepartment,
        string $status,
        string $registeredAt,
        ?string $updatedAt
    ): self {
        self::assertValidStatus($status);

        return new self(
            $uuid,
            $cnpj,
            $name,
            $brandName,
            $representativeName,
            $representativePhone,
            $representativeEmail,
            $representativeDepartment,
            $status,
            $registeredAt,
            $updatedAt
        );
    }

    /**
     * Valida e normaliza o status do cliente.
     * Aceita apenas ACTIVE e INACTIVE (maiúsculas).
     */
    private static function assertValidStatus(string $status): void
    {
        $allowed = ['ACTIVE', 'INACTIVE'];
        $norm = strtoupper($status);
        if (!in_array($norm, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid customer status: ' . $status);
        }
    }

    public function uuid(): Uuid { return $this->uuid; }
    public function cnpj(): Cnpj { return $this->cnpj; }
    public function name(): Name { return $this->name; }
    public function brandName(): ?Name { return $this->brandName; }
    public function representativeName(): ?Name { return $this->representativeName; }
    public function representativePhone(): ?Phone { return $this->representativePhone; }
    public function representativeEmail(): ?Email { return $this->representativeEmail; }
    public function representativeDepartment(): ?Name { return $this->representativeDepartment; }
    public function status(): string { return $this->status; }
    public function registeredAt(): string { return $this->registeredAt; }
    public function updatedAt(): ?string { return $this->updatedAt; }

    /**
     * Desativa o cliente e atualiza a data de modificação.
     */
    public function deactivate(string $when): void
    {
        $this->status = 'INACTIVE';
        $this->updatedAt = $when;
    }

    /**
     * Reativa o cliente e atualiza a data de modificação.
     */
    public function activate(string $when): void
    {
        $this->status = 'ACTIVE';
        $this->updatedAt = $when;
    }
}