<?php
namespace Battuta\Api\Infra\Http\HttpServer\Parsers;

final class RequestContextParser
{
    //extrai variáveis globais da requisição http e mescla extras fornecidos
    public static function parse(array $extra = []): array
    {
        $ctx = [
            'ip'              => $_SERVER['REMOTE_ADDR']          ?? null,
            'ua'              => $_SERVER['HTTP_USER_AGENT']      ?? null,
            'host'            => $_SERVER['HTTP_HOST']            ?? null,
            'uri'             => $_SERVER['REQUEST_URI']          ?? null,
            'method'          => $_SERVER['REQUEST_METHOD']       ?? null,
            'referer'         => $_SERVER['HTTP_REFERER']         ?? null,
            'x_forwarded_for' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
            'x_real_ip'       => $_SERVER['HTTP_X_REAL_IP']       ?? null,
            'device'          => $_SERVER['HTTP_X_DEVICE']        ?? null,
        ];

        //mescla extras fornecidos pelo endpoint (ex.: phase, endpoint, tags)
        foreach ($extra as $k => $v) {
            $ctx[$k] = $v;
        }

        return $ctx;
    }
}
