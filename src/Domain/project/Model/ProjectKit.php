<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Project\VO\Amount;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Name;
use Battuta\Api\Domain\Project\VO\Quantity;
use Battuta\Api\Domain\Project\VO\Status;

final class ProjectKit
{
    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var Id Identificador do Projeto ou KIT associado */
    private Id $idParent;
    /** @var Name Nome do kit */
    private Name $name;
    /** @var Quantity Quantidade de unidades */
    private Quantity $quantity;
    /** @var Amount Custo unitário do item */
    private Amount $costUnitary;
    /** @var ProjectCostExtra[]|null Custos extras adicionais */
    private array $extraCosts;
    /** @var Amount Custo total calculado */
    private Amount $costTotal;
    /** @var Amount Valor de venda unitário */
    private Amount $sellingUnitary;
    /** @var Amount Valor total de venda */
    private Amount $sellingTotal;
    /** @var Amount Resultado unitário (lucro/prejuízo unitário) */
    private Amount $resultUnitary;
    /** @var Amount Resultant total (lucro/prejuízo total) */
    private Amount $resultTotal;
    /** @var Amount Margem de contribuição (result_cm) */
    private Amount $resultCm;
    /** @var Status Status do kit (enum) */
    private Status $status;
    /** @var string Data/hora de registro da entidade */
    private string $registeredAt;
    /** @var string Data/hora da última atualização */
    private string $updatedAt;
    /** @var ProjectKit[] Subkits do KIT (futuro) */
    private array $kits = [];
    /** @var ProjectHandling[] Manuseios associados ao KIT */
    private array $handlings = [];
    /** @var ProjectLogistics[] Logísticas associadas ao KIT */
    private array $logistics = [];
    /** @var ProjectBvover[] BV & Overs associados ao KIT */
    private array $bvsOvers = [];
    /** @var ProjectResale[] Revendas associadas ao KIT */
    private array $resales = [];

    /** Construtor */
    private function __construct(
        ?int     $id,
        Id       $idParent,
        Name     $name,
        Quantity $quantity,
        Amount   $costUnitary,
        Amount   $costTotal,
        array    $extraCosts,
        Amount   $sellingUnitary,
        Amount   $sellingTotal,
        Amount   $resultUnitary,
        Amount   $resultTotal,
        Amount   $resultCm,
        Status   $status,
        string   $registeredAt,
        string   $updatedAt
    )
    {
        $this->id = $id;
        $this->idParent = $idParent;
        $this->name = $name;
        $this->quantity = $quantity;
        $this->costUnitary = $costUnitary;
        $this->costTotal = $costTotal;
        $this->extraCosts = $extraCosts;
        $this->sellingUnitary = $sellingUnitary;
        $this->sellingTotal = $sellingTotal;
        $this->resultUnitary = $resultUnitary;
        $this->resultTotal = $resultTotal;
        $this->resultCm = $resultCm;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
        // inicializa coleções internas vazias
        $this->kits = [];
        $this->handlings = [];
        $this->logistics = [];
        $this->bvsOvers = [];
        $this->resales = [];
    }

