<?php
use Contabipro\ApiV1\Application\Dfe\DfeService as AppDfe;
use Contabipro\ApiV1\Infra\Http\ErrorMiddleware;
use Contabipro\ApiV1\Infra\Http\JsonBodyParser;
use Contabipro\ApiV1\Security\EndpointGuard;
use Contabipro\ApiV1\Security\EndpointProcessor;
use Contabipro\ApiV1\Util\ApiResponse;

// Guard (ex.: POST, autorizado, role, etc.)
$guard = $container->get(EndpointGuard::class);
$guard->method        = ['POST'];
$guard->authorization = true;
$guard->role          = ['dfe_emit']; // exemplo

$appDfe = $container->get(AppDfe::class);
$audit  = $container->get(\Contabipro\ApiV1\Application\Audit\AuditService::class);

EndpointProcessor::handle($guard, $audit, function(array $claims) use ($appDfe, $audit) {
    ErrorMiddleware::handle($audit, function () use ($appDfe) {
        $body = JsonBodyParser::fromRequest();

        $codIbge = (int)($body['cod_ibge'] ?? 0);
        $certPem = $body['cert_pem'] ?? null;
        $keyPem  = $body['key_pem']  ?? null;

        $result = $appDfe->emitirNfe($body['payload'] ?? [], $codIbge, $certPem, $keyPem);

        $res = [];
        $res['message'] = 'Solicitação registrada';
        $res['details'] = 'A emissão foi processada.';
        $res['payload'] = ['result' => $result];
        ApiResponse::json(200, $res);
    });
});