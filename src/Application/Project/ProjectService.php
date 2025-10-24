<?php

namespace Battuta\Api\Application\Project;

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
use Battuta\Api\Domain\Project\Model\ProjectBvover;
use Battuta\Api\Domain\Project\Model\ProjectResale;
use Battuta\Api\Domain\Project\Model\ProjectFreight;
use Battuta\Api\Application\Project\DTO\CreateProjectOK;
use Battuta\Api\Application\Project\DTO\EditProjectOK;
use Battuta\Api\Application\Shared\Contracts\ClockPort;
use Battuta\Api\Application\Shared\Exception\ApplicationException;

/**
 * Serviço de aplicação para gerenciamento de projetos.
 * Implementa casos de uso de criação, listagem e edição de projetos.
 */
final class ProjectService
{
    public function __construct(
        private ProjectRepository $projectRepository,
        private ClockPort $clock
    ) {}

    /**
     * Cria um novo projeto.
     *
     * @param string $name Nome do projeto
     * @param string|null $description Descrição opcional do projeto
     * @param int|null $idCustomer ID do cliente (opcional)
     * @param string|null $status Status inicial (padrão: PENDING)
     * @param array $kits Array de dados para criação de kits (opcional)
     * @param array $listHandling Array de dados para criação de listHandling (opcional)
     * @param array $listLogistcs Array de dados para criação de logísticas (opcional)
     * @param array $bvovers Array de dados para criação de bvovers (opcional)
     * @param array $listResale Array de dados para criação de listResale (opcional)
     * @param array $handlings Array de dados para criação de handlings (opcional)
     * @param array $freights Array de dados para criação de freights (opcional)
     * @return CreateProjectOK Dados do projeto criado
     */
    public function createProject(
        string $name,
        ?string $description = null,
        ?int $idCustomer = null,
        ?string $status = null,
        array $kits = [],
        array $listHandling = [],
        array $listLogistcs = [],
        array $bvovers = [],
        array $listResale = [],
        array $handlings = [],
        array $freights = []
    ): CreateProjectOK {
        // Criar Value Objects
        $projectName = ProjectName::fromString($name);
        $projectDescription = $description ? ProjectDescription::fromString($description) : ProjectDescription::fromString('');
        $projectStatus = $status ? ProjectStatus::fromString($status) : ProjectStatus::fromString(ProjectStatus::PENDING);

        // Criar o projeto
        $project = Project::create(
            $projectName,
            $projectDescription,
            $idCustomer,
            $projectStatus
        );

        // Persistir o projeto primeiro para obter o ID
        $this->projectRepository->save($project);

        // Criar e adicionar componentes se fornecidos
        $this->addComponentsToProject($project, $kits, $listHandling, $listLogistcs, $bvovers, $listResale, $handlings, $freights);

        return new CreateProjectOK(
            uuid: $project->uuid()->value(),
            name: $project->name()->value(),
            description: $project->description()?->value(),
            status: $project->status()->value(),
            idCustomer: $project->idCustomer(),
            registeredAt: $project->registeredAt()
        );
    }

    /**
     * Lista projetos com filtros opcionais.
     *
     * @param ProjectFilter|null $filter Filtros de busca
     * @return array Lista de projetos com coleções hidratadas
     */
    public function listProjects(?ProjectFilter $filter = null): array
    {
        $projects = $this->projectRepository->list($filter);

        $result = [];
        foreach ($projects as $project) {
            $result[] = [
                'id' => $project->id(),
                'uuid' => $project->uuid()->value(),
                'name' => $project->name()->value(),
                'description' => $project->description()?->value(),
                'status' => $project->status()->value(),
                'idCustomer' => $project->idCustomer(),
                'registeredAt' => $project->registeredAt(),
                'updatedAt' => $project->updatedAt(),
                'kits' => $this->serializeCollection($project->kits()),
                'listHandling' => $this->serializeCollection($project->listHandling()),
                'listLogistcs' => $this->serializeCollection($project->listLogistcs()),
                'bvovers' => $this->serializeCollection($project->bvovers()),
                'listResale' => $this->serializeCollection($project->listResale()),
                'extraCosts' => $this->serializeCollection($project->extraCosts()),
                'handlings' => $this->serializeCollection($project->handlings()),
                'freights' => $this->serializeCollection($project->freights())
            ];
        }

        return $result;
    }

