<?php
// entidade/aggregate root Project
//
// - Representa o projeto como agregado principal do contexto de projetos
// - Mantém invariantes locais (nome válido, status do enum, timestamps)
// - Mapeia para a tabela `Projects` (id, uuid, id_customer, name, description, status, registered_at, updated_at)
// - Não conhece infraestrutura; apenas VOs e tipos do domínio
namespace Battuta\Api\Domain\Project;

use Battuta\Api\Domain\Project\VO\Uuid;
use Battuta\Api\Domain\Project\VO\Name;
use Battuta\Api\Domain\Project\VO\Description;
use Battuta\Api\Domain\Shared\Exception\DomainException;
use Battuta\Api\Domain\Project\VO\Status;
use Battuta\Api\Domain\Project\Model\ProjectKit;
use Battuta\Api\Domain\Project\Model\ProjectHandling;
use Battuta\Api\Domain\Project\Model\ProjectLogistics;
use Battuta\Api\Domain\Project\Model\ProjectBvover;
use Battuta\Api\Domain\Project\Model\ProjectResale;

/**
 * Aggregate root Project
 *
 * Mapeamento com schema:
 * - Tabela `Projects`: id, uuid, id_customer, name, description, status, registered_at, updated_at
 * - `status` segue enum apresentado (VO Status)
 * - `id_customer` é FK opcional de cliente associado
 * - `listKit`, `listHandling`, `listLogistic`, `listBvOver`, `listResale`
 */
final class Project
{
    // ID
    private ?int $id;
    // uuid
    private Uuid $uuid;
    // ID do Cliente
    private ?int $idCustomer;
    // Dados do Projeto
    private Name $name;
    // Descrição sobre o Projeto
    private Description $description;
    // Status do Projeto
    private Status $status;
    // Data do Registro
    private string $registeredAt;
    // Data de Atualização
    private ?string $updatedAt;
    /** @var ProjectKit[]|null */
    private array $kits;
    /** @var ProjectHandling[]|null */
    private array $handlings;
    /** @var ProjectLogistics[]|null */
    private array $logistics;
    /** @var ProjectBvover[]|null */
    private array $bvsOvers;
    /** @var ProjectResale[]|null */
    private array $resales;


    private function __construct(
        ?int        $id,
        Uuid        $uuid,
        ?int        $idCustomer,
        Name        $name,
        Description $description,
        array      $kits,
        array      $handlings,
        array      $logistics,
        array      $bvsOvers,
        array      $resales,
        Status      $status,
        string      $registeredAt,
        ?string     $updatedAt,
    )
    {
        $this->id = $id;
        $this->uuid = $uuid;
        $this->idCustomer = $idCustomer;
        $this->name = $name;
        $this->description = $description;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
        $this->kits = $kits;
        $this->handlings = $handlings;
        $this->logistics = $logistics;
        $this->bvsOvers = $bvsOvers;
        $this->resales = $resales;
    }

