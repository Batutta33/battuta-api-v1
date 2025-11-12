<?php

namespace Battuta\Api\Application\User;

use Battuta\Api\Domain\User\Contracts\UserRepository;
use Battuta\Api\Application\Session\Contracts\SessionManagementPort;
use Battuta\Api\Application\Session\Contracts\SessionRegisterPort;
use Battuta\Api\Application\Shared\DTO\ContextData;
use Battuta\Api\Application\Session\Contracts\SessionIdentifiersGeneratorPort;
use Battuta\Api\Application\Session\Contracts\SessionTokensGeneratorPort;
use Battuta\Api\Application\Session\Contracts\SessionSettingsPort;
use Battuta\Api\Application\Shared\Exception\ApplicationException;
use Battuta\Api\Application\Shared\Contracts\PasswordHasherPort;
use Battuta\Api\Domain\User\VO\PasswordHash;
use Battuta\Api\Application\User\DTO\AuthOK;
use Battuta\Api\Application\Shared\Contracts\ClockPort;
use Battuta\Api\Domain\User\VO\Email;
use Battuta\Api\Domain\User\VO\Fullname;
use Battuta\Api\Domain\User\VO\Uuid;
use Battuta\Api\Domain\User\VO\Role;
use Battuta\Api\Domain\User\VO\Phone;
use Battuta\Api\Infra\Adapters\PasswordGenerator\AlphanumericPasswordGeneratorAdapter;
use Battuta\Api\Infra\Uuid\Contracts\UuidGeneratorPort;
use Battuta\Api\Domain\User\User;
use Battuta\Api\Application\User\DTO\CreateUserOK;

/**
 * serviço de autenticação e sessão de usuário
 * autentica, emite tokens e gerencia sessão/refresh
 */
final class UserService
{
    public function __construct(
        private UserRepository                       $user,
        private SessionRegisterPort                  $sessionRegister,
        private SessionManagementPort                $sessionMgmt,
        private PasswordHasherPort                   $passwordHasher,
        private SessionIdentifiersGeneratorPort      $sessionIdentifiers,
        private SessionTokensGeneratorPort           $sessionTokens,
        private SessionSettingsPort                  $sessionSettings,
        private ClockPort                            $clock,
        private AlphanumericPasswordGeneratorAdapter $passwordGenerator,
        private UuidGeneratorPort                    $uuidGenerator
    )
    {
    }

    /**
     * autentica usuário e cria sessão
     *
     * @param string $identifier email ou telefone (username)
     * @param string $password senha em texto para verificação
     * @param ContextData $ctx contexto da requisição (ip, ua, device)
     * @return AuthOK        dados para o endpoint montar resposta e cookie
     *
     * @throws \ApplicationException se credenciais inválidas ou usuário inativo
     */
    public function auth(string $identifier, string $password, ContextData $ctx): AuthOK
    {
        //localizar usuário
        $user = $this->user->findByUsername($identifier);
        if (!$user) {
            throw new ApplicationException('Não foi possível entrar', 'Verifique se os dados de acesso estão corretos e tente novamente.', 'invalid_credentials');
        }

        //verificar senha (argon2id)
        if (!$this->passwordHasher->verify($password, $user->password()->value())) {
            throw new ApplicationException('Não foi possível entrar', 'Verifique se os dados de acesso estão corretos e tente novamente.', 'invalid_credentials');
        }

        // atualizar hash (rehash se necessário)
        // verifica se configurações atuais são diferentes da anterior
        if ($this->passwordHasher->needsRehash($user->password()->value())) {
            //gera novo hash com parâmetros atuais e atualiza o agregado + persiste
            $newHash = $this->passwordHasher->hash($password);
            $user->changePassword(PasswordHash::fromHash($newHash));
            $this->user->save($user);
        }

        // obter versão da sessão via SessionManagementPort (armazenamento centralizado)
        $sessver = $this->sessionMgmt->ensureSessionVersion((string)$user->uuid()->value());

        //gerar identificadores e token 
        $jti = $this->sessionIdentifiers->generateJti();            // identificador público do access token
        $rdi = $this->sessionIdentifiers->generateRdi();            // identificador público do refresh token
        $token = $this->sessionTokens->generateRefreshToken(); // segredo (256 bits em hex)
        $tokenHash = $this->passwordHasher->hash($token);

        //gerar TTLs dos tokens (access e refresh)
        $now = $this->clock->timestamp();
        $accessTokenTtl = $this->sessionSettings->getAccessTokenTtl();
        $refreshTokenTtl = $this->sessionSettings->getRefreshTokenTtl();

        $accessExp = $now + $accessTokenTtl;          // exp absoluto do access
        $refreshExp = $now + $refreshTokenTtl;    // exp absoluto do refresh

        //ACCESS TOKEN
        //gera access token (inclui sessver para validação posterior)
        $claims = [
            'exp' => $accessExp,
            'sub' => (string)$user->uuid()->value(),
            'roles' => array_map(fn($r) => $r->code(), $user->roles()),
            'sessver' => $sessver,
            'jti' => $jti,
            'rdi' => $rdi,
        ];
        $access = $this->sessionTokens->generateAccessToken($claims);

        //contexto de origem (fornecido pelo endpoint)
        $ip = $ctx->ip;
        $ua = $ctx->ua;
        $device = $ctx->device;

        // ARMAZENAMENTO DE REFRESH TOKEN (SessionManagementPort)
        $this->sessionMgmt->putRefresh($rdi, $tokenHash, (string)$user->uuid()->value(), $sessver, $refreshExp, $device, $refreshTokenTtl);

        //formata datas para armazenar no DB
        $issuedAt = $this->clock->datetime($now);
        $expiresAt = $this->clock->datetime($refreshExp);

        //REGISTRA LOGIN
        //registra sessão e evento de login
        $this->sessionRegister->registerSession(
            $user->id(),
            $user->uuid()->value(),
            $rdi,
            $tokenHash,
            $sessver,
            $issuedAt,
            $expiresAt,
            $ip,
            $device,
            $ua
        );

        //cria valor do cookie refresh token
        $refreshCookieValue = $rdi . '.' . $token;
        //retorna access token (JWT)
        return new AuthOK($access, $refreshCookieValue, $refreshExp);
    }

