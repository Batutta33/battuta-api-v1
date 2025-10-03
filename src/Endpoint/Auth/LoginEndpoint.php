<?php

namespace Battuta\Api\Endpoint\Auth;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\RequestContextParser;
use Battuta\Api\Application\User\oldUserService;
use Battuta\Api\Application\Shared\DTO\ContextData;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

final class LoginEndpoint
{
    public function __construct(
        private AuditService $audit,
        private oldUserService $userService
    ) {}

    public function handle(array $claims = []): void
    {
        $this->audit->info('Login request received', 'Iniciando processamento de login', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        $request  = JsonBodyParser::fromRequest();
        $login    = $request['login']    ?? null;
        $password = $request['password'] ?? null;

        if (!$login || !$password) {
            $missing = [];
            if (!$login)    $missing[] = 'login';
            if (!$password) $missing[] = 'password';

            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), null, null, __FILE__, __LINE__, ['phase' => 'validation', 'login' => $login, 'endpoint' => self::class]);

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        $rc = RequestContextParser::parse();
        $ctx = new ContextData($rc['ip'] ?? null, $rc['ua'] ?? null, $rc['device'] ?? null, $rc);

        $result = $this->userService->auth($login, $password, $ctx);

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

        $this->audit->info('Login bem-sucedido', 'Usuário autenticado com sucesso', null, null, __FILE__, __LINE__, ['phase' => 'post-auth', 'status' => 'success', 'login' => $login, 'endpoint' => self::class]);

        ApiResponse::json(200, ['message' => 'Login realizado com sucesso', 'details' => 'Credenciais enviadas', 'payload' => ['access_token' => $result->accessToken]]);
    }
}
