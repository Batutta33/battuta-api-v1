<?php
namespace Contabipro\ApiV1\Contracts\Dfe;

interface DfeTransmitterPort
{
    /**
     * @param array<string> $headersExtras
     */
    public function send(
        string $endpoint,
        string $envelopeXml,
        array $headersExtras = [],
        ?string $certPem = null,
        ?string $keyPem = null
    ): string;
}