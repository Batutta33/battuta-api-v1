<?php
namespace Contabipro\ApiV1\Contracts\Dfe;

use Contabipro\ApiV1\Domain\Dfe\DfeType;
use Contabipro\ApiV1\Domain\Dfe\DTO\DfeConfig;

interface DfeConfigProviderPort
{
    public function for(DfeType $type, int $codIbge): DfeConfig;
}