<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class ProjectCostExtra
{
    // ───────────────────────────────────────────────
    // Constantes de Type (ENUM)
    // ───────────────────────────────────────────────
    
    public const TYPE_UNITARY = 'UNITARY';
    public const TYPE_GLOBAL = 'GLOBAL';
    
    private const VALID_TYPES = [
        self::TYPE_UNITARY,
        self::TYPE_GLOBAL
    ];

    // ───────────────────────────────────────────────
    // Propriedades
    // ───────────────────────────────────────────────
    
    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var int|null Identificador da revenda associada (FK opcional) */
    private ?int $idRevenda;
    /** @var int|null Identificador do kit associado (FK opcional) */
    private ?int $idKit;
    /** @var int|null Identificador do manuseio associado (FK opcional) */
    private ?int $idManuseio;
    /** @var string|null Tipo do custo extra (enum: UNITARY, GLOBAL) */
    private ?string $type;
    /** @var string Nome do custo extra */
    private string $name;
    /** @var float Valor do custo extra */
    private float $cost;
    /** @var string Data/hora de registro da entidade */
    private string $registeredAt;
    /** @var string|null Data/hora da última atualização */
    private ?string $updatedAt;

    /**
     * Construtor privado — uso restrito a fábricas e reidratação.
     */
    private function __construct(
        ?int $id,
        ?int $idRevenda,
        ?int $idKit,
        ?int $idManuseio,
        ?string $type,
        string $name,
        float $cost,
        string $registeredAt,
        ?string $updatedAt
    ) {
        $this->id = $id;
        $this->idRevenda = $idRevenda;
        $this->idKit = $idKit;
        $this->idManuseio = $idManuseio;
        $this->type = $type;
        $this->name = $name;
        $this->cost = $cost;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Fábrica para criação de novo custo extra.
     */
    public static function create(
        ?int $idRevenda,
        ?int $idKit,
        ?int $idManuseio,
        ?string $type,
        string $name,
        float $cost
    ): self {
        if (empty(trim($name))) {
            throw new DomainException(
                'Nome do custo extra é obrigatório',
                'O nome informado para o custo extra está vazio ou nulo.',
                'EXTRA_COST_NAME_REQUIRED'
            );
        }
        
        if ($cost < 0) {
            throw new DomainException(
                'Custo deve ser não negativo',
                'O valor informado para custo extra é negativo.',
                'EXTRA_COST_NEGATIVE'
            );
        }

        self::validateType($type);

        $now = date('Y-m-d H:i:s');

        return new self(
            null,
            $idRevenda,
            $idKit,
            $idManuseio,
            $type,
            trim($name),
            round($cost, 2),
            $now,
            null
        );
    }

    /**
     * Reidratação a partir de dados persistidos.
     */
    public static function rehydrate(
        ?int $id,
        ?int $idRevenda,
        ?int $idKit,
        ?int $idManuseio,
        ?string $type,
        string $name,
        float $cost,
        string $registeredAt,
        ?string $updatedAt
    ): self {
        return new self(
            $id,
            $idRevenda,
            $idKit,
            $idManuseio,
            $type,
            $name,
            $cost,
            $registeredAt,
            $updatedAt
        );
    }

    // ───────────────────────────────────────────────
    // Getters
    // ───────────────────────────────────────────────

    public function id(): ?int { return $this->id; }
    public function idRevenda(): ?int { return $this->idRevenda; }
    public function idKit(): ?int { return $this->idKit; }
    public function idManuseio(): ?int { return $this->idManuseio; }
    public function type(): ?string { return $this->type; }
    public function name(): string { return $this->name; }
    public function cost(): float { return $this->cost; }
    public function registeredAt(): string { return $this->registeredAt; }
    public function updatedAt(): ?string { return $this->updatedAt; }

    // ───────────────────────────────────────────────
    // Comportamentos (mutações controladas)
    // ───────────────────────────────────────────────

    /** Atualiza a associação com revenda. */
    public function updateRevenda(?int $idRevenda): void
    {
        $this->idRevenda = $idRevenda;
        $this->touch();
    }

    /** Atualiza a associação com kit. */
    public function updateKit(?int $idKit): void
    {
        $this->idKit = $idKit;
        $this->touch();
    }

    /** Atualiza a associação com manuseio. */
    public function updateManuseio(?int $idManuseio): void
    {
        $this->idManuseio = $idManuseio;
        $this->touch();
    }

    /** Atualiza o tipo do custo extra. */
    public function updateType(?string $type): void
    {
        self::validateType($type);
        $this->type = $type;
        $this->touch();
    }

    /** Atualiza o nome do custo extra. */
    public function updateName(string $name): void
    {
        if (empty(trim($name))) {
            throw new DomainException(
                'Nome do custo extra é obrigatório',
                'O nome informado para o custo extra está vazio ou nulo.',
                'EXTRA_COST_NAME_REQUIRED'
            );
        }

        $this->name = trim($name);
        $this->touch();
    }

    /** Atualiza o valor do custo extra. */
    public function updateCost(float $cost): void
    {
        if ($cost < 0) {
            throw new DomainException(
                'Custo deve ser não negativo',
                'O valor informado para custo extra é negativo.',
                'EXTRA_COST_NEGATIVE'
            );
        }

        $this->cost = round($cost, 2);
        $this->touch();
    }

    // ───────────────────────────────────────────────
    // Formatações
    // ───────────────────────────────────────────────

    public function formattedCost(): string
    {
        return number_format($this->cost, 2, ',', '.');
    }

    // ───────────────────────────────────────────────
    // Internos
    // ───────────────────────────────────────────────

    /** Atualiza o timestamp de modificação. */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /** Valida se o tipo é um valor válido do enum. */
    private static function validateType(?string $type): void
    {
        if ($type !== null && !in_array($type, self::VALID_TYPES, true)) {
            throw new DomainException(
                'Tipo de custo extra inválido.',
                'O tipo informado não é um valor válido do enum (UNITARY, GLOBAL).',
                'EXTRA_COST_INVALID_TYPE'
            );
        }
    }

    /**
     * Converte o objeto para array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idRevenda' => $this->idRevenda,
            'idKit' => $this->idKit,
            'idManuseio' => $this->idManuseio,
            'type' => $this->type,
            'name' => $this->name,
            'cost' => $this->cost,
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}