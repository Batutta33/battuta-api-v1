<?php

namespace Battuta\Api\Application\Customer\DTO;

/**
 * DTO de sucesso para criação de cliente.
 *
 * Carrega dados essenciais do cliente recém-criado para resposta
 * do endpoint, evitando expor o agregado completo.
 */
final class CreateCustomerOK
{
    public function __construct(
        public string $uuid,
        public string $cnpj,
        public string $name
    ) {}
}