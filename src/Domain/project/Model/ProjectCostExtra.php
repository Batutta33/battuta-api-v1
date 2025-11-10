<?php

namespace Battuta\Api\Domain\Project\Model;

use AllowDynamicProperties;
use Battuta\Api\Domain\Project\VO\Amount;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Name;
use Battuta\Api\Domain\Project\VO\ExtraCostType;

#[AllowDynamicProperties]
/**
 * Mapeamento de schema (tabela `project_cost_extra`):
 *   id, id_resale | id_handling | id_kit,
 *   type, name, cost, cost_type, registered_at, updated_at
 *
 * Observação: coluna antiga `global` foi substituída por `cost_type` (ENUM: UNIT, TOTAL).
 */
final class ProjectCostExtra
{
    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var Id Identificador da Resale, Handling ou Kit */
    private ?Id $idParent;
    /** @var ExtraCostType Tipo do custo extra (UNIT/TOTAL) */
    private ExtraCostType $costType;
    /** @var string Tipo do custo extra */
    private string $type;
    /** @var Name Nome do custo extra */
    private Name $name;
    /** @var Amount Valor do custo extra */
    private Amount $cost;
    /** @var string Data/hora de registro da entidade */
    private string $registeredAt;
    /** @var string|null Data/hora da última atualização */
    private ?string $updatedAt;

    /**
     * Construtor privado — uso restrito a fábricas e reidratação.
     */
    private function __construct(
        ?int    $id,
        ?Id     $idParent,
        ExtraCostType $costType,
        string $type,
        Name    $name,
        Amount   $cost,
        string  $registeredAt,
        ?string $updatedAt
    )
    {
        $this->id = $id;
        $this->idParent = $idParent;
        $this->costType = $costType;
        $this->type = $type;
        $this->name = $name;
        $this->cost = $cost;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Fábrica para criação de novo custo extra.
     */
    public static function register(
        ?int   $id,
        ?Id    $idParent,
        ?string  $costType,
        string $type,
        Name   $name,
        Amount  $cost
    ): self
    {
        $now = date('Y-m-d H:i:s');

        return new self(
            $id ?? null,
            $idParent,
            ExtraCostType::fromString($costType ?? 'UNIT'),
            $type,
            $name,
            $cost,
            $now,
            $now
        );
    }

    /**
     * Reidratação a partir de dados persistidos.
     */
    public static function rehydrate(
        ?int    $id,
        Id      $idParent,
        string  $costType,
        string  $type,
        Name    $name,
        Amount   $cost,
        string  $registeredAt,
        ?string $updatedAt
    ): self
    {
        return new self(
            $id,
            $idParent,
            ExtraCostType::fromString($costType),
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

    public function costType(): ExtraCostType
    {
        return $this->costType;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function name(): Name
    {
        return $this->name;
    }

    public function cost(): Amount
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
     * @param Amount $cost
     * @return void
     */
    public function changeCost(Amount $cost): void
    {
        $this->cost = $cost;
        $this->touch();
    }

    /**
     * @return string
     */
    public function formattedCost(): string
    {
        return number_format($this->cost->value(), 2, ',', '.');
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
     * Valida o campo "type" para garantir consistência.
     *
     * @param string|null $type
     * @return void
     */
    private static function validateType(?string $type): void
    {
        if ($type === null) {
            throw new \InvalidArgumentException('Tipo de custo extra não pode ser nulo.');
        }

        $trimmed = trim($type);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Tipo de custo extra não pode ser vazio.');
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
            'type' => $this->type,
            'name' => $this->name->value(),
            'cost' => $this->cost->value(),
            'costType' => $this->costType->value(),
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
