<?php

namespace Battuta\Api\Endpoint\Project;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Project\ProjectService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

final class CreateProjectEndpoint
{
    public function __construct(
        private AuditService $audit,
        private ProjectService $projectService
    ) {}

    public function handle(array $claims = [], $params = null): void
    {
        $this->audit->info('Solicitação de criação de projeto recebida', 'Iniciando processamento de criação de projeto', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        // Campos obrigatórios para criação de projeto
        $request = JsonBodyParser::fromRequest();
        $name = $request['name'] ?? null;

        // Validação de campos obrigatórios
        if (!$name) {
            $this->audit->warning('Campo obrigatório ausente', 'Campo name é obrigatório', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campo obrigatório ausente: name');
        }

        // Campos opcionais
        $description = $request['description'] ?? null;
        $idCustomer = isset($request['idCustomer']) ? (int)$request['idCustomer'] : null;
        $status = $request['status'] ?? null;

        // Criar projeto usando o ProjectService
        $result = $this->projectService->createProject($name, $description, $idCustomer, $status);

        $this->audit->info('Projeto criado com sucesso', 'Novo projeto registrado no sistema', null, null, __FILE__, __LINE__, ['phase' => 'post-creation', 'status' => 'success', 'project_uuid' => $result->uuid, 'endpoint' => self::class]);

        // Resposta com dados do projeto criado
        ApiResponse::json(201, [
            'message' => 'Projeto criado com sucesso',
            'details' => 'Projeto registrado no sistema',
            'payload' => $result
        ]);
    }
}