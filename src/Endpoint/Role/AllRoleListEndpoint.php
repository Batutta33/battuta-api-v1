<?php

namespace Battuta\Api\Endpoint\Role;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Role\RoleService;
use Battuta\Api\Util\ApiResponse;


final class AllRoleListEndpoint
{
    public function __construct(
        private RoleService $roleService,
        private AuditService $audit
    ) {}

    public function handle(array $claims = [], array $params = []): void
    {
        $this->audit->info('Listagem de roles', 'Iniciando listagem de roles', null, null, __FILE__, __LINE__, ['phase' => 'pre-list', 'endpoint' => self::class]);

        $roles = $this->roleService->listAll();

        // Mapear saída para sintaxe consistente
        $data = [];
        foreach ($roles as $role) {
            $data[] = [
                'code' => $role->code(),
                'label' => $role->label(),
                'status' => $role->status(),
                'group' => $role->group(),
            ];
        }

        $this->audit->info('Roles listadas com sucesso', 'Lista de roles obtida', null, null, __FILE__, __LINE__, ['phase' => 'post-list', 'count' => count($data), 'endpoint' => self::class]);

        ApiResponse::json(200, [
            'message' => 'Roles listadas com sucesso',
            'data' => $data,
            'total' => count($data)
        ]);
    }
}