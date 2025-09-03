<?php
namespace Contabipro\ApiV1\Contracts\Dfe;

interface DfeXmlBuilderPort
{
    public function fromArray(array $payload): string;
}