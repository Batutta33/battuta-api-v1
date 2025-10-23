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
        $uuid = $request['uuid'] ?? null;

        // Validação de campo obrigatório
        if (!$uuid) {
            $this->audit->warning('Campo obrigatório ausente', 'Campo uuid é obrigatório para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campo obrigatório ausente: uuid');
        }

        // Campos opcionais para edição
        $name = $request['name'] ?? null;
        $description = $request['description'] ?? null;
        $status = $request['status'] ?? null;
        $idCustomer = isset($request['idCustomer']) ? (int)$request['idCustomer'] : null;

        // Extrair arrays de componentes opcionais do payload
        $kits = $request['kits'] ?? [];
        $manuseios = $request['manuseios'] ?? [];
        $logisticas = $request['logisticas'] ?? [];
        $bvovers = $request['bvovers'] ?? [];
        $revendas = $request['revendas'] ?? [];

        // Log de auditoria para componentes recebidos
        $this->audit->info('Componentes recebidos para edição', 'Processando componentes do projeto', null, null, __FILE__, __LINE__, [
            'phase' => 'components_processing',
            'endpoint' => self::class,
            'kits_count' => count($kits),
            'manuseios_count' => count($manuseios),
            'logisticas_count' => count($logisticas),
            'bvovers_count' => count($bvovers),
            'revendas_count' => count($revendas)
        ]);

        // Verificar se pelo menos um campo foi fornecido para edição
        if (!$name && !$description && !$status && !$idCustomer && empty($kits) && empty($manuseios) && empty($logisticas) && empty($bvovers) && empty($revendas)) {
            $this->audit->warning('Nenhum campo para edição', 'Pelo menos um campo deve ser fornecido para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Pelo menos um campo deve ser fornecido para edição: name, description, status, idCustomer ou componentes (kits, manuseios, logisticas, bvovers, revendas)');
        }

        // Editar projeto usando o ProjectService com componentes
        $result = $this->projectService->editProject($uuid, $name, $description, $status, $idCustomer, $kits, $manuseios, $logisticas, $bvovers, $revendas);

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