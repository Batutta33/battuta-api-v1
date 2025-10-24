<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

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
    // ───────────────────────────────────────────────
    // Constantes de Status (ENUM)
    // ───────────────────────────────────────────────

    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_URGENT = 'urgent';

    private const VALID_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_URGENT
    ];

    // ───────────────────────────────────────────────
    // Propriedades
    // ───────────────────────────────────────────────

    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var int|null Identificador do projeto associado (FK opcional) */
    private ?int $idProject;
    /** @var int|null Identificador do kit associado (FK opcional) */
    private ?int $idKit;
    /** @var string|null Descrição textual do item de handling */
    private ?string $description;
    /** @var int|null Quantidade de unidades ou horas aplicadas */
    private ?int $quantity;
    /** @var float|null Custo de mão de obra associado ao item */
    private ?float $costLabour;
    /** @var float|null Custo unitário do item (materiais, insumos, etc.) */
    private ?float $costUnitary;
    /** @var float|null Custo extra adicional */
    private ?float $costExtra;
    /** @var float|null Custo total calculado */
    private ?float $costTotal;
    /** @var float|null Valor de venda unitário */
    private ?float $sellingUnitary;
    /** @var float|null Valor total de venda */
    private ?float $sellingTotal;
    /** @var float|null Resultado unitário (lucro/prejuízo unitário) */
    private ?float $resultUnitary;
    /** @var float|null Resultado total (lucro/prejuízo total) */
    private ?float $resultTotal;
    /** @var float|null Margem de contribuição (result_cm) */
    private ?float $resultCm;
    /** @var string Status do handling (enum) */
    private string $status;
    /** @var string Data/hora de registro da entidade */
    private string $registeredAt;
    /** @var string|null Data/hora da última atualização */
    private ?string $updatedAt;

    /**
     * Construtor privado.
     * Use os métodos de fábrica (`create` / `rehydrate`) para instanciar.
     */
    private function __construct(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $description,
        ?int $quantity,
        ?float $costLabour,
        ?float $costUnitary,
        ?float $costExtra,
        ?float $costTotal,
        ?float $sellingUnitary,
        ?float $sellingTotal,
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
        $this->quantity = $quantity;
        $this->costLabour = $costLabour;
        $this->costUnitary = $costUnitary;
        $this->costExtra = $costExtra;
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
     * - costTotal = (costUnitary + costLabour + costExtra) * quantity
     * - sellingTotal = sellingUnitary * quantity
     * - resultUnitary = sellingUnitary - (costUnitary + costLabour + costExtra)
     * - resultTotal = sellingTotal - costTotal
     * - resultCm = margem de contribuição calculada
     *
     * @throws DomainException Se alguma invariante for violada
     */
    public static function create(
        ?int $idProject = null,
        ?int $idKit = null,
        ?string $description = null,
        ?int $quantity = null,
        ?float $costLabour = null,
        ?float $costUnitary = null,
        ?float $costExtra = null,
        ?float $sellingUnitary = null,
        string $status = self::STATUS_PENDING
    ): self {
        // Validações
        if ($idProject !== null && $idProject <= 0) {
            throw new DomainException(
                'ID do projeto deve ser positivo.',
                'O valor de id do projeto está zero ou negativo.',
                'MANUSEIO_INVALID_PROJECT_ID'
            );
        }
        if ($idKit !== null && $idKit <= 0) {
            throw new DomainException(
                'ID do kit deve ser positivo.',
                'O valor de id do kit está zero ou negativo.',
                'MANUSEIO_INVALID_KIT_ID'
            );
        }
        if ($description !== null && empty(trim($description))) {
            throw new DomainException(
                'Descrição não pode ser vazia.',
                'A descrição informada é vazia.',
                'MANUSEIO_DESCRIPTION_EMPTY'
            );
        }
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser positiva.',
                'A quantidade informada é zero ou negativa.',
                'MANUSEIO_INVALID_QUANTITY'
            );
        }
        if ($costLabour !== null && $costLabour < 0) {
            throw new DomainException(
                'Custo de mão de obra deve ser não negativo.',
                'O custo de mão de obra informado é negativo.',
                'MANUSEIO_INVALID_LABOUR_COST'
            );
        }
        if ($costUnitary !== null && $costUnitary < 0) {
            throw new DomainException(
                'Custo unitário deve ser não negativo.',
                'O custo unitário informado é negativo.',
                'MANUSEIO_INVALID_UNITARY_COST'
            );
        }
        if ($costExtra !== null && $costExtra < 0) {
            throw new DomainException(
                'Custo extra deve ser não negativo.',
                'O custo extra informado é negativo.',
                'MANUSEIO_INVALID_EXTRA_COST'
            );
        }
        if ($sellingUnitary !== null && $sellingUnitary < 0) {
            throw new DomainException(
                'Valor de venda unitário deve ser não negativo.',
                'O valor de venda unitário foi informado como negativo.',
                'MANUSEIO_INVALID_SELLING_UNITARY'
            );
        }

        self::validateStatus($status);

        $now = date('Y-m-d H:i:s');

        // Cálculos automáticos (apenas se todos os valores necessários estiverem presentes)
        $costTotal = null;
        $sellingTotal = null;
        $resultUnitary = null;
        $resultTotal = null;

        if ($quantity !== null && $costUnitary !== null && $costLabour !== null) {
            $totalCostBase = $costUnitary + $costLabour + ($costExtra ?? 0);
            $costTotal = round($totalCostBase * $quantity, 2);

            if ($sellingUnitary !== null) {
                $sellingTotal = round($sellingUnitary * $quantity, 2);
                $resultUnitary = round($sellingUnitary - $totalCostBase, 2);
                $resultTotal = round($sellingTotal - $costTotal, 2);
            }
        }

        $instance = new self(
            null,
            $idProject,
            $idKit,
            $description ? trim($description) : null,
            $quantity,
            $costLabour ? round($costLabour, 2) : null,
            $costUnitary ? round($costUnitary, 2) : null,
            $costExtra ? round($costExtra, 2) : null,
            $costTotal,
            $sellingUnitary ? round($sellingUnitary, 2) : null,
            $sellingTotal,
            $resultUnitary,
            $resultTotal,
            null, // resultCm será calculado automaticamente
            $status,
            $now,
            null
        );

        // Calcula automaticamente a margem de contribuição
        $instance->recalculateMargin();

        return $instance;
    }

    /**
     * Reidrata a entidade a partir de dados persistidos.
     * Usado para reconstrução em repositórios, sem validação de domínio.
     */
    public static function rehydrate(
        ?int $id,
        ?int $idProject,
        ?int $idKit,
        ?string $description,
        ?int $quantity,
        ?float $costLabour,
        ?float $costUnitary,
        ?float $costExtra,
        ?float $costTotal,
        ?float $sellingUnitary,
        ?float $sellingTotal,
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
            $quantity,
            $costLabour,
            $costUnitary,
            $costExtra,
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

    // ───────────────────────────────────────────────
    // Getters
    // ───────────────────────────────────────────────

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
    public function quantity(): ?int
    {
        return $this->quantity;
    }
    public function costLabour(): ?float
    {
        return $this->costLabour;
    }
    public function costUnitary(): ?float
    {
        return $this->costUnitary;
    }
    public function costExtra(): ?float
    {
        return $this->costExtra;
    }
    public function costTotal(): ?float
    {
        return $this->costTotal;
    }
    public function sellingUnitary(): ?float
    {
        return $this->sellingUnitary;
    }
    public function sellingTotal(): ?float
    {
        return $this->sellingTotal;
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

    // ───────────────────────────────────────────────
    // Validação de Status
    // ───────────────────────────────────────────────

    /**
     * Valida se o status é válido.
     * 
     * @throws DomainException Se o status for inválido
     */
    private static function validateStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new DomainException(
                'Status inválido.',
                'O status informado não é válido: ' . $status,
                'MANUSEIO_INVALID_STATUS'
            );
        }
    }

    // ───────────────────────────────────────────────
    // Comportamentos (mutações controladas)
    // ───────────────────────────────────────────────

    /** Atualiza a descrição textual do item. */
    public function updateDescription(?string $description): void
    {
        if ($description !== null && empty(trim($description))) {
            throw new DomainException(
                'Descrição não pode ser vazia.',
                'A descrição informada é vazia.',
                'MANUSEIO_DESCRIPTION_EMPTY'
            );
        }

        $this->description = $description ? trim($description) : null;
        $this->touch();
    }

    /** Atualiza a quantidade e recalcula os totais derivados. */
    public function updateQuantity(?int $quantity): void
    {
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser positiva.',
                'A quantidade informada é zero ou negativa.',
                'MANUSEIO_INVALID_QUANTITY'
            );
        }

        $this->quantity = $quantity;
        $this->recalculate();
        $this->touch();
    }

    /** Atualiza o custo de mão de obra e recalcula os totais. */
    public function updateCostLabour(?float $costLabour): void
    {
        if ($costLabour !== null && $costLabour < 0) {
            throw new DomainException(
                'Custo de mão de obra deve ser não negativo.',
                'O custo de mão de obra informado é negativo.',
                'MANUSEIO_INVALID_LABOUR_COST'
            );
        }

        $this->costLabour = $costLabour ? round($costLabour, 2) : null;
        $this->recalculate();
        $this->touch();
    }

    /** Atualiza o custo unitário e recalcula os totais. */
    public function updateCostUnitary(?float $costUnitary): void
    {
        if ($costUnitary !== null && $costUnitary < 0) {
            throw new DomainException(
                'Custo unitário deve ser não negativo.',
                'O custo unitário informado é negativo.',
                'MANUSEIO_INVALID_UNITARY_COST'
            );
        }

        $this->costUnitary = $costUnitary ? round($costUnitary, 2) : null;
        $this->recalculate();
        $this->touch();
    }

    /** Atualiza o custo extra e recalcula os totais. */
    public function updateCostExtra(?float $costExtra): void
    {
        if ($costExtra !== null && $costExtra < 0) {
            throw new DomainException(
                'Custo extra deve ser não negativo.',
                'O custo extra informado é negativo.',
                'MANUSEIO_INVALID_EXTRA_COST'
            );
        }

        $this->costExtra = $costExtra ? round($costExtra, 2) : null;
        $this->recalculate();
        $this->touch();
    }

    /** Atualiza o valor de venda unitário e recalcula os totais. */
    public function updateSellingUnitary(?float $sellingUnitary): void
    {
        if ($sellingUnitary !== null && $sellingUnitary < 0) {
            throw new DomainException(
                'Valor de venda unitário deve ser não negativo.',
                'O valor de venda unitário foi informado como negativo.',
                'MANUSEIO_INVALID_SELLING_UNITARY'
            );
        }

        $this->sellingUnitary = $sellingUnitary ? round($sellingUnitary, 2) : null;
        $this->recalculate();
        $this->touch();
    }

    /** Atualiza o status do handling. */
    public function updateStatus(string $status): void
    {
        self::validateStatus($status);

        $this->status = $status;
        $this->touch();
    }

    // ───────────────────────────────────────────────
    // Formatações
    // ───────────────────────────────────────────────

    public function formattedCostLabour(): string
    {
        return $this->costLabour ? number_format($this->costLabour, 2, ',', '.') : '0,00';
    }
    public function formattedCostUnitary(): string
    {
        return $this->costUnitary ? number_format($this->costUnitary, 2, ',', '.') : '0,00';
    }
    public function formattedCostExtra(): string
    {
        return $this->costExtra ? number_format($this->costExtra, 2, ',', '.') : '0,00';
    }
    public function formattedCostTotal(): string
    {
        return $this->costTotal ? number_format($this->costTotal, 2, ',', '.') : '0,00';
    }
    public function formattedSellingUnitary(): string
    {
        return $this->sellingUnitary ? number_format($this->sellingUnitary, 2, ',', '.') : '0,00';
    }
    public function formattedSellingTotal(): string
    {
        return $this->sellingTotal ? number_format($this->sellingTotal, 2, ',', '.') : '0,00';
    }
    public function formattedResultUnitary(): string
    {
        return $this->resultUnitary ? number_format($this->resultUnitary, 2, ',', '.') : '0,00';
    }
    public function formattedResultTotal(): string
    {
        return $this->resultTotal ? number_format($this->resultTotal, 2, ',', '.') : '0,00';
    }
    public function formattedResultCm(): string
    {
        return $this->resultCm ? number_format($this->resultCm, 2, ',', '.') . '%' : '0,00%';
    }

    // ───────────────────────────────────────────────
    // Internos
    // ───────────────────────────────────────────────

    /**
     * Recalcula todos os valores derivados com base nos atributos atuais.
     *
     * Mantém consistência interna do agregado.
     * Inclui cálculo da margem de contribuição (result_cm).
     */
    private function recalculate(): void
    {
        // Reset dos valores calculados
        $this->costTotal = null;
        $this->sellingTotal = null;
        $this->resultUnitary = null;
        $this->resultTotal = null;
        $this->resultCm = null;

        // Só calcula se tiver os valores mínimos necessários
        if ($this->quantity !== null && $this->costUnitary !== null && $this->costLabour !== null) {
            $totalCostBase = $this->costUnitary + $this->costLabour + ($this->costExtra ?? 0);
            $this->costTotal = round($totalCostBase * $this->quantity, 2);

            if ($this->sellingUnitary !== null) {
                $this->sellingTotal = round($this->sellingUnitary * $this->quantity, 2);
                $this->resultUnitary = round($this->sellingUnitary - $totalCostBase, 2);
                $this->resultTotal = round($this->sellingTotal - $this->costTotal, 2);
            }
        }

        // Recalcula automaticamente a margem de contribuição
        $this->recalculateMargin();
    }

    /**
     * Recalcula a margem de contribuição automaticamente.
     * 
     * A margem de contribuição é calculada como: (resultUnitary / totalCostBase) * 100
     * onde totalCostBase = costUnitary + costLabour + costExtra
     * Representa o percentual de margem sobre o custo total base.
     */
    private function recalculateMargin(): void
    {
        $this->resultCm = null;

        if (
            $this->resultUnitary !== null &&
            $this->costUnitary !== null &&
            $this->costLabour !== null
        ) {

            $totalCostBase = $this->costUnitary + $this->costLabour + ($this->costExtra ?? 0);

            if ($totalCostBase > 0) {
                $this->resultCm = round(($this->resultUnitary / $totalCostBase) * 100, 2);
            }
        }
    }

    /** Atualiza a marcação de tempo de última modificação. */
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
            'quantity' => $this->quantity,
            'costLabour' => $this->costLabour,
            'costUnitary' => $this->costUnitary,
            'costExtra' => $this->costExtra,
            'costTotal' => $this->costTotal,
            'sellingUnitary' => $this->sellingUnitary,
            'sellingTotal' => $this->sellingTotal,
            'resultUnitary' => $this->resultUnitary,
            'resultTotal' => $this->resultTotal,
            'resultCm' => $this->resultCm,
            'status' => $this->status,
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
