<?php

namespace Battuta\Api\Application\Project\DTO;

final class EditProjectOK
{
    public function __construct(
        public string $uuid,
        public string $name,
        public ?string $description,
        public string $status,
        public ?int $idCustomer,
        public string $updatedAt
    ) {}
}