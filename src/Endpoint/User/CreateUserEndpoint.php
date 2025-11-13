<?php

namespace Battuta\Api\Endpoint\User;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\RequestContextParser;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Application\Shared\DTO\ContextData;

use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

final class CreateUserEndpoint
{
    public function __construct(
        private AuditService $audit,
        private UserService $userService
    ) {}

    public function handle(array $claims = [], $params = null): void
    {
        $this->audit->info('Solicitação de criação de usuário recebida', 'Iniciando processamento de criação de usuário', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        // Campos obrigatórios para criação de usuário 
        $request = JsonBodyParser::fromRequest();
        $email = $request['email'] ?? null;
        $name = $request['name'] ?? null;
        $roles = $request['roles'] ?? null;

        // Validação de campos obrigatórios
        if (!$email || !$name || !$roles) {
            $missing = [];
            if (!$email) $missing[] = 'email';
            if (!$name) $missing[] = 'name';
            if (!$roles) $missing[] = 'roles';

            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), null, null, __FILE__, __LINE__, ['phase' => 'validation', 'email' => $email, 'endpoint' => self::class]);

            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        // Campos opcionais
        $phone = array_key_exists('phone', $request) ? (isset($request['phone']) ? (string)$request['phone'] : null) : null;

        $rc = RequestContextParser::parse();
        $ctx = new ContextData($rc['ip'] ?? null, $rc['ua'] ?? null, $rc['device'] ?? null, $rc);

        // Criar usuário usando o UserService
         $result = $this->userService->createUser((string)$email, null, (string)$name, $phone, $roles, $ctx);

         $this->audit->info('Usuário criado com sucesso', 'Novo usuário registrado no sistema com senha gerada automaticamente', null, null, __FILE__, __LINE__, ['phase' => 'post-creation', 'status' => 'success', 'email' => $result->email, 'user_id' => $result->uuid, 'endpoint' => self::class]);

        // Resposta com dados do usuário criado
        ApiResponse::json(201, [
            'message' => 'Usuário criado com sucesso',
            'details' => 'Usuário registrado no sistema com senha gerada automaticamente',
            'payload' => $result
        ], false);
    }
}
