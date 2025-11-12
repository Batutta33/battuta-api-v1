<?php

namespace Battuta\Api\Application\Project;

use Battuta\Api\Domain\Project\Contracts\ProjectRepository;
use Battuta\Api\Domain\Customer\Contracts\CustomerRepository;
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

// TODO: retirar depois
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
        private CustomerRepository $customerRepository,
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
        int     $idCustomer,
        ?string $status,
        ?array  $kits,
        ?array  $handlings,
        ?array  $logistics,
        ?array  $bvsOvers,
        ?array  $resales,
    ): string
    {
        // Validar existência do cliente
        if ($idCustomer <= 0 || $this->customerRepository->findByIdentifier((string)$idCustomer) === null) {
            throw new ApplicationException(
                'Cliente não encontrado',
                'O cliente especificado para o projeto não existe.',
                'customer_not_found'
            );
        }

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

        return $project->id();
    }

    /**
     * Lista projetos com filtros opcionais.
     */
    public function listProjects(?ProjectFilter $filter): array
    {
        $projects = $this->projectRepository->list($filter);
        return array_map(function($p) {
            $data = $p->toArray();
            $idCustomer = $p->idCustomer();
            if ($idCustomer !== null) {
                $customer = $this->customerRepository->findByIdentifier((string)$idCustomer);
                $data['customer'] = $customer ? [
                    'uuid' => $customer->uuid()->value(),
                    'brandName' => $customer->brandName()?->value(),
                    'cnpj' => $customer->cnpj()->value(),
                    'idCustomer' => $idCustomer,
                ] : null;
            } else {
                $data['customer'] = null;
            }
            unset($data['idCustomer']);
            return $data;
        }, $projects);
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
    ): string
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

        // Regras de cliente obrigatório
        if ($idCustomer !== null) {
            if ($idCustomer <= 0 || $this->customerRepository->findByIdentifier((string)$idCustomer) === null) {
                throw new ApplicationException(
                    'Cliente não encontrado',
                    'O cliente informado para o projeto não existe.',
                    'customer_not_found'
                );
            }
            // Atualiza vínculo do projeto com cliente
            if (method_exists($project, 'changeCustomer')) {
                $project->changeCustomer($idCustomer);
            }
        } else {
            // Se o projeto ainda não tem cliente, impedir edição sem definir um
            if ($project->idCustomer() === null) {
                throw new ApplicationException(
                    'Cliente obrigatório',
                    'Este projeto não possui cliente vinculado. Informe idCustomer para prosseguir.',
                    'customer_required'
                );
            }
        }

        $this->saveComponentsToProject($project, $kits, $handlings, $logistics, $bvsOvers, $resales);

        $this->projectRepository->save($project);

        return $project->id();
    }

    /**
     * Busca um projeto por identificador.
     */
    public function findProject(string $identifier): ?array
    {
        $project = $this->projectRepository->findByIdentifier($identifier);
        if (!$project) return null;

        $data = $project->toArray();

        // Enriquecer com dados do cliente (uuid, name, cnpj) sob a chave 'customer'
        $idCustomer = $project->idCustomer();
        if ($idCustomer !== null) {
            $customer = $this->customerRepository->findByIdentifier((string)$idCustomer);
            if ($customer) {
                $data['customer'] = [
                    'uuid' => $customer->uuid()->value(),
                    'brandName' => $customer->brandName()?->value(),
                    'cnpj' => $customer->cnpj()->value(),
                    'idCustomer' => $idCustomer,
                ];
            } else {
                // Caso o vínculo esteja inconsistente
                $data['customer'] = null;
            }
        } else {
            $data['customer'] = null;
        }

        // Remover idCustomer para não duplicar a informação
        unset($data['idCustomer']);

        return $data;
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

        // === Kits ===
        if (!empty($kits)) {
            $kitsCreated = [];
            foreach ($kits as $currentKit) {
                $kitCreated = ProjectKit::register(
                    $currentKit['id'],
                    Id::fromOptional($currentKit['idParent'] ?? null),
                    Name::fromString($currentKit['name']),
                    Quantity::fromNumber($currentKit['quantity'], 'Quantity'),
                    $this->loadListCostExtra($currentKit['extraCosts']),
                    Amount::fromSelling($currentKit['sellingUnitary'], 'Selling Unitary de KIT')
                );

                if (!empty(trim($currentKit['status'] ?? ''))) {
                    $kitCreated->changeStatus(Status::fromString($currentKit['status']));
                }

                // Componentes internos do KIT
                if (!empty($currentKit['handlings'])) {
                    $kitHandlings = [];
                    foreach ($currentKit['handlings'] as $currentHandling) {
                        $handlingCreated = ProjectHandling::register(
                            $currentHandling['id'],
                            Id::fromOptional($currentHandling['idParent'] ?? null),
                            Description::fromString($currentHandling['description']),
                            Quantity::fromNumber($currentHandling['quantity'], 'Quantity de Handling'),
                            Amount::fromOptional($currentHandling['costLabour'], 'Cost Labour de Handling'),
                            $this->loadListCostExtra($currentHandling['extraCosts']),
                            Amount::fromSelling($currentHandling['sellingUnitary'], 'Selling Unitary de Handling')
                        );
                        if (!empty(trim($currentHandling['status'] ?? ''))) {
                            $handlingCreated->changeStatus(Status::fromString($currentHandling['status']));
                        }
                        $kitHandlings[] = $handlingCreated;
                    }
                    $kitCreated->setHandlings($kitHandlings);
                }

                if (!empty($currentKit['logistics'])) {
                    $kitLogistics = [];
                    foreach ($currentKit['logistics'] as $currentLogistic) {
                        $logisticCreated = ProjectLogistics::register(
                            $currentLogistic['id'],
                            Id::fromOptional($currentLogistic['idParent'] ?? null),
                            Description::fromString($currentLogistic['description']),
                            $this->loadListFreight($currentLogistic['freights']),
                            Amount::fromSelling($currentLogistic['sellingFreight'], 'Selling de Freight'),
                            Amount::fromPercentage($currentLogistic['markupPercent'], 'Markup Percentage de Freight')
                        );
                        if (!empty(trim($currentLogistic['status'] ?? ''))) {
                            $logisticCreated->changeStatus(Status::fromString($currentLogistic['status']));
                        }
                        $kitLogistics[] = $logisticCreated;
                    }
                    $kitCreated->setLogistics($kitLogistics);
                }

                if (!empty($currentKit['bvsOvers'])) {
                    $kitBvovers = [];
                    foreach ($currentKit['bvsOvers'] as $currentBvOver) {
                        $bvOverCreated = ProjectBvover::register(
                            $currentBvOver['id'],
                            Id::fromOptional($currentBvOver['idParent'] ?? null),
                            Name::fromString($this->requireString($currentBvOver, 'productName', 'BV & Over (KIT)')),
                            $currentBvOver['productDetails'],
                            Quantity::fromNumber($currentBvOver['quantity'], 'Quantity de BV & Over'),
                            Amount::fromSelling($currentBvOver['costUnitary'], 'Cust Unitary de BV & Over'),
                            Amount::fromSelling($currentBvOver['costBvPercent'], 'Cust BV Percentage de BV & Over'),
                            Amount::fromOptional($currentBvOver['sellingOver'], 'Selling Over de BV & Over'),
                            Amount::fromSelling($currentBvOver['sellingUnitary'], 'Selling Unitary de BV & Over'),
                            Amount::fromOptional($currentBvOver['sellingRetentionPercent'], 'Selling Retention Percentage de BV & Over')
                        );
                        if (!empty(trim($currentBvOver['status'] ?? ''))) {
                            $bvOverCreated->changeStatus(Status::fromString($currentBvOver['status']));
                        }
                        $kitBvovers[] = $bvOverCreated;
                    }
                    $kitCreated->setBvsOvers($kitBvovers);
                }

                if (!empty($currentKit['resales'])) {
                    $kitResales = [];
                    foreach ($currentKit['resales'] as $currentResale) {
                        $resaleCreated = ProjectResale::register(
                            $currentResale['id'],
                            Id::fromOptional($currentResale['idParent'] ?? null),
                            Quantity::fromNumber($currentResale['quantity'], 'Quantity de Resale'),
                            Quantity::fromNumber($currentResale['quantityExtra'], 'Quantity Extra de Resale'),
                            Amount::fromOptional($currentResale['costPurchase'], 'Cost Purchase de Resale'),
                            Amount::fromPercentage($currentResale['costTaxes'], 'Cost Taxes de Resale'),
                            $this->loadListFreight($currentResale['freights']) ?? [],
                            $this->loadListCostExtra($currentResale['extraCosts']) ?? [],
                            Amount::fromSelling($currentResale['sellingUnitary'], 'Selling Unitary de Resale'),
                            Amount::fromPercentage($currentResale['sellingTaxes'], 'Selling Taxes de Resale'),
                        );
                        if (!empty(trim($currentResale['status'] ?? ''))) {
                            $resaleCreated->changeStatus(Status::fromString($currentResale['status']));
                        }
                        $kitResales[] = $resaleCreated;
                    }
                    $kitCreated->setResales($kitResales);
                }
                $kitsCreated[] = $kitCreated;
            }
            $project->setKits($kitsCreated);
        }

        // === Handlings ===
        if (!empty($handlings)) {
            $handlingsCreated = [];
            foreach ($handlings as $currentHandling) {
                $handlingCreated = ProjectHandling::register(
                    $currentHandling['id'],
                    Id::fromOptional($currentHandling['idParent'] ?? null),
                    Description::fromString($currentHandling['description']),
                    Quantity::fromNumber($currentHandling['quantity'], 'Quantity de Handling'),
                    Amount::fromOptional($currentHandling['costLabour'], 'Cost Labour de Handling'),
                    $this->loadListCostExtra($currentHandling['extraCosts']),
                    Amount::fromSelling($currentHandling['sellingUnitary'], 'Selling Unitary de Handling')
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
            $logisticsCreated = [];
            foreach ($logistics as $currentLogistic) {
                $logisticCreated = ProjectLogistics::register(
                    $currentLogistic['id'],
                    Id::fromOptional($currentLogistic['idParent'] ?? null),
                    Description::fromString($currentLogistic['description']),
                    $this->loadListFreight($currentLogistic['freights']),
                    Amount::fromSelling($currentLogistic['sellingFreight'], 'Selling de Freight'),
                    Amount::fromPercentage($currentLogistic['markupPercent'], 'Markup Percentage de Freight')
                );
                if (!empty(trim($currentLogistic['status'] ?? ''))) {
                    $logisticCreated->changeStatus(Status::fromString($currentLogistic['status']));
                }
                $logisticsCreated[] = $logisticCreated;
            }
            $project->setLogistics($logisticsCreated);
        }

        // === BV Overs ===
        if (!empty($bvsOvers)) {
            $bvsOversCreated = [];
            foreach ($bvsOvers as $currentBvOver) {
                $bvOverCreated = ProjectBvover::register(
                    $currentBvOver['id'],
                    Id::fromOptional($currentBvOver['idParent'] ?? null),
                    Name::fromString($this->requireString($currentBvOver, 'productName', 'BV & Over')),
                    $currentBvOver['productDetails'],
                    Quantity::fromNumber($currentBvOver['quantity'], 'Quantity de BV & Over'),
                    Amount::fromSelling($currentBvOver['costUnitary'], 'Cust Unitary de BV & Over'),
                    Amount::fromSelling($currentBvOver['costBvPercent'], 'Cust BV Percentage de BV & Over'),
                    Amount::fromOptional($currentBvOver['sellingOver'], 'Selling Over de BV & Over'),
                    Amount::fromSelling($currentBvOver['sellingUnitary'], 'Selling Unitary de BV & Over'),
                    Amount::fromOptional($currentBvOver['sellingRetentionPercent'], 'Selling Retention Percentage de BV & Over')
                );
                if (!empty(trim($currentBvOver['status'] ?? ''))) {
                    $bvOverCreated->changeStatus(Status::fromString($currentBvOver['status']));
                }
                $bvsOversCreated[] = $bvOverCreated;
            }
            $project->setBvsOvers($bvsOversCreated);
        }

        // === Resales ===
        if (!empty($resales)) {
            $resalesCreated = [];
            foreach ($resales as $currentResale) {
                $resaleCreated = ProjectResale::register(
                    $currentResale['id'],
                    Id::fromOptional($currentResale['idParent'] ?? null),
                    Quantity::fromNumber($currentResale['quantity'], 'Quantity de Resale'),
                    Quantity::fromNumber($currentResale['quantityExtra'], 'Quantity Extra de Resale'),
                    Amount::fromOptional($currentResale['costPurchase'], 'Cost Purchase de Resale'),
                    Amount::fromPercentage($currentResale['costTaxes'], 'Cost Taxes de Resale'),
                    $this->loadListFreight($currentResale['freights']) ?? [],
                    $this->loadListCostExtra($currentResale['extraCosts']) ?? [],
                    Amount::fromSelling($currentResale['sellingUnitary'], 'Selling Unitary de Resale'),
                    Amount::fromPercentage($currentResale['sellingTaxes'], 'Selling Taxes de Resale'),
                );
                if (!empty(trim($currentResale['status'] ?? ''))) {
                    $resaleCreated->changeStatus(Status::fromString($currentResale['status']));
                }
                $resalesCreated[] = $resaleCreated;
            }
            $project->setResales($resalesCreated);
        }
    }

    /**
     * Cria lista de fretes.
     */
    private function loadListFreight(?array $listFreight): array
    {
        if (empty($listFreight)) return [];

        $listFreightCreated = [];
        foreach ($listFreight as $freight) {
            $listFreightCreated[] = ProjectFreight::register(
                $freight['id'],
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
                Amount::fromCost($freight['costFreight'], 'Cost de Freight'),
                \Battuta\Api\Domain\Project\VO\FreightCategory::fromString($freight['category'] ?? 'ENTRADA')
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
            $extraCostsCreated[] = ProjectCostExtra::register(
                $currentCostExtra['id'],
                Id::fromOptional($currentCostExtra['idParent'] ?? null),
                $currentCostExtra['costType'] ?? 'UNIT',
                $currentCostExtra['type'],
                Name::fromString($currentCostExtra['name']),
                Amount::fromCost($currentCostExtra['cost'], 'Cost de Extra Cost'),
            );
        }

        return $extraCostsCreated;
    }

    /**
     * Valida campo obrigatório do tipo string, lançando erro de aplicação com mensagem clara.
     */
    private function requireString(array $data, string $key, string $context): string
    {
        $value = $data[$key] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            throw new ApplicationException(
                'Campo obrigatório ausente',
                "O campo `$key` é obrigatório em $context.",
                'missing_field'
            );
        }
        return (string)$value;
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