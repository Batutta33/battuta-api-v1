<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para remover usuário (alterar status para INACTIVE)
 */
final class DisableUserEndpoint
{
    public function __construct(
        private oldUserService $userService,
        private AuditService   $audit
    ) {}

    public function handle(array $claims = [], $params = []): void
    {
        // Obter dados do parâmetro
        $id = $params['id'];

        if (!$id) {
            $missing = [];
            if (!$id) $missing[] = 'id';

            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), null, null, __FILE__, __LINE__, ['phase' => 'validation', 'id' => $id, 'endpoint' => self::class]);

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        $this->audit->info('Tentativa de desabilitar o usuário', 'Iniciando processo de desativação de usuário', null, null, __FILE__, __LINE__, ['phase' => 'pre-removal', 'id' => $id, 'endpoint' => self::class]);

        // Remover usuário usando o oldUserService
        $this->userService->deactivateUser($id);

        $this->audit->info('Usuário desabilitado com sucesso', 'Usuário foi desabilitado do sistema (status alterado para INACTIVE)', null, null, __FILE__, __LINE__, ['phase' => 'post-removal', 'status' => 'success', 'id' => $id, 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Usuário desabilitado com sucesso',
            'details' => 'O usuário foi desabilitado do sistema e não poderá mais acessar'
        ]);
    }
}
