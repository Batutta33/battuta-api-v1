<?php

namespace Battuta\Api\Endpoint\Project;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Project\ProjectService;
use Battuta\Api\Application\Shared\Exception\ApplicationException;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

final class FindProjectById
{
    public function __construct(
        private ProjectService $projectService,
        private AuditService $audit
    ) {}

    /**
     * Handle GET /v1/projects/:id (id numérico ou uuid)
     */
    public function handle(array $claims = [], array $params = []): void
    {
        $this->audit->info('Busca de projeto por identificador', 'Iniciando busca de projeto por id/uuid', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        $identifier = $params['id'] ?? null;
        if (!$identifier) {
            $this->audit->warning('Campo obrigatório ausente', 'Campo id é obrigatório', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campo obrigatório ausente: id');
        }

        $project = $this->projectService->findProject($identifier);
        if (!$project) {
            $this->audit->warning('Projeto não encontrado', 'Nenhum projeto localizado para o identificador fornecido', null, null, __FILE__, __LINE__, ['phase' => 'not-found', 'identifier' => $identifier, 'endpoint' => self::class]);
            throw new ApplicationException(
                'Projeto não encontrado',
                'O projeto especificado não foi encontrado no sistema.',
                'project_not_found',
                404
            );
        }

        $this->audit->info('Projeto encontrado com sucesso', 'Finalizando busca de projeto por id/uuid', null, null, __FILE__, __LINE__, ['phase' => 'success', 'endpoint' => self::class]);

        ApiResponse::json(200, [
            'message' => 'Projeto encontrado com sucesso',
            'details' => 'Dados completos do projeto',
            'payload' => $project,
        ], false);
    }
}
