<?php
declare(strict_types=1);

namespace Contabipro\ApiV1\Infra\Http;

use Contabipro\ApiV1\Application\Audit\AuditService;
use Contabipro\ApiV1\Application\Audit\AuditContextFactory;
use Contabipro\ApiV1\Util\ApiResponse;
use Contabipro\ApiV1\Domain\Shared\Exception\DomainException;
use Contabipro\ApiV1\Infra\Http\Exception\InvalidJsonBodyException;
use Contabipro\ApiV1\Infra\Http\Exception\MissingFieldException;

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
