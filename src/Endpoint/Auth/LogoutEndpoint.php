<?php
namespace Battuta\Api\Endpoint\Auth;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Audit\AuditContextFactory;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Util\ApiResponse;

final class LogoutEndpoint
{
    public function __construct(
        private AuditService $audit,
        private UserService  $userService
    ) {}

    public function handle(array $claims = []): void
    {
        //auditoria: início do fluxo de refresh (usa cookie HttpOnly "refresh")
        $this->audit->info(
            'Logout request received',
            'iniciando processamento de logout',
            AuditContextFactory::http(
                $_SERVER['REQUEST_URI'] ?? 'unknown',
                null,
                [
                    'phase'    => 'start',
                    'endpoint' => self::class,
                    'method'   => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                ]
            ),
            __FILE__,
            __LINE__
        );

        //auditoria: sucesso na rotação/renovação
        $this->audit->info(
            'Logout succeeded',
            'logout realizado com sucesso',
            AuditContextFactory::http(
                $_SERVER['REQUEST_URI'] ?? 'unknown',
                null,
                [
                    'phase'    => 'success',
                    'endpoint' => self::class,
                    'method'   => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                ]
            ),
            __FILE__,
            __LINE__
        );

        //resposta padrão
        ApiResponse::json(200, [
            'message' => 'Logout realizado',
            'details' => 'Processamento realizado',
        ]);
    }
}