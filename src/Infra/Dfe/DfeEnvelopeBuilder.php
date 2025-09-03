<?php
namespace Contabipro\ApiV1\Infra\Dfe;

use Contabipro\ApiV1\Contracts\Dfe\DfeEnvelopeBuilderPort;

/**
 * Monta o envelope SOAP (1.1 ou 1.2) com namespaces e action opcional.
 * Baseado no que você já montava dentro de DFe::dfe().
 */
final class DfeEnvelopeBuilder implements DfeEnvelopeBuilderPort
{
    /**
     * @param 'soap11'|'soap12' $kind
     * @param array<string,string> $namespaces
     * @param string $bodyXml  XML a ser envelopado (sem <?xml...?>)
     * @param string|null $action Para alguns provedores SOAP 1.2 (GTIN)
     */
    public function make(string $kind, array $namespaces, string $bodyXml, ?string $action = null): string
    {
        // Remove declaração XML se vier
        $body = trim((string)preg_replace("/<\?xml.*?\?>/", "", $bodyXml));

        // Atributos de namespaces
        $attrs = '';
        foreach ($namespaces as $k => $v) {
            $attrs .= $k . '="' . $v . '" ';
        }

        // Monta envelope conforme SOAP
        if ($kind === 'soap12') {
            // SOAP 1.2 usa prefixo soap12
            return '<soap12:Envelope ' . $attrs . '><soap12:Body>' . $body . '</soap12:Body></soap12:Envelope>';
        }

        // SOAP 1.1 usa prefixo soap
        return '<soap:Envelope ' . $attrs . '><soap:Body>' . $body . '</soap:Body></soap:Envelope>';
    }
}