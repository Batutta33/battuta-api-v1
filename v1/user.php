<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../vendor/autoload.php';

use Contabipro\ApiV1\Container\ContainerFactory;
$container = ContainerFactory::build();

//sanity, consistancy and security checks
$endpoint = $container->get(\Contabipro\ApiV1\Security\Endpoint::class);
$endpoint->method        = ['GET'];
$endpoint->authorization = false;
$account                 = $endpoint->run();

// Agora pode usar UserService sem instanciar nada manual
$userService = $container->get(\Contabipro\ApiV1\Application\User\UserService::class);

$login    = 'jeandre@contabipro.com.br';
$password = 'placeholder';
