<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class ProjectBvover
{
    // Status constants
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_SCHEDULED = 'SCHEDULED';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_DELAYED = 'DELAYED';
    public const STATUS_PARTIALLY_COMPLETED = 'PARTIALLY_COMPLETED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_DELETED = 'DELETED';
    public const STATUS_URGENT = 'URGENT';

    private ?int $id;
    private ?int $idProject;
    private ?int $idKit;
    private ?string $productName;
    private ?string $productDetails;
    private ?int $quantity;
    private ?float $costUnitary;
    private ?float $costBvPercent;
    private ?float $costTotal;
    private ?float $sellingOver;
    private ?float $sellingUnitary;
    private ?float $sellingRetentionPercent;
    private ?float $sellingTotal;
    private ?float $resultUnitary;
    private ?float $resultTotal;
    private ?float $resultCm;
    private ?string $status;
    private string $registeredAt;
    private ?string $updatedAt;

    /**
     * Construtor privado para controle total via fábricas.
     */
    private function __construct(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $productName,
        ?string $productDetails,
        ?int $quantity,
        ?float $costUnitary,
        ?float $costBvPercent,
        ?float $costTotal,
        ?float $sellingOver,
        ?float $sellingUnitary,
        ?float $sellingRetentionPercent,
        ?float $sellingTotal,
        ?float $resultUnitary,
        ?float $resultTotal,
        ?float $resultCm,
        ?string $status,
        string $registeredAt,
        ?string $updatedAt
    ) {
        $this->id = $id;
        $this->idProject = $idProject;
        $this->idKit = $idKit;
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
     * @throws DomainException Se alguma regra de domínio for violada
     */
    public static function create(
        ?int $idProject,
        ?int $idKit,
        ?string $productName,
        ?string $productDetails,
        ?int $quantity,
        ?float $costUnitary,
        ?float $costBvPercent,
        ?float $sellingOver,
        ?float $sellingUnitary,
        ?float $sellingRetentionPercent,
        ?string $status = self::STATUS_PENDING
    ): self {
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser maior que zero',
                'O valor informado para quantidade foi zero ou negativo.',
                'INVALID_QUANTITY'
            );
        }

        if ($costUnitary !== null && $costUnitary < 0) {
            throw new DomainException(
                'Custo unitário deve ser não negativo',
                'O custo unitário informado é negativo.',
                'INVALID_UNIT_COST'
            );
        }

        if ($costBvPercent !== null && $costBvPercent < 0) {
            throw new DomainException(
                'Percentual BV deve ser não negativo',
                'O percentual BV informado é negativo.',
                'INVALID_BV_PERCENT'
            );
        }

        if ($sellingUnitary !== null && $sellingUnitary < 0) {
            throw new DomainException(
                'Venda unitária deve ser não negativa',
                'O valor informado para venda unitária foi negativo.',
                'INVALID_UNIT_SELLING'
            );
        }

        self::validateStatus($status);

        $now = date('Y-m-d H:i:s');
        
        $instance = new self(
            null,
            $idProject,
            $idKit,
            $productName,
            $productDetails,
            $quantity,
            $costUnitary,
            $costBvPercent,
            null, // costTotal - será calculado
            $sellingOver,
            $sellingUnitary,
            $sellingRetentionPercent,
            null, // sellingTotal - será calculado
            null, // resultUnitary - será calculado
            null, // resultTotal - será calculado
            null, // resultCm - será calculado
            $status,
            $now,
            null
        );

        $instance->recalculate();
        return $instance;
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     */
    public static function rehydrate(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $productName,
        ?string $productDetails,
        ?int $quantity,
        ?float $costUnitary,
        ?float $costBvPercent,
        ?float $costTotal,
        ?float $sellingOver,
        ?float $sellingUnitary,
        ?float $sellingRetentionPercent,
        ?float $sellingTotal,
        ?float $resultUnitary,
        ?float $resultTotal,
        ?float $resultCm,
        ?string $status,
        string $registeredAt,
        ?string $updatedAt
    ): self {
        return new self(
            $id,
            $idProject,
            $idKit,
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

    // ======================
    // Getters
    // ======================
    public function id(): ?int { return $this->id; }
    public function idProject(): ?int { return $this->idProject; }
    public function idKit(): ?int { return $this->idKit; }
    public function productName(): ?string { return $this->productName; }
    public function productDetails(): ?string { return $this->productDetails; }
    public function quantity(): ?int { return $this->quantity; }
    public function costUnitary(): ?float { return $this->costUnitary; }
    public function costBvPercent(): ?float { return $this->costBvPercent; }
    public function costTotal(): ?float { return $this->costTotal; }
    public function sellingOver(): ?float { return $this->sellingOver; }
    public function sellingUnitary(): ?float { return $this->sellingUnitary; }
    public function sellingRetentionPercent(): ?float { return $this->sellingRetentionPercent; }
    public function sellingTotal(): ?float { return $this->sellingTotal; }
    public function resultUnitary(): ?float { return $this->resultUnitary; }
    public function resultTotal(): ?float { return $this->resultTotal; }
    public function resultCm(): ?float { return $this->resultCm; }
    public function status(): ?string { return $this->status; }
    public function registeredAt(): string { return $this->registeredAt; }
    public function updatedAt(): ?string { return $this->updatedAt; }

    // ======================
    // Atualizações de domínio
    // ======================
    public function updateProductName(?string $productName): void
    {
        $this->productName = $productName;
        $this->touch();
    }

    public function updateProductDetails(?string $productDetails): void
    {
        $this->productDetails = $productDetails;
        $this->touch();
    }

    public function updateQuantity(?int $quantity): void
    {
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser maior que zero',
                'O valor informado para quantidade foi zero ou negativo.',
                'INVALID_QUANTITY'
            );
        }
        $this->quantity = $quantity;
        $this->recalculate();
        $this->touch();
    }

    public function updateCostUnitary(?float $costUnitary): void
    {
        if ($costUnitary !== null && $costUnitary < 0) {
            throw new DomainException(
                'Custo unitário deve ser não negativo',
                'O custo unitário informado é negativo.',
                'INVALID_UNIT_COST'
            );
        }
        $this->costUnitary = $costUnitary;
        $this->recalculate();
        $this->touch();
    }

    public function updateCostBvPercent(?float $costBvPercent): void
    {
        if ($costBvPercent !== null && $costBvPercent < 0) {
            throw new DomainException(
                'Percentual BV deve ser não negativo',
                'O percentual BV informado é negativo.',
                'INVALID_BV_PERCENT'
            );
        }
        $this->costBvPercent = $costBvPercent;
        $this->recalculate();
        $this->touch();
    }

    public function updateSellingOver(?float $sellingOver): void
    {
        $this->sellingOver = $sellingOver;
        $this->recalculate();
        $this->touch();
    }

    public function updateSellingUnitary(?float $sellingUnitary): void
    {
        if ($sellingUnitary !== null && $sellingUnitary < 0) {
            throw new DomainException(
                'Venda unitária deve ser não negativa',
                'O valor informado para venda unitária foi negativo.',
                'INVALID_UNIT_SELLING'
            );
        }
        $this->sellingUnitary = $sellingUnitary;
        $this->recalculate();
        $this->touch();
    }

    public function updateSellingRetentionPercent(?float $sellingRetentionPercent): void
    {
        $this->sellingRetentionPercent = $sellingRetentionPercent;
        $this->recalculate();
        $this->touch();
    }

    public function updateStatus(?string $status): void
    {
        self::validateStatus($status);
        $this->status = $status;
        $this->touch();
    }

    // ======================
    // Métodos de formatação
    // ======================
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idProject' => $this->idProject,
            'idKit' => $this->idKit,
            'productName' => $this->productName,
            'productDetails' => $this->productDetails,
            'quantity' => $this->quantity,
            'costUnitary' => $this->costUnitary,
            'costBvPercent' => $this->costBvPercent,
            'costTotal' => $this->costTotal,
            'sellingOver' => $this->sellingOver,
            'sellingUnitary' => $this->sellingUnitary,
            'sellingRetentionPercent' => $this->sellingRetentionPercent,
            'sellingTotal' => $this->sellingTotal,
            'resultUnitary' => $this->resultUnitary,
            'resultTotal' => $this->resultTotal,
            'resultCm' => $this->resultCm,
            'status' => $this->status,
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }

    // ======================
    // Lógica interna
    // ======================
    private function recalculate(): void
    {
        // Calcular cost_total
        if ($this->costUnitary !== null && $this->quantity !== null) {
            $this->costTotal = round($this->costUnitary * $this->quantity, 2);
        }

        // Calcular selling_total
        if ($this->sellingUnitary !== null && $this->quantity !== null) {
            $this->sellingTotal = round($this->sellingUnitary * $this->quantity, 2);
        }

        // Calcular result_unitary
        if ($this->sellingUnitary !== null && $this->costUnitary !== null) {
            $this->resultUnitary = round($this->sellingUnitary - $this->costUnitary, 2);
        }

        // Calcular result_total
        if ($this->sellingTotal !== null && $this->costTotal !== null) {
            $this->resultTotal = round($this->sellingTotal - $this->costTotal, 2);
        }

        // Calcular result_cm (margem de contribuição)
        $this->recalculateMargin();
    }

    private function recalculateMargin(): void
    {
        // Margem de contribuição = (Receita - Custos Variáveis) / Receita * 100
        if ($this->sellingTotal !== null && $this->sellingTotal > 0 && $this->costTotal !== null) {
            $this->resultCm = round((($this->sellingTotal - $this->costTotal) / $this->sellingTotal) * 100, 2);
        } else {
            $this->resultCm = null;
        }
    }

    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    private static function validateStatus(?string $status): void
    {
        if ($status === null) {
            return;
        }

        $validStatuses = [
            self::STATUS_PENDING,
            self::STATUS_SCHEDULED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_DELAYED,
            self::STATUS_PARTIALLY_COMPLETED,
            self::STATUS_COMPLETED,
            self::STATUS_DELETED,
            self::STATUS_URGENT
        ];

        if (!in_array($status, $validStatuses, true)) {
            throw new DomainException(
                'Status inválido',
                'O status informado não é válido.',
                'INVALID_STATUS'
            );
        }
    }
}
