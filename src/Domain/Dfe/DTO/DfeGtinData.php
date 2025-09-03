<?php
namespace Contabipro\ApiV1\Domain\Dfe\DTO;

/**
 * DTO: dados de sucesso para consulta GTIN.
 */
final class DfeGtinData
{
    public function __construct(
        public ?string $rawXml = null
    ) {}
}