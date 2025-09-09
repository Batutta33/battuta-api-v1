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
        $this->audit->info(
            'Login request received',
            'Iniciando processamento de login',
            AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['phase' => 'start']),
            __FILE__,
            __LINE__
        );

        $request  = JsonBodyParser::fromRequest();
        $login    = $request['login']    ?? null;
        $password = $request['password'] ?? null;

        if (!$login || !$password) {
            $missing = [];
            if (!$login)    $missing[] = 'login';
            if (!$password) $missing[] = 'password';

            $this->audit->warning(
                'Campos obrigatórios ausentes',
                'Campos ausentes: ' . implode(', ', $missing),
                AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', $login, ['phase' => 'validation']),
                __FILE__,
                __LINE__
            );

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        $jwt = $this->userService->auth($login, $password);

        $this->audit->info(
            'Login bem-sucedido',
            'Usuário autenticado com sucesso',
            AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', $login, ['phase' => 'post-auth', 'status' => 'success']),
            __FILE__,
            __LINE__
        );

        ApiResponse::json(200, [
            'message' => 'Login realizado com sucesso',
            'details' => 'Credenciais enviadas',
            'payload' => ['jwt' => $jwt],
        ]);
    }
}