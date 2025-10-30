<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Project\Model\ProjectFreight;
use Battuta\Api\Domain\Project\VO\Amount;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Quantity;
use Battuta\Api\Domain\Project\VO\Status;
use Battuta\Api\Domain\Shared\Exception\DomainException;

/**
 * Aggregate Root: ProjectResale
 *
 * Representa uma resale vinculada a um projeto no domínio de "Projetos".
 *
 * Responsabilidades:
 * - Garantir consistência interna dos cálculos de custo, configuração e resultado.
 * - Manter invariantes de integridade (valores não negativos, quantidade > 0).
 * - Expor comportamentos controlados de atualização (quantidade, custos, etc.).
 *
 * Regras de domínio principais:
 * - `id_project` é uma FK obrigatória para o projeto pai.
 * - Todos os valores monetários devem ser ≥ 0.
 * - Quantidade deve ser > 0.
 *
 * Observação: Esta classe não conhece infraestrutura (sem ORM ou SQL).
 *
 * Mapeamento com schema:
 *   Tabela: project_resale
 *   Campos:
 *     id, id_project, quantity,
 *     cost_unitary, cost_total,
 *     setting_unitary, setting_total,
 *     result_unitary, result_total,
 *     registered_at, updated_at
 */
final class ProjectResale
{
    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var Id Identificador do Projeto ou KIT associado (FK obrigatória) */
    private Id $idParent;
    /** @var Quantity Quantidade de itens vendidos ou configurados */
    private Quantity $quantity;
    /** @var Quantity Quantidade extra de itens */
    private Quantity $quantityExtra;
    /** @var Amount */
    private Amount $costSelling;
    /** @var Amount Custo unitário (valor de aquisição) */
    private Amount $costUnitary;
    /** @var ProjectFreight[] Fretes de revenda */
    private array $freights;
    /** @var float|null Impostos sobre custo */
    private Amount $costTaxes;
    /** @var ProjectCostExtra[] Custos extras adicionais */
    private array $extraCosts;
    /** @var Amount Custo total calculado automaticamente */
    private Amount $costTotal;
    /** @var Amount Valor unitário de venda */
    private Amount $sellingUnitary;
    /** @var Amount Impostos sobre venda */
    private Amount $sellingTaxes;
    /** @var Amount Valor total de venda */
    private Amount $sellingTotal;
    /** @var Amount Resultado unitário (diferença entre venda e custo) */
    private Amount $resultUnitary;
    /** @var Amount Resultado total (diferença total entre venda e custo) */
    private Amount $resultTotal;
    /** @var Amount Margem de contribuição (result_cm) */
    private Amount $resultCm;
    /** @var Status Status da resale */
    private Status $status;
    /** @var string Data e hora de registro inicial */
    private string $registeredAt;
    /** @var string|null Data e hora da última atualização */
    private string $updatedAt;

