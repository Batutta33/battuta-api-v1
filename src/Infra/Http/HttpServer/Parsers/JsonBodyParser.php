<?php
namespace Battuta\Api\Infra\Http\HttpServer\Parsers;

use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\InvalidJsonBodyException;

class JsonBodyParser
{
    public static function fromRequest(): array
    {
        $body = file_get_contents('php://input');
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidJsonBodyException("Invalid JSON body: " . json_last_error_msg());
        }

        return $data;
    }
}
