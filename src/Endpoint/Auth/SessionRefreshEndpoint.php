<?php
namespace Battuta\Api\Endpoint\Auth;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Audit\AuditContextFactory;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Infra\Http\JsonBodyParser;
use Battuta\Api\Infra\Http\Exception\MissingFieldException;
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
        $this->audit->info(
            'Refresh request received',
            'iniciando processamento de refresh',
            AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['phase' => 'start']),
            __FILE__,
            __LINE__
        );

        //executa a rotação do refresh e emite um novo access token (JWT)
        //detalhes de KV/DB/cookie são tratados dentro do UserService::refresh()
        $access = $this->userService->refresh();

        //auditoria: sucesso na rotação/renovação
        $this->audit->info(
            'Refresh succeeded',
            'access token renovado com sucesso',
            AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['phase' => 'success']),
            __FILE__,
            __LINE__
        );

        //resposta padrão
        ApiResponse::json(200, [
            'message' => 'Token renovado',
            'payload' => ['jwt' => $access],
        ]);
    }
}