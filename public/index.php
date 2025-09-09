<?php
//autoload composer
require __DIR__ . '/../vendor/autoload.php';

//imports usados no front controller
use Contabipro\ApiV1\Application\Audit\AuditService;
use Contabipro\ApiV1\DIFactory;
use Contabipro\ApiV1\Endpoint\Auth\LoginEndpoint;
use Contabipro\ApiV1\Endpoint\Auth\LogoutEndpoint;
use Contabipro\ApiV1\Endpoint\Auth\SessionRefreshEndpoint;
use Contabipro\ApiV1\Infra\Http\ErrorMiddleware;
use Contabipro\ApiV1\Infra\Http\Router;
use Contabipro\ApiV1\Infra\Http\Route;
use Contabipro\ApiV1\Security\EndpointGuard;
use Contabipro\ApiV1\Security\EndpointMiddleware;
use Contabipro\ApiV1\Util\ApiResponse;

//constrói o container di
//resolve dependências e singletons via di
$container = DIFactory::build();

//registra rotas (método, path, handlerclass, guardconfig)
//cada rota define método, caminho, handler e política de segurança
$routes = [
    new Route('/v1/auth/login', LoginEndpoint::class, [
        //rota pública de login (sem autorização)
        'authorization' => false,
        'device_control' => false,
        'roles' => [],
        'methods' => ['POST'],
    ]),
    new Route('/v1/auth/refresh', SessionRefreshEndpoint::class, [
        'authorization' => false,
        'device_control' => false,
        'roles' => [],
        'methods' => ['POST'],
    ]),
    new Route('/v1/auth/logout', LogoutEndpoint::class, [
        'authorization' => true,
        'device_control' => true,
        'roles' => [],
        'methods' => ['POST'],
    ]),
];

//instancia roteador simples (casamento por path; método validado no Guard)
$router = new Router($routes);

//resolve request
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
//normaliza path removendo barra final e aceita /x e /x/
$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

//tenta casar a rota com e sem barra à direita (Router casa só por path)
$route = $router->match(rtrim($path, '/')) ?? $router->match($path);

//injeta audit para o middleware de erro
$audit = $container->get(AuditService::class);

//middleware global de erro: captura exceções e responde json
ErrorMiddleware::handle($audit, function () use ($container, $route, $method) {
    //quando não há rota correspondente
    if (!$route) {
        ApiResponse::json(404, [
            'message' => 'Route not found',
            'details' => '',
            'error'   => 'not_found',
        ]);
    }

    //guard por rota
    //mapeia a política da rota para o guard (método, auth, device, roles)
    $guard = $container->get(EndpointGuard::class);
    $guard->method         = $route->guard['methods']        ?? [$method];
    $guard->authorization  = $route->guard['authorization']  ?? true;
    $guard->device_control = $route->guard['device_control'] ?? false;
    $guard->role           = $route->guard['roles']          ?? [];

    //executa o guard como middleware e, se ok, chama o handler da rota
    //se passar, as claims do jwt chegam ao handler
    EndpointMiddleware::handle($guard, function (array $claims) use ($container, $route) {
        //resolve o handler via di
        $handler = $container->get($route->handlerClass);
        //executa a ação da rota com as claims (se houver)
        //convenção: todo handler expõe handle(array $claims = [])
        $handler->handle($claims);
    });
});
