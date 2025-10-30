<?php

namespace Battuta\Api\Domain\Project\Model;

use AllowDynamicProperties;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Name;
use Battuta\Api\Domain\Shared\Exception\DomainException;

#[AllowDynamicProperties]
final class ProjectCostExtra
{
    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var Id Identificador da Resale, Handling ou Kit */
    private Id $idParent;
    /** @var bool Indica se o custo é global ou unitário */
    private bool $global;
    /** @var string|null Tipo do custo extra (enum: UNITARY, GLOBAL) */
    private ?string $type;
    /** @var Name Nome do custo extra */
    private Name $name;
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
        ?int    $id,
        Id      $idParent,
        bool    $global,
        ?string $type,
        Name    $name,
        float   $cost,
        string  $registeredAt,
        ?string $updatedAt
    )
    {
        $this->id = $id;
        $this->idParent = $idParent;
        $this->global = $global;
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
        Id     $idParent,
        bool   $global,
        string $type,
        Name   $name,
        float  $cost
    ): self
    {
        $now = date('Y-m-d H:i:s');

        return new self(
            null,
            $idParent,
            $global,
            $type,
            $name,
            round($cost, 2),
            $now,
            null
        );
    }

    /**
     * Reidratação a partir de dados persistidos.
     */
    public static function rehydrate(
        ?int    $id,
        Id      $idParent,
        bool    $global,
        string  $type,
        Name    $name,
        float   $cost,
        string  $registeredAt,
        ?string $updatedAt
    ): self
    {
        return new self(
            $id,
            $idParent,
            $global,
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

    public function id(): ?int
    {
        return $this->id;
    }

    public function idParent(): Id
    {
        return $this->idParent;
    }

    public function global(): bool
    {
        return $this->global;
    }

    public function type(): ?string
    {
        return $this->type;
    }

    public function name(): Name
    {
        return $this->name;
    }

    public function cost(): float
    {
        return $this->cost;
    }

    public function registeredAt(): string
    {
        return $this->registeredAt;
    }

    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }

    /**
     * Altera o id_parent
     *
     * @param Id $idParent
     * @return void
     */
    public function changeParent(Id $idParent): void
    {
        $this->idParent = $idParent;
        $this->touch();
    }

    /**
     * Atualiza o tipo.
     *
     * @param string|null $type
     * @return void
     */
    public function changeType(?string $type): void
    {
        self::validateType($type);
        $this->type = $type;
        $this->touch();
    }

    /**
     * Atualiza o nome.
     *
     * @param Name $name
     * @return void
     */
    public function changeName(Name $name): void
    {
        $this->name = $name;
        $this->touch();
    }

    /**
     * Atualiza o valor.
     *
     * @param float $cost
     * @return void
     */
    public function changeCost(float $cost): void
    {
        $this->cost = round($cost, 2);
        $this->touch();
    }

    /**
     * @return string
     */
    public function formattedCost(): string
    {
        return number_format($this->cost, 2, ',', '.');
    }

    /**
     * Atualiza o timestamp de modificação.
     * @return void
     */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /**
     * Valida o tipo do custo extra.
     *
     * @param string|null $type
     * @return void
     * @throws DomainException
     */
    private static function validateType(?string $type): void
    {
        $allowedTypes = ['UNITARY', 'GLOBAL'];
        if ($type !== null && !in_array($type, $allowedTypes)) {
            throw new DomainException(
                'Tipo de custo extra inválido.',
                "Tipo '{$type}' não é válido. Tipos permitidos: " . implode(', ', $allowedTypes),
                'invalid_cost_extra_type'
            );
        }
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idParent' => $this->idParent->value(),
            'global' => $this->global,
            'type' => $this->type,
            'name' => $this->name->value(),
            'cost' => $this->cost,
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
