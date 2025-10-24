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
        $name = $request['name'] ?? null;
        $description = $request['description'] ?? null;
        $status = $request['status'] ?? null;
        $idCustomer = isset($request['idCustomer']) ? (int)$request['idCustomer'] : null;

        // Extrair arrays de componentes opcionais do payload
        $kits = $request['kits'] ?? [];
        $listHandling = $request['listHandling'] ?? [];
        $listLogistics = $request['listLogistics'] ?? [];
        $bvovers = $request['bvovers'] ?? [];
        $listResale = $request['listResale'] ?? [];
        $freights = $request['freights'] ?? [];

        // Log de auditoria para componentes recebidos
        $this->audit->info('Componentes recebidos para edição', 'Processando componentes do projeto', null, null, __FILE__, __LINE__, [
            'phase' => 'components_processing',
            'endpoint' => self::class,
            'kits_count' => count($kits),
            'listHandling_count' => count($listHandling),
            'listLogistics_count' => count($listLogistics),
            'bvovers_count' => count($bvovers),
            'listResale_count' => count($listResale),
            'freights_count' => count($freights)
        ]);

        // Verificar se pelo menos um campo foi fornecido para edição
        if (!$name && !$description && !$status && !$idCustomer && empty($kits) && empty($listHandling) && empty($listLogistics) && empty($bvovers) && empty($listResale) && empty($freights)) {
            $this->audit->warning('Nenhum campo para edição', 'Pelo menos um campo deve ser fornecido para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Pelo menos um campo deve ser fornecido para edição: name, description, status, idCustomer ou componentes (kits, listHandling, listLogistics, bvovers, listResale, freights)');
        }

        // Editar projeto usando o ProjectService com componentes
        $result = $this->projectService->editProject($uuid, $name, $description, $status, $idCustomer, $kits, $listHandling, $listLogistics, $bvovers, $listResale, $freights);

        // Buscar projeto completo com coleções hidratadas
        $projectWithCollections = $this->projectService->findProject($result->uuid);

        $this->audit->info('Projeto editado com sucesso', 'Projeto atualizado no sistema', null, null, __FILE__, __LINE__, ['phase' => 'post-edit', 'status' => 'success', 'project_uuid' => $result->uuid, 'endpoint' => self::class]);

        // Resposta com dados completos do projeto editado (incluindo coleções)
        ApiResponse::json(200, [
            'message' => 'Projeto editado com sucesso',
            'details' => 'Projeto atualizado no sistema',
            'payload' => $projectWithCollections
        ]);
    }
}
