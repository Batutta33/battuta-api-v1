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
        private AuditService   $audit,
        private ProjectService $projectService
    )
    {
    }

    public function handle(array $claims = [], $params = null): void
    {
        $this->audit->info('Solicitação de criação de projeto recebida', 'Iniciando processamento de criação de projeto', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        // Campos obrigatórios para criação de projeto
        $request = JsonBodyParser::fromRequest();
        $name = $request['name'] ?? null;
        $idCustomerRaw = $request['idCustomer'] ?? null;

        // Validação de campos obrigatórios
        if (!$name) {
            $this->audit->warning('Campo obrigatório ausente', 'Campo name é obrigatório', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campo obrigatório ausente: name');
        }
        if ($idCustomerRaw === null || trim((string)$idCustomerRaw) === '') {
            $this->audit->warning('Campo obrigatório ausente', 'Campo idCustomer é obrigatório', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campo obrigatório ausente: idCustomer');
        }

        // Campos opcionais
        $description = array_key_exists('description', $request) ? (isset($request['description']) ? (string)$request['description'] : null) : null;
        $idCustomer = (int)$idCustomerRaw;
        $status = array_key_exists('status', $request) ? (isset($request['status']) ? (string)$request['status'] : null) : null;

        // Componentes opcionais
        $kits = $request['kits'] ?? [];
        $handlings = $request['handlings'] ?? [];
        $logistics = $request['logistics'] ?? [];
        $bvsOvers = $request['bvsOvers'] ?? [];
        $resales = $request['resales'] ?? [];

        $this->audit->info('Componentes recebidos para criação', 'Processando componentes do projeto', null, null, __FILE__, __LINE__, [
            'phase' => 'components-processing',
            'kits_count' => count($kits),
            'handlings_count' => count($handlings),
            'logistics_count' => count($logistics),
            'bvsOvers_count' => count($bvsOvers),
            'resales_count' => count($resales),
            'endpoint' => self::class
        ]);

        // Criar projeto usando o ProjectService com componentes
        $idProject = $this->projectService->createProject(
            (string)$name,
            $description,
            $idCustomer,
            $status,
            $kits,
            $handlings,
            $logistics,
            $bvsOvers,
            $resales,
        );

        // Buscar projeto completo com coleções hidratadas
         $projectWithCollections = $this->projectService->findProject($idProject);

        $this->audit->info('Projeto criado com sucesso', 'Novo projeto registrado no sistema', null, null, __FILE__, __LINE__, ['phase' => 'post-creation', 'status' => 'success', 'project_id' => $idProject, 'endpoint' => self::class]);

        // Resposta com dados completos do projeto criado (incluindo coleções)
        ApiResponse::json(201, [
            'message' => 'Projeto criado com sucesso',
            'details' => 'Projeto registrado no sistema',
            'payload' => $projectWithCollections
        ], false);
    }
}
