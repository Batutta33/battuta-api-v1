<?php

namespace Battuta\Api\Application\User;

use Battuta\Api\Contracts\User\UserRepository;
use Battuta\Api\Contracts\Session\SessionRepository;
use Battuta\Api\Contracts\Session\Jwt;
use Battuta\Api\Contracts\Cache\KeyValueStore;
use Battuta\Api\Util\Uuid;
use Battuta\Api\Util\SecureRandom;
use Battuta\Api\Application\Shared\Exception\ApplicationException;

/**
 * Serviço de autenticação e sessão de usuário.
 *
 * Responsabilidades:
 * - autenticar usuário por username (email/telefone);
 * - verificar senha (Argon2id) e rehash se necessário;
 * - emitir access token (JWT) curto via Jwt;
 * - gerenciar refresh token (cookie HttpOnly) e versão de sessão (sessver) no KV;
 * - registrar/atualizar sessão e eventos de auditoria (auth / auth_events).
 *
 * Observações:
 * - o `sub` do JWT é o UUID do usuário;
 * - o refresh token é rotacionado e versionado (sessver) para suportar logout global;
 * - hash do refresh token é Argon2id (armazenado no KV e também no DB).
 */
final class UserService
{
    public function __construct(
        private UserRepository     $user,
        private SessionRepository  $session,
        private KeyValueStore      $kv,
        private Jwt                $jwt
    ) {}

