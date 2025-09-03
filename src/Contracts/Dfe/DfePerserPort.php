<?php
namespace Contabipro\ApiV1\Contracts\Dfe;

use Contabipro\ApiV1\Domain\Dfe\DTO\DfeResult;
use Contabipro\ApiV1\Domain\Dfe\DfeType;

interface DfeParserPort
{
    public function parse(DfeType $type, string $respXml): DfeResult;
}