    /**
     * Fábrica de criação de projeto.
     *
     * @param Uuid $uuid
     * @param int|null $idCustomer
     * @param Name $name
     * @param Description $description
     * @return self
     */
    public static function register(Uuid $uuid, ?int $idCustomer, Name $name, Description $description): self
    {
        $status = Status::fromString(Status::PENDING);
        $now = date('Y-m-d H:i:s');

        return new self(
            null,
            $uuid,
            $idCustomer,
            $name,
            $description,
            [],
            [],
            [],
            [],
            [],
            $status,
            $now,
            $now
        );
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     *
     * @param int|null $id
     * @param Uuid $uuid
     * @param int|null $idCustomer
     * @param Name $name
     * @param Description $description
     * @param Status $status
     * @param string $registeredAt
     * @param string|null $updatedAt
     * @param array $kits
     * @param array $handlings
     * @param array $logistics
     * @param array $bvsOvers
     * @param array $resales
     * @return self
     */
    public static function rehydrate(
        ?int        $id,
        Uuid        $uuid,
        ?int        $idCustomer,
        Name        $name,
        Description $description,
        array       $kits,
        array       $handlings,
        array       $logistics,
        array       $bvsOvers,
        array       $resales,
        Status      $status,
        string      $registeredAt,
        ?string     $updatedAt,
    ): self
    {
        return new self($id, $uuid, $idCustomer, $name, $description, $kits, $handlings, $logistics, $bvsOvers, $resales, $status, $registeredAt, $updatedAt);
    }

    /**
     * Altera o nome do projeto e atualiza timestamp.
     *
     * @param Name $name
     * @return void
     */
    public function changeName(Name $name): void
    {
        $this->name = $name;
        $this->touch();
    }

    /**
     * Altera a descrição (pode ser nula) e atualiza timestamp.
     *
     * @param Description $description
     * @return void
     */
    public function changeDescription(Description $description): void
    {
        $this->description = $description;
        $this->touch();
    }


    /**
     * Define o status conforme enum e atualiza timestamp.
     *
     * @param Status $status
     * @return void
     */
    public function changeStatus(Status $status): void
    {
        $this->status = $status;
        $this->touch();
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function uuid(): Uuid
    {
        return $this->uuid;
    }

    public function idCustomer(): ?int
    {
        return $this->idCustomer;
    }

    /**
     * Altera o cliente vinculado ao projeto (não pode ser nulo) e atualiza timestamp.
     */
    public function changeCustomer(int $idCustomer): void
    {
        if ($idCustomer <= 0) {
            throw new DomainException('ID de cliente inválido para vínculo de projeto');
        }
        $this->idCustomer = $idCustomer;
        $this->touch();
    }

    public function name(): Name
    {
        return $this->name;
    }

    public function description(): ?Description
    {
        return $this->description;
    }

    public function status(): Status
    {
        return $this->status;
    }

    public function registeredAt(): string
    {
        return $this->registeredAt;
    }

    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function kits(): array
    {
        return $this->kits;
    }

    public function handlings(): array
    {
        return $this->handlings;
    }

    public function logistics(): array
    {
        return $this->logistics;
    }

    public function bvsOvers(): array
    {
        return $this->bvsOvers;
    }

    public function resales(): array
    {
        return $this->resales;
    }

    /**
     * @param ProjectKit[] $kits
     * @return void
     */
    public function setKits(array $kits): void
    {
        $this->kits = $kits;
    }

    /**
     * @param ProjectHandling[] $handlings
     * @return void
     */
    public function setHandlings(array $handlings): void
    {
        $this->handlings = $handlings;
    }

    /**
     * @param ProjectLogistics[] $logistics
     * @return void
     */
    public function setLogistics(array $logistics): void
    {
        $this->logistics = $logistics;
    }

    /**
     * @param ProjectBvover[] $bvsOvers
     * @return void
     */
    public function setBvsOvers(array $bvsOvers): void
    {
        $this->bvsOvers = $bvsOvers;
    }

    /**
     * @param ProjectResale[] $resales
     * @return void
     */
    public function setResales(array $resales): void
    {
        $this->resales = $resales;
    }

    /**
     * Atualiza marcação de tempo de atualização.
     *
     * @return void
     */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid->value(),
            'name' => $this->name->value(),
            'description' => $this->description->value(),
            'status' => $this->status->value(),
            'idCustomer' => $this->idCustomer,
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt,
            'kits' => !empty($this->kits) ? array_map(fn(ProjectKit $kit) => $kit->toArray(), $this->kits) : [],
            'handlings' => !empty($this->handlings) ? array_map(fn(ProjectHandling $handling) => $handling->toArray(), $this->handlings) : [],
            'logistics' => !empty($this->logistics) ? array_map(fn(ProjectLogistics $logistic) => $logistic->toArray(), $this->logistics) : [],
            'bvsOvers' => !empty($this->bvsOvers) ? array_map(fn(ProjectBvover $bvsOver) => $bvsOver->toArray(), $this->bvsOvers) : [],
            'resales' => !empty($this->resales) ? array_map(fn(ProjectResale $resale) => $resale->toArray(), $this->resales) : [],
        ];
    }
}
