<?php

namespace Battuta\Api\Application\Project\DTO;

final class CreateProjectOK
{
    public function __construct(
        public string  $id,
        public string  $name,
        public ?string $description,
        public string  $status,
        public ?int    $idCustomer,
        public string  $registeredAt
    ) {}
}