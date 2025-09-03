<?php
namespace Contabipro\ApiV1\Security;

use Contabipro\ApiV1\Application\Audit\AuditService;
use Contabipro\ApiV1\Application\Audit\AuditContextFactory;
use Contabipro\ApiV1\DIFactory;
use Contabipro\ApiV1\Util\ApiResponse;
use Contabipro\ApiV1\Security\Exception\MethodNotAllowed;
use Contabipro\ApiV1\Security\Exception\Unauthorized;
use Contabipro\ApiV1\Security\Exception\InvalidAccessToken;
use Contabipro\ApiV1\Security\Exception\AccessTokenExpired;
use Contabipro\ApiV1\Security\Exception\InsufficientPermissions;
use Contabipro\ApiV1\Security\Exception\ServerMisconfiguration;


final class EndpointProcessor
{
    /**
     * Executa o guard e, se válido, chama o handler do endpoint.
     * O $handler recebe as claims retornadas pelo guard.
     */
    public static function handle(EndpointGuard $guard): array
    {

        //prepara o container de DI
        $container = DIFactory::build();
        $audit = $container->get(AuditService::class);

        try {
            $claims = $guard->run();
            // sucesso → chama o endpoint real, passando as claims
            return $claims;
        } catch (MethodNotAllowed $e) {
            $audit->error('Method not allowed', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type'=>'method_not_allowed']), __FILE__, __LINE__);
            $r=[]; $r['message']='Método não permitido'; $r['details']='Este recurso não aceita o método HTTP usado.'; $r['error']='method_not_allowed';
            ApiResponse::json(405, $r);
        } catch (Unauthorized $e) {
            $audit->error('Unauthorized', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type'=>'unauthorized']), __FILE__, __LINE__);
            $r=[]; $r['message']='Não autenticado'; $r['details']='Você precisa entrar na sua conta para acessar este recurso.'; $r['error']='unauthorized';
            ApiResponse::json(401, $r);
        } catch (InvalidAccessToken $e) {
            $audit->error('Invalid token', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type'=>'invalid_access_token']), __FILE__, __LINE__);
            $r=[]; $r['message']='Sessão inválida'; $r['details']='Não foi possível validar sua sessão. Entre novamente.'; $r['error']='invalid_access_token';
            ApiResponse::json(401, $r);
        } catch (AccessTokenExpired $e) {
            if (getenv('APP_AUDIT_VERBOSE') === '1') $audit->error('Token expired', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type'=>'access_token_expired']), __FILE__, __LINE__);
            $r=[]; $r['message']='Sessão expirada'; $r['details']='Sua sessão expirou. Entre novamente para continuar.'; $r['error']='access_token_expired';
            ApiResponse::json(401, $r);
        } catch (InsufficientPermissions $e) {
            $audit->error('Forbidden', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type'=>'insufficient_permissions']), __FILE__, __LINE__);
            $r=[]; $r['message']='Sem permissão'; $r['details']='Você não tem permissão para acessar este recurso.'; $r['error']='insufficient_permissions';
            ApiResponse::json(403, $r);
        } catch (ServerMisconfiguration $e) {
            $audit->error('Server misconfiguration', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type'=>'server_misconfiguration']), __FILE__, __LINE__);
            $r=[]; $r['message']='Indisponível no momento'; $r['details']='Ocorreu um problema interno de configuração. Tente novamente em instantes.'; $r['error']='server_misconfiguration';
            ApiResponse::json(500, $r);
        }
    }
}
