<?php

namespace Battuta\Api\Endpoint\Auth;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Application\Shared\DTO\ContextData;
use Battuta\Api\Infra\Http\HttpServer\Parsers\RequestContextParser;
use Battuta\Api\Util\ApiResponse;

final class SessionRefreshEndpoint
{
    public function __construct(
        private AuditService $audit,
        private oldUserService $userService
    ) {}

    public function handle(array $claims = []): void
    {
        //auditoria: início do fluxo de refresh (usa cookie HttpOnly "refresh")
        $this->audit->info('Refresh request received', 'iniciando processamento de refresh', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        //pega contexto da requisição
        $rc  = RequestContextParser::parse(['phase' => 'refresh', 'endpoint' => self::class]);
        $ctx = new ContextData($rc['ip'] ?? null, $rc['ua'] ?? null, $rc['device'] ?? null, $rc);

        // captura o cookie HttpOnly `refresh` no endpoint e injeta no Application
        $refreshCookie = $_COOKIE['refresh'] ?? null;
        $result = $this->userService->refresh($ctx, $refreshCookie);

        //define cookie de refresh no endpoint (httpOnly)
        setcookie(
            'refresh',
            $result->refreshToken,
            [
                'expires'  => $result->refreshExp,
                'path'     => '/',
                'secure'   => true,
                'httponly' => true,
                'samesite' => 'None',
            ]
        );

        //auditoria: sucesso na rotação/renovação
        $this->audit->info('Refresh succeeded', 'access token renovado com sucesso', null, null, __FILE__, __LINE__, ['phase' => 'success', 'endpoint' => self::class]);

        //resposta padrão
        ApiResponse::json(200, ['message' => 'Token renovado', 'payload' => ['access_token' => $result->accessToken]]);
    }
}
