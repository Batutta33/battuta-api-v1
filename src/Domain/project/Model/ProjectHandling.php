<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Project\VO\Amount;
use Battuta\Api\Domain\Project\VO\Description;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Quantity;
use Battuta\Api\Domain\Project\VO\Status;

/**
 * Aggregate Root: ProjectHandling
 *
 * Representa um item de **handling** vinculado a um projeto.
 *
 * O handling envolve atividades operacionais que possuem custo de mão de obra,
 * custo unitário, custo extra e valor de venda (selling).
 *
 * Responsabilidades:
 * - Garantir consistência entre custos, vendas e resultados.
 * - Manter invariantes de integridade (quantidade > 0, valores ≥ 0).
 * - Calcular automaticamente totais, margem de contribuição e resultados derivados.
 * - Controlar o status do workflow do handling.
 *
 * Regras de domínio:
 * - `id_project` pode ser nullable (FK opcional).
 * - `id_kit` pode ser nullable (FK opcional).
 * - Quantidade deve ser > 0 quando informada.
 * - Custos e vendas devem ser ≥ 0.
 * - Status deve ser um valor válido do enum.
 * - Margem de contribuição (result_cm) é calculada automaticamente.
 *
 * Mapeamento de schema (tabela `project_handling`):
 *   id, id_project, id_kit, description, quantity,
 *   cost_labour, cost_unitary, cost_extra, cost_total,
 *   selling_unitary, selling_total,
 *   result_unitary, result_total, result_cm,
 *   status, updated_at, registered_at
 *
 * Observação: não conhece infraestrutura (sem SQL, ORM, etc.).
 */
final class ProjectHandling
{
    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var Id Identificador do Projeto ou Kit associado */
    private Id $idParent;
    /** @var Description Descrição textual do item de handling */
    private Description $description;
    /** @var Quantity Quantidade de unidades ou horas aplicadas */
    private Quantity $quantity;
    /** @var Amount Custo de mão de obra associado ao item */
    private Amount $costLabour;
    /** @var Amount Custo unitário do item (materiais, insumos, etc.) */
    private Amount $costUnitary;
    /** @var ProjectCostExtra[] Lista de custos extras (ProjectCostExtra[]) */
    private array $extraCosts;
    /** @var Amount Custo total calculado */
    private Amount $costTotal;
    /** @var Amount Valor de venda unitário */
    private Amount $sellingUnitary;
    /** @var Amount Valor total de venda */
    private Amount $sellingTotal;
    /** @var Amount Resultado unitário (lucro/prejuízo unitário) */
    private Amount $resultUnitary;
    /** @var Amount Resultado total (lucro/prejuízo total) */
    private Amount $resultTotal;
    /** @var Amount Margem de contribuição (result_cm) */
    private Amount $resultCm;
    /** @var Status Status do handling (enum) */
    private Status $status;
    /** @var string Data/hora de registro da entidade */
    private string $registeredAt;
    /** @var string Data/hora da última atualização */
    private string $updatedAt;

