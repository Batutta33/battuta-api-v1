<?php

namespace Contabipro\ApiV1\Infra\Http;

use Contabipro\ApiV1\Application\Audit\AuditService;
use Contabipro\ApiV1\Application\Audit\AuditContextFactory;
use Contabipro\ApiV1\Application\Shared\Exception\ApplicationException;
use Contabipro\ApiV1\Util\ApiResponse;
use Contabipro\ApiV1\Domain\Shared\Exception\DomainException;
use Contabipro\ApiV1\Infra\Http\Exception\InvalidJsonBodyException;
use Contabipro\ApiV1\Infra\Http\Exception\MissingFieldException;
use Contabipro\ApiV1\Security\Exception\MethodNotAllowed;
use Contabipro\ApiV1\Security\Exception\Unauthorized;
use Contabipro\ApiV1\Security\Exception\InvalidAccessToken;
use Contabipro\ApiV1\Security\Exception\AccessTokenExpired;
use Contabipro\ApiV1\Security\Exception\InsufficientPermissions;
use Contabipro\ApiV1\Security\Exception\ServerMisconfiguration;

/**
 * Middleware de erro para o boundary HTTP.
 * Centraliza mapeamento de exceções → resposta JSON padronizada.
 *
 * Sempre retorna `message` e `details`.
 * Em erro, inclui `error`; em sucesso, o handler deve enviar `payload`.
 */
final class ErrorMiddleware
{
    /**
     * Executa o handler e mapeia exceções em respostas JSON.
     */
    public static function handle(AuditService $audit, callable $handler): void
    {
        try {
            $handler();
        } catch (ApplicationException $e) {
            // 422 — regra de negócio (mensagens amigáveis vindas do application)
            $audit->error('ApplicationException no endpoint', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'application_exception']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = $e->getMessage(); // user friendly
            $r['details'] = $e->details();    // user friendly
            $r['error']   = $e->reason();
            ApiResponse::json(422, $r);
        } catch (DomainException $e) {
            // 422 — regra de negócio (mensagens amigáveis vindas do domínio)
            $audit->error('DomainException no endpoint', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'domain_exception']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = $e->getMessage(); // user friendly
            $r['details'] = $e->details();    // user friendly
            $r['error']   = $e->reason();
            ApiResponse::json(422, $r);
        } catch (InvalidJsonBodyException | MissingFieldException $e) {
            // 400 — requisição inválida (JSON/campos)
            $audit->error('Bad Request no endpoint', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'bad_request']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = 'Requisição inválida';
            $r['details'] = 'Os dados enviados estão incompletos ou inválidos. Corrija e tente novamente.';
            $r['error']   = 'bad_request';
            ApiResponse::json(400, $r);
        } catch (MethodNotAllowed $e) {
            $audit->error('Method not allowed', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'method_not_allowed']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = 'Método não permitido';
            $r['details'] = 'Este recurso não aceita o método HTTP usado.';
            $r['error'] = 'method_not_allowed';
            ApiResponse::json(405, $r);
        } catch (Unauthorized $e) {
            $audit->error('Unauthorized', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'unauthorized']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = 'Não autenticado';
            $r['details'] = 'Você precisa entrar na sua conta para acessar este recurso.';
            $r['error'] = 'unauthorized';
            ApiResponse::json(401, $r);
        } catch (InvalidAccessToken $e) {
            $audit->error('Invalid token', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'invalid_access_token']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = 'Sessão inválida';
            $r['details'] = 'Não foi possível validar sua sessão. Entre novamente.';
            $r['error'] = 'invalid_access_token';
            ApiResponse::json(401, $r);
        } catch (AccessTokenExpired $e) {
            $audit->error('Token expired', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'access_token_expired']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = 'Sessão expirada';
            $r['details'] = 'Sua sessão expirou. Entre novamente para continuar.';
            $r['error'] = 'access_token_expired';
            ApiResponse::json(401, $r);
        } catch (InsufficientPermissions $e) {
            $audit->error('Forbidden', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'insufficient_permissions']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = 'Sem permissão';
            $r['details'] = 'Você não tem permissão para acessar este recurso.';
            $r['error'] = 'insufficient_permissions';
            ApiResponse::json(403, $r);
        } catch (ServerMisconfiguration $e) {
            $audit->error('Server misconfiguration', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'server_misconfiguration']), __FILE__, __LINE__);
            $r = [];
            $r['message'] = 'Indisponível no momento';
            $r['details'] = 'Ocorreu um problema interno de configuração. Tente novamente em instantes.';
            $r['error'] = 'server_misconfiguration';
            ApiResponse::json(500, $r);
        } catch (\Throwable $e) {
            // 500 — erro inesperado
            $audit->error('Erro inesperado no endpoint', $e->getMessage(), AuditContextFactory::http($_SERVER['SCRIPT_NAME'] ?? 'unknown', null, ['type' => 'unexpected']), __FILE__, __LINE__);

            $r = [];
            $r['message'] = 'Erro inesperado';
            $r['details'] = 'Ocorreu um problema inesperado. Tente novamente em instantes.';
            $r['error']   = 'internal_server_error';
            ApiResponse::json(500, $r);
        }
    }
}
