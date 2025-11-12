<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

//autoload composer
require __DIR__ . '/../vendor/autoload.php';

//imports usados no front controller
use Battuta\Api\DIFactory;

use Battuta\Api\Application\Audit\AuditService;

use Battuta\Api\Infra\Http\HttpServer\Router\Router;
use Battuta\Api\Infra\Http\HttpServer\Router\Route;
use Battuta\Api\Infra\Http\HttpServer\Security\ErrorMiddleware;
use Battuta\Api\Infra\Http\HttpServer\Security\EndpointGuard;
use Battuta\Api\Infra\Http\HttpServer\Security\EndpointMiddleware;
use Battuta\Api\Infra\Http\HttpServer\Security\Exception\RouteNotFound;

use Battuta\Api\Endpoint\Auth\LoginEndpoint;
use Battuta\Api\Endpoint\Auth\LogoutEndpoint;
use Battuta\Api\Endpoint\Auth\SessionRefreshEndpoint;

use Battuta\Api\Endpoint\User\CreateUserEndpoint;
use Battuta\Api\Endpoint\User\DisableUserEndpoint;
use Battuta\Api\Endpoint\User\EnableUserEndpoint;
use Battuta\Api\Endpoint\User\UpdateUserRolesEndpoint;
use Battuta\Api\Endpoint\User\FindUserByIdEndpoint;
use Battuta\Api\Endpoint\User\ListUsersEndpoint;
use Battuta\Api\Endpoint\Role\ListRolesEndpoint;

use Battuta\Api\Endpoint\Project\CreateProjectEndpoint;
use Battuta\Api\Endpoint\Project\ListProjectsEndpoint;
use Battuta\Api\Endpoint\Project\EditProjectEndpoint;
use Battuta\Api\Endpoint\Project\FindProjectById;
use Battuta\Api\Endpoint\Customer\CreateCustomerEndpoint;
use Battuta\Api\Endpoint\Customer\ListCustomersEndpoint;
use Battuta\Api\Endpoint\Customer\FindCustomerByIdEndpoint;
use Battuta\Api\Endpoint\Customer\EditCustomerEndpoint;

use Battuta\Api\Infra\Http\HttpServer\Parsers\RequestContextParser;

//constrói o container di
//resolve dependências e singletons via di
$container = DIFactory::build();

//registra rotas (método, path, handlerclass, guardconfig)
//cada rota define método, caminho, handler e política de segurança
$routes = [
    // Rotas de Login
    new Route('/v1/auth/login', LoginEndpoint::class, ['authorization' => false, 'device_control' => false, 'roles' => [], 'methods' => ['POST'],]),
    new Route('/v1/auth/refresh', SessionRefreshEndpoint::class, ['authorization' => false, 'device_control' => false, 'roles' => [], 'methods' => ['POST'],]),
    new Route('/v1/auth/logout', LogoutEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => [], 'methods' => ['POST'],]),

    //    // Rotas de Usuário
    new Route('/v1/users', CreateUserEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ["USER:ROOT", "USER:WRITE"], 'methods' => ['POST'],]),
    // Listagem unificada por status: all|active|inactive
    new Route('/v1/users/list/:status', ListUsersEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'USER:READ'], 'methods' => ['GET'],]),
    new Route('/v1/users/:id', FindUserByIdEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'USER:READ'], 'methods' => ['GET'],]),
    new Route('/v1/users/:id/disable', DisableUserEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'USER:WRITE'], 'methods' => ['POST'],]),
    new Route('/v1/users/:id/enable', EnableUserEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'USER:WRITE'], 'methods' => ['POST'],]),
    new Route('/v1/users/:id/roles', UpdateUserRolesEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'USER:WRITE'], 'methods' => ['POST'],]),
    //    new Route('/v1/users/:id', UpdateUserEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'USER:WRITE'], 'methods' => ['POST'],]),

    // Rotas de Role
    new Route('/v1/roles', ListRolesEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'USER:READ'], 'methods' => ['GET'],]),

    // Rotas de Projeto
    new Route('/v1/projects', CreateProjectEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:WRITE'], 'methods' => ['POST'],]),
    new Route('/v1/projects/list/:filters', ListProjectsEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:READ'], 'methods' => ['GET'],]),
    new Route('/v1/projects/:id', EditProjectEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:WRITE'], 'methods' => ['POST'],]),
    new Route('/v1/projects/:id', FindProjectById::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:WRITE'], 'methods' => ['GET'],])
    ,

    // Rotas de Cliente
    new Route('/v1/customers', CreateCustomerEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:WRITE'], 'methods' => ['POST'],]),
    new Route('/v1/customers/:id', EditCustomerEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:WRITE'], 'methods' => ['POST'],]),
    new Route('/v1/customers/list/:status', ListCustomersEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:READ'], 'methods' => ['GET'],]),
    new Route('/v1/customers/:id', FindCustomerByIdEndpoint::class, ['authorization' => true, 'device_control' => true, 'roles' => ['USER:ROOT', 'PROJECT:READ'], 'methods' => ['GET'],])
];

//instancia roteador simples (casamento por path; método validado no Guard)
$router = new Router($routes);

//resolve request
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

//normaliza path removendo barra final e aceita /x e /x/
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

//tenta casar a rota com e sem barra à direita (Router casa só por path)
$route = $router->match(rtrim($path, '/'), $method) ?? $router->match($path, $method);

//injeta audit para o middleware de erro
$audit = $container->get(AuditService::class);

//define o contexto padrão desta requisição para o audit
$audit->bindContext(RequestContextParser::parse(['phase' => 'bootstrap', 'endpoint' => 'front-controller']));

//middleware global de erro: captura exceções e responde json
ErrorMiddleware::handle($audit, function () use ($container, $route, $method) {
    //quando não há rota correspondente
    if (!$route) {
        throw new RouteNotFound();
    }

    //guard por rota
    //mapeia a política da rota para o guard (método, auth, device, roles)
    $guard = $container->get(EndpointGuard::class);
    $guard->method = $route->guard['methods'] ?? [$method];
    $guard->authorization = $route->guard['authorization'] ?? true;
    $guard->device_control = $route->guard['device_control'] ?? false;
    $guard->roles = $route->guard['roles'] ?? [];

    //executa o guard como middleware e, se ok, chama o handler da rota
    //se passar, as claims do jwt chegam ao handler
    EndpointMiddleware::handle($guard, function (array $claims) use ($container, $route) {
        //resolve o handler via di
        $handler = $container->get($route->handlerClass);
        //executa a ação da rota com as claims (se houver)
        //convenção: todo handler expõe handle(array $claims = [], array $params = [])
        $handler->handle($claims, $route->params);
    });
});