    /**
     * Autentica o usuário e inicia uma sessão.
     *
     * Fluxo:
     * 1) Localiza usuário por username (email/telefone);
     * 2) Verifica senha (Argon2id) e aplica rehash se os parâmetros mudaram;
     * 3) Gera access token (JWT) curto com claims: sub, roles/permissions, sessver, jti, rdi;
     * 4) Cria refresh token (rdi.token) e armazena hash Argon2id no KV com TTL;
     * 5) Envia refresh token em cookie HttpOnly (SameSite=Lax, Secure) com expiração;
     * 6) Registra a sessão no DB (auth) e evento LOGIN (auth_events).
     *
     * Segurança:
     * - O cookie de refresh é HttpOnly e não acessível via JS;
     * - O hash Argon2id do token não permite recuperação do segredo;
     * - A claim `sessver` no access token permite invalidar acessos antigos.
     *
     * @param string $identifier email ou telefone (username)
     * @param string $password   senha em texto para verificação
     * @return string            access token (JWT) assinado
     *
     * @throws \ApplicationException se credenciais inválidas ou usuário inativo
     */
    public function auth(string $identifier, string $password): string
    {


        //localizar usuário
        $user = $this->user->findByUsername($identifier);
        if (!$user) {
            throw new ApplicationException('Não foi possível entrar', 'Verifique se os dados de acesso estão corretos e tente novamente.', 'invalid_credentials');
        }

        //verificar senha (argon2id)
        if (!password_verify($password, $user->password)) {
            throw new ApplicationException('Não foi possível entrar', 'Verifique se os dados de acesso estão corretos e tente novamente.', 'invalid_credentials');
        }


        // atualizar hash (rehash se necessário)
        // configurações atuais de geração da hash (centralizadas)
        $opts = $this->passwordOpts();
        // verifica se configurações atuais são diferentes da anterior
        if (password_needs_rehash($user->password, PASSWORD_ARGON2ID, $opts)) {
            // gera  novo hash com os parâmetros atuais via setPassword (recebe senha em texto)
            $this->user->setPassword($user->id, $password, $opts);
        }

        // obter roles do usuário (consulta específica)
        $roles = $this->user->getRolesById($user->id);

        //obter sessver atual do usuário
        //se não existir é primeiro login, então armazena sessver{sub}=1
        $sessverKey = "sessver:{$user->uuid}";
        $sessver = $this->kv->get($sessverKey);
        if ($sessver === null) {
            $this->kv->set($sessverKey, 1); // primeiro login: versão 1
            $sessver = 1;
        } else {
            $sessver = (int) $sessver;
        }

        //gerar identificadores e token 
        $jti   = Uuid::v7();            // identificador público do access token
        $rdi   = Uuid::v7();            // identificador público do refresh token
        $token = SecureRandom::hex(32); // segredo (256 bits em hex)
        $tokenHash  = password_hash($token, PASSWORD_ARGON2ID, $opts);

        //gerar TTLs dos tokens (access e refresh)
        //se o refresh token não for rotacionado em 3 dias, a sessão deixa de existir
        $now = time();
        $accessExp = $now + (60 * 60 * 24 * 30);  // exp absoluto do access (30 dias)
        $refreshExp = $now + (60 * 60 * 24 * 3); // exp absoluto do refresh (3 dias)
        $refreshTtlSeconds = (60 * 60 * 24 * 3); // TTL do KV/cookie em segundos

        //ACCESS TOKEN
        //gera access token (inclui sessver para validação posterior)
        $access = $this->jwt->generateToken([
            'iat'       => $now,
            'nbf'       => $now,
            'exp'       => $accessExp,
            'sub'       => (string) $user->uuid,
            'roles'     => $roles,
            'sessver'   => $sessver,
            'jti'       => $jti,
            'rdi'       => $rdi
        ]);

        //contexto de origem
        $ip = $_SERVER['REMOTE_ADDR']      ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT']  ?? null;
        $device = $_SERVER['HTTP_X_DEVICE'] ?? null;

        //CACHE (REFRESH TOKEN)
        //armazenar hash do refresh token em cache (com TTL)
        $refreshKey = "refresh:{$rdi}";
        $this->kv->set($refreshKey, [
            'hash'    => $tokenHash,
            'sub'     => (string) $user->uuid,
            'sessver' => $sessver,
            'exp'     => $refreshExp,
            'device' => $device, // amarra sessão ao device UUID
        ], $refreshTtlSeconds);

        //COOKIE (REFRESH TOKEN)
        //enviar refresh cookie (httponly)
        //{rdi}.{token}
        $cookieValue = $rdi . '.' . $token;
        setcookie(
            'refresh',
            $cookieValue,
            [
                'expires'  => $refreshExp,
                'path'     => '/',
                'secure'   => true,
                'httponly' => true,
                'samesite' => 'None',
            ]
        );

        //converte para armazenar no DB (datetime)
        $issuedAt     = gmdate('Y-m-d H:i:s', $now);
        $expiresAt    = gmdate('Y-m-d H:i:s', $refreshExp);

        //REGISTRA LOGIN
        //registra sessão e evento de login
        $this->session->registerSession(
            $user->id,
            $user->uuid,
            $rdi,
            $tokenHash,
            $sessver,
            $issuedAt,
            $expiresAt,
            $ip,
            $device,
            $ua
        );

        //retorna access token (JWT)
        return $access;
    }

