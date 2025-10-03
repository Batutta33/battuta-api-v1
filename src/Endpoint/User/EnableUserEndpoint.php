<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para reativar usuário (alterar status para ACTIVE)
 */
final class EnableUserEndpoint
{
    public function __construct(
        private oldUserService $userService,
        private AuditService   $audit
    ) {}

    public function handle(array $claims = [], $params = null): void
    {
        // Obter dados do parâmetro
        $id = $params['id'];

        if (!$id) {
            $missing = [];
            if (!$id)    $missing[] = 'id';

            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), null, null, __FILE__, __LINE__, ['phase' => 'validation', 'id' => $id, 'endpoint' => self::class]);

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        $this->audit->info('Tentativa de reativação de usuário', 'Iniciando processo de reativação de usuário', null, null, __FILE__, __LINE__, ['phase' => 'pre-reactivation', 'id' => $id, 'endpoint' => self::class]);

        // Reativar usuário usando o oldUserService
        $this->userService->activateUser($id);

        $this->audit->info('Usuário reativado com sucesso', 'Usuário foi reativado no sistema (status alterado para ACTIVE)', null, null, __FILE__, __LINE__, ['phase' => 'post-reactivation', 'status' => 'success', 'id' => $id, 'endpoint' => self::class]);

        // Resposta de sucesso
        ApiResponse::json(200, [
            'message' => 'Usuário reativado com sucesso',
            'details' => 'O usuário foi reativado e pode acessar o sistema novamente'
        ]);
    }
}
