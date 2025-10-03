<?php

namespace Battuta\Api\Application\User\DTO;

final class CreateUserOK
{
    public function __construct(
        public string $uuid,
        public string $password,
        public string $email,
        public string $name
    ) {}
}
