<?php

namespace Contabipro\ApiV1\Infra\Dfe;

use Contabipro\ApiV1\Contracts\Dfe\DfeXmlSignerPort;
use DOMDocument;

/**
 * DfeXmlSigner — assinatura XML (enveloped-signature) enxuta.
 *
 * Especificação esperada em $spec:
 *  - algo: 'sha1' | 'sha224' | 'sha256' | 'sha384' | 'sha512'
 *  - doc:  'nfe' | 'nfse' (define como apensar a assinatura)
 *  - ref:  nome da tag a ser assinada (ex.: 'infNFe', 'InfDeclaracaoPrestacaoServico')
 *  - id:   nome da tag onde a <Signature> será apensada (ex.: 'NFe' ou 'Rps')
 */
final class DfeXmlSigner implements DfeXmlSignerPort
{
    /** Mapeia algoritmo para URLs e constantes do OpenSSL. */
    private function algo(string $name): array
    {
        return match (strtolower($name)) {
            'sha1'   => ['sig' => 'http://www.w3.org/2000/09/xmldsig#rsa-sha1',   'dig' => 'http://www.w3.org/2000/09/xmldsig#sha1',   'openssl' => \OPENSSL_ALGO_SHA1],
            'sha224' => ['sig' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha224', 'dig' => 'http://www.w3.org/2001/04/xmldsig-more#sha224', 'openssl' => \OPENSSL_ALGO_SHA224],
            'sha256' => ['sig' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256', 'dig' => 'http://www.w3.org/2001/04/xmlenc#sha256',     'openssl' => \OPENSSL_ALGO_SHA256],
            'sha384' => ['sig' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha384', 'dig' => 'http://www.w3.org/2001/04/xmldsig-more#sha384', 'openssl' => \OPENSSL_ALGO_SHA384],
            'sha512' => ['sig' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha512', 'dig' => 'http://www.w3.org/2001/04/xmlenc#sha512',     'openssl' => \OPENSSL_ALGO_SHA512],
            default  => ['sig' => 'http://www.w3.org/2000/09/xmldsig#rsa-sha1',   'dig' => 'http://www.w3.org/2000/09/xmldsig#sha1',   'openssl' => \OPENSSL_ALGO_SHA1],
        };
    }

    /**
     * Assina XML usando enveloped-signature e apensa na tag indicada.
     * @param string $xmlString  XML de entrada
     * @param array  $spec       ['algo','doc','ref','id']
     * @param string $certPem    caminho do certificado .pem (com cabeçalhos)
     * @param string $keyPem     caminho da chave privada .pem
     * @return string            XML assinado
     */
    public function sign(string $xmlString, array $spec, string $certPem, string $keyPem): string
    {
        // Carrega cert/chave
        if (!is_file($certPem) || !is_file($keyPem)) {
            throw new \RuntimeException('Certificado ou chave não encontrados.');
        }
        $cert = file_get_contents($certPem) ?: '';
        $key  = file_get_contents($keyPem) ?: '';
        $pkey = openssl_pkey_get_private($key);
        if (!$pkey) {
            throw new \RuntimeException('Falha ao ler a chave privada.');
        }

        // Normaliza X509 (remove cabeçalhos/linhas)
        // $x509 = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\r|\n/', '', $cert);
        $x509 = substr($cert, 28);
        $x509 = substr($x509, 0, -27);
        $x509 = trim($x509);
        if ($x509 === null) {
            throw new \RuntimeException('Falha ao processar certificado.');
        }

        // Algoritmo
        $algo = $this->algo($spec['algo'] ?? 'sha1');
        $docKind   = strtolower($spec['doc'] ?? 'nfse');
        $tagToSign = (string)($spec['ref'] ?? '');
        $tagAppend = (string)($spec['id']  ?? '');
        if ($tagToSign === '' || $tagAppend === '') {
            throw new \RuntimeException('Especificação de assinatura incompleta: ref/id.');
        }

        // Carrega XML
        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->preserveWhiteSpace = false;
        $xml->formatOutput = false;
        $xml->loadXML($xmlString, \LIBXML_NOBLANKS | (defined('LIBXML_NOEMPTYTAG') ? \LIBXML_NOEMPTYTAG : 0));
        if (!$xml->documentElement) {
            throw new \RuntimeException('XML inválido.');
        }

        $nodesToSign = $xml->getElementsByTagName($tagToSign);
        for ($i = 0; $i < $nodesToSign->count(); $i++) {
            $node = $nodesToSign->item($i);
            $refId = trim($node->getAttribute('Id'));
            if ($refId === '') {
                throw new \RuntimeException("Tag '{$tagToSign}' sem atributo Id.");
            }

            // Digest
            $c14n = $node->C14N(false, false);
            $digest = openssl_digest($c14n, $spec['algo'] ?? 'sha1', true);
            if ($digest === false) {
                throw new \RuntimeException('Falha ao calcular digest.');
            }
            $digestB64 = base64_encode($digest);

            // Monta <Signature>
            $sig = $xml->createElement('Signature');
            $sig->setAttribute('xmlns', 'http://www.w3.org/2000/09/xmldsig#');

            $signedInfo = $xml->createElement('SignedInfo');
            $sig->appendChild($signedInfo);

            $canon = $xml->createElement('CanonicalizationMethod');
            $canon->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
            $signedInfo->appendChild($canon);

            $sigMethod = $xml->createElement('SignatureMethod');
            $sigMethod->setAttribute('Algorithm', $algo['sig']);
            $signedInfo->appendChild($sigMethod);

            $ref = $xml->createElement('Reference');
            $ref->setAttribute('URI', '#' . $refId);
            $signedInfo->appendChild($ref);

            $transforms = $xml->createElement('Transforms');
            $ref->appendChild($transforms);

            $t1 = $xml->createElement('Transform');
            $t1->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#enveloped-signature');
            $transforms->appendChild($t1);

            // Para NFe, inclui transformação de canonicalização extra
            if ($docKind === 'nfe') {
                $t2 = $xml->createElement('Transform');
                $t2->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
                $transforms->appendChild($t2);
            }

            $digMethod = $xml->createElement('DigestMethod');
            $digMethod->setAttribute('Algorithm', $algo['dig']);
            $ref->appendChild($digMethod);

            $digValue = $xml->createElement('DigestValue', $digestB64);
            $ref->appendChild($digValue);

            // Assina SignedInfo
            $c14nSignedInfo = $signedInfo->C14N(false, false);
            $signatureBin = '';
            if (!openssl_sign($c14nSignedInfo, $signatureBin, $pkey, $algo['openssl'])) {
                throw new \RuntimeException('Falha ao assinar SignedInfo.');
            }

            $sigValue = $xml->createElement('SignatureValue', base64_encode($signatureBin));
            $sig->appendChild($sigValue);

            $keyInfo = $xml->createElement('KeyInfo');
            $sig->appendChild($keyInfo);
            $x509Data = $xml->createElement('X509Data');
            $keyInfo->appendChild($x509Data);
            $x509Cert = $xml->createElement('X509Certificate', $x509);
            $x509Data->appendChild($x509Cert);

            // Apensa a assinatura
            $appendTargets = $xml->getElementsByTagName($tagAppend);
            if ($appendTargets->count() === 0) {
                throw new \RuntimeException("Tag de apensamento '{$tagAppend}' não encontrada.");
            }
            $appendIndex = ($docKind === 'nfe') ? $i : 0; // NFe: por índice; NFSe: sempre o primeiro
            $appendTargets->item($appendIndex)->appendChild($sig);
        }

        $out = $xml->saveXML();
        if ($out === false) {
            throw new \RuntimeException('Falha ao serializar XML assinado.');
        }
        return $out;
    }
}