    /**
     * Edita um projeto existente.
     *
     * @param string $identifier ID ou UUID do projeto
     * @param string|null $name Novo nome (opcional)
     * @param string|null $description Nova descrição (opcional)
     * @param string|null $status Novo status (opcional)
     * @param int|null $idCustomer Novo ID do cliente (opcional)
     * @param array $kits Array de dados para atualização de kits (opcional)
     * @param array $listHandling Array de dados para atualização de listHandling (opcional)
     * @param array $listLogistcs Array de dados para atualização de logísticas (opcional)
     * @param array $bvovers Array de dados para atualização de bvovers (opcional)
     * @param array $listResale Array de dados para atualização de listResale (opcional)
     * @param array $handlings Array de dados para atualização de handlings (opcional)
     * @param array $freights Array de dados para atualização de freights (opcional)
     * @return EditProjectOK Dados do projeto editado
     * @throws ApplicationException Se projeto não encontrado
     */
    public function editProject(
        string $identifier,
        ?string $name = null,
        ?string $description = null,
        ?string $status = null,
        ?int $idCustomer = null,
        array $kits = [],
        array $listHandling = [],
        array $listLogistcs = [],
        array $bvovers = [],
        array $listResale = [],
        array $handlings = [],
        array $freights = []
    ): EditProjectOK {
        // Buscar projeto
        $project = $this->projectRepository->findByIdentifier($identifier);
        if (!$project) {
            throw new ApplicationException(
                'Projeto não encontrado',
                'O projeto especificado não foi encontrado no sistema.',
                'project_not_found'
            );
        }

        // Atualizar campos se fornecidos
        if ($name !== null) {
            $project->rename(ProjectName::fromString($name));
        }

        if ($description !== null) {
            $project->changeDescription(
                $description === '' ? ProjectDescription::fromString('') : ProjectDescription::fromString($description)
            );
        }

        if ($status !== null) {
            $project->setStatus(ProjectStatus::fromString($status));
        }

        // Nota: changeCustomer não existe na entidade Project
        // TODO: Implementar método para alterar customer se necessário

        // Persistir alterações básicas do projeto primeiro
        $this->projectRepository->save($project);

        // Atualizar componentes se fornecidos
        $this->updateComponentsInProject($project, $kits, $listHandling, $listLogistcs, $bvovers, $listResale, $handlings, $freights);

        return new EditProjectOK(
            uuid: $project->uuid()->value(),
            name: $project->name()->value(),
            description: $project->description()?->value(),
            status: $project->status()->value(),
            idCustomer: $project->idCustomer(),
            updatedAt: $project->updatedAt()
        );
    }

    /**
     * Busca um projeto por identificador.
     *
     * @param string $identifier ID ou UUID do projeto
     * @return array|null Dados do projeto com coleções hidratadas ou null se não encontrado
     */
    public function findProject(string $identifier): ?array
    {
        $project = $this->projectRepository->findByIdentifier($identifier);

        if (!$project) {
            return null;
        }

        return [
            'id' => $project->id(),
            'uuid' => $project->uuid()->value(),
            'name' => $project->name()->value(),
            'description' => $project->description()?->value(),
            'status' => $project->status()->value(),
            'idCustomer' => $project->idCustomer(),
            'registeredAt' => $project->registeredAt(),
            'updatedAt' => $project->updatedAt(),
            'kits' => $this->serializeCollection($project->kits()),
            'listHandling' => $this->serializeCollection($project->listHandling()),
            'listLogistcs' => $this->serializeCollection($project->listLogistcs()),
            'bvovers' => $this->serializeCollection($project->bvovers()),
            'listResale' => $this->serializeCollection($project->listResale()),
            'extraCosts' => $this->serializeCollection($project->extraCosts())
        ];
    }

