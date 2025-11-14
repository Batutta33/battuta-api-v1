<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint unificado para listagem de usuários por status
 */
final class ListUsersEndpoint
{
    public function __construct(
        private UserService  $userService,
        private AuditService $audit
    ) {}

    public function handle(array $claims = [], array $params = []): void
    {
        $statusParam = strtolower($params['status'] ?? 'all');

        $this->audit->info('Listagem de usuários', 'Iniciando listagem de usuários', null, null, __FILE__, __LINE__, ['phase' => 'pre-list-removed', 'status' => $statusParam, 'endpoint' => self::class]);

        // Seleciona origem de dados conforme status
        switch ($statusParam) {
            case 'active':
            case 'ativo':
                $users = $this->userService->activeList();
                $successMessage = 'Usuários ativos listados com sucesso';
                break;
            case 'inactive':
            case 'inativo':
                $users = $this->userService->inactiveList();
                $successMessage = 'Usuários inativos listados com sucesso';
                break;
            case 'all':
            case 'todos':
            default:
                $users = $this->userService->listUsers();
                $successMessage = 'Usuários listados com sucesso';
                break;
        }

        // Converter para array de dados para resposta
        $usersData = [];
        foreach ($users as $user) {
            $usersData[] = [
                'uuid' => $user->uuid()->value(),
                'name' => $user->name()->value(),
                'email' => $user->email()->value(),
                'phone' => $user->mobile()->value(),
                'status' => $user->status(),
                'roles' => array_map(fn($role) => $role->code(), $user->roles()),
                'registeredAt' => $user->registeredAt(),
                'updatedAt' => $user->updatedAt()
            ];
        }

        $this->audit->info('Usuários listados com sucesso', 'Lista de usuários obtida', null, null, __FILE__, __LINE__, ['phase' => 'post-list-removed', 'count' => count($usersData), 'status' => $statusParam, 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => $successMessage,
            'payload' => $usersData,
            'total' => count($usersData)
        ], false);
    }
}
