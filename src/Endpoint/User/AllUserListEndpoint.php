<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Util\ApiResponse;

class AllUserListEndpoint
{
    public function __construct(
        private UserService  $userService,
        private AuditService $audit
    )
    {
    }

    public function handle(array $claims = [], array $params = []): void
    {
        $this->audit->info('Listagem de usuários', 'Iniciando listagem de usuários', null, null, __FILE__, __LINE__, ['phase' => 'pre-list-removed', 'endpoint' => self::class]);

        // Obter usuários ativos usando o UserService
        $users = $this->userService->listUsers();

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
                'created_at' => $user->registeredAt(),
                'updated_at' => $user->updatedAt()
            ];
        }

        $this->audit->info('Usuários listados com sucesso', 'Lista de usuários obtida', null, null, __FILE__, __LINE__, ['phase' => 'post-list-removed', 'count' => count($usersData), 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Usuários listados com sucesso',
            'data' => $usersData,
            'total' => count($usersData)
        ]);
    }
}
