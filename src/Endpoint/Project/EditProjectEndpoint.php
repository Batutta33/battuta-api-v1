<?php

namespace Battuta\Api\Endpoint\Project;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Project\ProjectService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para edição de projetos existentes
 */
final class EditProjectEndpoint
{
    public function __construct(
        private AuditService $audit,
        private ProjectService $projectService
    ) {}

    public function handle(array $claims = [], $params = null): void
    {
        $this->audit->info('Solicitação de edição de projeto recebida', 'Iniciando processamento de edição de projeto', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        // Obter dados da requisição
        $request = JsonBodyParser::fromRequest();

        // Campo obrigatório para identificar o projeto
        $uuid = $params['id'];
        
        // Validação de campo obrigatório
        if (!$uuid) {
            $this->audit->warning('Campo obrigatório ausente', 'Campo id é obrigatório para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campo obrigatório ausente: id');
        }

        // Campos opcionais para edição
        $name = array_key_exists('name', $request) ? (isset($request['name']) ? (string)$request['name'] : null) : null;
        $description = array_key_exists('description', $request) ? (isset($request['description']) ? (string)$request['description'] : null) : null;
        $status = array_key_exists('status', $request) ? (isset($request['status']) ? (string)$request['status'] : null) : null;
        $idCustomerRaw = $request['idCustomer'] ?? null;
        $idCustomer = ($idCustomerRaw !== null && trim((string)$idCustomerRaw) !== '') ? (int)$idCustomerRaw : null;

        // Extrair arrays de componentes opcionais do payload
        $kits = $request['kits'] ?? [];
        $handlings = $request['handlings'] ?? [];
        $logistics = $request['logistics'] ?? [];
        $bvsOvers = $request['bvsOvers'] ?? [];
        $resales = $request['resales'] ?? [];

        // Log de auditoria para componentes recebidos
        $this->audit->info('Componentes recebidos para edição', 'Processando componentes do projeto', null, null, __FILE__, __LINE__, [
            'phase' => 'components_processing',
            'endpoint' => self::class,
            'kits_count' => count($kits),
            '$handlings_count' => count($handlings),
            '$logistics_count' => count($logistics),
            '$bvsOvers_count' => count($bvsOvers),
            '$resales_count' => count($resales)
        ]);

        // Verificar se pelo menos um campo foi fornecido para edição
        if (!$name && !$description && !$status && !$idCustomer && empty($kits) && empty($handlings) && empty($logistics) && empty($bvsOvers) && empty($resales)) {
            $this->audit->warning('Nenhum campo para edição', 'Pelo menos um campo deve ser fornecido para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Pelo menos um campo deve ser fornecido para edição: name, description, status, idCustomer ou componentes (kits, handlings, logistics, bvsOvers, resales)');
        }

        // Se idCustomer vier explicitamente vazio, bloquear
        if ($idCustomerRaw !== null && trim((string)$idCustomerRaw) === '') {
            $this->audit->warning('idCustomer inválido', 'idCustomer não pode ser vazio ou nulo', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('idCustomer não pode ser vazio ou nulo');
        }

        // Editar projeto usando o ProjectService com componentes
        $idProject = $this->projectService->editProject($uuid, $name, $description, $status, $idCustomer, $kits, $handlings, $logistics, $bvsOvers, $resales);

        // Buscar projeto completo com coleções hidratadas
        $projectWithCollections = $this->projectService->findProject($idProject);

        $this->audit->info('Projeto editado com sucesso', 'Projeto atualizado no sistema', null, null, __FILE__, __LINE__, ['phase' => 'post-edit', 'status' => 'success', 'project' => $projectWithCollections, 'endpoint' => self::class]);

        // Resposta com dados completos do projeto editado (incluindo coleções)
        ApiResponse::json(200, [
            'message' => 'Projeto editado com sucesso',
            'details' => 'Projeto atualizado no sistema',
            'payload' => $projectWithCollections
        ], false);
    }
}