    /**
     * Fábrica de criação de um novo Kit de Projeto.
     *
     * Calcula automaticamente costTotal, resultUnitary, resultTotal e resultCm (margem de contribuição).
     *
     * @param Id $idParent
     * @param Name $name
     * @param Quantity $quantity
     * @param Amount $costUnitary
     * @param ProjectCostExtra[]|null $extraCosts
     * @param Amount $sellingUnitary
     * @return self
     */
    public static function register(
        ?int     $id,
        Id       $idParent,
        Name     $name,
        Quantity $quantity,
        array    $extraCosts,
        Amount   $sellingUnitary
    ): self
    {

        $now = date('Y-m-d H:i:s');
        $status = Status::fromString(Status::PENDING);

        // Criar instância com valores nulos para cálculos automáticos
        $instance = new self(
            $id ?? null,
            $idParent,
            $name,
            $quantity,
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            $extraCosts,
            $sellingUnitary,
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            $status,
            $now,
            $now
        );

        // Calcula automaticamente
        $instance->calculate();

        return $instance;
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     * Usado por repositórios ao reconstruir o agregado.
     */
    public static function rehydrate(
        int      $id,
        Id       $idParent,
        Name     $name,
        Quantity $quantity,
        Amount   $costUnitary,
        Amount   $costTotal,
        array    $extraCosts,
        Amount   $sellingUnitary,
        Amount   $sellingTotal,
        Amount   $resultUnitary,
        Amount   $resultTotal,
        Amount   $resultCm,
        Status   $status,
        string   $registeredAt,
        string   $updatedAt
    ): self
    {
        return new self(
            $id,
            $idParent,
            $name,
            $quantity,
            $costUnitary,
            $costTotal,
            $extraCosts,
            $sellingUnitary,
            $sellingTotal,
            $resultUnitary,
            $resultTotal,
            $resultCm,
            $status,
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

    /**
     * Retorna o ID do kit se este kit estiver associado a outro kit.
     * Retorna null se estiver associado diretamente ao projeto.
     *
     * @return int|null
     */
    public function idKit(): ?int
    {
        return $this->idParent->value();
    }

    public function name(): Name
    {
        return $this->name;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function costUnitary(): Amount
    {
        return $this->costUnitary;
    }

    public function extraCosts(): ?array
    {
        return $this->extraCosts;
    }

    public function extraCostTotalUnit(): Amount
    {
        $extraCosts = $this->extraCosts() ?? [];
        return Amount::fromOptional(array_sum(array_map(fn(ProjectCostExtra $extraCost) => !$extraCost->costType()->isTotal() ? $extraCost->cost()->value() : 0, $extraCosts)));
    }

    public function extraCostTotalGlobal(): Amount
    {
        $extraCosts = $this->extraCosts() ?? [];
        return Amount::fromOptional(array_sum(array_map(fn(ProjectCostExtra $extraCost) => $extraCost->costType()->isTotal() ? $extraCost->cost()->value() : 0, $extraCosts)));
    }

    public function costTotal(): Amount
    {
        return $this->costTotal;
    }

    public function sellingUnitary(): Amount
    {
        return $this->sellingUnitary;
    }

    public function sellingTotal(): Amount
    {
        return $this->sellingTotal;
    }

    public function resultUnitary(): Amount
    {
        return $this->resultUnitary;
    }

    public function resultTotal(): Amount
    {
        return $this->resultTotal;
    }

    public function resultCm(): Amount
    {
        return $this->resultCm;
    }

    public function status(): Status
    {
        return $this->status;
    }

    public function registeredAt(): string
    {
        return $this->registeredAt;
    }

    public function updatedAt(): string
    {
        return $this->updatedAt;
    }

    /** Coleções internas do KIT */
    public function kits(): array
    {
        return $this->kits;
    }

    public function handlings(): array
    {
        return $this->handlings;
    }

    public function logistics(): array
    {
        return $this->logistics;
    }

    public function bvsOvers(): array
    {
        return $this->bvsOvers;
    }

    public function resales(): array
    {
        return $this->resales;
    }

    /**
     * Atualiza o nome do kit.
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
     * Atualiza a quantidade e recalcula os totais derivados.
     *
     * @param Quantity $quantity
     * @return void
     */
    public function changeQuantity(Quantity $quantity): void
    {
        $this->quantity = $quantity;
        $this->calculate();
    }

    /**
     * Atualiza o custo e recalcula os totais.
     *
     * @param Amount $cost
     * @return void
     */
    public function changeCostUnitary(Amount $cost): void
    {
        $this->costUnitary = $cost;
        $this->calculate();
    }

    /**
     * Adiciona um ´Custo Extra`
     *
     * @param ProjectCostExtra $extraCost
     * @return void
     */
    public function addExtraCost(ProjectCostExtra $extraCost): void
    {
        $this->extraCosts[] = $extraCost;
        $this->calculate();
    }

    /**
     * Seta os ´Custos Extras`
     *
     * @param ProjectCostExtra[] $extraCosts
     * @return void
     */
    public function setExtraCosts(array $extraCosts): void
    {
        $this->extraCosts = $extraCosts;
        $this->calculate();
    }

    /**
     * Atualiza o valor de venda e recalcula os totais.
     *
     * @param Amount $selling
     * @return void
     */
    public function changeSellingUnitary(Amount $selling): void
    {
        $this->sellingUnitary = $selling;
        $this->calculate();
    }

    /**
     * Atualiza o status do kit.
     *
     * @param Status $status
     * @return void
     */
    public function changeStatus(Status $status): void
    {
        $this->status = $status;
        $this->touch();
    }

    /**
     * Seta coleções internas do KIT
     */
    public function setKits(array $kits): void
    {
        $this->kits = $kits;
        $this->touch();
    }

    public function setHandlings(array $handlings): void
    {
        $this->handlings = $handlings;
        $this->touch();
    }

    public function setLogistics(array $logistics): void
    {
        $this->logistics = $logistics;
        $this->touch();
    }

    public function setBvsOvers(array $bvsOvers): void
    {
        $this->bvsOvers = $bvsOvers;
        $this->touch();
    }

    public function setResales(array $resales): void
    {
        $this->resales = $resales;
        $this->touch();
    }

    /**
     * Recalcula os valores derivados (totais e resultados).
     *
     * Inclui cálculo automático de costTotal, resultUnitary e resultTotal.
     * @return void
     */
    private function calculate(): void
    {
        $this->costUnitary = $this->extraCostTotalUnit();
        $this->costTotal = Amount::fromOptional(($this->costUnitary->value() * $this->quantity->value()) + $this->extraCostTotalGlobal()->value(), 'Cost Total de KIT');
        // Derivados obrigatórios para persistência
        $this->sellingTotal = Amount::fromSelling($this->sellingUnitary->value() * $this->quantity->value(), 'Selling Total de KIT');

        // $this->resultUnitary = Amount::fromSelling($this->sellingUnitary->value() - $this->costUnitary->value(), 'Result Unitary de KIT');
        // $this->resultTotal = Amount::fromSelling($this->resultUnitary->value() * $this->quantity->value(), 'Result Total de KIT');

        $this->calculateMargin();
        $this->touch();
    }

    /**
     * Recalcula a margem de contribuição automaticamente.
     *
     * A margem de contribuição é calculada como: (resultUnitary / totalCostBase) * 100
     * onde totalCostBase = cost + extraCost
     * @return void
     */
    private function calculateMargin(): void
    {
        if ($this->costTotal->value() > 0 && $this->resultUnitary->value() > 0) {
            $this->resultCm = Amount::fromSelling(($this->resultUnitary->value() / $this->costTotal->value()) * 100, 'Result CM de KIT');
        } else {
            $this->resultCm = Amount::fromOptional(null);
        }
    }

    /** Atualiza o timestamp de modificação. */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /** Converte o objeto para array. */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idParent' => $this->idParent()->value(),
            'name' => $this->name()->value(),
            'quantity' => $this->quantity()->value(),
            'costUnitary' => $this->costUnitary()->value(),
            'costTotal' => $this->costTotal()->value(),
            'extraCosts' => !empty($this->extraCosts) ? array_map(fn(ProjectCostExtra $extraCost) => $extraCost->toArray(), $this->extraCosts) : [],
            'sellingUnitary' => $this->sellingUnitary()->value(),
            'sellingTotal' => $this->sellingTotal()->value(),
            'resultUnitary' => $this->resultUnitary()->value(),
            'resultTotal' => $this->resultTotal()->value(),
            'resultCm' => $this->resultCm()->value(),
            'status' => $this->status()->value(),
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt,
            // coleções internas
            'kits' => !empty($this->kits) ? array_map(fn(ProjectKit $kit) => $kit->toArray(), $this->kits) : [],
            'handlings' => !empty($this->handlings) ? array_map(fn(ProjectHandling $handling) => $handling->toArray(), $this->handlings) : [],
            'logistics' => !empty($this->logistics) ? array_map(fn(ProjectLogistics $logistics) => $logistics->toArray(), $this->logistics) : [],
            'bvsOvers' => !empty($this->bvsOvers) ? array_map(fn(ProjectBvover $bvover) => $bvover->toArray(), $this->bvsOvers) : [],
            'resales' => !empty($this->resales) ? array_map(fn(ProjectResale $resale) => $resale->toArray(), $this->resales) : [],
        ];
    }
}
