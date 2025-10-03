<?php

namespace Battuta\Api\Application\User\Contracts;

interface PasswordGeneratorPort
{    
     /**
     * Gera uma senha com formato específico: 3 letras maiúsculas + 3 números
     */
    public function generateUserPassword(): string;
}