    /**
     * rotaciona refresh token e emite novo access token
     *
     * @param ContextData $ctx contexto da requisição (ip, ua, device)
     * @return AuthOK dados para o endpoint montar resposta e cookie
     *
     * @throws ApplicationException se refresh ausente/inválido, sessão expirada ou desatualizada, dispositivo divergente ou usuário não encontrado
     */
    public function refresh(ContextData $ctx, ?string $refreshCookie = null): AuthOK
    {
        // cookie `refresh` deve ser fornecido pelo endpoint (injeção, sem acessar superglobal)
        if (!$refreshCookie || !str_contains($refreshCookie, '.')) {
            throw new ApplicationException('Não foi possível continuar', 'Sua sessão não pôde ser validada. Faça login novamente.', 'refresh_missing');
        }
        [$rdi, $token] = explode('.', $refreshCookie, 2);
        if (!$rdi || !$token) {
            throw new ApplicationException('Não foi possível continuar', 'Detectamos um problema na validação da sua sessão. Faça login novamente.', 'refresh_invalid');
        }

        // buscar dados do refresh token via SessionManagementPort
        $cache = $this->sessionMgmt->getRefresh($rdi);

        //verifica se o cache existe e se possui os parâmetros necessários
        if (!$cache || empty($cache) || empty($cache['sub']) || empty($cache['sessver'])) {
            //NECESSÁRIO NOVO LOGIN
            //refresh_token_expired
            throw new ApplicationException('Sessão expirada', 'Sua sessão terminou. Entre novamente para continuar.', 'refresh_expired');
        }
        //verifica se o hash armazenado em cache é do token recebido
        if (!$this->passwordHasher->verify($token, $cache['hash'])) {
            //LOGOUT GLOBAL?
            throw new ApplicationException('Não foi possível continuar', 'Detectamos um problema na validação da sua sessão. Faça login novamente.', 'refresh_invalid');
        }

        // dispositivo (UUID) vindo do header X-Device-UUID
        $device = $ctx->device;

        // verifica binding do device: se o device salvo divergir do header atual, tratar como risco
        if (!empty($cache['device']) && $device !== null && $device !== $cache['device']) {
            // registra evento de segurança e revoga apenas esta sessão (política granular)
            $sub = (string)($cache['sub'] ?? '');
            $ip = $ctx->ip;
            $ua = $ctx->ua;
            $this->sessionRegister->registerEvent($sub, $rdi, 'LOGOUT_SECURITY_RISK', $ip, $ua);
            // remove o refresh via SessionManagementPort e marca a sessão como revogada no DB
            $this->sessionMgmt->revokeRefresh($rdi);
            $this->sessionRegister->registerSessionRevocation($sub, $rdi, 'DEVICE_MISMATCH');
            throw new ApplicationException('Sessão encerrada', 'Por segurança, encerramos a sessão deste dispositivo. Faça login novamente.', 'device_mismatch');
        }

        //obtém usuário e sessver do refresh token
        $sub = (string)($cache['sub'] ?? '');
        $sessver = (int)($cache['sessver'] ?? 0);
        if ($sub === '' || $sessver <= 0) {
            throw new ApplicationException('Não foi possível continuar', 'Os dados da sessão não puderam ser confirmados. Faça login novamente.', 'session_invalid');
        }

        //obtém dados do usuário
        $user = $this->user->findByIdentifier($sub);
        if (!$user) {
            throw new ApplicationException('Conta não encontrada', 'Não localizamos sua conta. Faça login novamente.', 'user_not_found');
        }

        //verificar se o sessver ainda é o mesmo
        //se o sessver atual for diferente do refresh token, houve logout global
        $sessverCurrent = $this->sessionMgmt->getSessionVersion($sub);
        if ($sessverCurrent !== $sessver) {
            //NECESSÁRIO NOVO LOGIN
            //refresh_token_invalid 

            throw new ApplicationException('Sessão encerrada', 'Sua sessão foi encerrada em outro dispositivo. Faça login novamente.', 'session_outdated');
        }

        //gerar novos identificadores e token 
        $newJti = $this->sessionIdentifiers->generateJti();            // identificador público do access token
        $newRdi = $this->sessionIdentifiers->generateRdi();            // identificador público do refresh token
        $newToken = $this->sessionTokens->generateRefreshToken();        // segredo (256 bits em hex)

        //gerar TTLs dos tokens (access e refresh)
        $now = $this->clock->timestamp();
        $accessTokenTtl = $this->sessionSettings->getAccessTokenTtl();
        $refreshTokenTtl = $this->sessionSettings->getRefreshTokenTtl();

        $accessExp = $now + $accessTokenTtl;          // exp absoluto do access
        $refreshExp = $now + $refreshTokenTtl;    // exp absoluto do refresh

        $newTokenHash = $this->passwordHasher->hash($newToken);

        //NOVO ACCESS TOKEN
        //gera access token (inclui sessver para validação posterior)
        $claims = [
            'exp' => $accessExp,
            'sub' => (string)$user->uuid()->value(),
            'roles' => array_map(fn($r) => $r->code(), $user->roles()),
            'sessver' => $sessver,
            'jti' => $newJti,
            'rdi' => $newRdi,
        ];
        $access = $this->sessionTokens->generateAccessToken($claims);

        // NOVO REFRESH TOKEN - usa SessionManagementPort para atualizar armazenamento
        $this->sessionMgmt->putRefresh($newRdi, $newTokenHash, $sub, $sessver, $refreshExp, $device, $refreshTokenTtl);

        //REGISTRA REFRESH
        //registra sessão e evento de login
        $ip = $ctx->ip;
        $ua = $ctx->ua;
        //converte para armazenar no DB (datetime)
        $issuedAt = $this->clock->datetime($now);
        $expiresAt = $this->clock->datetime($refreshExp);
        //atualiza database
        $this->sessionRegister->registerSessionRotation($sub, $rdi, $newRdi, $newTokenHash, $issuedAt, $expiresAt, $device, $ip, $ua);

        //cria valor do cookie
        $refreshCookieValue = $newRdi . '.' . $newToken;
        //retornaß
        return new AuthOK($access, $refreshCookieValue, $refreshExp);
    }

