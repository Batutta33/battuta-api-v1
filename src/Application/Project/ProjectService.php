<?php

namespace Battuta\Api\Application\Project;

use Battuta\Api\Domain\Project\Contracts\ProjectRepository;
use Battuta\Api\Domain\Project\Project;
use Battuta\Api\Domain\Project\DTO\ProjectFilter;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Name;
use Battuta\Api\Domain\Project\VO\Description;
use Battuta\Api\Domain\Project\VO\Quantity;
use Battuta\Api\Domain\Project\VO\Status;
use Battuta\Api\Domain\Project\VO\Amount;
use Battuta\Api\Domain\Project\VO\Uuid;
use Battuta\Api\Domain\Project\Model\ProjectKit;
use Battuta\Api\Domain\Project\Model\ProjectHandling;
use Battuta\Api\Domain\Project\Model\ProjectLogistics;
use Battuta\Api\Domain\Project\Model\ProjectBvover;
use Battuta\Api\Domain\Project\Model\ProjectResale;
use Battuta\Api\Domain\Project\Model\ProjectFreight;
use Battuta\Api\Domain\Project\Model\ProjectCostExtra;
use Battuta\Api\Application\Project\DTO\CreateProjectOK;
use Battuta\Api\Application\Project\DTO\EditProjectOK;
use Battuta\Api\Application\Shared\Contracts\ClockPort;
use Battuta\Api\Application\Shared\Exception\ApplicationException;
use Battuta\Api\Infra\Uuid\Contracts\UuidGeneratorPort;

/**
 * Serviço de aplicação para gerenciamento de projetos.
 */
final class ProjectService
{
    public function __construct(
        private ProjectRepository $projectRepository,
        private ClockPort         $clock,
        private UuidGeneratorPort $uuidGenerator
    )
    {
    }

    /**
     * Cria um novo projeto.
     */
    public function createProject(
        string  $name,
        string  $description,
        ?int    $idCustomer,
        ?string $status,
        ?array  $kits,
        ?array  $handlings,
        ?array  $logistics,
        ?array  $bvsOvers,
        ?array  $resales,
    ): CreateProjectOK
    {
        $uuid = Uuid::fromString($this->uuidGenerator->v4());
        $nameVO = Name::fromString($name);
        $descriptionVO = Description::fromString($description);

        $project = Project::register(
            $uuid,
            $idCustomer,
            $nameVO,
            $descriptionVO
        );

        if ($status !== null) {
            $project->changeStatus(Status::fromString($status));
        }

        // Processar e adicionar componentes ao projeto
        $this->saveComponentsToProject($project, $kits, $handlings, $logistics, $bvsOvers, $resales);

        // Persistir projeto e retornar
        $this->projectRepository->save($project);

        return new CreateProjectOK(
            uuid: $project->uuid()->value(),
            name: $project->name()->value(),
            description: $project->description()?->value(),
            status: $project->status()?->value(),
            idCustomer: $project->idCustomer(),
            registeredAt: $project->registeredAt()
        );
    }

    /**
     * Lista projetos com filtros opcionais.
     */
    public function listProjects(?ProjectFilter $filter): array
    {
        $projects = $this->projectRepository->list($filter);
        return array_map(fn($p) => $p->toArray(), $projects);
    }

    /**
     * Edita um projeto existente.
     */
    public function editProject(
        string  $identifier,
        ?string $name,
        ?string $description,
        ?string $status,
        ?int    $idCustomer,
        array   $kits,
        array   $handlings,
        array   $logistics,
        array   $bvsOvers,
        array   $resales
    ): EditProjectOK
    {
        $project = $this->projectRepository->findByIdentifier($identifier);
        if (!$project) {
            throw new ApplicationException(
                'Projeto não encontrado',
                'O projeto especificado não foi encontrado no sistema.',
                'project_not_found'
            );
        }

        if ($name !== null) $project->changeName(Name::fromString($name));
        if ($description !== null) $project->changeDescription(Description::fromString($description));
        if ($status !== null) $project->changeStatus(Status::fromString($status));

        $this->saveComponentsToProject($project, $kits, $handlings, $logistics, $bvsOvers, $resales);

        $this->projectRepository->save($project);

        return new EditProjectOK(
            uuid: $project->uuid()->value(),
            name: $project->name()->value(),
            description: $project->description()?->value(),
            status: $project->status()?->value(),
            idCustomer: $project->idCustomer() ?? null,
            updatedAt: $project->updatedAt()
        );
    }

