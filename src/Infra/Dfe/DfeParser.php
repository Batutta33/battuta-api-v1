<?php
namespace Contabipro\ApiV1\Infra\Dfe;

use DOMDocument;
use Contabipro\ApiV1\Contracts\Dfe\DfeParserPort;
use Contabipro\ApiV1\Domain\Dfe\DfeType;
use Contabipro\ApiV1\Domain\Dfe\DTO\{DfeResult, DfeNfeData, DfeNfseData, DfeGtinData};

/**
 * Parser dos XMLs de resposta dos provedores de DFe. Mantém parse() com dispatch por DfeType e retorna DfeResult com DTOs específicos.
 */
final class DfeParser implements DfeParserPort
{
    /** Parser genérico por tipo */
    public function parse(DfeType $type, string $respXml): DfeResult
    {
        return match ($type) {
            DfeType::NFSE_ABRASF_204 => $this->parseNfse($respXml),
            DfeType::NFE             => $this->parseNfe($respXml),
            DfeType::GTIN            => $this->parseGtin($respXml),
        };
    }

    /** NFSe Abrasf 2.04: sucesso quando há <InfNfse>; senão coleta MensagemRetorno */
    private function parseNfse(string $xml): DfeResult
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput = false;
        $doc->loadXML($xml, LIBXML_NOBLANKS | LIBXML_NOEMPTYTAG);

        $ok = $doc->getElementsByTagName('InfNfse')->count() > 0;
        if ($ok) {
            $num = $doc->getElementsByTagName('Numero')->item(0)?->nodeValue;
            $cod = $doc->getElementsByTagName('CodigoVerificacao')->item(0)?->nodeValue;
            return DfeResult::success(new DfeNfseData((string)$num, (string)$cod));
        }

        $errors = [];
        foreach ($doc->getElementsByTagName('MensagemRetorno') as $n) {
            $errors[] = [
                'codigo'   => $n->getElementsByTagName('Codigo')->item(0)?->nodeValue,
                'mensagem' => $n->getElementsByTagName('Mensagem')->item(0)?->nodeValue,
                'correcao' => $n->getElementsByTagName('Correcao')->item(0)?->nodeValue,
            ];
        }
        return DfeResult::failure($errors ?: [['mensagem' => 'Falha na emissão NFSe.']]);
    }

    /** NFe: mantemos bruto (você pode refinar depois) */
    private function parseNfe(string $xml): DfeResult
    {
        // Opcional: você pode extrair cStat/xMotivo aqui depois.
        return DfeResult::success(new DfeNfeData(rawXml: $xml));
    }

    /** GTIN: mantemos bruto (você pode refinar depois) */
    private function parseGtin(string $xml): DfeResult
    {
        return DfeResult::success(new DfeGtinData($xml));
    }
}