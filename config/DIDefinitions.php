<?php
use Battuta\Api\Application\Session\Contracts\JwtPort;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Audit\Contracts\AuditPort;
use Battuta\Api\Application\Session\Contracts\SessionManagementPort;
use Battuta\Api\Application\Session\Contracts\SessionRegisterPort;
use Battuta\Api\Application\Session\Contracts\SessionSettingsPort;
use Battuta\Api\Infra\Adapters\Session\EnvSessionSettingsAdapter;
use Battuta\Api\Application\Shared\Contracts\TransactionManagerPort;
use Battuta\Api\Application\Shared\Contracts\ClockPort;
use Battuta\Api\Infra\Adapters\Clock\ClockAdapter;
use Battuta\Api\Application\Role\RoleService;
use Battuta\Api\Application\User\UserService;
use Battuta\Api\Application\Project\ProjectService;

use Battuta\Api\Application\Session\Contracts\SessionIdentifiersGeneratorPort;
use Battuta\Api\Application\Session\Contracts\SessionTokensGeneratorPort;
use Battuta\Api\Infra\Adapters\Session\UuidSessionIdentifiersGeneratorAdapter;
use Battuta\Api\Infra\Uuid\Contracts\UuidGeneratorPort;
use Battuta\Api\Infra\Uuid\UuidGeneratorAdapter;
use Battuta\Api\Domain\User\Contracts\UserRepository;
use Battuta\Api\Infra\Adapters\Audit\PdoAuditPortAdapter;
use Battuta\Api\Infra\Adapters\KeyValueStore\RedisKeyValueStoreAdapter;
use Battuta\Api\Infra\Adapters\Session\KVSessionManagementAdapter;
use Battuta\Api\Infra\Adapters\KeyValueStore\Contracts\KeyValueStorePort;
use Battuta\Api\Infra\Adapters\Session\PdoSessionRegisterAdapter;
use Battuta\Api\Infra\Adapters\Transaction\PdoTransactionManagerAdapter;
use Battuta\Api\Infra\Adapters\UserRepository\PdoUserRepositoryAdapter;
use Battuta\Api\Domain\Project\Contracts\ProjectRepository;
use Battuta\Api\Infra\Adapters\ProjectRepository\PdoProjectRepositoryAdapter;
use Battuta\Api\Domain\Role\Contracts\RoleRepository;
use Battuta\Api\Infra\Adapters\RoleRepository\PdoRoleRepositoryAdapter;

// Novos repositórios das entidades do projeto
use Battuta\Api\Domain\Project\Contracts\ProjectRevendaRepository;
use Battuta\Api\Infra\Adapters\ProjectRevendaRepository\PdoProjectRevendaRepositoryAdapter;
use Battuta\Api\Domain\Project\Contracts\ProjectBvoverRepository;
use Battuta\Api\Infra\Adapters\ProjectBvoverRepository\PdoProjectBvoverRepositoryAdapter;
use Battuta\Api\Domain\Project\Contracts\ProjectLogisticaRepository;
use Battuta\Api\Infra\Adapters\ProjectLogisticaRepository\PdoProjectLogisticaRepositoryAdapter;
use Battuta\Api\Domain\Project\Contracts\ProjectCostExtraRepository;
use Battuta\Api\Infra\Adapters\ProjectCostExtraRepository\PdoProjectCostExtraRepositoryAdapter;
use Battuta\Api\Domain\Project\Contracts\ProjectManuseioRepository;
use Battuta\Api\Infra\Adapters\ProjectManuseioRepository\PdoProjectManuseioRepositoryAdapter;
use Battuta\Api\Domain\Project\Contracts\ProjectKitRepository;
use Battuta\Api\Infra\Adapters\ProjectKitRepository\PdoProjectKitRepositoryAdapter;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Security\EndpointGuard;
use Battuta\Api\Infra\Jwt\JwtManagerAdapter;
use Battuta\Api\Application\Shared\Contracts\PasswordHasherPort;
use Battuta\Api\Application\User\Contracts\PasswordGeneratorPort;
use Battuta\Api\Infra\Adapters\PasswordHasher\Argon2IdPasswordHasher;
use Battuta\Api\Infra\Adapters\PasswordGenerator\AlphanumericPasswordGeneratorAdapter;
use Battuta\Api\Infra\Adapters\Session\SessionTokensGeneratorAdapter;
use Battuta\Api\Infra\Jwt\Contracts\JwtManagerPort;
use Battuta\Api\Infra\RandomCode\Contracts\RandomCodePort;
use Battuta\Api\Infra\RandomCode\RandomCodeAdapter;
use PDO;

