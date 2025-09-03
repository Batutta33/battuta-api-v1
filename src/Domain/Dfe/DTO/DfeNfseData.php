<?php
namespace Contabipro\ApiV1\Domain\Dfe\DTO;

/**
 * DTO: dados de sucesso para NFSe Abrasf 2.04.
 */
final class DfeNfseData
{
    public function __construct(
        public string $numero,
        public string $codigoVerificacao
    ) {}
}