    /**
     * Rotaciona o refresh token e emite um novo access token.
     *
     * Fluxo:
     * 1) Lê o cookie `refresh` (formato: rdi.token) e valida integridade no KV (Argon2id);
     * 2) Recupera `sub` (uuid) e `sessver` do registro do KV do refresh;
     * 3) Confere `sessver` atual do usuário no KV para detectar logout global;
     * 4) Gera novo `rdi` e novo `token` (refresh), hash Argon2id e atualiza KV (TTL);
     * 5) Atualiza a sessão no DB (auth): rdi, rotations++, issued_at, expires_at;
     * 6) Registra evento ROTATE em `auth_events`;
     * 7) Substitui o cookie de refresh (HttpOnly, Secure, SameSite=Lax);
     * 8) Emite novo access token curto (JWT) com `sessver` vigente.
     *
     * Observações:
     * - Falhas de integridade ou `sessver` desatualizado geram erro (rotações não permitidas);
     * - O novo refresh invalida o anterior (KV é apagado e regravado).
     *
     * @return string access token (JWT) renovado
     *
     * @throws ApplicationException se refresh ausente/inválido, sessão expirada ou desatualizada, dispositivo divergente ou usuário não encontrado
     */
    public function refresh(): string
    {
        //ler cookie e validar formato {rdi}.{token}
        $cookie = $_COOKIE['refresh'] ?? null;
        if (!$cookie || !str_contains($cookie, '.')) {
            throw new ApplicationException('Não foi possível continuar', 'Sua sessão não pôde ser validada. Faça login novamente.', 'refresh_missing');
        }
        [$rdi, $token] = explode('.', $cookie, 2);
        if (!$rdi || !$token) {
            throw new ApplicationException('Não foi possível continuar', 'Detectamos um problema na validação da sua sessão. Faça login novamente.', 'refresh_invalid'); 
        }

        //buscar no cache e validar integridade
        $refreshKey = "refresh:{$rdi}";
        $cache = $this->kv->get($refreshKey);
        $cache = json_decode($cache, true);

        //verifica se o cache existe e se possui os parâmetros necessários
        if (!$cache || empty($cache) || empty($cache['sub']) || empty($cache['sessver'])) {
            //NECESSÁRIO NOVO LOGIN
            //refresh_token_expired
            throw new ApplicationException('Sessão expirada', 'Sua sessão terminou. Entre novamente para continuar.', 'refresh_expired');
        }
        //verifica se o hash armazenado em cache é do token recebido
        if (!password_verify($token, $cache['hash'])) {
            //LOGOUT GLOBAL?
            throw new ApplicationException('Não foi possível continuar', 'Detectamos um problema na validação da sua sessão. Faça login novamente.', 'refresh_invalid');
        }

        // dispositivo (UUID) vindo do header X-Device-UUID
        $device = $_SERVER['HTTP_X_DEVICE'] ?? null;

        // verifica binding do device: se o device salvo no KV divergir do header atual, tratar como risco
        if (!empty($cache['device']) && $device !== null && $device !== $cache['device']) {
            // registra evento de segurança e revoga apenas esta sessão (política granular)
            $sub = (string)($cache['sub'] ?? '');
            $ip = $_SERVER['REMOTE_ADDR']      ?? null;
            $ua = $_SERVER['HTTP_USER_AGENT']  ?? null;
            $this->session->registerEvent($sub, $rdi, 'LOGOUT_SECURITY_RISK', $ip, $ua);
            // remove o refresh do KV e marca a sessão como revogada no DB
            $this->kv->del($refreshKey);
            $this->session->revokeSession($sub, $rdi, 'DEVICE_MISMATCH');
            throw new ApplicationException('Sessão encerrada', 'Por segurança, encerramos a sessão deste dispositivo. Faça login novamente.', 'device_mismatch');
        }

        //obtém usuário e sessver do refresh token
        $sub     = (string)($cache['sub'] ?? '');
        $sessver = (int)($cache['sessver'] ?? 0);
        if ($sub === '' || $sessver <= 0) {
            throw new ApplicationException('Não foi possível continuar', 'Os dados da sessão não puderam ser confirmados. Faça login novamente.', 'session_invalid');
        }

        //obtém dados do usuário
        $user = $this->user->findByIdentifier($sub);
        if (!$user) {
            throw new ApplicationException('Conta não encontrada', 'Não localizamos sua conta. Faça login novamente.', 'user_not_found');
        }
        // obter roles do usuário
        $roles = $this->user->getRolesById($user->id);

        //verificar se o sessver ainda é o mesmo
        //se o sessver atual for diferente do refresh token, houve logout global
        $sessverCurrent = (int)($this->kv->get("sessver:{$sub}") ?? 0);
        if ($sessverCurrent !== $sessver) {
            //NECESSÁRIO NOVO LOGIN
            //refresh_token_invalid
            throw new ApplicationException('Sessão encerrada', 'Sua sessão foi encerrada em outro dispositivo. Faça login novamente.', 'session_outdated');
        }

        //gerar novos identificadores e token 
        $newJti   = Uuid::v7();            // identificador público do access token
        $newRdi   = Uuid::v7();            // identificador público do refresh token
        $newToken = SecureRandom::hex(32); // segredo (256 bits em hex)

        //gerar TTLs dos tokens (access e refresh)
        //se o refresh token não for rotacionado em 3 dias, a sessão deixa de existir
        $now = time();
        $accessExp = $now + (60 * 60 * 24 * 30);  // exp absoluto do access (30 dias)
        $refreshExp = $now + (60 * 60 * 24 * 3); // exp absoluto do refresh (3 dias)
        $refreshTtlSeconds = (60 * 60 * 24 * 3); // TTL do KV/cookie em segundos

        $opts = $this->passwordOpts();
        $newTokenHash = password_hash($newToken, PASSWORD_ARGON2ID, $opts);

        //NOVO ACCESS TOKEN
        //gera access token (inclui sessver para validação posterior)
        $access = $this->jwt->generateToken([
            'iat'       => $now,
            'nbf'       => $now,
            'exp'       => $accessExp,
            'sub'       => (string) $user->uuid,
            'roles'     => $roles,
            'sessver'   => $sessver,
            'jti'       => $newJti,
            'rdi'       => $newRdi
        ]);


        //NOVO CACHE (REFRESH TOKEN)
        //apaga o antigo (se existir)
        $this->kv->del($refreshKey);
        //armazenar hash do refresh token em cache (com TTL)
        $this->kv->set("refresh:{$newRdi}", [
            'hash'    => $newTokenHash,
            'sub'     => $sub,
            'sessver' => $sessver,
            'exp'     => $refreshExp,
            'device' => $device, // mantém binding ao mesmo device
        ], $refreshTtlSeconds);

        //NOVO COOKIE (REFRESH TOKEN)
        //enviar refresh cookie (httponly)
        //{rdi}.{token}
        $cookieValue = $newRdi . '.' . $newToken;
        setcookie(
            'refresh',
            $cookieValue,
            [
                'expires'  => $refreshExp,
                'path'     => '/',
                'secure'   => true,
                'httponly' => true,
                'samesite' => 'None',
            ]
        );

        //REGISTRA REFRESH
        //registra sessão e evento de login
        $ip = $_SERVER['REMOTE_ADDR']     ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
        //converte para armazenar no DB (datetime)
        $issuedAt     = gmdate('Y-m-d H:i:s', $now);
        $expiresAt    = gmdate('Y-m-d H:i:s', $refreshExp);
        //atualiza database
        $this->session->registerSessionRotation($sub, $rdi, $newRdi, $newTokenHash, $issuedAt, $expiresAt, $device, $ip, $ua);

        return $access;
    }

