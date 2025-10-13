<?php
namespace Battuta\Api\Infra\Http\HttpServer\Security;

use Battuta\Api\Infra\Http\HttpServer\Security\Exception\MethodNotAllowed;
use Battuta\Api\Infra\Http\HttpServer\Security\Exception\Unauthorized;
use Battuta\Api\Infra\Http\HttpServer\Security\Exception\InvalidAccessToken;
use Battuta\Api\Infra\Http\HttpServer\Security\Exception\AccessTokenExpired;
use Battuta\Api\Infra\Http\HttpServer\Security\Exception\InsufficientPermissions;
use Battuta\Api\Infra\Http\HttpServer\Security\Exception\ServerMisconfiguration;
use Battuta\Api\Infra\Jwt\Contracts\JwtManagerPort;

class EndpointGuard
{
    public $method;         // métodos HTTP permitidos
    public $authorization;  // se necessita de token
    public $roles;           // permissão exigida (string|array)
    public $device_control; // controle de dispositivo

    public $is_file;        // se o endpoint deve receber um arquivo
    public $size;           // se file, tamanho máximo
    public $extensions;     // se file, extensões permitidas

    /** @var Jwt */
    private $jwt;           // serviço JWT do projeto
    /** @var object|null */
    private $kv;            // KV com get(string $key): mixed

    /**
     * @param Jwt         $jwt Serviço JWT (gera/valida tokens)
     * @param object|null $kv  Fonte de verdade de sessão (opcional)
     */
    public function __construct(JwtManagerPort $jwt, $kv = null)
    {
        $this->jwt = $jwt;
        $this->kv  = $kv;
    }

    /**
     * Executa validações de segurança.
     * Retorna claims (sub, roles, sessver, jti, rdi) quando autorizado.
     * Lança exceções específicas quando inválido.
     */
    public function run(): array
    {
        // método permitido?
        if (!in_array($_SERVER['REQUEST_METHOD'], (array)$this->method, true)) {
            throw new MethodNotAllowed('Método HTTP não suportado para este recurso.');
        }

        // se não exige autorização, passa
        if ($this->authorization !== true) {
            return [];
        }

        // header Authorization presente e formado?
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
        if (!$authHeader || stripos($authHeader, 'Bearer ') !== 0) {
            throw new Unauthorized('Acesso sem credenciais. É necessário refazer o login.');
        }

        $jwt = trim(substr($authHeader, 7));

        // valida token via serviço JWT do projeto
        try {
            $payload = $this->jwt->getPayload($jwt); // array associativo esperado
        } catch (\Throwable $e) {
            throw new InvalidAccessToken('Token de acesso inválido ou corrompido.');
        }

        // claims esperadas
        $sub     = (string)($payload['sub'] ?? '');
        $roles   = (array) ($payload['roles'] ?? []);
        $sessver = (int)   ($payload['sessver'] ?? 0);
        $exp     = (int)   ($payload['exp'] ?? 0);

        // permissão exigida?
        if (!empty($this->roles)) {
            // Bypass: qualquer usuário com USER:ROOT tem acesso total
            if (!in_array('USER:ROOT', $roles, true)) {
                $required = is_array($this->roles) ? $this->roles : [$this->roles];
                if (count(array_intersect($required, $roles)) <= 0) {
                    throw new InsufficientPermissions('Usuário não possui permissão para acessar o recurso solicitado.');
                }
            }
        }

        // validade
        if ($exp <= time()) {
            throw new AccessTokenExpired('Token de acesso expirado. É necessário refazer o login.');
        }

        // controle de dispositivo (sessão)
        if ($this->device_control === true) {
            if ($this->kv === null) {
                throw new ServerMisconfiguration('KV não disponível para controle de sessão.');
            }
            if ($sub === '' || $sessver <= 0) {
                throw new InvalidAccessToken('Claims do token incompletas ou inválidas.');
            }
            $sessverNow = (int)($this->kv->get("sessver:{$sub}") ?? 0);
            if ($sessverNow !== $sessver) {
                throw new Unauthorized('Sessão revogada. Faça login novamente.');
            }
        }

        // retorno mínimo coerente com o modelo atual
        return [
            'sub'     => $sub,
            'roles'   => $roles,
            'sessver' => $sessver,
            'jti'     => $payload['jti'] ?? null,
            'rdi'     => $payload['rdi'] ?? null,
        ];
    }
}
