<?php
namespace Contabipro\ApiV1\Contracts\Dfe;

interface DfeXmlSignerPort
{
    /**
     * @param array{algo?:string,doc?:string,ref?:string,id?:string} $spec
     */
    public function sign(string $xmlString, array $spec, string $certPem, string $keyPem): string;
}