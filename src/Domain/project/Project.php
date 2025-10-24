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
use Battuta\Api\Domain\Project\Model\ProjectLogistcs;
use Battuta\Api\Domain\Project\Model\ProjectFreight;
use Battuta\Api\Domain\Project\Model\ProjectBvover;
use Battuta\Api\Domain\Project\Model\ProjectResale;
use Battuta\Api\Domain\Project\Model\ProjectCostExtra;

/**
 * Aggregate root Project
 *
 * Mapeamento com schema:
 * - Tabela `Projects`: id, uuid, id_customer, name, description, status, registered_at, updated_at
 * - `status` segue enum apresentado (vide VO Status)
 * - `id_customer` é FK opcional de cliente associado
 */
final class Project
{
    // identidade técnica (auto-incremento)
    private ?int $id;
    // identidade de negócio (uuid)
    private Uuid $uuid;
    // cliente associado (FK opcional)
    private ?int $idCustomer;
    // dados do projeto
    private Name $name;
    private Description $description;
    // status do projeto segundo enum do schema
    private Status $status;
    // marcações de tempo
    private string $registeredAt;
    private ?string $updatedAt;



    private function __construct(
        ?int $id,
        Uuid $uuid,
        ?int $idCustomer,
        Name $name,
        Description $description,
        Status $status,
        string $registeredAt,
        ?string $updatedAt,
        array $kits = [],
        array $listHandling = [],
        array $handlings = [],
        array $listLogistcs = [],
        array $freights = [],
        array $bvovers = [],
        array $listResale = [],
        array $extraCosts = []
    ) {
        $this->id = $id;
        $this->uuid = $uuid;
        $this->idCustomer = $idCustomer;
        $this->name = $name;
        $this->description = $description;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
        $this->kits = $kits;
        $this->listHandling = $listHandling;
        $this->handlings = $handlings;
        $this->listLogistcs = $listLogistcs;
        $this->freights = $freights;
        $this->bvovers = $bvovers;
        $this->listResale = $listResale;
        $this->extraCosts = $extraCosts;
    }

    /**
     * Fábrica de criação de projeto.
     * Por padrão, inicia com status PENDING e registra timestamps.
     */
    public static function create(Name $name, Description $description, ?int $idCustomer = null, ?Status $status = null): self
    {
        $now = date('Y-m-d H:i:s');
        return new self(
            null,
            Uuid::generate(),
            $idCustomer,
            $name,
            $description,
            $status ?? Status::fromString(Status::PENDING),
            $now,
            null,
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            []
        );
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     */
    public static function rehydrate(
        ?int $id,
        Uuid $uuid,
        ?int $idCustomer,
        Name $name,
        Description $description,
        Status $status,
        string $registeredAt,
        ?string $updatedAt,
        array $kits = [],
        array $listHandling = [],
        array $handlings = [],
        array $listLogistcs = [],
        array $freights = [],
        array $bvovers = [],
        array $listResale = [],
        array $extraCosts = []
    ): self {
        return new self($id, $uuid, $idCustomer, $name, $description, $status, $registeredAt, $updatedAt, $kits, $listHandling, $handlings, $listLogistcs, $freights, $bvovers, $listResale, $extraCosts);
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

    /** Altera o nome do projeto e atualiza timestamp. */
    public function rename(Name $name): void
    {
        $this->name = $name;
        $this->touch();
    }

    /** Altera a descrição (pode ser nula) e atualiza timestamp. */
    public function changeDescription(Description $description): void
    {
        $this->description = $description;
        $this->touch();
    }


    /** Define o status conforme enum e atualiza timestamp. */
    public function setStatus(Status $status): void
    {
        $this->status = $status;
        $this->touch();
    }

    /** Atualiza marcação de tempo de atualização. */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /** @var ProjectKit[] */
    private array $kits = [];
    /** @var ProjectHandling[] */
    private array $listHandling = [];
    /** @var ProjectHandling[] */
    private array $handlings = [];
    /** @var ProjectLogistcs[] */
    private array $listLogistcs = [];
    /** @var ProjectFreight[] */
    private array $freights = [];
    /** @var ProjectBvover[] */
    private array $bvovers = [];
    /** @var ProjectResale[] */
    private array $listResale = [];
    /** @var ProjectCostExtra[] */
    private array $extraCosts = [];

    public function kits(): array
    {
        return $this->kits;
    }
    public function listHandling(): array
    {
        return $this->listHandling;
    }
    public function handlings(): array
    {
        return $this->handlings;
    }
    public function listLogistcs(): array
    {
        return $this->listLogistcs;
    }
    public function freights(): array
    {
        return $this->freights;
    }
    public function bvovers(): array
    {
        return $this->bvovers;
    }
    public function listResale(): array
    {
        return $this->listResale;
    }
    public function extraCosts(): array
    {
        return $this->extraCosts;
    }

    public function setKits(array $kits): void
    {
        $this->kits = $kits;
    }
    public function setListHandling(array $listHandling): void
    {
        $this->listHandling = $listHandling;
    }
    public function setHandlings(array $handlings): void
    {
        $this->handlings = $handlings;
    }
    public function setlistLogistcs(array $listLogistcs): void
    {
        $this->listLogistcs = $listLogistcs;
    }
    public function setFreights(array $freights): void
    {
        $this->freights = $freights;
    }
    public function setBvovers(array $bvovers): void
    {
        $this->bvovers = $bvovers;
    }
    public function setListResale(array $listResale): void
    {
        $this->listResale = $listResale;
    }
    public function setExtraCosts(array $extraCosts): void
    {
        $this->extraCosts = $extraCosts;
    }
}
