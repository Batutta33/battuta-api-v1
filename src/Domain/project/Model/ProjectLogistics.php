<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class ProjectLogistics
{
    /** Identidade técnica (auto-incremento). */
    private ?int $id;
    /** FK para o projeto principal. */
    private ?int $idProject;
    /** FK opcional associada ao kit do projeto. */
    private ?int $idKit;
    /** Descrição da logística. */
    private ?string $description;

    /** Valor de venda do frete. */
    private ?float $sellingFreight;
    /** Percentual de markup. */
    private ?float $markupPercent;
    /** Resultado unitário. */
    private ?float $resultUnitary;
    /** Resultado total. */
    private ?float $resultTotal;
    /** Resultado CM. */
    private ?float $resultCm;
    /** Status da logística. */
    private string $status;
    /** Data de registro. */
    private string $registeredAt;
    /** Data de atualização. */
    private ?string $updatedAt;

    private function __construct(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $description,
        ?float $sellingFreight,
        ?float $markupPercent,
        ?float $resultUnitary,
        ?float $resultTotal,
        ?float $resultCm,
        string $status,
        string $registeredAt,
        ?string $updatedAt
    ) {
        $this->id = $id;
        $this->idProject = $idProject;
        $this->idKit = $idKit;
        $this->description = $description;
        $this->sellingFreight = $sellingFreight;
        $this->markupPercent = $markupPercent;
        $this->resultUnitary = $resultUnitary;
        $this->resultTotal = $resultTotal;
        $this->resultCm = $resultCm;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Cria uma nova instância de logística de projeto.
     * Garante as invariantes antes de construir o agregado.
     */
    public static function create(
        ?int $idProject,
        ?int $idKit,
        ?string $description,
        ?float $sellingFreight,
        ?float $markupPercent,
        ?float $resultUnitary,
        ?float $resultTotal,
        ?float $resultCm,
        string $status = 'PENDING'
    ): self {
        $instance = new self(
            null,
            $idProject,
            $idKit,
            $description,
            $sellingFreight,
            $markupPercent,
            $resultUnitary ? round($resultUnitary, 2) : null,
            $resultTotal ? round($resultTotal, 2) : null,
            null, // resultCm será calculado automaticamente
            $status,
            date('Y-m-d H:i:s'),
            null
        );

        $instance->recalculateMargin();
        return $instance;
    }

    /**
     * Reidrata uma entidade persistida.
     * Usado pelo repositório para reconstruir o agregado a partir do armazenamento.
     */
    public static function rehydrate(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $description,
        ?float $sellingFreight,
        ?float $markupPercent,
        ?float $resultUnitary,
        ?float $resultTotal,
        ?float $resultCm,
        string $status,
        string $registeredAt,
        ?string $updatedAt
    ): self {
        return new self(
            $id,
            $idProject,
            $idKit,
            $description,
            $sellingFreight,
            $markupPercent,
            $resultUnitary,
            $resultTotal,
            $resultCm,
            $status,
            $registeredAt,
            $updatedAt
        );
    }

    // ===============================
    // Getters (acesso controlado)
    // ===============================
    public function id(): ?int
    {
        return $this->id;
    }
    public function idProject(): ?int
    {
        return $this->idProject;
    }
    public function idKit(): ?int
    {
        return $this->idKit;
    }
    public function description(): ?string
    {
        return $this->description;
    }

    public function sellingFreight(): ?float
    {
        return $this->sellingFreight;
    }
    public function markupPercent(): ?float
    {
        return $this->markupPercent;
    }
    public function resultUnitary(): ?float
    {
        return $this->resultUnitary;
    }
    public function resultTotal(): ?float
    {
        return $this->resultTotal;
    }
    public function resultCm(): ?float
    {
        return $this->resultCm;
    }
    public function status(): string
    {
        return $this->status;
    }
    public function registeredAt(): string
    {
        return $this->registeredAt;
    }
    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }

    // ===============================
    // Comportamentos (operações do domínio)
    // ===============================

    /** Atualiza a descrição logística. */
    public function updateDescription(?string $description): void
    {
        $this->description = $description;
        $this->touch();
    }



    /** Atualiza o valor de venda do frete e recalcula resultados. */
    public function updateSellingFreight(?float $sellingFreight): void
    {
        if ($sellingFreight !== null && $sellingFreight < 0) {
            throw new DomainException(
                'Valor de venda do frete não pode ser negativo.',
                'O valor informado para a venda do frete é inválido.',
                'LOGISTICA_INVALID_SELLING_FREIGHT'
            );
        }

        $this->sellingFreight = $sellingFreight;
        $this->recalculateMargin();
        $this->touch();
    }

    /** Atualiza o percentual de markup. */
    public function updateMarkupPercent(?float $markupPercent): void
    {
        if ($markupPercent !== null && $markupPercent < 0) {
            throw new DomainException(
                'Percentual de markup não pode ser negativo.',
                'O valor informado para o markup é inválido.',
                'LOGISTICA_INVALID_MARKUP'
            );
        }

        $this->markupPercent = $markupPercent;
        $this->touch();
    }

    /** Atualiza os resultados financeiros e recalcula a margem de contribuição. */
    public function updateResults(?float $resultUnitary, ?float $resultTotal): void
    {
        $this->resultUnitary = $resultUnitary ? round($resultUnitary, 2) : null;
        $this->resultTotal = $resultTotal ? round($resultTotal, 2) : null;
        $this->recalculateMargin();
        $this->touch();
    }

    /** 
     * Recalcula automaticamente a margem de contribuição (result_cm).
     * Fórmula: (Resultado Unitário / Valor de Venda do Frete) × 100
     */
    private function recalculateMargin(): void
    {
        $this->resultCm = null;

        if ($this->resultUnitary !== null && $this->sellingFreight !== null && $this->sellingFreight > 0) {
            $this->resultCm = round(($this->resultUnitary / $this->sellingFreight) * 100, 2);
        }
    }

    /** Atualiza o status da operação logística. */
    public function updateStatus(string $status): void
    {
        $validStatuses = ['PENDING', 'SCHEDULED', 'IN_PROGRESS', 'DELAYED', 'PARTIALLY_COMPLETED', 'COMPLETED', 'DELETED', 'URGENT'];

        if (!in_array($status, $validStatuses)) {
            throw new DomainException(
                'Status inválido.',
                'O status informado não é válido para operações logísticas.',
                'LOGISTICA_INVALID_STATUS'
            );
        }

        $this->status = $status;
        $this->touch();
    }

    /**
     * Calcula o volume da carga (m³), se todas as dimensões estiverem presentes.
     * NOTA: Este método foi removido pois as propriedades de carga (cargoHeight, cargoWidth, cargoDepth)
     * não existem na classe ProjectLogistcs. Essas propriedades estão na classe ProjectFreight.
     */
    // public function calculateVolume(): ?float
    // {
    //     if ($this->cargoHeight && $this->cargoWidth && $this->cargoDepth) {
    //         return round($this->cargoHeight * $this->cargoWidth * $this->cargoDepth, 3);
    //     }
    //     return null;
    // }

    /** Atualiza a marca temporal de modificação. */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /**
     * Converte o objeto para array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idProject' => $this->idProject,
            'idKit' => $this->idKit,
            'description' => $this->description,
            'sellingFreight' => $this->sellingFreight,
            'markupPercent' => $this->markupPercent,
            'resultUnitary' => $this->resultUnitary,
            'resultTotal' => $this->resultTotal,
            'resultCm' => $this->resultCm,
            'status' => $this->status,
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