    /**
     * Define uma nova senha para o usuário.
     * Encapsula a política de hash e delega a persistência ao UserRepository.
     *
     * @param int    $userId        ID interno do usuário (tabela users)
     * @param string $plainPassword Senha em texto plano
     * @param array|null $opts      Parâmetros Argon2id (opcional)
     */
    public function setPassword(int $userId, string $plainPassword, ?array $opts = null): void
    {
        // Usa as opções padrão centralizadas, a menos que o chamador forneça customizações
        $opts = $opts ?? $this->passwordOpts();

        // Delegar para o repositório (gera hash Argon2id e atualiza no DB)
        $this->user->setPassword($userId, $plainPassword, $opts);

        // Observação: se desejar invalidar sessões após troca de senha,
        // poderemos incrementar o sessver aqui em uma futura iteração.
    }

    /**
     * Helper centralizado para parâmetros do Argon2id.
     * Permite ajustar política de hash em um único lugar.
     */
    private function passwordOpts(): array
    {
        return [
            'memory_cost' => PASSWORD_ARGON2_DEFAULT_MEMORY_COST,
            'time_cost'   => PASSWORD_ARGON2_DEFAULT_TIME_COST,
            'threads'     => PASSWORD_ARGON2_DEFAULT_THREADS,
        ];
    }
}
