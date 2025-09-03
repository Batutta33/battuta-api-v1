<?php

use function DI\create;
use function DI\get;

use Contabipro\ApiV1\Security\EndpointGuard;
use Contabipro\ApiV1\Infra\Http\JsonBodyParser;
use Contabipro\ApiV1\Contracts\Session\Jwt;
use Contabipro\ApiV1\Infra\Jwt\JwtManager;
use Contabipro\ApiV1\Contracts\Cache\KeyValueStore;
use Contabipro\ApiV1\Infra\Adapters\KeyValueStore\RedisKeyValueStoreAdapter;
use Contabipro\ApiV1\Application\User\UserService;
use Contabipro\ApiV1\Application\Audit\AuditService;
use Contabipro\ApiV1\Contracts\Audit\AuditRepository;
use Contabipro\ApiV1\Infra\Adapters\AuditRepository\PdoAuditRepositoryAdapter;
use Contabipro\ApiV1\Contracts\Session\SessionRepository;
use Contabipro\ApiV1\Infra\Adapters\SessionRepository\PdoSessionRepositoryAdapter;
use Contabipro\ApiV1\Contracts\User\UserRepository;
use Contabipro\ApiV1\Infra\Adapters\UserRepository\PdoUserRepositoryAdapter;
use Contabipro\ApiV1\Contracts\Transaction\TransactionManager;
use Contabipro\ApiV1\Infra\Adapters\Transaction\PdoTransactionManager;

use Contabipro\ApiV1\Contracts\Dfe\DfePreValidatorPort;
use Contabipro\ApiV1\Contracts\Dfe\DfeXmlBuilderPort;
use Contabipro\ApiV1\Contracts\Dfe\DfeXmlSignerPort;
use Contabipro\ApiV1\Contracts\Dfe\DfeEnvelopeBuilderPort;
use Contabipro\ApiV1\Contracts\Dfe\DfeParserPort;
use Contabipro\ApiV1\Contracts\Dfe\DfeConfigProviderPort;
use Contabipro\ApiV1\Contracts\Dfe\DfeTransmitterPort;

use Contabipro\ApiV1\Infra\Dfe\DfeXmlBuilder;
use Contabipro\ApiV1\Infra\Dfe\DfeXmlSigner;
use Contabipro\ApiV1\Infra\Dfe\DfeEnvelopeBuilder;
use Contabipro\ApiV1\Infra\Dfe\DfeParser;
use Contabipro\ApiV1\Infra\Dfe\DfeConfigProvider;
use Contabipro\ApiV1\Infra\Dfe\DfeTransmitter;

use Contabipro\ApiV1\Domain\Dfe\DfePreValidator;
use Contabipro\ApiV1\Domain\Dfe\DfeProcessor;
use Contabipro\ApiV1\Application\Dfe\DfeService;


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

    // DFe Ports -> Adapters
    DfeXmlBuilderPort::class => create(DfeXmlBuilder::class),
    DfeXmlSignerPort::class => create(DfeXmlSigner::class),
    DfeEnvelopeBuilderPort::class => create(DfeEnvelopeBuilder::class),
    DfeParserPort::class => create(DfeParser::class),
    DfeConfigProviderPort::class => create(DfeConfigProvider::class),
    DfeTransmitterPort::class => create(DfeTransmitter::class),

    // Validator do Domínio (puro) exposto como Port
    DfePreValidatorPort::class => create(DfePreValidator::class),

    // Domain Service (usa apenas Contracts)
    DfeProcessor::class => create(DfeProcessor::class)
        ->constructor(
            get(DfePreValidatorPort::class),
            get(DfeXmlBuilderPort::class),
            get(DfeXmlSignerPort::class),
            get(DfeEnvelopeBuilderPort::class),
            get(DfeParserPort::class),
            get(DfeConfigProviderPort::class)
        ),

    // Application Service (orquestra emissão/consulta)
    DfeService::class => create(DfeService::class)
        ->constructor(
            get(DfeProcessor::class),
            get(DfeTransmitterPort::class),
            get(TransactionManager::class)
        ),

    // Endpoint (se precisar injetar direto)
    EndpointGuard::class => create(EndpointGuard::class)
        ->constructor(get(Jwt::class), get(KeyValueStore::class)),

    // Utilitários
    JsonBodyParser::class => create(JsonBodyParser::class),
];