    /**
     * define nova senha para usuário
     *
     * @param int $userId ID interno do usuário (tabela users)
     * @param string $plainPassword Senha em texto plano
     * @param array|null $opts Parâmetros Argon2id (opcional)
     */
    public function setPassword(int $userId, string $plainPassword, ?array $opts = null): void
    {
        $user = $this->user->findByIdentifier((string)$userId);
        if (!$user) {
            throw new ApplicationException('Conta não encontrada', 'Não localizamos sua conta. Tente novamente.', 'user_not_found');
        }
        $hash = $this->passwordHasher->hash($plainPassword);
        $user->changePassword(PasswordHash::fromHash($hash));
        $this->user->save($user);
    }


    /**
     * cria novo usuário no sistema
     *
     * @param string $email email do usuário
     * @param string|null $password senha (se null, será gerada automaticamente)
     * @param string $fullname nome completo do usuário
     * @param string|null $phone telefone (opcional)
     * @param string $role role do usuário
     * @param ContextData $context contexto da requisição
     * @return CreateUserOK dados do usuário criado
     */
    public function createUser(
        string      $email,
        ?string     $password,
        string      $fullname,
        ?string     $phone,
        array       $roles,
        ContextData $context
    )
    {

        $password = $this->passwordGenerator->generateUserPassword();

        // Cria VOs
        $userId = Uuid::fromString($this->uuidGenerator->v4());
        $emailVO = Email::fromString($email);
        $fullnameVO = Fullname::fromString($fullname);
        $passwordHashVO = PasswordHash::fromHash($this->passwordHasher->hash($password));
        $mobileVO = $phone ? Phone::fromString($phone) : Phone::fromString('');

        $rolesVO = array_map(fn($role) => Role::fromCode($role, null), $roles);

        // Cria usuário usando o método register
        $user = User::register(
            $userId,
            $fullnameVO,
            $emailVO,
            $mobileVO,
            $passwordHashVO
        );

        $user->setRoles($rolesVO);

        // Salva no repositório
        $this->user->save($user);

        // Retorna DTO de resposta
        return new CreateUserOK(
            $userId->value(),
            $password,
            $emailVO->value(),
            $fullnameVO->value()
        );
    }