use function DI\create;
use function DI\get;

return [
    //pdo compartilhado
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

    TransactionManagerPort::class => create(PdoTransactionManagerAdapter::class)
        ->constructor(get(\PDO::class)),

    //redis adapter compartilhado
    KeyValueStorePort::class => function () {
        $redis = new \Redis();
        $redis->connect('/var/run/redis/redis-server.sock');
        return new RedisKeyValueStoreAdapter($redis);
    },

    //session management
    SessionManagementPort::class => create(KVSessionManagementAdapter::class)
        ->constructor(get(KeyValueStorePort::class)),

    SessionSettingsPort::class => create(EnvSessionSettingsAdapter::class),
    ClockPort::class => create(ClockAdapter::class),

    //jwt
    JwtManagerPort::class => create(JwtManagerAdapter::class)
        ->constructor(getenv('JWT_SECRET')),

    //repositorios
    UserRepository::class => create(PdoUserRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    RoleRepository::class => create(PdoRoleRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    ProjectRepository::class => create(PdoProjectRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    // Novos repositórios das entidades do projeto
    ProjectRevendaRepository::class => create(PdoProjectRevendaRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    ProjectBvoverRepository::class => create(PdoProjectBvoverRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    ProjectLogisticaRepository::class => create(PdoProjectLogisticaRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    ProjectCostExtraRepository::class => create(PdoProjectCostExtraRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    ProjectManuseioRepository::class => create(PdoProjectManuseioRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    ProjectKitRepository::class => create(PdoProjectKitRepositoryAdapter::class)
        ->constructor(get(\PDO::class)),

    SessionRegisterPort::class => create(PdoSessionRegisterAdapter::class)
        ->constructor(get(\PDO::class)),

    //adapter concreto para o contrato
    AuditPort::class => create(PdoAuditPortAdapter::class)
        ->constructor(get(PDO::class)),
    //service de aplicação depende do contrato
    AuditService::class => create(AuditService::class)
        ->constructor(get(AuditPort::class), true),

    //servicos
    PasswordHasherPort::class => create(Argon2IdPasswordHasher::class),
    PasswordGeneratorPort::class => create(AlphanumericPasswordGeneratorAdapter::class),
    RoleService::class => create(RoleService::class)
        ->constructor(get(RoleRepository::class)),
    ProjectService::class => create(ProjectService::class)
        ->constructor(get(ProjectRepository::class), get(ClockPort::class)),
    UserService::class => create(UserService::class)
        ->constructor(
            get(UserRepository::class),
            get(SessionRegisterPort::class),
            get(SessionManagementPort::class),
            get(PasswordHasherPort::class),
            get(SessionIdentifiersGeneratorPort::class),
            get(SessionTokensGeneratorPort::class),
            get(SessionSettingsPort::class),
            get(ClockPort::class),
            get(PasswordGeneratorPort::class),
            get(UuidGeneratorPort::class)
        ),

    //geradores de códigos
    UuidGeneratorPort::class => create(UuidGeneratorAdapter::class),
    SessionIdentifiersGeneratorPort::class => create(UuidSessionIdentifiersGeneratorAdapter::class)
        ->constructor(get(UuidGeneratorPort::class)),
    SessionTokensGeneratorPort::class => create(SessionTokensGeneratorAdapter::class)
        ->constructor(get(JwtManagerPort::class), get(RandomCodePort::class)),
    RandomCodePort::class => create(RandomCodeAdapter::class),

    //endpoint opcional
    EndpointGuard::class => create(EndpointGuard::class)
        ->constructor(get(JwtManagerPort::class), get(KeyValueStorePort::class)),

    //utilitarios
    JsonBodyParser::class => create(JsonBodyParser::class),
];
