<?php
namespace Battuta\Api\Domain\User\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class PasswordHash
{
    private string $hash;

    private function __construct(string $hash)
    {
        // evita hash vazio/acidental
        $hash = trim($hash);
        if ($hash === '') {
            throw new DomainException('Hash de senha inválido.', 'Erro interno ao processar a senha.', 'password_hash_invalid');
        }
        $this->hash = $hash;
    }

    // fábrica quando já vem o hash pronto da infra
    public static function fromHash(string $hash): self
    {
        return new self($hash);
    }

    public function value(): string
    {
        return $this->hash;
    }

    // comparação segura de hash
    public function equals(PasswordHash $other): bool
    {
        return hash_equals($this->hash, $other->hash);
    }

    // importante: não implementamos __toString para evitar vazamento acidental em logs
}