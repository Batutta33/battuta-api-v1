<?php

namespace Battuta\Api\Application\Project;

use Battuta\Api\Domain\Project\Contracts\ProjectRepository;
use Battuta\Api\Domain\Project\Project;
use Battuta\Api\Domain\Project\DTO\ProjectFilter;
use Battuta\Api\Domain\Project\VO\Uuid as ProjectUuid;
use Battuta\Api\Domain\Project\VO\Name as ProjectName;
use Battuta\Api\Domain\Project\VO\Description as ProjectDescription;
use Battuta\Api\Domain\Project\VO\Status as ProjectStatus;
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
     * @return CreateProjectOK Dados do projeto criado
     */
    public function createProject(
        string $name,
        ?string $description = null,
        ?int $idCustomer = null,
        ?string $status = null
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

        // Persistir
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
     * @return array Lista de projetos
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
                'updatedAt' => $project->updatedAt()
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
     * @return EditProjectOK Dados do projeto editado
     * @throws ApplicationException Se projeto não encontrado
     */
    public function editProject(
        string $identifier,
        ?string $name = null,
        ?string $description = null,
        ?string $status = null,
        ?int $idCustomer = null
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

        // Persistir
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
     * @return array|null Dados do projeto ou null se não encontrado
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
            'updatedAt' => $project->updatedAt()
        ];
    }
}