    /**
     * Busca um projeto por identificador.
     */
    public function findProject(string $identifier): ?array
    {
        $project = $this->projectRepository->findByIdentifier($identifier);
        if (!$project) return null;

        return $project->toArray();
    }

    /**
     * Cria e adiciona componentes ao projeto.
     *
     * @param Project $project
     * @param array|null $kits
     * @param array|null $handlings
     * @param array|null $logistics
     * @param array|null $bvsOvers
     * @param array|null $resales
     * @return void
     */
    private function saveComponentsToProject(
        Project $project,
        ?array  $kits,
        ?array  $handlings,
        ?array  $logistics,
        ?array  $bvsOvers,
        ?array  $resales
    ): void
    {
        $idProject = $project->id();
        $componentsToAdd = [];

        // === Kits ===
        if (!empty($kits)) {
            foreach ($kits as $currentKit) {
                $kitCreated = ProjectKit::create(
                    Id::fromString($currentResale['idKit'] ?? $idProject),
                    Name::fromString($currentKit['name']),
                    Quantity::fromNumber($currentKit['quantity']),
                    Amount::fromOptional($currentKit['costUnitary']),
                    $this->loadListCostExtra($currentKit['extraCosts']),
                    Amount::fromSelling($currentKit['sellingUnitary'])
                );
                if (!empty(trim($currentKit['status'] ?? ''))) {
                    $kitCreated->changeStatus(Status::fromString($currentKit['status']));
                }
                $componentsToAdd['kits'][] = $kitCreated;
            }
            $project->setKits($componentsToAdd['kits']);
        }

        // === Handlings ===
        if (!empty($handlings)) {
            $handlingsCreated = [];
            foreach ($handlings as $currentHandling) {
                $handlingCreated = ProjectHandling::register(
                    Id::fromString($currentResale['idKit'] ?? $idProject),
                    Description::fromString($currentHandling['description']),
                    Quantity::fromNumber($currentHandling['quantity']),
                    Amount::fromOptional($currentHandling['costLabour'], 'Custo de Mão de Obra'),
                    Amount::fromOptional($currentHandling['costUnitary']),
                    [],
                    Amount::fromSelling($currentHandling['sellingUnitary'])
                );
                if (!empty(trim($currentHandling['status'] ?? ''))) {
                    $handlingCreated->changeStatus(Status::fromString($currentHandling['status']));
                }
                $handlingsCreated[] = $handlingCreated;
            }
            $project->setHandlings($handlingsCreated);
        }

        // === Logistics ===
        if (!empty($logistics)) {
            foreach ($logistics as $currentLogistic) {
                $logisticsCreated = ProjectLogistics::create(
                    Id::fromString($currentResale['idKit'] ?? $idProject),
                    Description::fromString($currentLogistic['description']),
                    $this->loadListFreight($currentLogistic['freights']),
                    Amount::fromSelling($currentLogistic['sellingFreight']),
                    Amount::fromPercentage($currentLogistic['markupPercent'])
                );
                if (!empty(trim($currentLogistic['status'] ?? ''))) {
                    $logisticsCreated->changeStatus(Status::fromString($currentLogistic['status']));
                }
                $componentsToAdd['logistics'][] = $logisticsCreated;
            }
            $project->setLogistics($componentsToAdd['logistics']);
        }

        // === BV Overs ===
        if (!empty($bvsOvers)) {
            foreach ($bvsOvers as $currentBvOver) {
                $bvOverCreated = ProjectBvover::create(
                    Id::fromString($currentResale['idKit'] ?? $idProject),
                    Name::fromString($currentBvOver['name']),
                    $currentBvOver['productDetails'],
                    Quantity::fromNumber($currentBvOver['quantity']),
                    Amount::fromSelling($currentBvOver['costUnitary']),
                    Amount::fromSelling($currentBvOver['costBvPercent']),
                    Amount::fromSelling($currentBvOver['sellingOver']),
                    Amount::fromSelling($currentBvOver['sellingUnitary']),
                    Amount::fromSelling($currentBvOver['sellingRetentionPercent'])
                );
                if (!empty(trim($currentBvOver['status'] ?? ''))) {
                    $bvOverCreated->changeStatus(Status::fromString($currentBvOver['status']));
                }
                $componentsToAdd['bvovers'][] = $bvOverCreated;
            }
            $project->setBvsOvers($componentsToAdd['bvovers']);
        }

        // === Resales ===
        if (!empty($resales)) {
            foreach ($resales as $currentResale) {
                $resaleCreated = ProjectResale::create(
                    Id::fromString($currentResale['idKit'] ?? $idProject),
                    Quantity::fromNumber($currentResale['quantity']),
                    Quantity::fromNumber($currentResale['quantityExtra']),
                    Amount::fromOptional($currentResale['costSelling']),
                    Amount::fromOptional($currentResale['costUnitary']),
                    Amount::fromPercentage($currentResale['costTaxs']),
                    $this->loadListFreight($currentResale['freights']) ?? [],
                    $this->loadListCostExtra($currentResale['extraCosts']) ?? [],
                    Amount::fromSelling($currentResale['sellingUnitary']),
                    Amount::fromPercentage($currentResale['sellingTaxs'])
                );
                if (!empty(trim($currentResale['status'] ?? ''))) {
                    $resaleCreated->changeStatus(Status::fromString($currentResale['status']));
                }
                $componentsToAdd['resales'][] = $resaleCreated;
            }
            $project->setResales($componentsToAdd['resales']);
        }
    }

