<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Project\VO\Amount;
use Battuta\Api\Domain\Project\VO\Id;
use Battuta\Api\Domain\Project\VO\Name;
use Battuta\Api\Domain\Project\VO\Quantity;
use Battuta\Api\Domain\Project\VO\Status;

final class ProjectBvover
{
    private ?int $id;
    private Id $idParent;
    private Name $productName;
    private string $productDetails;
    private Quantity $quantity;
    private Amount $costUnitary;
    private Amount $costBvPercent;
    private Amount $costTotal;
    private Amount $sellingOver;
    private Amount $sellingUnitary;
    private Amount $sellingRetentionPercent;
    private Amount $sellingTotal;
    private Amount $resultUnitary;
    private Amount $resultTotal;
    private Amount $resultCm;
    private Status $status;
    private string $registeredAt;
    private string $updatedAt;

    /**
     * Construtor privado para controle total via fábricas.
     */
    private function __construct(
        ?int     $id,
        Id       $idParent,
        Name     $productName,
        ?string  $productDetails,
        Quantity $quantity,
        Amount   $costUnitary,
        Amount   $costBvPercent,
        Amount   $costTotal,
        Amount   $sellingOver,
        Amount   $sellingUnitary,
        Amount   $sellingRetentionPercent,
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
        $this->productName = $productName;
        $this->productDetails = $productDetails;
        $this->quantity = $quantity;
        $this->costUnitary = $costUnitary;
        $this->costBvPercent = $costBvPercent;
        $this->costTotal = $costTotal;
        $this->sellingOver = $sellingOver;
        $this->sellingUnitary = $sellingUnitary;
        $this->sellingRetentionPercent = $sellingRetentionPercent;
        $this->sellingTotal = $sellingTotal;
        $this->resultUnitary = $resultUnitary;
        $this->resultTotal = $resultTotal;
        $this->resultCm = $resultCm;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Cria um novo ProjectBvover.
     *
     * @param Id $idParent
     * @param Name $productName
     * @param string|null $productDetails
     * @param Quantity $quantity
     * @param Amount $costUnitary
     * @param Amount $costBvPercent
     * @param Amount $sellingOver
     * @param Amount $sellingUnitary
     * @param Amount $sellingRetentionPercent
     * @return self
     */
    public static function register(
        ?int     $id,
        Id       $idParent,
        Name     $productName,
        ?string  $productDetails,
        Quantity $quantity,
        Amount   $costUnitary,
        Amount   $costBvPercent,
        Amount   $sellingOver,
        Amount   $sellingUnitary,
        Amount   $sellingRetentionPercent
    ): self
    {
        $now = date('Y-m-d H:i:s');
        $status = Status::fromString(Status::PENDING);

        $instance = new self(
            $id ?? null,
            $idParent,
            $productName,
            $productDetails,
            $quantity,
            $costUnitary,
            $costBvPercent,
            Amount::fromOptional(null),
            $sellingOver,
            $sellingUnitary,
            $sellingRetentionPercent,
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
     *
     * @param int|null $id
     * @param Id $idParent
     * @param Name $productName
     * @param string|null $productDetails
     * @param Quantity $quantity
     * @param Amount $costUnitary
     * @param Amount $costBvPercent
     * @param Amount $costTotal
     * @param Amount $sellingOver
     * @param Amount $sellingUnitary
     * @param Amount $sellingRetentionPercent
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
        Name     $productName,
        ?string  $productDetails,
        Quantity $quantity,
        Amount   $costUnitary,
        Amount   $costBvPercent,
        Amount   $costTotal,
        Amount   $sellingOver,
        Amount   $sellingUnitary,
        Amount   $sellingRetentionPercent,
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
            $productName,
            $productDetails,
            $quantity,
            $costUnitary,
            $costBvPercent,
            $costTotal,
            $sellingOver,
            $sellingUnitary,
            $sellingRetentionPercent,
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
     * Retorna o ID do kit se este bvover estiver associado a um kit.
     * Retorna null se estiver associado diretamente ao projeto.
     *
     * @return int|null
     */
    public function idKit(): ?int
    {
        return $this->idParent->value();
    }

    public function productName(): Name
    {
        return $this->productName;
    }

    public function productDetails(): string
    {
        return $this->productDetails;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function costUnitary(): Amount
    {
        return $this->costUnitary;
    }

    public function costBvPercent(): Amount
    {
        return $this->costBvPercent;
    }

    public function costTotal(): Amount
    {
        return $this->costTotal;
    }

    public function sellingOver(): Amount
    {
        return $this->sellingOver;
    }

    public function sellingUnitary(): Amount
    {
        return $this->sellingUnitary;
    }

    public function sellingRetentionPercent(): Amount
    {
        return $this->sellingRetentionPercent;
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


    public function changeProductName(Name $productName): void
    {
        $this->productName = $productName;
        $this->touch();
    }

    public function changeProductDetails(?string $productDetails): void
    {
        $this->productDetails = $productDetails;
        $this->touch();
    }

    /**
     * @param Quantity $quantity
     * @return void
     */
    public function changeQuantity(Quantity $quantity): void
    {
        $this->quantity = $quantity;
        $this->calculate();
    }

    /**
     * @param Amount $costUnitary
     * @return void
     */
    public function changeCostUnitary(Amount $costUnitary): void
    {
        $this->costUnitary = $costUnitary;
        $this->calculate();
    }

    /**
     * @param Amount $costBvPercent
     * @return void
     */
    public function changeCostBvPercent(Amount $costBvPercent): void
    {
        $this->costBvPercent = $costBvPercent;
        $this->calculate();
    }

    /**
     * @param Amount $sellingOver
     * @return void
     */
    public function changeSellingOver(Amount $sellingOver): void
    {
        $this->sellingOver = $sellingOver;
        $this->calculate();
    }

    /**
     * @param Amount $sellingUnitary
     * @return void
     */
    public function changeSellingUnitary(Amount $sellingUnitary): void
    {
        $this->sellingUnitary = $sellingUnitary;
        $this->calculate();
    }

    /**
     * @param Amount $sellingRetentionPercent
     * @return void
     */
    public function updateSellingRetentionPercent(Amount $sellingRetentionPercent): void
    {
        $this->sellingRetentionPercent = $sellingRetentionPercent;
        $this->calculate();
    }

    /**
     * @param Status $status
     * @return void
     */
    public function changeStatus(Status $status): void
    {
        $this->status = $status;
        $this->touch();
    }

    private function calculate(): void
    {
        // === CUSTO ===
        $costUnitary = $this->costUnitary->value();
        $quantity = $this->quantity->value();
        $bv = $this->costBvPercent->value(); // exemplo: 0.1 para 10%

        $receiveTotalBv = ($costUnitary * $bv) * $quantity;
        $this->costTotal = Amount::fromCost($costUnitary * $quantity, 'Cost Total de BV & Over');

        // === VENDA ===
        $over = $this->sellingOver->value();
        $retentionTax = $this->sellingRetentionPercent->value(); // exemplo: 0.1 para 10%

        $sellingUnitary = $costUnitary + $over;
        $sellingTotal = $sellingUnitary * $quantity;
        $receiveTotalOver = ($over * (1 - $retentionTax)) * $quantity;

        $this->sellingTotal = Amount::fromSelling($sellingTotal, 'Selling Total de BV & Over');

        // === RESULTADO OPERACIONAL ===
        $resultUnitary = ($receiveTotalBv + $receiveTotalOver) / $quantity;
        $resultTotal = $receiveTotalBv + $receiveTotalOver;

        $this->resultUnitary = Amount::fromSelling($resultUnitary, 'Result Unitary de BV & Over');
        $this->resultTotal = Amount::fromSelling($resultTotal, 'Result Total de BV & Over');

        $this->calculateMargin();
    }


    private function calculateMargin(): void
    {
        if ($this->costTotal->value() > 0 && $this->resultTotal->value() > 0) {
            $this->resultCm = Amount::fromSelling($this->resultTotal->value() / $this->costTotal->value(), 'Result Cm de BV & Over');
        } else {
            $this->resultCm = Amount::fromoptional(null);
        }
    }

    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idParent' => $this->idParent()->value(),
            'productName' => $this->productName()->value(),
            'productDetails' => $this->productDetails,
            'quantity' => $this->quantity()->value(),
            'costUnitary' => $this->costUnitary()->value(),
            'costBvPercent' => $this->costBvPercent()->value(),
            'costTotal' => $this->costTotal()->value(),
            'sellingOver' => $this->sellingOver()->value(),
            'sellingUnitary' => $this->sellingUnitary()->value(),
            'sellingRetentionPercent' => $this->sellingRetentionPercent()->value(),
            'sellingTotal' => $this->sellingTotal()->value(),
            'resultUnitary' => $this->resultUnitary()->value(),
            'resultTotal' => $this->resultTotal()->value(),
            'resultCm' => $this->resultCm()->value(),
            'status' => $this->status()->value(),
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
