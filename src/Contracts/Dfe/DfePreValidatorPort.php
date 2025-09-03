<?php
namespace Contabipro\ApiV1\Contracts\Dfe;

use Contabipro\ApiV1\Domain\Dfe\DfeType;

interface DfePreValidatorPort
{
    public function validate(DfeType $type, array $payload): void;
}