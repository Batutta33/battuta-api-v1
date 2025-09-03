<?php
namespace Contabipro\ApiV1\Domain\Dfe;

/**
 * Tipos de DFe suportados.
 */
enum DfeType: string
{
    case NFE = 'nfe';
    case NFSE_ABRASF_204 = 'nfse-abrasf-2.04';
    case GTIN = 'gtin';
}