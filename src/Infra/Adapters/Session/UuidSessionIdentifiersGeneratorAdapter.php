<?php

namespace Battuta\Api\Infra\Adapters\Session;

use Battuta\Api\Application\Session\Contracts\SessionIdentifiersGeneratorPort;
use Battuta\Api\Infra\Uuid\Contracts\UuidGeneratorPort;

//adapter for session identifier generation using uuid v7
class UuidSessionIdentifiersGeneratorAdapter implements SessionIdentifiersGeneratorPort
{
    //constructor injects uuid generator
    public function __construct(private UuidGeneratorPort $uuidGenerator)
    {
        $this->uuidGenerator = $uuidGenerator;
    }

    //generate jwt id
    public function generateJti(): string
    {
        return $this->uuidGenerator->v7();
    }

    //generate refresh token id
    public function generateRdi(): string
    {
        return $this->uuidGenerator->v7();
    }
}