    /**
     * Adiciona componentes ao projeto durante a criação.
     *
     * @param Project $project Projeto criado
     * @param array $kits Dados dos kits
     * @param array $listHandling Dados dos listHandling
     * @param array $listLogistcs Dados das logísticas
     * @param array $bvovers Dados dos bvovers
     * @param array $listResale Dados das listResale
     * @param array $handlings Dados dos handlings
     * @param array $freights Dados dos freights
     */
    private function addComponentsToProject(
        Project $project,
        array $kits,
        array $listHandling,
        array $listLogistcs,
        array $bvovers,
        array $listResale,
        array $handlings,
        array $freights
    ): void {
        $projectId = $project->id();
        $componentsToAdd = [];

        // Criar kits
        foreach ($kits as $kitData) {
            $kit = ProjectKit::create(
                $projectId,
                $kitData['idKit'] ?? null,
                $kitData['name'] ?? null,
                $kitData['quantity'] ?? null,
                $kitData['cost'] ?? null,
                $kitData['costExtra'] ?? null,
                $kitData['selling'] ?? null,
                $kitData['status'] ?? ProjectKit::STATUS_PENDING
            );
            $componentsToAdd['kits'][] = $kit;
        }

        // Criar listHandling
        foreach ($listHandling as $handlingData) {
            $handling = ProjectHandling::create(
                $projectId,
                $handlingData['idKit'] ?? null,
                $handlingData['description'] ?? null,
                $handlingData['quantity'] ?? null,
                $handlingData['costLabour'] ?? null,
                $handlingData['costUnitary'] ?? null,
                $handlingData['costExtra'] ?? null,
                $handlingData['sellingUnitary'] ?? null,
                $handlingData['status'] ?? ProjectHandling::STATUS_PENDING
            );
            $componentsToAdd['listHandling'][] = $handling;
        }

        // Criar logísticas
        foreach ($listLogistcs as $logistcsData) {
            $logistcs = ProjectLogistcs::create(
                $projectId,
                $logistcsData['idKit'] ?? null,
                $logistcsData['description'] ?? null,
                $logistcsData['originCity'] ?? null,
                $logistcsData['originState'] ?? null,
                $logistcsData['destinationCity'] ?? null,
                $logistcsData['destinationState'] ?? null,
                $logistcsData['cargoDescription'] ?? null,
                $logistcsData['cargoHeight'] ?? null,
                $logistcsData['cargoWidth'] ?? null,
                $logistcsData['cargoDepth'] ?? null,
                $logistcsData['cargoWeight'] ?? null,
                $logistcsData['costFreight'] ?? null,
                $logistcsData['sellingFreight'] ?? null,
                $logistcsData['markupPercent'] ?? null,
                $logistcsData['resultUnitary'] ?? null,
                $logistcsData['resultTotal'] ?? null,
                $logistcsData['resultCm'] ?? null,
                $logistcsData['status'] ?? 'PENDING'
            );
            $componentsToAdd['listLogistcs'][] = $logistcs;
        }

        // Criar bvovers
        foreach ($bvovers as $bvoverData) {
            $bvover = ProjectBvover::create(
                $projectId,
                $bvoverData['idKit'] ?? null,
                $bvoverData['productName'] ?? null,
                $bvoverData['productDetails'] ?? null,
                $bvoverData['quantity'] ?? null,
                $bvoverData['costUnitary'] ?? null,
                $bvoverData['costBvPercent'] ?? null,
                $bvoverData['sellingOver'] ?? null,
                $bvoverData['sellingUnitary'] ?? null,
                $bvoverData['sellingRetentionPercent'] ?? null,
                $bvoverData['status'] ?? ProjectBvover::STATUS_PENDING
            );
            $componentsToAdd['bvovers'][] = $bvover;
        }

        // Criar listResale
        foreach ($listResale as $resaleData) {
            $resale = ProjectResale::create(
                $projectId,
                $resaleData['idKit'] ?? null,
                $resaleData['quantity'] ?? null,
                $resaleData['quantityExtra'] ?? null,
                $resaleData['costUnitary'] ?? null,
                $resaleData['costFreightIn'] ?? null,
                $resaleData['costFreightInPercent'] ?? null,
                $resaleData['costTaxes'] ?? null,
                $resaleData['costExtra'] ?? null,
                $resaleData['sellingUnitary'] ?? null,
                $resaleData['sellingFreightOut'] ?? null,
                $resaleData['sellingFreightOutPercent'] ?? null,
                $resaleData['sellingTaxes'] ?? null,
                $resaleData['status'] ?? ProjectResale::STATUS_PENDING
            );
            $componentsToAdd['listResale'][] = $resale;
        }

        // Criar handlings
        foreach ($handlings as $handlingData) {
            $handling = ProjectHandling::create(
                $projectId,
                $handlingData['idKit'] ?? null,
                $handlingData['description'] ?? null,
                $handlingData['quantity'] ?? null,
                $handlingData['costLabour'] ?? null,
                $handlingData['costExtra'] ?? null,
                $handlingData['costUnitary'] ?? null,
                $handlingData['costTotal'] ?? null,
                $handlingData['sellingUnitary'] ?? null,
                $handlingData['sellingTotal'] ?? null,
                $handlingData['status'] ?? ProjectHandling::STATUS_PENDING
            );
            $componentsToAdd['handlings'][] = $handling;
        }

        // Criar freights
        foreach ($freights as $freightData) {
            $freight = ProjectFreight::create(
                $projectId,
                $freightData['idLogistics'] ?? null,
                $freightData['idResale'] ?? null,
                $freightData['originCity'] ?? null,
                $freightData['originState'] ?? null,
                $freightData['destinationCity'] ?? null,
                $freightData['destinationState'] ?? null,
                $freightData['cargoDescription'] ?? null,
                $freightData['cargoHeight'] ?? null,
                $freightData['cargoWidth'] ?? null,
                $freightData['cargoDepth'] ?? null,
                $freightData['cargoWeight'] ?? null,
                $freightData['costFreight'] ?? null,
                $freightData['status'] ?? ProjectFreight::STATUS_PENDING
            );
            $componentsToAdd['freights'][] = $freight;
        }

        // Adicionar componentes ao projeto
        if (!empty($componentsToAdd['kits'])) {
            $project->setKits($componentsToAdd['kits']);
        }
        if (!empty($componentsToAdd['listHandling'])) {
            $project->setListHandling($componentsToAdd['listHandling']);
        }
        if (!empty($componentsToAdd['listLogistcs'])) {
            $project->setlistLogistcs($componentsToAdd['listLogistcs']);
        }
        if (!empty($componentsToAdd['bvovers'])) {
            $project->setBvovers($componentsToAdd['bvovers']);
        }
        if (!empty($componentsToAdd['listResale'])) {
            $project->setListResale($componentsToAdd['listResale']);
        }
        if (!empty($componentsToAdd['handlings'])) {
            $project->setHandlings($componentsToAdd['handlings']);
        }
        if (!empty($componentsToAdd['freights'])) {
            $project->setFreights($componentsToAdd['freights']);
        }

        // Persistir o projeto com os componentes
        $this->projectRepository->save($project);
    }

