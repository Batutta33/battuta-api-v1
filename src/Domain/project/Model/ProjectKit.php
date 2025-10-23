<?php
namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

final class ProjectKit
{
    // ───────────────────────────────────────────────
    // Constantes de Status (ENUM)
    // ───────────────────────────────────────────────
    
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_SCHEDULED = 'SCHEDULED';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_DELAYED = 'DELAYED';
    public const STATUS_PARTIALLY_COMPLETED = 'PARTIALLY_COMPLETED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_DELETED = 'DELETED';
    public const STATUS_URGENT = 'URGENT';
    
    private const VALID_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_SCHEDULED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_DELAYED,
        self::STATUS_PARTIALLY_COMPLETED,
        self::STATUS_COMPLETED,
        self::STATUS_DELETED,
        self::STATUS_URGENT
    ];

    // ───────────────────────────────────────────────
    // Propriedades
    // ───────────────────────────────────────────────
    
    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var int|null Identificador do projeto associado (FK opcional) */
    private ?int $idProject;
    /** @var int|null Identificador do kit pai (FK opcional para hierarquia) */
    private ?int $idKit;
    /** @var string|null Nome do kit */
    private ?string $name;
    /** @var int|null Quantidade de unidades */
    private ?int $quantity;
    /** @var float|null Custo unitário do item */
    private ?float $cost;
    /** @var float|null Custo extra adicional */
    private ?float $costExtra;
    /** @var float|null Custo total calculado */
    private ?float $costTotal;
    /** @var float|null Valor de venda unitário */
    private ?float $selling;
    /** @var float|null Resultado unitário (lucro/prejuízo unitário) */
    private ?float $resultUnitary;
    /** @var float|null Resultado total (lucro/prejuízo total) */
    private ?float $resultTotal;
    /** @var float|null Margem de contribuição (result_cm) */
    private ?float $resultCm;
    /** @var string|null Status do kit (enum) */
    private ?string $status;
    /** @var string Data/hora de registro da entidade */
    private string $registeredAt;
    /** @var string|null Data/hora da última atualização */
    private ?string $updatedAt;

    /**
     * Construtor privado — uso restrito a fábricas e reidratação.
     */
    private function __construct(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $name,
        ?int $quantity,
        ?float $cost,
        ?float $costExtra,
        ?float $costTotal,
        ?float $selling,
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
        $this->name = $name;
        $this->quantity = $quantity;
        $this->cost = $cost;
        $this->costExtra = $costExtra;
        $this->costTotal = $costTotal;
        $this->selling = $selling;
        $this->resultUnitary = $resultUnitary;
        $this->resultTotal = $resultTotal;
        $this->resultCm = $resultCm;
        $this->status = $status;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Fábrica de criação de um novo Kit de Projeto.
     * 
     * Calcula automaticamente costTotal, resultUnitary, resultTotal e resultCm (margem de contribuição).
     *
     * @throws DomainException Caso alguma regra de domínio seja violada.
     */
    public static function create(
        ?int $idProject,
        ?int $idKit,
        ?string $name,
        ?int $quantity,
        ?float $cost,
        ?float $costExtra,
        ?float $selling,
        ?string $status = self::STATUS_PENDING
    ): self {
        // Validações
        if ($idProject !== null && $idProject <= 0) {
            throw new DomainException(
                'ID do projeto deve ser positivo.',
                'Valor informado para o projeto foi zero ou negativo.',
                'KIT_INVALID_PROJECT_ID'
            );
        }
        if ($idKit !== null && $idKit <= 0) {
            throw new DomainException(
                'ID do kit pai deve ser positivo.',
                'Valor informado para o kit pai foi zero ou negativo.',
                'KIT_INVALID_KIT_ID'
            );
        }
        if ($name !== null && empty(trim($name))) {
            throw new DomainException(
                'Nome do kit não pode ser vazio.',
                'O nome do kit está vazio.',
                'KIT_NAME_EMPTY'
            );
        }
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser positiva.',
                'A quantidade informada é zero ou negativa.',
                'KIT_INVALID_QUANTITY'
            );
        }
        if ($cost !== null && $cost < 0) {
            throw new DomainException(
                'Custo deve ser não negativo.',
                'O custo do kit foi informado como negativo.',
                'KIT_INVALID_COST'
            );
        }
        if ($costExtra !== null && $costExtra < 0) {
            throw new DomainException(
                'Custo extra deve ser não negativo.',
                'O custo extra foi informado como negativo.',
                'KIT_INVALID_COST_EXTRA'
            );
        }
        if ($selling !== null && $selling < 0) {
            throw new DomainException(
                'Valor de venda deve ser não negativo.',
                'O valor de venda foi informado como negativo.',
                'KIT_INVALID_SELLING'
            );
        }
        
        self::validateStatus($status);

        $now = date('Y-m-d H:i:s');

        // Criar instância com valores nulos para cálculos automáticos
        $instance = new self(
            null,
            $idProject,
            $idKit,
            $name ? trim($name) : null,
            $quantity,
            $cost ? round($cost, 2) : null,
            $costExtra ? round($costExtra, 2) : null,
            null, // costTotal será calculado
            $selling ? round($selling, 2) : null,
            null, // resultUnitary será calculado
            null, // resultTotal será calculado
            null, // resultCm será calculado
            $status,
            $now,
            null
        );

        // Recalcular automaticamente
        $instance->recalculate();
        $instance->recalculateMargin();

        return $instance;
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     * Usado por repositórios ao reconstruir o agregado.
     */
    public static function rehydrate(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $name,
        ?int $quantity,
        ?float $cost,
        ?float $costExtra,
        ?float $costTotal,
        ?float $selling,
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
            $name,
            $quantity,
            $cost,
            $costExtra,
            $costTotal,
            $selling,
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

    public function id(): ?int { return $this->id; }
    public function idProject(): ?int { return $this->idProject; }
    public function idKit(): ?int { return $this->idKit; }
    public function name(): ?string { return $this->name; }
    public function quantity(): ?int { return $this->quantity; }
    public function cost(): ?float { return $this->cost; }
    public function costExtra(): ?float { return $this->costExtra; }
    public function costTotal(): ?float { return $this->costTotal; }
    public function selling(): ?float { return $this->selling; }
    public function resultUnitary(): ?float { return $this->resultUnitary; }
    public function resultTotal(): ?float { return $this->resultTotal; }
    public function resultCm(): ?float { return $this->resultCm; }
    public function status(): ?string { return $this->status; }
    public function registeredAt(): string { return $this->registeredAt; }
    public function updatedAt(): ?string { return $this->updatedAt; }

    // ───────────────────────────────────────────────
    // Comportamentos (mutações controladas)
    // ───────────────────────────────────────────────

    /** Atualiza o nome do kit. */
    public function updateName(?string $name): void
    {
        if ($name !== null && empty(trim($name))) {
            throw new DomainException(
                'Nome do kit não pode ser vazio.',
                'O nome do kit está vazio.',
                'KIT_NAME_EMPTY'
            );
        }

        $this->name = $name ? trim($name) : null;
        $this->touch();
    }

    /** Atualiza a quantidade e recalcula os totais derivados. */
    public function updateQuantity(?int $quantity): void
    {
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser positiva.',
                'A quantidade informada é zero ou negativa.',
                'KIT_INVALID_QUANTITY'
            );
        }

        $this->quantity = $quantity;
        $this->recalculate();
        $this->recalculateMargin();
        $this->touch();
    }

    /** Atualiza o custo e recalcula os totais. */
    public function updateCost(?float $cost): void
    {
        if ($cost !== null && $cost < 0) {
            throw new DomainException(
                'Custo deve ser não negativo.',
                'O custo informado é negativo.',
                'KIT_INVALID_COST'
            );
        }

        $this->cost = $cost ? round($cost, 2) : null;
        $this->recalculate();
        $this->recalculateMargin();
        $this->touch();
    }

    /** Atualiza o custo extra e recalcula os totais. */
    public function updateCostExtra(?float $costExtra): void
    {
        if ($costExtra !== null && $costExtra < 0) {
            throw new DomainException(
                'Custo extra deve ser não negativo.',
                'O custo extra informado é negativo.',
                'KIT_INVALID_COST_EXTRA'
            );
        }

        $this->costExtra = $costExtra ? round($costExtra, 2) : null;
        $this->recalculate();
        $this->recalculateMargin();
        $this->touch();
    }

    /** Atualiza o valor de venda e recalcula os totais. */
    public function updateSelling(?float $selling): void
    {
        if ($selling !== null && $selling < 0) {
            throw new DomainException(
                'Valor de venda deve ser não negativo.',
                'O valor de venda foi informado como negativo.',
                'KIT_INVALID_SELLING'
            );
        }

        $this->selling = $selling ? round($selling, 2) : null;
        $this->recalculate();
        $this->recalculateMargin();
        $this->touch();
    }

    /** Atualiza o status do kit. */
    public function updateStatus(?string $status): void
    {
        self::validateStatus($status);
        $this->status = $status;
        $this->touch();
    }

    // ───────────────────────────────────────────────
    // Formatações
    // ───────────────────────────────────────────────

    public function formattedCost(): string { 
        return $this->cost ? number_format($this->cost, 2, ',', '.') : '0,00'; 
    }
    public function formattedCostExtra(): string { 
        return $this->costExtra ? number_format($this->costExtra, 2, ',', '.') : '0,00'; 
    }
    public function formattedCostTotal(): string { 
        return $this->costTotal ? number_format($this->costTotal, 2, ',', '.') : '0,00'; 
    }
    public function formattedSelling(): string { 
        return $this->selling ? number_format($this->selling, 2, ',', '.') : '0,00'; 
    }
    public function formattedResultUnitary(): string { 
        return $this->resultUnitary ? number_format($this->resultUnitary, 2, ',', '.') : '0,00'; 
    }
    public function formattedResultTotal(): string { 
        return $this->resultTotal ? number_format($this->resultTotal, 2, ',', '.') : '0,00'; 
    }
    public function formattedResultCm(): string { 
        return $this->resultCm ? number_format($this->resultCm, 2, ',', '.') . '%' : '0,00%'; 
    }

    // ───────────────────────────────────────────────
    // Internos
    // ───────────────────────────────────────────────

    /**
     * Recalcula os valores derivados (totais e resultados).
     * 
     * Inclui cálculo automático de costTotal, resultUnitary e resultTotal.
     */
    private function recalculate(): void
    {
        if ($this->quantity !== null && $this->cost !== null) {
            $totalCostBase = $this->cost + ($this->costExtra ?? 0);
            $this->costTotal = round($totalCostBase * $this->quantity, 2);
            
            if ($this->selling !== null) {
                $this->resultUnitary = round($this->selling - $totalCostBase, 2);
                $sellingTotal = round($this->selling * $this->quantity, 2);
                $this->resultTotal = round($sellingTotal - $this->costTotal, 2);
            }
        }
    }

    /**
     * Recalcula a margem de contribuição automaticamente.
     * 
     * A margem de contribuição é calculada como: (resultUnitary / totalCostBase) * 100
     * onde totalCostBase = cost + costExtra
     */
    private function recalculateMargin(): void
    {
        if ($this->resultUnitary !== null && $this->cost !== null) {
            $totalCostBase = $this->cost + ($this->costExtra ?? 0);
            
            if ($totalCostBase > 0) {
                $this->resultCm = round(($this->resultUnitary / $totalCostBase) * 100, 2);
            } else {
                $this->resultCm = null;
            }
        } else {
            $this->resultCm = null;
        }
    }

    /**
     * Atualiza o timestamp de modificação.
     */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /**
     * Valida se o status informado é válido.
     */
    private static function validateStatus(?string $status): void
    {
        if ($status !== null && !in_array($status, self::VALID_STATUSES, true)) {
            throw new DomainException(
                'Status inválido.',
                'O status informado não é válido: ' . $status,
                'KIT_INVALID_STATUS'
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
            'idProject' => $this->idProject,
            'idKit' => $this->idKit,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'cost' => $this->cost,
            'costExtra' => $this->costExtra,
            'costTotal' => $this->costTotal,
            'selling' => $this->selling,
            'resultUnitary' => $this->resultUnitary,
            'resultTotal' => $this->resultTotal,
            'resultCm' => $this->resultCm,
            'status' => $this->status,
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
