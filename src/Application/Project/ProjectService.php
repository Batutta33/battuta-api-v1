<?php

namespace Battuta\Api\Application\Project;

use Battuta\Api\Domain\Project\Contracts\ProjectRepository;
use Battuta\Api\Domain\Project\Project;
use Battuta\Api\Domain\Project\DTO\ProjectFilter;
use Battuta\Api\Domain\Project\VO\Name as ProjectName;
use Battuta\Api\Domain\Project\VO\Description as ProjectDescription;
use Battuta\Api\Domain\Project\VO\Status as ProjectStatus;
use Battuta\Api\Domain\Project\Model\ProjectKit;
use Battuta\Api\Domain\Project\Model\ProjectHandling;
use Battuta\Api\Domain\Project\Model\ProjectLogistics;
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
     * @param array $listLogistics Array de dados para criação de logísticas (opcional)
     * @param array $bvovers Array de dados para criação de bvovers (opcional)
     * @param array $listResale Array de dados para criação de listResale (opcional)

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
        array $listLogistics = [],
        array $bvovers = [],
        array $listResale = [],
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

        // Criar e adicionar componentes se fornecidos
        $this->addComponentsToProject($project, $kits, $listHandling, $listLogistics, $bvovers, $listResale, $freights);

        // Persistir o projeto primeiro para obter o ID
        $this->projectRepository->save($project);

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
                'listLogistics' => $this->serializeCollection($project->listLogistics()),
                'bvovers' => $this->serializeCollection($project->bvovers()),
                'listResale' => $this->serializeCollection($project->listResale()),
                'extraCosts' => $this->serializeCollection($project->extraCosts()),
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
     * @param array $listLogistics Array de dados para atualização de logísticas (opcional)
     * @param array $bvovers Array de dados para atualização de bvovers (opcional)
     * @param array $listResale Array de dados para atualização de listResale (opcional)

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
        array $listLogistics = [],
        array $bvovers = [],
        array $listResale = [],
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
            $project->rename(ProjectName::fromString($name)); //changeName
        }

        if ($description !== null) {
            $project->changeDescription(ProjectDescription::fromString($description));
        }

        if ($status !== null) {
            $project->setStatus(ProjectStatus::fromString($status)); //changeStatus
        }

        // Nota: changeCustomer não existe na entidade Project
        // TODO: Implementar método para alterar customer se necessário

        // Atualizar componentes se fornecidos
        $this->updateComponentsInProject($project, $kits, $listHandling, $listLogistics, $bvovers, $listResale, $freights);

        // Persistir alterações básicas do projeto primeiro
        $this->projectRepository->save($project);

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
            'listLogistics' => $this->serializeCollection($project->listLogistics()),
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
     * @param array $listLogistics Dados das logísticas
     * @param array $bvovers Dados dos bvovers
     * @param array $listResale Dados das listResale

     * @param array $freights Dados dos freights
     */
    private function addComponentsToProject(
        Project $project,
        array $kits,
        array $listHandling,
        array $listLogistics,
        array $bvovers,
        array $listResale,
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
        foreach ($listLogistics as $logisticsData) {
            $logistics = ProjectLogistics::create(
                $projectId,
                $logisticsData['idKit'] ?? null,
                $logisticsData['description'] ?? null,
                $logisticsData['sellingFreight'] ?? null,
                $logisticsData['markupPercent'] ?? null,
                $logisticsData['resultUnitary'] ?? null,
                $logisticsData['resultTotal'] ?? null,
                $logisticsData['resultCm'] ?? null,
                $logisticsData['status'] ?? 'PENDING'
            );
            $componentsToAdd['listLogistics'][] = $logistics;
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
                $freightData['costFreight'] ?? null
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
        if (!empty($componentsToAdd['listLogistics'])) {
            $project->setListLogistics($componentsToAdd['listLogistics']);
        }
        if (!empty($componentsToAdd['bvovers'])) {
            $project->setBvovers($componentsToAdd['bvovers']);
        }
        if (!empty($componentsToAdd['listResale'])) {
            $project->setListResale($componentsToAdd['listResale']);
        }

        if (!empty($componentsToAdd['freights'])) {
            $project->setFreights($componentsToAdd['freights']);
        }

        // Os componentes foram adicionados ao projeto
        // O salvamento será feito pelo método chamador
    }

    /**
     * Atualiza componentes de um projeto existente durante a edição.
     * Esta implementação substitui completamente os componentes existentes pelos novos.
     * Para uma implementação mais sofisticada, seria necessário implementar lógica de merge/update.
     *
     * @param Project $project Projeto a ser atualizado
     * @param array $kits Dados dos kits
     * @param array $listHandling Dados dos listHandling
     * @param array $listLogistics Dados das logísticas
     * @param array $bvovers Dados dos bvovers
     * @param array $listResale Dados das listResale

     * @param array $freights Dados dos freights
     */
    private function updateComponentsInProject(
        Project $project,
        array $kits,
        array $listHandling,
        array $listLogistics,
        array $bvovers,
        array $listResale,
        array $freights
    ): void {
        // Se não há componentes para atualizar, não faz nada
        if (empty($kits) && empty($listHandling) && empty($listLogistics) && empty($bvovers) && empty($listResale) && empty($freights)) {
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
        if (!empty($listLogistics)) {
            foreach ($listLogistics as $logisticsData) {
                $logistics = ProjectLogistics::create(
                    $projectId,
                    $logisticsData['idKit'] ?? null,
                    $logisticsData['description'] ?? null,
                    $logisticsData['sellingFreight'] ?? null,
                    $logisticsData['markupPercent'] ?? null,
                    $logisticsData['resultUnitary'] ?? null,
                    $logisticsData['resultTotal'] ?? null,
                    $logisticsData['resultCm'] ?? null,
                    $logisticsData['status'] ?? 'PENDING'
                );
                $componentsToUpdate['listLogistics'][] = $logistics;
            }
        }

        // Criar novos bvovers (substitui os existentes)
        if (!empty($bvovers)) {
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
                $componentsToUpdate['bvovers'][] = $bvover;

            }
            
            // $project->setBvovers($componentsToUpdate['bvovers']);
        }

        // Criar novas listResale (substitui as existentes)
        if (!empty($listResale)) {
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
                $componentsToUpdate['listResale'][] = $resale;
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
                    $freightData['costFreight'] ?? null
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
        if (!empty($componentsToUpdate['listLogistics'])) {
            $project->setListLogistics($componentsToUpdate['listLogistics']);
        }
        if (!empty($componentsToUpdate['listResale'])) {
            $project->setListResale($componentsToUpdate['listResale']);
        }

        if (!empty($componentsToUpdate['freights'])) {
            $project->setFreights($componentsToUpdate['freights']);
        }

        // Os componentes foram atualizados no projeto
        // O salvamento será feito pelo método chamador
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
