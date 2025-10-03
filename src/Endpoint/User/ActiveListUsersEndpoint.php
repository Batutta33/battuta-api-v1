<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para listar usuários ativos
 */
final class ActiveListUsersEndpoint
{
    public function __construct(
        private oldUserService $userService,
        private AuditService   $audit
    ) {}

    public function handle(array $claims = [], array $params = []): void
    {
        $this->audit->info('Listagem de usuários ativos', 'Iniciando listagem de usuários ativos', null, null, __FILE__, __LINE__, ['phase' => 'pre-list-removed', 'endpoint' => self::class]);

        // Obter usuários ativos usando o oldUserService
        $activeUsers = $this->userService->activeList();

        // Converter para array de dados para resposta
        if($activeUsers) {
            $usersData = [];
            foreach ($activeUsers as $user) {
                $usersData[] = [
                    'uuid' => $user->uuid()->value(),
                    'name' => $user->name()->value(),
                    'email' => $user->email()->value(),
                    'phone' => $user->mobile()->value(),
                    'status' => $user->status(),
                    'roles' => array_map(fn($role) => $role->code(), $user->roles()),
                    'created_at' => $user->registeredAt()->format('Y-m-d H:i:s'),
                    'updated_at' => $user->updatedAt()->format('Y-m-d H:i:s')
                ];
            }
        }

        $this->audit->info('Usuários ativos listados com sucesso', 'Lista de usuários ativos obtida', null, null, __FILE__, __LINE__, ['phase' => 'post-list-removed', 'count' => count($usersData), 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Usuários ativos listados com sucesso',
            'data' => $usersData,
            'total' => count($usersData)
        ]);
    }
}
