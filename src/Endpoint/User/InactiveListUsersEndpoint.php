<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para listar usuários removidos (inativos)
 */
final class InactiveListUsersEndpoint
{
    public function __construct(
        private oldUserService $userService,
        private AuditService   $audit
    ) {}

    public function handle(array $claims = [], array $params = []): void
    {
        $this->audit->info('Listagem de usuários inativos', 'Iniciando listagem de usuários inativos', null, null, __FILE__, __LINE__, ['phase' => 'pre-list-removed', 'endpoint' => self::class]);

        // Obter usuários removidos usando o oldUserService
        $inactiveUsers = $this->userService->inactiveList();

        // Converter para array de dados para resposta
        $usersData = [];
        foreach ($inactiveUsers as $user) {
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

        $this->audit->info('Usuários inativos listados com sucesso', 'Lista de usuários inativos obtida', null, null, __FILE__, __LINE__, ['phase' => 'post-list-removed', 'count' => count($usersData), 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Usuários inativos listados com sucesso',
            'data' => $usersData,
            'total' => count($usersData)
        ]);
    }
}