    /**
     * Remove usuário do sistema (altera status para INACTIVE)
     *
     * @param string $identifier identificador do usuário (id ou uuid)
     * @throws ApplicationException se usuário não encontrado ou já removido
     */
    public function deactivateUser(string $identifier): void
    {
        $user = $this->user->findByIdentifier($identifier);

        if (!$user) {
            throw new ApplicationException(
                'Usuário não encontrado',
                'Não foi possível localizar o usuário especificado.',
                'user_not_found'
            );
        }

        if ($user->status() === 'INACTIVE') {
            throw new ApplicationException(
                'Usuário já removido',
                'Este usuário já foi removido do sistema.',
                'user_already_removed'
            );
        }

        $user->deactivate();
        $this->user->save($user);
    }

    /**
     * Reativa usuário no sistema (altera status para ACTIVE)
     *
     * @param string $identifier identificador do usuário (id ou uuid)
     * @throws ApplicationException se usuário não encontrado ou já ativo
     */
    public function activateUser(string $identifier): void
    {
        $user = $this->user->findByIdentifier($identifier);

        if (!$user) {
            throw new ApplicationException(
                'Usuário não encontrado',
                'Não foi possível localizar o usuário especificado.',
                'user_not_found'
            );
        }

        if ($user->status() === 'ACTIVE') {
            throw new ApplicationException(
                'Usuário já ativo',
                'Este usuário já está ativo no sistema.',
                'user_already_active'
            );
        }

        $user->activate();
        $this->user->save($user);
    }

    /**
     * Altera as permissões (roles) de um usuário
     *
     * @param string $identifier identificador do usuário (id ou uuid)
     * @param array $newRoles array de códigos de roles
     * @throws ApplicationException se usuário não encontrado
     */
    public function updateUserRoles(string $identifier, array $newRoles): void
    {
        $user = $this->user->findByIdentifier($identifier);

        if (!$user) {
            throw new ApplicationException(
                'Usuário não encontrado',
                'Não foi possível localizar o usuário especificado.',
                'user_not_found'
            );
        }

        // Converte array de códigos para array de VOs Role
        $rolesVO = array_map(fn($roleCode) => Role::fromCode($roleCode), $newRoles);

        $user->setRoles($rolesVO);
        $this->user->save($user);
    }

    public function listUsers(): array
    {
        return $this->user->findAll();
    }

    public function activeList(): array
    {
        return $this->user->findByStatus('ACTIVE');
    }

    public function inactiveList(): array
    {
        return $this->user->findByStatus('INACTIVE');
    }

    public function findByIdentifier(string $identifier): User
    {
        $user = $this->user->findByIdentifier($identifier);

        if (!$user) {
            throw new ApplicationException(
                'Usuário não encontrado',
                'Não foi possível localizar o usuário especificado.',
                'user_not_found'
            );
        }

        return $user;
    }
}
