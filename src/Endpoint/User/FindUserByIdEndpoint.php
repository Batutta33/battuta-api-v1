<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

final class FindUserByIdEndpoint
{
    public function __construct(
        private UserService  $userService,
        private AuditService $audit
    ) {}

    public function handle(array $claims = [], array $params = []): void
    {
        $this->audit->info('Listagem de usuário por id', 'Iniciando listagem de usuário por id', null, null, __FILE__, __LINE__, ['phase' => 'pre-list-removed', 'endpoint' => self::class]);

        $id = $params['id'];

        if (!$id) {
            $missing = ['id'];

            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), null, null, __FILE__, __LINE__, ['phase' => 'validation', 'id' => $id, 'endpoint' => self::class]);

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        // Obter usuário usando o UserService
        $user = $this->userService->findByIdentifier($id);

        $userData = [
            'uuid' => $user->uuid()->value(),
            'name' => $user->name()->value(),
            'email' => $user->email()->value(),
            'phone' => $user->mobile()->value(),
            'status' => $user->status(),
            'roles' => array_map(fn($role) => $role->code(), $user->roles()),
            'registeredAt' => $user->registeredAt(),
            'updatedAt' => $user->updatedAt()
        ];


        $this->audit->info('Usuário encontrado com sucesso', 'Finalizando busca por usuário', null, null, __FILE__, __LINE__, ['phase' => 'post-list-removed', 'id' => $id, 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Usuário encontrado com sucesso',
            'payload' => $userData,
        ], false);
    }
}