    /**
     * Cria lista de fretes.
     */
    private function loadListFreight(array $listFreight): array
    {
        if (empty($listFreight)) return [];

        $listFreightCreated = [];
        foreach ($listFreight as $freight) {
            $listFreightCreated[] = ProjectFreight::create(
                Id::fromOptional($freight['idParent'] ?? null),
                Description::fromString($freight['description']),
                $freight['originCity'],
                $freight['originState'],
                $freight['originZip'],
                $freight['destinationCity'],
                $freight['destinationState'],
                $freight['destinationZip'],
                $freight['cargoDescription'] ?? null,
                $freight['cargoHeight'] ?? null,
                $freight['cargoWidth'] ?? null,
                $freight['cargoDepth'] ?? null,
                $freight['cargoWeight'] ?? null,
                Amount::fromSelling($freight['costFreight'], 'Custo')
            );
        }

        return $listFreightCreated;
    }

    /**
     * Cria lista de custos extras.
     */
    private function loadListCostExtra(?array $extraCosts): array
    {
        if (empty($extraCosts)) return [];

        $extraCostsCreated = [];
        foreach ($extraCosts as $currentCostExtra) {
            $extraCostsCreated[] = ProjectCostExtra::create(
                Id::fromOptional($currentCostExtra['idParent'] ?? null),
                $currentCostExtra['global'] ?? null,
                $currentCostExtra['type'],
                Name::fromString($currentCostExtra['name']),
                $currentCostExtra['cost']
            );
        }

        return $extraCostsCreated;
    }

    /**
     * Serializa uma coleção de objetos.
     */
    private function serializeCollection(array $collection): array
    {
        return array_map(fn($item) => method_exists($item, 'toArray') ? $item->toArray() : get_object_vars($item),
            $collection
        );
    }
}