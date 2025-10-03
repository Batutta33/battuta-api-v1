<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Application\Audit\AuditService;

use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para alterar permissões/roles de usuário
 */
final class UpdateUserRolesEndpoint
{
    public function __construct(
        private oldUserService $userService,
        private AuditService   $audit
    )
    {
    }

    public function handle(array $claims = [], array $params = []): void
    {
        // Obter dados da requisição
        $request = JsonBodyParser::fromRequest();
        $id = $params['id'];
        $roles = $request['roles'];

        if (!$id || !$roles) {
            $missing = [];
            if (!$id) $missing[] = 'id';
            if (!$roles) $missing[] = 'roles';

            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), null, null, __FILE__, __LINE__, ['phase' => 'validation', 'id' => $id, 'endpoint' => self::class]);

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        $this->audit->info('Tentativa de alteração de permissões', 'Iniciando processo de alteração de roles do usuário', null, null, __FILE__, __LINE__, ['phase' => 'pre-update-roles', 'id' => $id, 'new_roles' => $roles, 'endpoint' => self::class]);

        // Validar se roles é um array
        if (!is_array($roles)) {
            ApiResponse::json(400, [
                'message' => 'Dados inválidos',
                'details' => 'As permissões devem ser fornecidas como uma lista'
            ]);
            return;
        }

        // Atualizar roles do usuário usando o oldUserService
        $this->userService->updateUserRoles($id, $roles);

        $this->audit->info('Permissões alteradas com sucesso', 'Roles do usuário foram atualizadas no sistema', null, null, __FILE__, __LINE__, ['phase' => 'post-update-roles', 'status' => 'success', 'id' => $id, 'new_roles' => $roles, 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Permissões alteradas com sucesso',
            'details' => 'As permissões do usuário foram atualizadas'
        ]);
    }
}
