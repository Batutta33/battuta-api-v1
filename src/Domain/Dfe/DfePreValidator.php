<?php
namespace Contabipro\ApiV1\Domain\Dfe;

use Contabipro\ApiV1\Contracts\Dfe\DfePreValidatorPort;
use Contabipro\ApiV1\Domain\Dfe\Exception\DfeException;

/**
 * Validação mínima do payload antes de virar XML.
 * Mantido enxuto: só checa tipos básicos e presença de dados.
 */
final class DfePreValidator implements DfePreValidatorPort
{
    public function validate(DfeType $type, array $payload): void
    {
        // Payload deve ser array e não vazio
        if ($payload === []) {
            throw new DfeException('Payload vazio.');
        }

        // Para NFSe Abrasf 2.04, normalmente o root esperado é "GerarNfse" (ajuste conforme seu pré-processo)
        // Para NFe, geralmente "enviNFe" ou "NFe" (dependendo do seu pré-processo)
        // Para GTIN, a raiz é a operação SOAP (você já monta no array).
        // Como você ajusta ANTES daqui, não vamos impor regra rígida aqui.
    }
}