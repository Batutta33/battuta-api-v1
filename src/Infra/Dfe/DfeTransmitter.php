<?php
namespace Contabipro\ApiV1\Infra\Dfe;

use Contabipro\ApiV1\Contracts\Dfe\DfeTransmitterPort;
use Contabipro\ApiV1\Infra\Http\HttpClient;

/**
 * Envia o envelope via HTTP. Mantido simples, baseado no seu HttpClient atual.
 * - Monta headers padrão e aceita extras.
 * - Usa certificado/chave quando informados.
 */
final class DfeTransmitter implements DfeTransmitterPort
{
    /**
     * @param string $endpoint URL do serviço
     * @param string $envelopeXml Envelope SOAP pronto
     * @param array<string> $headersExtras Headers adicionais (opcional)
     * @param string|null $certPem Certificado .pem (opcional)
     * @param string|null $keyPem  Chave .pem (opcional)
     */
    public function send(
        string $endpoint,
        string $envelopeXml,
        array $headersExtras = [],
        ?string $certPem = null,
        ?string $keyPem = null
    ): string {
        // Headers básicos (Content-Type e Length)
        $headers = [
            'Content-Type: application/soap+xml; charset=utf-8',
            'Content-Length: ' . strlen($envelopeXml),
        ];
        // Mescla quaisquer extras (ex.: action inline ou cabeçalhos específicos)
        if ($headersExtras) {
            $headers = array_merge($headers, $headersExtras);
        }

        // Usa sua classe existente de HTTP
        $http = new HttpClient();
        $http->ssl      = $certPem;
        $http->ssl_key  = $keyPem;
        $http->endpoint = $endpoint;
        $http->method   = 'POST';
        $http->headers  = $headers;
        $http->body     = $envelopeXml;

        $resp = $http->request();

        // Retorna apenas o corpo da resposta (string XML)
        return (string)($resp['body'] ?? '');
    }
}