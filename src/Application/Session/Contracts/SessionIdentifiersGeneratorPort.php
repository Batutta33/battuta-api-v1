<?php

namespace Battuta\Api\Application\Session\Contracts;

interface SessionIdentifiersGeneratorPort
{
    public function generateJti(): string;
    public function generateRdi(): string;
    
}

