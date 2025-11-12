<?php

namespace Battuta\Api\Endpoint\Project;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Project\ProjectService;
use Battuta\Api\Domain\Project\DTO\ProjectFilter;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para listagem de projetos com filtros opcionais
 */
final class ListProjectsEndpoint
{
    public function __construct(
        private ProjectService $projectService,
        private AuditService   $audit
    )
    {
    }

    public function handle(array $claims = [], array $params = []): void
    {
        $this->audit->info('Listagem de projetos', 'Iniciando listagem de projetos', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        // Construir filtros a partir dos parâmetros
        $filters = null;
        $filterEncode = $params['filters'] ?? null;
        if (!empty($filterEncode)) {
            $decoded = urldecode($filterEncode);
            $json = json_decode($decoded, true);
            // Se vier um JSON válido em "filters", usa ele
            if (is_array($json)) {
                $filters = $this->buildFilter($json);
            }
        }
        // Fallback: aceitar parâmetros diretos na query (sem wrapper "filters")
        if ($filters === null && !empty($params)) {
            $filters = $this->buildFilter($params);
        }

        // Obter projetos
        $projects = $this->projectService->listProjects($filters);

        $this->audit->info('Projetos listados com sucesso', 'Lista de projetos obtida', null, null, __FILE__, __LINE__, ['phase' => 'success', 'count' => count($projects), 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Projetos listados com sucesso',
            'details' => 'Lista de projetos obtida com sucesso',
            'payload' => [
                'projects' => $projects,
                'total' => count($projects)
            ]
        ]);
    }

    /**
     * Constrói o filtro a partir dos parâmetros da requisição
     */
    private function buildFilter(array $params): ?ProjectFilter
    {
        // Se não há parâmetros, retorna null (sem filtros)
        if (empty($params)) {
            return null;
        }

        //dev.api.battuta.com.br/projects/list/2285/vinicius
        //dev.api.battuta.com.br/projects/list?idsIn=1,2,3&statusIn=active,completed&limit=10&offset=0

        return new ProjectFilter(
            id: isset($params['id']) ? (int)$params['id'] : null,
            uuid: $params['uuid'] ?? null,
            idCustomer: isset($params['idCustomer']) ? (int)$params['idCustomer'] : null,
            name: $params['name'] ?? null,
            description: $params['description'] ?? null,
            status: $params['status'] ?? null,
            statusIn: isset($params['statusIn']) ? (is_array($params['statusIn']) ? $params['statusIn'] : explode(',', $params['statusIn'])) : null,
            registeredFrom: $params['registeredFrom'] ?? null,
            registeredTo: $params['registeredTo'] ?? null,
            updatedFrom: $params['updatedFrom'] ?? null,
            updatedTo: $params['updatedTo'] ?? null,
            search: $params['search'] ?? null,
            orderBy: $params['orderBy'] ?? null,
            limit: isset($params['limit']) ? (int)$params['limit'] : null,
            offset: isset($params['offset']) ? (int)$params['offset'] : null,
            activeOnly: isset($params['activeOnly']) ? filter_var($params['activeOnly'], FILTER_VALIDATE_BOOLEAN) : null,
            idsIn: isset($params['idsIn'])
                ? (is_array($params['idsIn']) ? array_map('intval', $params['idsIn']) : array_map('intval', explode(',', $params['idsIn'])))
                : null,
            uuidsIn: isset($params['uuidsIn'])
                ? (is_array($params['uuidsIn']) ? $params['uuidsIn'] : explode(',', $params['uuidsIn']))
                : null,
            customerIdsIn: isset($params['customerIdsIn'])
                ? (is_array($params['customerIdsIn']) ? array_map('intval', $params['customerIdsIn']) : array_map('intval', explode(',', $params['customerIdsIn'])))
                : null
        );
    }
}