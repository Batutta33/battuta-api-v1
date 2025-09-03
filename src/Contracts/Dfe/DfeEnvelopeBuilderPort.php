<?php
namespace Contabipro\ApiV1\Contracts\Dfe;

interface DfeEnvelopeBuilderPort
{
    /**
     * @param 'soap11'|'soap12' $kind
     * @param array<string,string> $namespaces
     */
    public function make(string $kind, array $namespaces, string $bodyXml, ?string $action = null): string;
}