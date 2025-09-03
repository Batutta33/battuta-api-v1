<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//autoload
require $_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php';

//declara dependencias
use Contabipro\ApiV1\DIFactory;
use Contabipro\ApiV1\Infra\Http\JsonBodyParser;
use Contabipro\ApiV1\Util\ApiResponse;
use Contabipro\ApiV1\Application\Audit\AuditService;
use Contabipro\ApiV1\Application\Audit\AuditContextFactory;
use Contabipro\ApiV1\Application\User\UserService;
use Contabipro\ApiV1\Infra\Http\Exception\MissingFieldException;
use Contabipro\ApiV1\Infra\Http\ErrorMiddleware;
use Contabipro\ApiV1\Security\EndpointProcessor;
use Contabipro\ApiV1\Security\EndpointGuard;
use Contabipro\ApiV1\Domain\Shared\Exception\DomainException;

//prepara o container e injeta as dependências
$container      = DIFactory::build();

//define as regras do endpoint
$guard = $container->get(EndpointGuard::class);
$guard->method        = ['POST', 'GET'];
$guard->authorization = false;

//processamento das regras do endpoint
EndpointProcessor::handle($guard);

$audit          = $container->get(AuditService::class);
$userService    = $container->get(UserService::class);

//middleware de captura de erros
ErrorMiddleware::handle($audit, function () use ($userService, $audit) {
     $audit->info('Login request received', 'Iniciando processamento de login', AuditContextFactory::http($_SERVER['SCRIPT_NAME'], null, ['phase' => 'start']), __FILE__, __LINE__);

    // Lê e valida o JSON do corpo
    $request = JsonBodyParser::fromRequest(); // lança InvalidJsonBodyException se inválido

    // Campos obrigatórios
    $login    = $request['login']    ?? null;
    $password = $request['password'] ?? null;

    if (!$login || !$password) {
        $missing = [];
        if (!$login) $missing[] = 'login';
        if (!$password) $missing[] = 'password';

        $audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), AuditContextFactory::http($_SERVER['SCRIPT_NAME'], $login, ['phase' => 'validation']), __FILE__, __LINE__);

        throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
    }

    // Caso de uso real
    $jwt = $userService->auth($login, $password);

    // // Exemplo de uso de DomainException para regras de negócio:
    // if ($jwt === null) {
    //     throw new DomainException(
    //         'invalid_credentials',
    //         'Credenciais inválidas',
    //         'O login ou a senha informados não conferem. Verifique e tente novamente.'
    //     );
    // }

    $audit->info('Login bem-sucedido', 'Usuário autenticado com sucesso', AuditContextFactory::http($_SERVER['SCRIPT_NAME'], $login, ['phase' => 'post-auth', 'status' => 'success']), __FILE__, __LINE__);

    // Retorno de sucesso (message + details + payload)
    $res = [];
    $res['message'] = 'Login realizado com sucesso';
    $res['details'] = 'Credenciais enviadas';
    $res['payload'] = ['jwt' => $jwt];
    ApiResponse::json(200, $res);
});
