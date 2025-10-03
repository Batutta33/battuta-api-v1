<?php
namespace Battuta\Api\Endpoint\Auth;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Util\ApiResponse;

final class LogoutEndpoint
{
    public function __construct(
        private AuditService $audit,
        private oldUserService $userService
    ) {}

    public function handle(array $claims = []): void
    {
        //auditoria: início do fluxo de refresh (usa cookie HttpOnly "refresh")
        $this->audit->info('Logout request received', 'iniciando processamento de logout', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        //auditoria: sucesso na rotação/renovação
        $this->audit->info('Logout succeeded', 'logout realizado com sucesso', null, null, __FILE__, __LINE__, ['phase' => 'success', 'endpoint' => self::class]);

        //resposta padrão
        ApiResponse::json(200, ['message' => 'Logout realizado', 'details' => 'Processamento realizado']);
    }
}