    /**
     * Atualiza componentes de um projeto existente durante a edição.
     * Esta implementação substitui completamente os componentes existentes pelos novos.
     * Para uma implementação mais sofisticada, seria necessário implementar lógica de merge/update.
     *
     * @param Project $project Projeto a ser atualizado
     * @param array $kits Dados dos kits
     * @param array $listHandling Dados dos listHandling
     * @param array $listLogistcs Dados das logísticas
     * @param array $bvovers Dados dos bvovers
     * @param array $listResale Dados das listResale
     * @param array $handlings Dados dos handlings
     * @param array $freights Dados dos freights
     */
    private function updateComponentsInProject(
        Project $project,
        array $kits,
        array $listHandling,
        array $listLogistcs,
        array $bvovers,
        array $listResale,
        array $handlings,
        array $freights
    ): void {
        // Se não há componentes para atualizar, não faz nada
        if (empty($kits) && empty($listHandling) && empty($listLogistcs) && empty($bvovers) && empty($listResale) && empty($handlings) && empty($freights)) {
            return;
        }

        $projectId = $project->id();
        $componentsToUpdate = [];

        // Criar novos kits (substitui os existentes)
        if (!empty($kits)) {
            foreach ($kits as $kitData) {
                $kit = ProjectKit::create(
                    $projectId,
                    $kitData['idKit'] ?? null,
                    $kitData['name'] ?? null,
                    $kitData['quantity'] ?? null,
                    $kitData['cost'] ?? null,
                    $kitData['costExtra'] ?? null,
                    $kitData['selling'] ?? null,
                    $kitData['status'] ?? ProjectKit::STATUS_PENDING
                );
                $componentsToUpdate['kits'][] = $kit;
            }
        }

        // Criar novos listHandling (substitui os existentes)
        if (!empty($listHandling)) {
            foreach ($listHandling as $handlingData) {
                $handling = ProjectHandling::create(
                    $projectId,
                    $handlingData['idKit'] ?? null,
                    $handlingData['description'] ?? null,
                    $handlingData['quantity'] ?? null,
                    $handlingData['costLabour'] ?? null,
                    $handlingData['costUnitary'] ?? null,
                    $handlingData['costExtra'] ?? null,
                    $handlingData['sellingUnitary'] ?? null,
                    $handlingData['status'] ?? ProjectHandling::STATUS_PENDING
                );
                $componentsToUpdate['listHandling'][] = $handling;
            }
        }

        // Criar novas logísticas (substitui as existentes)
        if (!empty($listLogistcs)) {
            foreach ($listLogistcs as $logistcsData) {
                $logistcs = ProjectLogistcs::create(
                    $projectId,
                    $logistcsData['idKit'] ?? null,
                    $logistcsData['description'] ?? null,
                    $logistcsData['quantity'] ?? null,
                    $logistcsData['costLabour'] ?? null,
                    $logistcsData['costUnitary'] ?? null,
                    $logistcsData['costExtra'] ?? null,
                    $logistcsData['sellingUnitary'] ?? null,
                    $logistcsData['status'] ?? ProjectLogistcs::STATUS_PENDING
                );
                $componentsToUpdate['listLogistcs'][] = $logistcs;
            }
        }

        // Criar novos bvovers (substitui os existentes)
        if (!empty($bvovers)) {
            foreach ($bvovers as $bvoverData) {
                $bvover = ProjectBvover::create(
                    $projectId,
                    $bvoverData['idKit'] ?? null,
                    $bvoverData['description'] ?? null,
                    $bvoverData['quantity'] ?? null,
                    $bvoverData['costLabour'] ?? null,
                    $bvoverData['costUnitary'] ?? null,
                    $bvoverData['costExtra'] ?? null,
                    $bvoverData['sellingUnitary'] ?? null,
                    $bvoverData['status'] ?? ProjectBvover::STATUS_PENDING
                );
                $componentsToUpdate['bvovers'][] = $bvover;
            }
        }

        // Criar novas listResale (substitui as existentes)
        if (!empty($listResale)) {
            foreach ($listResale as $resaleData) {
                $resale = ProjectResale::create(
                    $projectId,
                    $resaleData['idKit'] ?? null,
                    $resaleData['description'] ?? null,
                    $resaleData['quantity'] ?? null,
                    $resaleData['costLabour'] ?? null,
                    $resaleData['costUnitary'] ?? null,
                    $resaleData['costExtra'] ?? null,
                    $resaleData['sellingUnitary'] ?? null,
                    $resaleData['status'] ?? ProjectResale::STATUS_PENDING
                );
                $componentsToUpdate['listResale'][] = $resale;
            }
        }

        // Criar novos handlings (substitui os existentes)
        if (!empty($handlings)) {
            foreach ($handlings as $handlingData) {
                $handling = ProjectHandling::create(
                    $projectId,
                    $handlingData['idKit'] ?? null,
                    $handlingData['description'] ?? null,
                    $handlingData['quantity'] ?? null,
                    $handlingData['costLabour'] ?? null,
                    $handlingData['costExtra'] ?? null,
                    $handlingData['costUnitary'] ?? null,
                    $handlingData['costTotal'] ?? null,
                    $handlingData['sellingUnitary'] ?? null,
                    $handlingData['sellingTotal'] ?? null,
                    $handlingData['status'] ?? ProjectHandling::STATUS_PENDING
                );
                $componentsToUpdate['handlings'][] = $handling;
            }
        }

        // Criar novos freights (substitui os existentes)
        if (!empty($freights)) {
            foreach ($freights as $freightData) {
                $freight = ProjectFreight::create(
                    $projectId,
                    $freightData['idLogistics'] ?? null,
                    $freightData['idResale'] ?? null,
                    $freightData['originCity'] ?? null,
                    $freightData['originState'] ?? null,
                    $freightData['destinationCity'] ?? null,
                    $freightData['destinationState'] ?? null,
                    $freightData['cargoDescription'] ?? null,
                    $freightData['cargoHeight'] ?? null,
                    $freightData['cargoWidth'] ?? null,
                    $freightData['cargoDepth'] ?? null,
                    $freightData['cargoWeight'] ?? null,
                    $freightData['costFreight'] ?? null,
                    $freightData['status'] ?? ProjectFreight::STATUS_PENDING
                );
                $componentsToUpdate['freights'][] = $freight;
            }
        }

        // Atualizar componentes no projeto (substitui completamente)
        if (!empty($componentsToUpdate['kits'])) {
            $project->setKits($componentsToUpdate['kits']);
        }
        if (!empty($componentsToUpdate['listHandling'])) {
            $project->setListHandling($componentsToUpdate['listHandling']);
        }
        if (!empty($componentsToUpdate['listLogistcs'])) {
            $project->setlistLogistcs($componentsToUpdate['listLogistcs']);
        }
        if (!empty($componentsToUpdate['bvovers'])) {
            $project->setBvovers($componentsToUpdate['bvovers']);
        }
        if (!empty($componentsToUpdate['listResale'])) {
            $project->setListResale($componentsToUpdate['listResale']);
        }
        if (!empty($componentsToUpdate['handlings'])) {
            $project->setHandlings($componentsToUpdate['handlings']);
        }
        if (!empty($componentsToUpdate['freights'])) {
            $project->setFreights($componentsToUpdate['freights']);
        }

        // Persistir o projeto com os componentes atualizados
        $this->projectRepository->save($project);
    }

    /**
     * Serializa uma coleção de objetos para array.
     * Utiliza o método toArray() se disponível, caso contrário converte propriedades públicas.
     *
     * @param array $collection Coleção de objetos
     * @return array Array serializado
     */
    private function serializeCollection(array $collection): array
    {
        $result = [];
        foreach ($collection as $item) {
            if (method_exists($item, 'toArray')) {
                $result[] = $item->toArray();
            } else {
                // Fallback: serializar propriedades públicas
                $result[] = get_object_vars($item);
            }
        }
        return $result;
    }
}
