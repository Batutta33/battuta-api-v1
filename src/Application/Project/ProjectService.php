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
use Battuta\Api\Domain\Project\Model\ProjectManuseio;
use Battuta\Api\Domain\Project\Model\ProjectLogistica;
use Battuta\Api\Domain\Project\Model\ProjectBvover;
use Battuta\Api\Domain\Project\Model\ProjectRevenda;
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
     * @param array $manuseios Array de dados para criação de manuseios (opcional)
     * @param array $logisticas Array de dados para criação de logísticas (opcional)
     * @param array $bvovers Array de dados para criação de bvovers (opcional)
     * @param array $revendas Array de dados para criação de revendas (opcional)
     * @return CreateProjectOK Dados do projeto criado
     */
    public function createProject(
        string $name,
        ?string $description = null,
        ?int $idCustomer = null,
        ?string $status = null,
        array $kits = [],
        array $manuseios = [],
        array $logisticas = [],
        array $bvovers = [],
        array $revendas = []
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
        $this->addComponentsToProject($project, $kits, $manuseios, $logisticas, $bvovers, $revendas);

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
                'manuseios' => $this->serializeCollection($project->manuseios()),
                'logisticas' => $this->serializeCollection($project->logisticas()),
                'bvovers' => $this->serializeCollection($project->bvovers()),
                'revendas' => $this->serializeCollection($project->revendas()),
                'extraCosts' => $this->serializeCollection($project->extraCosts())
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
     * @param array $manuseios Array de dados para atualização de manuseios (opcional)
     * @param array $logisticas Array de dados para atualização de logísticas (opcional)
     * @param array $bvovers Array de dados para atualização de bvovers (opcional)
     * @param array $revendas Array de dados para atualização de revendas (opcional)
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
        array $manuseios = [],
        array $logisticas = [],
        array $bvovers = [],
        array $revendas = []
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
        $this->updateComponentsInProject($project, $kits, $manuseios, $logisticas, $bvovers, $revendas);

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
            'manuseios' => $this->serializeCollection($project->manuseios()),
            'logisticas' => $this->serializeCollection($project->logisticas()),
            'bvovers' => $this->serializeCollection($project->bvovers()),
            'revendas' => $this->serializeCollection($project->revendas()),
            'extraCosts' => $this->serializeCollection($project->extraCosts())
        ];
    }

    /**
     * Adiciona componentes ao projeto durante a criação.
     *
     * @param Project $project Projeto criado
     * @param array $kits Dados dos kits
     * @param array $manuseios Dados dos manuseios
     * @param array $logisticas Dados das logísticas
     * @param array $bvovers Dados dos bvovers
     * @param array $revendas Dados das revendas
     */
    private function addComponentsToProject(
        Project $project,
        array $kits,
        array $manuseios,
        array $logisticas,
        array $bvovers,
        array $revendas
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

        // Criar manuseios
        foreach ($manuseios as $manuseioData) {
            $manuseio = ProjectManuseio::create(
                $projectId,
                $manuseioData['idKit'] ?? null,
                $manuseioData['description'] ?? null,
                $manuseioData['quantity'] ?? null,
                $manuseioData['costLabour'] ?? null,
                $manuseioData['costUnitary'] ?? null,
                $manuseioData['costExtra'] ?? null,
                $manuseioData['sellingUnitary'] ?? null,
                $manuseioData['status'] ?? ProjectManuseio::STATUS_PENDING
            );
            $componentsToAdd['manuseios'][] = $manuseio;
        }

        // Criar logísticas
        foreach ($logisticas as $logisticaData) {
            $logistica = ProjectLogistica::create(
                $projectId,
                $logisticaData['idKit'] ?? null,
                $logisticaData['description'] ?? null,
                $logisticaData['originCity'] ?? null,
                $logisticaData['originState'] ?? null,
                $logisticaData['destinationCity'] ?? null,
                $logisticaData['destinationState'] ?? null,
                $logisticaData['cargoDescription'] ?? null,
                $logisticaData['cargoHeight'] ?? null,
                $logisticaData['cargoWidth'] ?? null,
                $logisticaData['cargoDepth'] ?? null,
                $logisticaData['cargoWeight'] ?? null,
                $logisticaData['costFreight'] ?? null,
                $logisticaData['sellingFreight'] ?? null,
                $logisticaData['markupPercent'] ?? null,
                $logisticaData['resultUnitary'] ?? null,
                $logisticaData['resultTotal'] ?? null,
                $logisticaData['resultCm'] ?? null,
                $logisticaData['status'] ?? 'PENDING'
            );
            $componentsToAdd['logisticas'][] = $logistica;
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

        // Criar revendas
        foreach ($revendas as $revendaData) {
            $revenda = ProjectRevenda::create(
                $projectId,
                $revendaData['idKit'] ?? null,
                $revendaData['quantity'] ?? null,
                $revendaData['quantityExtra'] ?? null,
                $revendaData['costUnitary'] ?? null,
                $revendaData['costFreightIn'] ?? null,
                $revendaData['costFreightInPercent'] ?? null,
                $revendaData['costTaxes'] ?? null,
                $revendaData['costExtra'] ?? null,
                $revendaData['sellingUnitary'] ?? null,
                $revendaData['sellingFreightOut'] ?? null,
                $revendaData['sellingFreightOutPercent'] ?? null,
                $revendaData['sellingTaxes'] ?? null,
                $revendaData['status'] ?? ProjectRevenda::STATUS_PENDING
            );
            $componentsToAdd['revendas'][] = $revenda;
        }

        // Adicionar componentes ao projeto
        if (!empty($componentsToAdd['kits'])) {
            $project->setKits($componentsToAdd['kits']);
        }
        if (!empty($componentsToAdd['manuseios'])) {
            $project->setManuseios($componentsToAdd['manuseios']);
        }
        if (!empty($componentsToAdd['logisticas'])) {
            $project->setLogisticas($componentsToAdd['logisticas']);
        }
        if (!empty($componentsToAdd['bvovers'])) {
            $project->setBvovers($componentsToAdd['bvovers']);
        }
        if (!empty($componentsToAdd['revendas'])) {
            $project->setRevendas($componentsToAdd['revendas']);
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
     * @param array $manuseios Dados dos manuseios
     * @param array $logisticas Dados das logísticas
     * @param array $bvovers Dados dos bvovers
     * @param array $revendas Dados das revendas
     */
    private function updateComponentsInProject(
        Project $project,
        array $kits,
        array $manuseios,
        array $logisticas,
        array $bvovers,
        array $revendas
    ): void {
        // Se não há componentes para atualizar, não faz nada
        if (empty($kits) && empty($manuseios) && empty($logisticas) && empty($bvovers) && empty($revendas)) {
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

        // Criar novos manuseios (substitui os existentes)
        if (!empty($manuseios)) {
            foreach ($manuseios as $manuseioData) {
                $manuseio = ProjectManuseio::create(
                    $projectId,
                    $manuseioData['idKit'] ?? null,
                    $manuseioData['description'] ?? null,
                    $manuseioData['quantity'] ?? null,
                    $manuseioData['costLabour'] ?? null,
                    $manuseioData['costUnitary'] ?? null,
                    $manuseioData['costExtra'] ?? null,
                    $manuseioData['sellingUnitary'] ?? null,
                    $manuseioData['status'] ?? ProjectManuseio::STATUS_PENDING
                );
                $componentsToUpdate['manuseios'][] = $manuseio;
            }
        }

        // Criar novas logísticas (substitui as existentes)
        if (!empty($logisticas)) {
            foreach ($logisticas as $logisticaData) {
                $logistica = ProjectLogistica::create(
                    $projectId,
                    $logisticaData['idKit'] ?? null,
                    $logisticaData['description'] ?? null,
                    $logisticaData['quantity'] ?? null,
                    $logisticaData['costLabour'] ?? null,
                    $logisticaData['costUnitary'] ?? null,
                    $logisticaData['costExtra'] ?? null,
                    $logisticaData['sellingUnitary'] ?? null,
                    $logisticaData['status'] ?? ProjectLogistica::STATUS_PENDING
                );
                $componentsToUpdate['logisticas'][] = $logistica;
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

        // Criar novas revendas (substitui as existentes)
        if (!empty($revendas)) {
            foreach ($revendas as $revendaData) {
                $revenda = ProjectRevenda::create(
                    $projectId,
                    $revendaData['idKit'] ?? null,
                    $revendaData['description'] ?? null,
                    $revendaData['quantity'] ?? null,
                    $revendaData['costLabour'] ?? null,
                    $revendaData['costUnitary'] ?? null,
                    $revendaData['costExtra'] ?? null,
                    $revendaData['sellingUnitary'] ?? null,
                    $revendaData['status'] ?? ProjectRevenda::STATUS_PENDING
                );
                $componentsToUpdate['revendas'][] = $revenda;
            }
        }

        // Atualizar componentes no projeto (substitui completamente)
        if (!empty($componentsToUpdate['kits'])) {
            $project->setKits($componentsToUpdate['kits']);
        }
        if (!empty($componentsToUpdate['manuseios'])) {
            $project->setManuseios($componentsToUpdate['manuseios']);
        }
        if (!empty($componentsToUpdate['logisticas'])) {
            $project->setLogisticas($componentsToUpdate['logisticas']);
        }
        if (!empty($componentsToUpdate['bvovers'])) {
            $project->setBvovers($componentsToUpdate['bvovers']);
        }
        if (!empty($componentsToUpdate['revendas'])) {
            $project->setRevendas($componentsToUpdate['revendas']);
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