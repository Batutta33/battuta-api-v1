<?php

use function DI\create;
use function DI\get;

use Battuta\Api\Security\EndpointGuard;
use Battuta\Api\Infra\Http\JsonBodyParser;
use Battuta\Api\Contracts\Session\Jwt;
use Battuta\Api\Infra\Jwt\JwtManager;
use Battuta\Api\Contracts\Cache\KeyValueStore;
use Battuta\Api\Infra\Adapters\KeyValueStore\RedisKeyValueStoreAdapter;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Contracts\Audit\AuditRepository;
use Battuta\Api\Infra\Adapters\AuditRepository\PdoAuditRepositoryAdapter;
use Battuta\Api\Contracts\Session\SessionRepository;
use Battuta\Api\Infra\Adapters\SessionRepository\PdoSessionRepositoryAdapter;
use Battuta\Api\Contracts\User\UserRepository;
use Battuta\Api\Infra\Adapters\UserRepository\PdoUserRepositoryAdapter;
use Battuta\Api\Contracts\Transaction\TransactionManager;
use Battuta\Api\Infra\Adapters\Transaction\PdoTransactionManager;


return [
    // PDO compartilhado
    \PDO::class => function () {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            getenv('DB_ENDPOINT'),
            getenv('DB_PORT') ?: 3306,
            getenv('DB_NAME')
        );
        return new \PDO($dsn, getenv('DB_USER'), getenv('DB_PASSWORD'), [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES   => false,
            \PDO::ATTR_PERSISTENT         => false,
            \PDO::MYSQL_ATTR_SSL_CA       => getenv('DB_SSL_CA')     ?: null
        ]);
    },

    TransactionManager::class => create(PdoTransactionManager::class)
        ->constructor(get(\PDO::class)),

    // Redis adapter compartilhado
    KeyValueStore::class => function () {
        $redis = new \Redis();
        $redis->connect('/var/run/redis/redis-server.sock');
        return new RedisKeyValueStoreAdapter($redis);
    },

    // JWT
    Jwt::class => create(JwtManager::class)
        ->constructor(getenv('JWT_SECRET')),

    // Repositórios
    UserRepository::class => create(PdoUserRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    SessionRepository::class => create(PdoSessionRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    // Adapter concreto para o contrato
    AuditRepository::class => create(PdoAuditRepositoryAdapter::class)
        ->constructor(get(PDO::class)),
    // Service de aplicação depende do contrato (não do adapter)
    AuditService::class => create(AuditService::class)
        ->constructor(get(AuditRepository::class), false),

    // Serviços
    UserService::class => create(UserService::class)
        ->constructor(
            get(UserRepository::class),
            get(SessionRepository::class),
            get(KeyValueStore::class),
            get(Jwt::class)
        ),

    // Endpoint (se precisar injetar direto)
    EndpointGuard::class => create(EndpointGuard::class)
        ->constructor(get(Jwt::class), get(KeyValueStore::class)),

    // Utilitários
    JsonBodyParser::class => create(JsonBodyParser::class),
];