    private function __construct(
        ?Id      $id,
        Id       $idParent,
        Quantity $quantity,
        Quantity $quantityExtra,
        Amount   $costSelling,
        Amount   $costUnitary,
        Amount   $costTaxes,
        array    $freights,
        array    $extraCosts,
        Amount   $costTotal,
        Amount   $sellingUnitary,
        Amount   $sellingTaxes,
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
        $this->quantity = $quantity;
        $this->quantityExtra = $quantityExtra;
        $this->sellingCost = $costSelling;
        $this->costUnitary = $costUnitary;
        $this->costFreightIn = $costFreightIn;
        $this->costFreightInPercent = $costFreightInPercent;
        $this->costTaxes = $costTaxes;
        $this->extraCosts = $extraCosts;
        $this->costTotal = $costTotal;
        $this->sellingUnitary = $sellingUnitary;
        $this->sellingFreightOut = $sellingFreightOut;
        $this->sellingFreightOutPercent = $sellingFreightOutPercent;
        $this->sellingTaxes = $sellingTaxes;
        $this->sellingTotal = $sellingTotal;
        $this->resultUnitary = $resultUnitary;
        $this->resultTotal = $resultTotal;
        $this->resultCm = $resultCm;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Cria uma nova instância de resale de projeto.
     * Calcula automaticamente os totais e resultados baseados nos valores fornecidos.
     *
     * @param Id $idParent
     * @param Quantity $quantity
     * @param Quantity $quantityExtra
     * @param Amount $costSelling
     * @param Amount $costUnitary
     * @param Amount $costFreightIn
     * @param Amount $costFreightInPercent
     * @param Amount $costTaxes
     * @param array $freights
     * @param array $extraCosts
     * @param Amount $sellingUnitary
     * @param Amount $sellingFreightOut
     * @param Amount $sellingFreightOutPercent
     * @param Amount $sellingTaxes
     * @return self
     */
    public static function create(
        Id       $idParent,
        Quantity $quantity,
        Quantity $quantityExtra,
        Amount   $costSelling,
        Amount   $costUnitary,
        Amount   $costFreightIn,
        Amount   $costFreightInPercent,
        Amount   $costTaxes,
        array    $freights,
        array    $extraCosts,
        Amount   $sellingUnitary,
        Amount   $sellingFreightOut,
        Amount   $sellingFreightOutPercent,
        Amount   $sellingTaxes,
    ): self
    {
        $now = date('Y-m-d H:i:s');
        $status = Status::fromString(Status::PENDING);

        $instance = new self(
            null,
            $idParent,
            $quantity,
            $quantityExtra,
            $costSelling,
            $costUnitary,
            $costTaxes,
            $freights,
            $extraCosts,
            $costTotal,
            $sellingUnitary,
            $sellingTaxes,
            $sellingTotal,
            $resultUnitary,
            $resultTotal,
            Amount::fromOptional(null),
            $status,
            $now,
            $now
        );

        // Calcula automaticamente a margem de contribuição
        $instance->calculate();

        return $instance;
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     * Usado quando a entidade é reconstruída a partir de repositórios,
     * sem aplicar regras de criação.
     *
     * @param int|null $id
     * @param Id $idParent
     * @param Quantity $quantity
     * @param Quantity $quantityExtra
     * @param Amount $costSelling
     * @param Amount $costUnitary
     * @param Amount $costTaxes
     * @param array $freights
     * @param array $extraCosts
     * @param Amount $costTotal
     * @param Amount $sellingUnitary
     * @param Amount $sellingTaxes
     * @param Amount $sellingTotal
     * @param Amount $resultUnitary
     * @param Amount $resultTotal
     * @param Amount $resultCm
     * @param Status $status
     * @param string $registeredAt
     * @param string $updatedAt
     * @return self
     */
    public static function rehydrate(
        ?int     $id,
        Id       $idParent,
        Quantity $quantity,
        Quantity $quantityExtra,
        Amount   $costSelling,
        Amount   $costUnitary,
        Amount   $costTaxes,
        array    $freights,
        array    $extraCosts,
        Amount   $costTotal,
        Amount   $sellingUnitary,
        Amount   $sellingTaxes,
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
            $quantity,
            $quantityExtra,
            $costSelling,
            $costUnitary,
            $costTaxes,
            $freights,
            $extraCosts,
            $costTotal,
            $sellingUnitary,
            $sellingTaxes,
            $sellingTotal,
            $resultUnitary,
            $resultTotal,
            $resultCm,
            $status,
            $registeredAt,
            $updatedAt
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function idParent(): Id
    {
        return $this->idParent;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function quantityExtra(): Quantity
    {
        return $this->quantityExtra;
    }

    public function costSelling(): Amount
    {
        return $this->costSelling;
    }

    public function costUnitary(): Amount
    {
        return $this->costUnitary;
    }

    public function costTaxes(): Amount
    {
        return $this->costTaxes;
    }

    public function freights(): array
    {
        return $this->freights;
    }

    public function extraCosts(): array
    {
        return $this->extraCosts;
    }

    public function extraCostTotalUnit(): Amount
    {
        return Amount::fromOptional(array_sum(array_map(fn(ProjectCostExtra $extraCost) => !$extraCost->global() ? $extraCost->cost() : 0, $this->extraCosts())));
    }

    public function extraCostTotalGlobal(): Amount
    {
        return Amount::fromOptional(array_sum(array_map(fn(ProjectCostExtra $extraCost) => $extraCost->global() ? $extraCost->cost() : 0, $this->extraCosts())));
    }

    public function totalEntryFreight()
    {
        return Amount::fromOptional(array_sum(array_map(fn(ProjectFreight $freight) => $freight->entry() ? $freight->cost() : 0, $this->freights())));
    }

    public function totalExitFreight()
    {
        return Amount::fromOptional(array_sum(array_map(fn(ProjectFreight $freight) => !$freight->entry() ? $freight->cost() : 0, $this->freights())));
    }

    public function costTotal(): Amount
    {
        return $this->costTotal;
    }

    public function sellingUnitary(): Amount
    {
        return $this->sellingUnitary;
    }

    public function sellingFreightOut(): Amount
    {
        return $this->sellingFreightOut;
    }

    public function sellingFreightOutPercent(): Amount
    {
        return $this->sellingFreightOutPercent;
    }

    public function sellingTaxes(): Amount
    {
        return $this->sellingTaxes;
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


    /**
     * Atualiza o status da resale.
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
     * Adiciona Frete.
     *
     * @param ProjectFreight $freight
     * @return void
     */
    public function addFreight(ProjectFreight $freight): void
    {
        $this->listFreight[] = $freight;
        $this->touch();
    }

    /**
     * Adiciona Custo Extra
     *
     * @param ProjectCostExtra $extraCost
     * @return void
     */
    public function addCostExtra(ProjectCostExtra $extraCost): void
    {
        $this->extraCosts[] = $extraCost;
        $this->touch();
    }

    /**
     * @param Amount $sellingUnitary
     * @return void
     */
    public function changeSellingUnitary(Amount $sellingUnitary): void
    {
        $this->sellingUnitary = $sellingUnitary;
        $this->touch();
    }

    /**
     * @param Amount $costSelling
     * @return void
     */
    public function changeCostSelling(Amount $costSelling): void
    {
        $this->costSelling = $costSelling;
        $this->touch();
    }

    /**
     * Atualiza o custo unitário e recalcula automaticamente os valores dependentes.
     *
     * @param Amount $costUnitary
     * @return void
     */
    public function changeCostUnitary(Amount $costUnitary): void
    {
        $this->costUnitary = $costUnitary;
        $this->touch();
    }

    /**
     * Atualiza as quantidades.
     *
     * @param Quantity $quantity
     * @return void
     */
    public function changeQuantity(Quantity $quantity): void
    {
        $this->quantity = $quantity;
        $this->calculate();
        $this->touch();
    }

    /**
     * Atualiza a quantidade extra.
     *
     * @param Quantity $quantityExtra
     * @return void
     */
    public function changeQuantityExtra(Quantity $quantityExtra): void
    {
        $this->quantityExtra = $quantityExtra;
        $this->calculate();
        $this->touch();
    }

    /**
     * Calcular a conta do Revenda.
     * @return void
     */
    public function calculate(): void
    {
        $this->costUnitary = Amount::fromCost($this->sellingCost->value() + $this->extraCostTotalUnit()->value());
        $this->costTotal = Amount::fromCost(($this->costUnitary->value() * $this->quantity->value()) + $this->extraCostTotalGlobal()->value() + $this->totalEntryFreight()->value());

        $this->sellingTotal = Amount::fromSelling(($this->sellingUnitary->value() * $this->quantity->value()) + $this->totalExitFreight()->value());

        $this->resultUnitary = Amount::fromSelling($this->sellingUnitary->value() - $this->costUnitary->value());
        $this->resultTotal = Amount::fromSelling($this->resultUnitary->value() * $this->quantity->value());

        $this->calculateMargin();
        $this->touch();
    }

    /**
     * Calcula a margem de contribuição automaticamente.
     *
     * A margem de contribuição é calculada como: (resultUnitary / costTotal) * 100
     * Representa o percentual de margem sobre o custo total.
     *
     * @return void
     */
    private function calculateMargin(): void
    {
        $this->resultCm = Amount::fromSelling(($this->resultUnitary->value() / $this->costTotal->value()) * 100);
    }

    /**
     * Atualiza a marcação de tempo de última modificação.
     *
     * Chamado internamente após qualquer atualização válida.
     */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /** Converte o objeto para array. */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idParent' => $this->idParent->value(),
            'quantity' => $this->quantity->value(),
            'quantityExtra' => $this->quantityExtra->value(),
            'costUnitary' => $this->costUnitary->value(),
            'costTaxes' => $this->costTaxes->value(),
            'freights' => array_map(fn(ProjectFreight $freight) => $freight->toArray(), $this->freights),
            'extraCosts' => array_map(fn(ProjectCostExtra $extraCost) => $extraCost->toArray(), $this->extraCosts),
            'costTotal' => $this->costTotal->value(),
            'sellingUnitary' => $this->sellingUnitary->value(),
            'sellingTaxes' => $this->sellingTaxes->value(),
            'sellingTotal' => $this->sellingTotal->value(),
            'resultUnitary' => $this->resultUnitary->value(),
            'resultTotal' => $this->resultTotal->value(),
            'resultCm' => $this->resultCm->value(),
            'status' => $this->status->value(),
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
