<?php

namespace Battuta\Api\Infra\Adapters\PasswordGenerator;

use Battuta\Api\Application\User\Contracts\PasswordGeneratorPort;

final class AlphanumericPasswordGeneratorAdapter implements PasswordGeneratorPort
{
    private const UPPERCASE_LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const NUMBERS = '0123456789';

    
    public function generateUserPassword(): string
    {
        $password = '';
        
        // Gera 3 letras maiúsculas
        $uppercaseLength = strlen(self::UPPERCASE_LETTERS);
        for ($i = 0; $i < 3; $i++) {
            $password .= self::UPPERCASE_LETTERS[random_int(0, $uppercaseLength - 1)];
        }
        
        // Gera 3 números
        $numbersLength = strlen(self::NUMBERS);
        for ($i = 0; $i < 3; $i++) {
            $password .= self::NUMBERS[random_int(0, $numbersLength - 1)];
        }
        
        return $password;
    }
}