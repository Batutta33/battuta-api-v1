<?php
namespace Battuta\Api\Endpoint\Auth;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Audit\AuditContextFactory;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Util\ApiResponse;

final class SessionRefreshEndpoint
{
    public function __construct(
        private AuditService $audit,
        private UserService  $userService
    ) {}

    public function handle(array $claims = []): void
    {
        //auditoria: início do fluxo de refresh (usa cookie HttpOnly "refresh")
        $this->audit->info('Refresh request received', 'iniciando processamento de refresh', $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, __FILE__, __LINE__, AuditContextFactory::http(['phase' => 'start', 'endpoint' => self::class]));

        //executa a rotação do refresh e emite um novo access token (JWT)
        //detalhes de KV/DB/cookie são tratados dentro do UserService::refresh()
        $access = $this->userService->refresh();

        //auditoria: sucesso na rotação/renovação
        $this->audit->info('Refresh succeeded', 'access token renovado com sucesso', $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, __FILE__, __LINE__, AuditContextFactory::http(['phase' => 'success', 'endpoint' => self::class]));

        //resposta padrão
        ApiResponse::json(200, ['message' => 'Token renovado', 'payload' => ['jwt' => $access]]);
    }
}