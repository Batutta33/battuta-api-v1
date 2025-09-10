<?php

namespace Battuta\Api\Infra\Http;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Audit\AuditContextFactory;
use Battuta\Api\Application\Shared\Exception\ApplicationException;
use Battuta\Api\Util\ApiResponse;
use Battuta\Api\Domain\Shared\Exception\DomainException;
use Battuta\Api\Infra\Http\Exception\InvalidJsonBodyException;
use Battuta\Api\Infra\Http\Exception\MissingFieldException;
use Battuta\Api\Security\Exception\MethodNotAllowed;
use Battuta\Api\Security\Exception\Unauthorized;
use Battuta\Api\Security\Exception\InvalidAccessToken;
use Battuta\Api\Security\Exception\AccessTokenExpired;
use Battuta\Api\Security\Exception\InsufficientPermissions;
use Battuta\Api\Security\Exception\ServerMisconfiguration;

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
            $audit->error('ApplicationException', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'application_exception', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = $e->getMessage(); // user friendly
            $r['details'] = $e->details();    // user friendly
            $r['error']   = $e->reason();
            ApiResponse::json(422, $r);
        } catch (DomainException $e) {
            // 422 — regra de negócio (mensagens amigáveis vindas do domínio)
            $audit->error('DomainException', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'domain_exception', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = $e->getMessage(); // user friendly
            $r['details'] = $e->details();    // user friendly
            $r['error']   = $e->reason();
            ApiResponse::json(422, $r);
        } catch (InvalidJsonBodyException | MissingFieldException $e) {
            // 400 — requisição inválida (JSON/campos)
            $audit->error('Bad Request', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'bad_request', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Requisição inválida';
            $r['details'] = 'Os dados enviados estão incompletos ou inválidos. Corrija e tente novamente.';
            $r['error']   = 'bad_request';
            ApiResponse::json(400, $r);
        } catch (MethodNotAllowed $e) {
            $audit->error('Method not allowed', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'method_not_allowed', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Método não permitido';
            $r['details'] = 'Este recurso não aceita o método HTTP usado.';
            $r['error'] = 'method_not_allowed';
            ApiResponse::json(405, $r);
        } catch (Unauthorized $e) {
            $audit->error('Unauthorized', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'unauthorized', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Não autenticado';
            $r['details'] = 'Você precisa entrar na sua conta para acessar este recurso.';
            $r['error'] = 'unauthorized';
            ApiResponse::json(401, $r);
        } catch (InvalidAccessToken $e) {
            $audit->error('Invalid token', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'invalid_access_token', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Sessão inválida';
            $r['details'] = 'Não foi possível validar sua sessão. Entre novamente.';
            $r['error'] = 'invalid_access_token';
            ApiResponse::json(401, $r);
        } catch (AccessTokenExpired $e) {
            $audit->error('Token expired', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'access_token_expired', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Sessão expirada';
            $r['details'] = 'Sua sessão expirou. Entre novamente para continuar.';
            $r['error'] = 'access_token_expired';
            ApiResponse::json(401, $r);
        } catch (InsufficientPermissions $e) {
            $audit->error('Forbidden', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'insufficient_permissions', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Sem permissão';
            $r['details'] = 'Você não tem permissão para acessar este recurso.';
            $r['error'] = 'insufficient_permissions';
            ApiResponse::json(403, $r);
        } catch (ServerMisconfiguration $e) {
            $audit->error('Server misconfiguration', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'server_misconfiguration', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Indisponível no momento';
            $r['details'] = 'Ocorreu um problema interno de configuração. Tente novamente em instantes.';
            $r['error'] = 'server_misconfiguration';
            ApiResponse::json(500, $r);
        } catch (\Throwable $e) {
            // 500 — erro inesperado
            $audit->error('Erro inesperado no endpoint', $e->getMessage(), $_SERVER['REQUEST_URI'] ?? null, $_SERVER['REQUEST_METHOD'] ?? null, $e->getFile(), $e->getLine(), AuditContextFactory::http(['type' => 'unexpected', 'trace' => substr($e->getTraceAsString(), 0, 2000)]));
            $r = [];
            $r['message'] = 'Erro inesperado';
            $r['details'] = 'Ocorreu um problema inesperado. Tente novamente em instantes.';
            $r['error']   = 'internal_server_error';
            ApiResponse::json(500, $r);
        }
    }
}
