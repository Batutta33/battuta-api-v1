<?php
namespace Contabipro\ApiV1\Domain\Dfe\DTO;

/**
 * DTO: dados de sucesso para NFe.
 * Ajuste os campos quando refinar o parse (cStat, xMotivo, protocolo…).
 */
final class DfeNfeData
{
    public function __construct(
        public ?string $cStat = null,
        public ?string $xMotivo = null,
        public ?string $protocolo = null,
        public ?string $rawXml = null
    ) {}
}