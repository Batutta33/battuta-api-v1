<?php

namespace Battuta\Api\Application\User\DTO;

/**
 * DTO com Dados do Usuário
 */
final class UserData
{
    /**
     * @param int         $id           ID do usuário
     * @param string      $uuid         UUID do usuário
     * @param string      $email        E-mail
     * @param string      $mobile       Número de telefone
     * @param string      $name         Nome do usuário 
     * @param string      $password     Hash de senha armazenado
     */

    public function __construct(
        public int $id,
        public string $uuid,
        public string $email,
        public string $mobile,
        public string $name,
        public string $password,
    ) {}
}
