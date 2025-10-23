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
use Battuta\Api\Domain\Project\Model\ProjectManuseio;
use Battuta\Api\Domain\Project\Model\ProjectLogistica;
use Battuta\Api\Domain\Project\Model\ProjectBvover;
use Battuta\Api\Domain\Project\Model\ProjectRevenda;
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
        array $manuseios = [],
        array $logisticas = [],
        array $bvovers = [],
        array $revendas = [],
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
        $this->manuseios = $manuseios;
        $this->logisticas = $logisticas;
        $this->bvovers = $bvovers;
        $this->revendas = $revendas;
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
            [], [], [], [], [], []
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
        array $manuseios = [],
        array $logisticas = [],
        array $bvovers = [],
        array $revendas = [],
        array $extraCosts = []
    ): self {
        return new self($id, $uuid, $idCustomer, $name, $description, $status, $registeredAt, $updatedAt, $kits, $manuseios, $logisticas, $bvovers, $revendas, $extraCosts);
    }

    public function id(): ?int { return $this->id; }
    public function uuid(): Uuid { return $this->uuid; }
    public function idCustomer(): ?int { return $this->idCustomer; }
    public function name(): Name { return $this->name; }
    public function description(): ?Description { return $this->description; }
    public function status(): Status { return $this->status; }
    public function registeredAt(): string { return $this->registeredAt; }
    public function updatedAt(): ?string { return $this->updatedAt; }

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
    /** @var ProjectManuseio[] */
    private array $manuseios = [];
    /** @var ProjectLogistica[] */
    private array $logisticas = [];
    /** @var ProjectBvover[] */
    private array $bvovers = [];
    /** @var ProjectRevenda[] */
    private array $revendas = [];
    /** @var ProjectCostExtra[] */
    private array $extraCosts = [];

    public function kits(): array { return $this->kits; }
    public function manuseios(): array { return $this->manuseios; }
    public function logisticas(): array { return $this->logisticas; }
    public function bvovers(): array { return $this->bvovers; }
    public function revendas(): array { return $this->revendas; }
    public function extraCosts(): array { return $this->extraCosts; }

    public function setKits(array $kits): void { $this->kits = $kits; }
    public function setManuseios(array $manuseios): void { $this->manuseios = $manuseios; }
    public function setLogisticas(array $logisticas): void { $this->logisticas = $logisticas; }
    public function setBvovers(array $bvovers): void { $this->bvovers = $bvovers; }
    public function setRevendas(array $revendas): void { $this->revendas = $revendas; }
    public function setExtraCosts(array $extraCosts): void { $this->extraCosts = $extraCosts; }
}