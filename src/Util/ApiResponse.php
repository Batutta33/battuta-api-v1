<?php
namespace Contabipro\ApiV1\Util;

final class ApiResponse
{
    public static function json(int $statusCode, mixed $payload = '', bool $numericCheck = true): never
    {
        header("Content-Type: application/json; charset=UTF-8");
        http_response_code($statusCode);

        $options = $numericCheck ? JSON_NUMERIC_CHECK : 0;
        exit(json_encode($payload, $options));
    }

    public static function jsonCompressed(int $statusCode, mixed $payload = '', bool $numericCheck = true): never
    {
        header("Content-Type: application/gzip");
        http_response_code($statusCode);

        $options = $numericCheck ? JSON_NUMERIC_CHECK : 0;
        $json = json_encode($payload, $options);
        $compressed = gzencode($json, 9);

        exit($compressed);
    }
}