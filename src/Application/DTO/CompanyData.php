<?php
namespace Contabipro\ApiV1\Application\DTO;

final class CompanyData
{
    public function __construct(
        public int    $id,
        public string $name,
        public string $brandName,
        public string $status
    ) {
        if ($this->id <= 0) {
            throw new \InvalidArgumentException('Company id inválido');
        }
        if ($this->name === '') {
            throw new \InvalidArgumentException('Company name vazio');
        }
    }
}