    private function __construct(
        ?int        $id,
        Id          $idParent,
        Description $description,
        Quantity    $quantity,
        Amount      $costLabour,
        Amount      $costUnitary,
        array       $costExtra,
        Amount      $costTotal,
        Amount      $sellingUnitary,
        Amount      $sellingTotal,
        Amount      $resultUnitary,
        Amount      $resultTotal,
        Amount      $resultCm,
        Status      $status,
        string      $registeredAt,
        string      $updatedAt
    )
    {
        $this->id = $id;
        $this->idParent = $idParent;
        $this->description = $description;
        $this->quantity = $quantity;
        $this->costLabour = $costLabour;
        $this->costUnitary = $costUnitary;
        $this->extraCosts = $costExtra;
        $this->costTotal = $costTotal;
        $this->sellingUnitary = $sellingUnitary;
        $this->sellingTotal = $sellingTotal;
        $this->resultUnitary = $resultUnitary;
        $this->resultTotal = $resultTotal;
        $this->resultCm = $resultCm;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Cria uma nova instância de handling de projeto.
     *
     * Calcula automaticamente:
     * - costTotal = (costUnitary + costLabour + extraCost) * quantity
     * - sellingTotal = sellingUnitary * quantity
     * - resultUnitary = sellingUnitary - (costUnitary + costLabour + extraCost)
     * - resultTotal = sellingTotal - costTotal
     * - resultCm = margem de contribuição calculada
     *
     * @param Id $idParent
     * @param Description $description
     * @param Quantity $quantity
     * @param Amount $costLabour
     * @param array $extraCosts
     * @param Amount $sellingUnitary
     * @return self
     */
    public static function register(
        ?int        $id,
        Id          $idParent,
        Description $description,
        Quantity    $quantity,
        Amount      $costLabour,
        array       $extraCosts,
        Amount      $sellingUnitary,
    ): self
    {
        $now = date('Y-m-d H:i:s');
        $status = Status::fromString(Status::PENDING);

        $instance = new self(
            $id ?? null,
            $idParent,
            $description,
            $quantity,
            $costLabour,
            Amount::fromOptional(null),
            $extraCosts,
            Amount::fromOptional(null),
            $sellingUnitary,
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            Amount::fromOptional(null),
            $status,
            $now,
            $now
        );

        $instance->calculate();

        return $instance;
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     * Usado para reconstrução em repositórios, sem validação de domínio.
     *
     * @param int $id
     * @param Id $idParent
     * @param Description $description
     * @param Quantity $quantity
     * @param Amount $costLabour
     * @param Amount $costUnitary
     * @param array $extraCosts
     * @param Amount $costTotal
     * @param Amount $sellingUnitary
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
        int         $id,
        Id          $idParent,
        Description $description,
        Quantity    $quantity,
        Amount      $costLabour,
        Amount      $costUnitary,
        array       $extraCosts,
        Amount      $costTotal,
        Amount      $sellingUnitary,
        Amount      $sellingTotal,
        Amount      $resultUnitary,
        Amount      $resultTotal,
        Amount      $resultCm,
        Status      $status,
        string      $registeredAt,
        string      $updatedAt
    ): self
    {
        return new self(
            $id,
            $idParent,
            $description,
            $quantity,
            $costLabour,
            $costUnitary,
            $extraCosts,
            $costTotal,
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

    public function id(): ?int
    {
        return $this->id;
    }

    public function idParent(): Id
    {
        return $this->idParent;
    }

    /**
     * Retorna o ID do kit se este handling estiver associado a um kit.
     * Retorna null se estiver associado diretamente ao projeto.
     *
     * @return int|null
     */
    public function idKit(): ?int
    {
        // Se o idParent representa um kit, retorna seu valor
        // A lógica de negócio determina se é kit ou projeto baseado no contexto
        // Por enquanto, assumimos que se não é um ID de projeto, é um ID de kit
        return $this->idParent->value();
    }

    public function description(): Description
    {
        return $this->description;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function costLabour(): Amount
    {
        return $this->costLabour;
    }

    public function costUnitary(): Amount
    {
        return $this->costUnitary;
    }

    public function extraCosts(): array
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

    /**
     * Atualiza a descrição textual do item.
     *
     * @param Description $description
     * @return void
     */
    public function changeDescription(Description $description): void
    {
        $this->description = $description;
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
     * Atualiza o custo de mão de obra e recalcula os totais.
     *
     * @param Amount $costLabour
     * @return void
     */
    public function changeCostLabour(Amount $costLabour): void
    {
        $this->costLabour = $costLabour;
        $this->calculate();
    }

    /**
     * Atualiza o custo unitário e recalcula os totais.
     *
     * @param Amount $costUnitary
     * @return void
     */
    public function changeCostUnitary(Amount $costUnitary): void
    {
        $this->costUnitary = $costUnitary;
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
     * Atualiza o valor de venda unitário e recalcula os totais.
     *
     * @param Amount $sellingUnitary
     * @return void
     */
    public function changeSellingUnitary(Amount $sellingUnitary): void
    {
        $this->sellingUnitary = $sellingUnitary;
        $this->calculate();
    }

    /**
     * Atualiza o status do handling.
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
     * Calcula todos os valores derivados com base nos atributos atuais.
     *
     * Mantém consistência interna do agregado.
     *
     * @return void
     */
    private function calculate(): void
    {
        $this->costUnitary = Amount::fromCost($this->costLabour->value() + $this->extraCostTotalUnit()->value(), 'Cost Unitary de Handling');
        $this->costTotal = Amount::fromCost(($this->costUnitary->value() * $this->quantity->value()) + $this->extraCostTotalGlobal()->value(), 'Cost Total de Handling');

        $this->sellingTotal = Amount::fromSelling($this->sellingUnitary->value() * $this->quantity->value(), 'Selling Total de Handling');

        $this->resultUnitary = Amount::fromSelling($this->sellingUnitary->value() - $this->costUnitary->value(), 'Result Unitary de Handling');
        $this->resultTotal = Amount::fromSelling($this->resultUnitary->value() * $this->quantity->value(), 'Result Total de Handling');

        // Recalcula automaticamente a margem de contribuição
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
        if ($this->costTotal->value() > 0 && $this->resultUnitary->value() > 0) {
            $this->resultCm = Amount::fromSelling(($this->resultUnitary->value() / $this->costTotal->value()) * 100, 'Result Cm de Handling');
        } else {
            $this->resultCm = Amount::fromoptional(null);
        }
    }

    /**
     * Atualiza a marcação de tempo de última modificação.
     *
     * @return void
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
            'description' => $this->description->value(),
            'quantity' => $this->quantity->value(),
            'costLabour' => $this->costLabour->value(),
            'costUnitary' => $this->costUnitary->value(),
            'extraCosts' => !empty($this->extraCosts) ? array_map(fn(ProjectCostExtra $extraCost) => $extraCost->toArray(), $this->extraCosts) : [],
            'costTotal' => $this->costTotal->value(),
            'sellingUnitary' => $this->sellingUnitary->value(),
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
