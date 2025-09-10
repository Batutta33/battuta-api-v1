<?php

namespace Battuta\Api\Endpoint\Auth;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Audit\AuditContextFactory;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Infra\Http\JsonBodyParser;
use Battuta\Api\Infra\Http\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

final class LoginEndpoint
{
    public function __construct(
        private AuditService $audit,
        private UserService  $userService
    ) {}

    public function handle(array $claims = []): void
    {
        $this->audit->info('Login request received', 'Iniciando processamento de login', $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, __FILE__, __LINE__, AuditContextFactory::http(['phase' => 'start', 'endpoint' => self::class]));

        $request  = JsonBodyParser::fromRequest();
        $login    = $request['login']    ?? null;
        $password = $request['password'] ?? null;

        if (!$login || !$password) {
            $missing = [];
            if (!$login)    $missing[] = 'login';
            if (!$password) $missing[] = 'password';

            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, __FILE__, __LINE__, AuditContextFactory::http(['phase' => 'validation', 'login' => $login, 'endpoint' => self::class]));

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        $jwt = $this->userService->auth($login, $password);

        $this->audit->info('Login bem-sucedido', 'Usuário autenticado com sucesso', $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, __FILE__, __LINE__, AuditContextFactory::http(['phase' => 'post-auth', 'status' => 'success', 'login' => $login, 'endpoint' => self::class]));

        ApiResponse::json(200, ['message' => 'Login realizado com sucesso', 'details' => 'Credenciais enviadas', 'payload' => ['jwt' => $jwt]]);
    }
}
