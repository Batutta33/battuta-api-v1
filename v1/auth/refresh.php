<?php
require $_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php';

//incluir o container factory
use Contabipro\ApiV1\Container\ContainerFactory;
use Contabipro\ApiV1\Infra\Http\JsonBodyParser;
use Contabipro\ApiV1\Util\ApiResponse;
use Contabipro\ApiV1\Application\Audit\AuditService;
use Contabipro\ApiV1\Application\Audit\AuditContextFactory;
use Contabipro\ApiV1\Security\EndpointMiddleware;

$container = ContainerFactory::build();

// sanity, consistancy and security checks
$guard = $container->get(\Contabipro\ApiV1\Security\EndpointGuard::class);
$guard->method        = ['POST', 'GET'];
$guard->roles        = ['role1', 'role2'];
$guard->authorization = true;

// Dependências do handler
$userService = $container->get(\Contabipro\ApiV1\Application\User\UserService::class);
$audit       = $container->get(AuditService::class);

// Usa o middleware para capturar e responder erros de segurança;
// o handler abaixo trata a lógica do endpoint (sucesso/erros de negócio).
EndpointMiddleware::handle($guard, $audit, function (array $claims) use ($userService, $audit) {
    try {
        if (getenv('APP_AUDIT_VERBOSE') === '1') {
            $audit->info('Login request received', 'Iniciando processamento de login', AuditContextFactory::http($_SERVER['SCRIPT_NAME'], null, ['phase' => 'start']), __FILE__, __LINE__);
        }

        // Lê e valida o JSON do corpo
        $payload = JsonBodyParser::fromRequest(); // lança RuntimeException se inválido

        // Campos obrigatórios
        $login    = $payload['login']    ?? null;
        $password = $payload['password'] ?? null;

        if (!$login || !$password) {
            $missing = [];
            if (!$login) {
                $missing[] = 'login';
            }
            if (!$password) {
                $missing[] = 'password';
            }

            if (getenv('APP_AUDIT_VERBOSE') === '1') {
                $audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), AuditContextFactory::http($_SERVER['SCRIPT_NAME'], $login, ['phase' => 'validation']), __FILE__, __LINE__);
            }
            throw new \RuntimeException('Missing required fields: ' . implode(', ', $missing));
        }

        // Caso de uso real
        $jwt = $userService->auth($login, $password);

        if (getenv('APP_AUDIT_VERBOSE') === '1') {
            $audit->info('Login bem-sucedido', 'Usuário autenticado com sucesso', AuditContextFactory::http($_SERVER['SCRIPT_NAME'], $login, ['phase' => 'post-auth', 'status' => 'success']), __FILE__, __LINE__);
        }

        // Retorno de sucesso (message + details + payload)
        $res = [];
        $res['message'] = 'Login realizado com sucesso';
        $res['details'] = 'Credenciais enviadas';
        $res['payload'] = ['jwt' => $jwt];
        ApiResponse::json(200, $res);
    } catch (\DomainException $e) {
        // Erros de regra de negócio => 422
        $audit->error('DomainException no login endpoint', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'], $login ?? null, ['phase' => 'exception', 'type' => 'domain']), __FILE__, __LINE__);
        $res = [];
        $res['message'] = 'Erro de regra de negócio';
        $res['details'] = $e->getMessage();
        $res['error']   = 'Unprocessable Entity';
        ApiResponse::json(422, $res);
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        // Erros de entrada inválida (JSON, campos, etc.) => 400
        $audit->error('Bad Request no login endpoint', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'], $login ?? null, ['phase' => 'exception', 'type' => 'bad_request']), __FILE__, __LINE__);
        $res = [];
        $res['message'] = 'Requisição inválida';
        $res['details'] = $e->getMessage();
        $res['error']   = 'Bad Request';
        ApiResponse::json(400, $res);
    } catch (\Throwable $e) {
        // Qualquer outro erro inesperado => 500
        $audit->error('Erro inesperado no login endpoint', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'], $login ?? null, ['phase' => 'exception', 'type' => 'unexpected']), __FILE__, __LINE__);
        $res = [];
        $res['message'] = 'Erro inesperado';
        $res['details'] = 'Unexpected error';
        $res['error']   = 'Internal Server Error';
        ApiResponse::json(500, $res);
    }
});
