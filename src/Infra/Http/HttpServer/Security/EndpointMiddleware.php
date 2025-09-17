<?php
namespace Battuta\Api\Infra\Http\HttpServer\Security;

final class EndpointMiddleware
{
    /**
     * Executa o guard e, se válido, chama o próximo middleware/handler. Retorna as claims para o próximo. Deixa exceções propagarem para o ErrorMiddleware.
     */
    public static function handle(EndpointGuard $guard, callable $next): void
    {
        $claims = $guard->run();
        $next($claims);
    }
}
