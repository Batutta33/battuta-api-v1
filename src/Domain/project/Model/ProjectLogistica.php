<?php
namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class ProjectLogistica
{
    /** Identidade técnica (auto-incremento). */
    private ?int $id;
    /** FK para o projeto principal. */
    private ?int $idProject;
    /** FK opcional associada ao kit do projeto. */
    private ?int $idKit;
    /** Descrição da logística. */
    private ?string $description;
    /** Cidade de origem. */
    private ?string $originCity;
    /** Estado de origem. */
    private ?string $originState;
    /** Cidade de destino. */
    private ?string $destinationCity;
    /** Estado de destino. */
    private ?string $destinationState;
    /** Descrição da carga. */
    private ?string $cargoDescription;
    /** Altura da carga. */
    private ?float $cargoHeight;
    /** Largura da carga. */
    private ?float $cargoWidth;
    /** Profundidade da carga. */
    private ?float $cargoDepth;
    /** Peso da carga. */
    private ?float $cargoWeight;
    /** Custo do frete. */
    private ?float $costFreight;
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
        ?string $originCity,
        ?string $originState,
        ?string $destinationCity,
        ?string $destinationState,
        ?string $cargoDescription,
        ?float $cargoHeight,
        ?float $cargoWidth,
        ?float $cargoDepth,
        ?float $cargoWeight,
        ?float $costFreight,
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
        $this->originCity = $originCity;
        $this->originState = $originState;
        $this->destinationCity = $destinationCity;
        $this->destinationState = $destinationState;
        $this->cargoDescription = $cargoDescription;
        $this->cargoHeight = $cargoHeight;
        $this->cargoWidth = $cargoWidth;
        $this->cargoDepth = $cargoDepth;
        $this->cargoWeight = $cargoWeight;
        $this->costFreight = $costFreight;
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
        ?string $originCity,
        ?string $originState,
        ?string $destinationCity,
        ?string $destinationState,
        ?string $cargoDescription,
        ?float $cargoHeight,
        ?float $cargoWidth,
        ?float $cargoDepth,
        ?float $cargoWeight,
        ?float $costFreight,
        ?float $sellingFreight,
        ?float $markupPercent,
        ?float $resultUnitary,
        ?float $resultTotal,
        ?float $resultCm,
        string $status = 'PENDING'
    ): self {
        if ($cargoHeight !== null && $cargoHeight <= 0) {
            throw new DomainException(
                'Altura da carga deve ser positiva.',
                'O valor informado para a altura da carga está zero ou negativo.',
                'LOGISTICA_INVALID_HEIGHT'
            );
        }
        if ($cargoWidth !== null && $cargoWidth <= 0) {
            throw new DomainException(
                'Largura da carga deve ser positiva.',
                'O valor informado para a largura da carga está zero ou negativo.',
                'LOGISTICA_INVALID_WIDTH'
            );
        }
        if ($cargoDepth !== null && $cargoDepth <= 0) {
            throw new DomainException(
                'Profundidade da carga deve ser positiva.',
                'O valor informado para a profundidade da carga está zero ou negativo.',
                'LOGISTICA_INVALID_DEPTH'
            );
        }
        if ($cargoWeight !== null && $cargoWeight <= 0) {
            throw new DomainException(
                'Peso da carga deve ser positivo.',
                'O valor informado para o peso da carga está zero ou negativo.',
                'LOGISTICA_INVALID_WEIGHT'
            );
        }

        $instance = new self(
            null,
            $idProject,
            $idKit,
            $description,
            $originCity,
            $originState,
            $destinationCity,
            $destinationState,
            $cargoDescription,
            $cargoHeight,
            $cargoWidth,
            $cargoDepth,
            $cargoWeight,
            $costFreight,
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
        ?string $originCity,
        ?string $originState,
        ?string $destinationCity,
        ?string $destinationState,
        ?string $cargoDescription,
        ?float $cargoHeight,
        ?float $cargoWidth,
        ?float $cargoDepth,
        ?float $cargoWeight,
        ?float $costFreight,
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
            $originCity,
            $originState,
            $destinationCity,
            $destinationState,
            $cargoDescription,
            $cargoHeight,
            $cargoWidth,
            $cargoDepth,
            $cargoWeight,
            $costFreight,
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
    public function id(): ?int { return $this->id; }
    public function idProject(): ?int { return $this->idProject; }
    public function idKit(): ?int { return $this->idKit; }
    public function description(): ?string { return $this->description; }
    public function originCity(): ?string { return $this->originCity; }
    public function originState(): ?string { return $this->originState; }
    public function destinationCity(): ?string { return $this->destinationCity; }
    public function destinationState(): ?string { return $this->destinationState; }
    public function cargoDescription(): ?string { return $this->cargoDescription; }
    public function cargoHeight(): ?float { return $this->cargoHeight; }
    public function cargoWidth(): ?float { return $this->cargoWidth; }
    public function cargoDepth(): ?float { return $this->cargoDepth; }
    public function cargoWeight(): ?float { return $this->cargoWeight; }
    public function costFreight(): ?float { return $this->costFreight; }
    public function sellingFreight(): ?float { return $this->sellingFreight; }
    public function markupPercent(): ?float { return $this->markupPercent; }
    public function resultUnitary(): ?float { return $this->resultUnitary; }
    public function resultTotal(): ?float { return $this->resultTotal; }
    public function resultCm(): ?float { return $this->resultCm; }
    public function status(): string { return $this->status; }
    public function registeredAt(): string { return $this->registeredAt; }
    public function updatedAt(): ?string { return $this->updatedAt; }

    // ===============================
    // Comportamentos (operações do domínio)
    // ===============================

    /** Atualiza a descrição logística. */
    public function updateDescription(?string $description): void
    {
        $this->description = $description;
        $this->touch();
    }

    /** Atualiza os dados de origem da carga. */
    public function updateOrigin(?string $city, ?string $state): void
    {
        $this->originCity = $city;
        $this->originState = $state;
        $this->touch();
    }

    /** Atualiza os dados de destino da carga. */
    public function updateDestination(?string $city, ?string $state): void
    {
        $this->destinationCity = $city;
        $this->destinationState = $state;
        $this->touch();
    }

    /** Atualiza as dimensões físicas e peso da carga. */
    public function updateCargoDimensions(?float $height, ?float $width, ?float $depth, ?float $weight): void
    {
        if ($height !== null && $height <= 0)
            throw new DomainException(
                'Altura da carga deve ser positiva.',
                'O valor informado para a altura da carga está zero ou negativo.',
                'LOGISTICA_INVALID_HEIGHT'
            );
        if ($width !== null && $width <= 0)
            throw new DomainException(
                'Largura da carga deve ser positiva.',
                'O valor informado para a largura da carga está zero ou negativo.',
                'LOGISTICA_INVALID_WIDTH'
            );
        if ($depth !== null && $depth <= 0)
            throw new DomainException(
                'Profundidade da carga deve ser positiva.',
                'O valor informado para a profundidade da carga está zero ou negativo.',
                'LOGISTICA_INVALID_DEPTH'
            );
        if ($weight !== null && $weight <= 0)
            throw new DomainException(
                'Peso da carga deve ser positivo.',
                'O valor informado para o peso da carga está zero ou negativo.',
                'LOGISTICA_INVALID_WEIGHT'
            );

        $this->cargoHeight = $height;
        $this->cargoWidth = $width;
        $this->cargoDepth = $depth;
        $this->cargoWeight = $weight;
        $this->touch();
    }

    /** Atualiza a descrição da carga. */
    public function updateCargoDescription(?string $cargoDescription): void
    {
        $this->cargoDescription = $cargoDescription;
        $this->touch();
    }

    /** Atualiza os custos de frete e recalcula resultados. */
    public function updateFreightCosts(?float $costFreight, ?float $sellingFreight): void
    {
        if ($costFreight !== null && $costFreight < 0) {
            throw new DomainException(
                'Custo do frete não pode ser negativo.',
                'O valor informado para o custo do frete é inválido.',
                'LOGISTICA_INVALID_COST_FREIGHT'
            );
        }
        if ($sellingFreight !== null && $sellingFreight < 0) {
            throw new DomainException(
                'Valor de venda do frete não pode ser negativo.',
                'O valor informado para a venda do frete é inválido.',
                'LOGISTICA_INVALID_SELLING_FREIGHT'
            );
        }

        $this->costFreight = $costFreight;
        $this->sellingFreight = $sellingFreight;
        
        // Recalcula resultado unitário se ambos os valores estão presentes
        if ($this->costFreight !== null && $this->sellingFreight !== null) {
            $this->resultUnitary = round($this->sellingFreight - $this->costFreight, 2);
        }
        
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
     * Fórmula: (Resultado Unitário / Custo do Frete) × 100
     */
    private function recalculateMargin(): void
    {
        $this->resultCm = null;
        
        if ($this->resultUnitary !== null && $this->costFreight !== null && $this->costFreight > 0) {
            $this->resultCm = round(($this->resultUnitary / $this->costFreight) * 100, 2);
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
     */
    public function calculateVolume(): ?float
    {
        if ($this->cargoHeight && $this->cargoWidth && $this->cargoDepth) {
            return round($this->cargoHeight * $this->cargoWidth * $this->cargoDepth, 3);
        }
        return null;
    }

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
            'originCity' => $this->originCity,
            'originState' => $this->originState,
            'destinationCity' => $this->destinationCity,
            'destinationState' => $this->destinationState,
            'cargoDescription' => $this->cargoDescription,
            'cargoHeight' => $this->cargoHeight,
            'cargoWidth' => $this->cargoWidth,
            'cargoDepth' => $this->cargoDepth,
            'cargoWeight' => $this->cargoWeight,
            'costFreight' => $this->costFreight,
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
