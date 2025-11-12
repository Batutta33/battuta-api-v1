<?php
// VO de Status do Project.
// Encapsula o enum do schema `projects.status` e valida a entrada.
namespace Battuta\Api\Domain\Project\VO;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class Status
{
    public const PENDING = 'PENDING';
    public const SCHEDULED = 'SCHEDULED';
    public const IN_PROGRESS = 'IN_PROGRESS';
    public const DELAYED = 'DELAYED';
    public const PARTIALLY_COMPLETED = 'PARTIALLY_COMPLETED';
    public const COMPLETED = 'COMPLETED';
    public const DELETED = 'DELETED';
    public const URGENT = 'URGENT';

    private const ALL = [
        self::PENDING,
        self::SCHEDULED,
        self::IN_PROGRESS,
        self::DELAYED,
        self::PARTIALLY_COMPLETED,
        self::COMPLETED,
        self::DELETED,
        self::URGENT
    ];

    private string $value;

    private function __construct(string $value)
    {
        $v = strtoupper(trim($value));
        if (!in_array($v, self::ALL, true)) {
            throw new DomainException('Status inválido.', 'Valor fora do enum de projects.status.', 'invalid_project_status');
        }
        $this->value = $v;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string { return $this->value; }

    public function equals(self $other): bool { return $this->value === $other->value; }
}