<?php
namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

/**
 * Aggregate Root: ProjectRevenda
 *
 * Representa uma revenda vinculada a um projeto no domínio de "Projetos".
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
 *   Tabela: project_revenda
 *   Campos:
 *     id, id_project, quantity,
 *     cost_unitary, cost_total,
 *     setting_unitary, setting_total,
 *     result_unitary, result_total,
 *     registered_at, updated_at
 */
final class ProjectRevenda
{
    // Constantes para os valores válidos do enum status
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';
    public const STATUS_DELETED = 'DELETED';
    public const STATUS_URGENT = 'URGENT';

    /** Array com todos os status válidos */
    private const VALID_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_DELETED,
        self::STATUS_URGENT
    ];

    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var int Identificador do projeto associado (FK obrigatória) */
    private int $idProject;
    /** @var int|null Identificador do kit associado (FK opcional) */
    private ?int $idKit;
    /** @var int|null Quantidade de itens vendidos ou configurados */
    private ?int $quantity;
    /** @var int|null Quantidade extra de itens */
    private ?int $quantityExtra;
    /** @var float|null Custo unitário (valor de aquisição) */
    private ?float $costUnitary;
    /** @var float|null Custo de frete de entrada */
    private ?float $costFreightIn;
    /** @var float|null Percentual de frete de entrada */
    private ?float $costFreightInPercent;
    /** @var float|null Impostos sobre custo */
    private ?float $costTaxes;
    /** @var float|null Custos extras */
    private ?float $costExtra;
    /** @var float|null Custo total calculado automaticamente */
    private ?float $costTotal;
    /** @var float|null Valor unitário de venda */
    private ?float $sellingUnitary;
    /** @var float|null Frete de saída */
    private ?float $sellingFreightOut;
    /** @var float|null Percentual de frete de saída */
    private ?float $sellingFreightOutPercent;
    /** @var float|null Impostos sobre venda */
    private ?float $sellingTaxes;
    /** @var float|null Valor total de venda */
    private ?float $sellingTotal;
    /** @var float|null Resultado unitário (diferença entre venda e custo) */
    private ?float $resultUnitary;
    /** @var float|null Resultado total (diferença total entre venda e custo) */
    private ?float $resultTotal;
    /** @var float|null Margem de contribuição (result_cm) */
    private ?float $resultCm;
    /** @var string|null Status da revenda */
    private ?string $status;
    /** @var string Data e hora de registro inicial */
    private string $registeredAt;
    /** @var string|null Data e hora da última atualização */
    private ?string $updatedAt;

    /**
     * Construtor privado.
     * Utilize o método estático `create()` para criar novas instâncias
     * ou `rehydrate()` para reconstruir a partir de dados persistidos.
     */
    private function __construct(
        ?int $id,
        int $idProject,
        ?int $idKit,
        ?int $quantity,
        ?int $quantityExtra,
        ?float $costUnitary,
        ?float $costFreightIn,
        ?float $costFreightInPercent,
        ?float $costTaxes,
        ?float $costExtra,
        ?float $costTotal,
        ?float $sellingUnitary,
        ?float $sellingFreightOut,
        ?float $sellingFreightOutPercent,
        ?float $sellingTaxes,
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
        $this->quantity = $quantity;
        $this->quantityExtra = $quantityExtra;
        $this->costUnitary = $costUnitary;
        $this->costFreightIn = $costFreightIn;
        $this->costFreightInPercent = $costFreightInPercent;
        $this->costTaxes = $costTaxes;
        $this->costExtra = $costExtra;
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
     * Cria uma nova instância de revenda de projeto.
     * Calcula automaticamente os totais e resultados baseados nos valores fornecidos.
     *
     * @throws DomainException Se algum valor violar as invariantes do domínio
     */
    public static function create(
        int $idProject,
        ?int $idKit = null,
        ?int $quantity = null,
        ?int $quantityExtra = null,
        ?float $costUnitary = null,
        ?float $costFreightIn = null,
        ?float $costFreightInPercent = null,
        ?float $costTaxes = null,
        ?float $costExtra = null,
        ?float $sellingUnitary = null,
        ?float $sellingFreightOut = null,
        ?float $sellingFreightOutPercent = null,
        ?float $sellingTaxes = null,
        ?string $status = self::STATUS_PENDING
    ): self {
        if ($idProject <= 0) {
            throw new DomainException(
                'Projeto obrigatório.',
                'ID do projeto não foi informado ou é inválido.',
                'REVENDA_INVALID_PROJECT_ID'
            );
        }
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser maior que zero',
                'O valor informado para quantidade foi zero ou negativo.',
                'REVENDA_INVALID_QUANTITY'
            );
        }
        if ($quantityExtra !== null && $quantityExtra < 0) {
            throw new DomainException(
                'Quantidade extra deve ser não negativa',
                'O valor informado para quantidade extra foi negativo.',
                'REVENDA_INVALID_QUANTITY_EXTRA'
            );
        }
        if ($costUnitary !== null && $costUnitary < 0) {
            throw new DomainException(
                'Custo unitário deve ser não negativo',
                'O custo unitário informado foi negativo.',
                'REVENDA_INVALID_COST_UNITARY'
            );
        }
        if ($sellingUnitary !== null && $sellingUnitary < 0) {
            throw new DomainException(
                'Valor unitário de venda deve ser não negativo',
                'O valor unitário de venda informado foi negativo.',
                'REVENDA_INVALID_SELLING_UNITARY'
            );
        }

        $now = date('Y-m-d H:i:s');
        
        // Calcula totais automaticamente se os valores necessários estiverem disponíveis
        $costTotal = null;
        $sellingTotal = null;
        $resultUnitary = null;
        $resultTotal = null;
        
        if ($costUnitary !== null && $quantity !== null) {
            $costTotal = round($costUnitary * $quantity, 2);
        }
        
        if ($sellingUnitary !== null && $quantity !== null) {
            $sellingTotal = round($sellingUnitary * $quantity, 2);
        }
        
        if ($sellingUnitary !== null && $costUnitary !== null) {
            $resultUnitary = round($sellingUnitary - $costUnitary, 2);
        }
        
        if ($sellingTotal !== null && $costTotal !== null) {
            $resultTotal = round($sellingTotal - $costTotal, 2);
        }

        $instance = new self(
            null,
            $idProject,
            $idKit,
            $quantity,
            $quantityExtra,
            $costUnitary,
            $costFreightIn,
            $costFreightInPercent,
            $costTaxes,
            $costExtra,
            $costTotal,
            $sellingUnitary,
            $sellingFreightOut,
            $sellingFreightOutPercent,
            $sellingTaxes,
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
     * Usado quando a entidade é reconstruída a partir de repositórios,
     * sem aplicar regras de criação.
     */
    public static function rehydrate(
        ?int $id,
        int $idProject,
        ?int $idKit = null,
        ?int $quantity = null,
        ?int $quantityExtra = null,
        ?float $costUnitary = null,
        ?float $costFreightIn = null,
        ?float $costFreightInPercent = null,
        ?float $costTaxes = null,
        ?float $costExtra = null,
        ?float $costTotal = null,
        ?float $sellingUnitary = null,
        ?float $sellingFreightOut = null,
        ?float $sellingFreightOutPercent = null,
        ?float $sellingTaxes = null,
        ?float $sellingTotal = null,
        ?float $resultUnitary = null,
        ?float $resultTotal = null,
        ?float $resultCm = null,
        ?string $status = null,
        string $registeredAt,
        ?string $updatedAt = null
    ): self {
        return new self(
            $id,
            $idProject,
            $idKit,
            $quantity,
            $quantityExtra,
            $costUnitary,
            $costFreightIn,
            $costFreightInPercent,
            $costTaxes,
            $costExtra,
            $costTotal,
            $sellingUnitary,
            $sellingFreightOut,
            $sellingFreightOutPercent,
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

    // ───────────────────────────────────────────────
    // Getters
    // ───────────────────────────────────────────────

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdProject(): int
    {
        return $this->idProject;
    }

    public function getIdKit(): ?int
    {
        return $this->idKit;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function getQuantityExtra(): ?int
    {
        return $this->quantityExtra;
    }

    public function getCostUnitary(): ?float
    {
        return $this->costUnitary;
    }

    public function getCostFreightIn(): ?float
    {
        return $this->costFreightIn;
    }

    public function getCostFreightInPercent(): ?float
    {
        return $this->costFreightInPercent;
    }

    public function getCostTaxes(): ?float
    {
        return $this->costTaxes;
    }

    public function getCostExtra(): ?float
    {
        return $this->costExtra;
    }

    public function getCostTotal(): ?float
    {
        return $this->costTotal;
    }

    public function getSellingUnitary(): ?float
    {
        return $this->sellingUnitary;
    }

    public function getSellingFreightOut(): ?float
    {
        return $this->sellingFreightOut;
    }

    public function getSellingFreightOutPercent(): ?float
    {
        return $this->sellingFreightOutPercent;
    }

    public function getSellingTaxes(): ?float
    {
        return $this->sellingTaxes;
    }

    public function getSellingTotal(): ?float
    {
        return $this->sellingTotal;
    }

    public function getResultUnitary(): ?float
    {
        return $this->resultUnitary;
    }

    public function getResultTotal(): ?float
    {
        return $this->resultTotal;
    }

    public function getResultCm(): ?float
    {
        return $this->resultCm;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getRegisteredAt(): string
    {
        return $this->registeredAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }



    /**
     * Atualiza o status da revenda.
     */
    public function updateStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES)) {
            throw new DomainException(
                'Status inválido',
                'O status informado não é válido para revendas. Valores aceitos: ' . implode(', ', self::VALID_STATUSES),
                'REVENDA_INVALID_STATUS'
            );
        }
        
        $this->status = $status;
        $this->touch();
    }

    /**
     * Atualiza os custos de frete de entrada.
     */
    public function updateFreightInCosts(?float $costFreightIn, ?float $costFreightInPercent): void
    {
        if ($costFreightIn !== null && $costFreightIn < 0) {
            throw new DomainException(
                'Custo de frete de entrada deve ser não negativo',
                'O valor informado para custo de frete de entrada foi negativo.',
                'REVENDA_INVALID_COST_FREIGHT_IN'
            );
        }
        
        if ($costFreightInPercent !== null && ($costFreightInPercent < 0 || $costFreightInPercent > 100)) {
            throw new DomainException(
                'Percentual de frete de entrada deve estar entre 0 e 100',
                'O percentual informado está fora do intervalo válido.',
                'REVENDA_INVALID_COST_FREIGHT_IN_PERCENT'
            );
        }
        
        $this->costFreightIn = $costFreightIn;
        $this->costFreightInPercent = $costFreightInPercent;
        $this->touch();
    }

    /**
     * Atualiza os custos de impostos e extras.
     */
    public function updateAdditionalCosts(?float $costTaxes, ?float $costExtra): void
    {
        if ($costTaxes !== null && $costTaxes < 0) {
            throw new DomainException(
                'Custo de impostos deve ser não negativo',
                'O valor informado para custo de impostos foi negativo.',
                'REVENDA_INVALID_COST_TAXES'
            );
        }
        
        if ($costExtra !== null && $costExtra < 0) {
            throw new DomainException(
                'Custo extra deve ser não negativo',
                'O valor informado para custo extra foi negativo.',
                'REVENDA_INVALID_COST_EXTRA'
            );
        }
        
        $this->costTaxes = $costTaxes;
        $this->costExtra = $costExtra;
        $this->touch();
    }

    /**
     * Atualiza os valores de venda e frete de saída.
     */
    public function updateSellingValues(?float $sellingUnitary, ?float $sellingFreightOut, ?float $sellingFreightOutPercent, ?float $sellingTaxes): void
    {
        if ($sellingUnitary !== null && $sellingUnitary < 0) {
            throw new DomainException(
                'Valor unitário de venda deve ser não negativo',
                'O valor unitário de venda informado foi negativo.',
                'REVENDA_INVALID_SELLING_UNITARY'
            );
        }
        
        if ($sellingFreightOut !== null && $sellingFreightOut < 0) {
            throw new DomainException(
                'Custo de frete de saída deve ser não negativo',
                'O valor informado para frete de saída foi negativo.',
                'REVENDA_INVALID_SELLING_FREIGHT_OUT'
            );
        }
        
        if ($sellingFreightOutPercent !== null && ($sellingFreightOutPercent < 0 || $sellingFreightOutPercent > 100)) {
            throw new DomainException(
                'Percentual de frete de saída deve estar entre 0 e 100',
                'O percentual informado está fora do intervalo válido.',
                'REVENDA_INVALID_SELLING_FREIGHT_OUT_PERCENT'
            );
        }
        
        if ($sellingTaxes !== null && $sellingTaxes < 0) {
            throw new DomainException(
                'Impostos de venda devem ser não negativos',
                'O valor informado para impostos de venda foi negativo.',
                'REVENDA_INVALID_SELLING_TAXES'
            );
        }
        
        $this->sellingUnitary = $sellingUnitary;
        $this->sellingFreightOut = $sellingFreightOut;
        $this->sellingFreightOutPercent = $sellingFreightOutPercent;
        $this->sellingTaxes = $sellingTaxes;
        
        // Recalcula o total de venda se temos valores unitários e quantidade
        if ($this->sellingUnitary !== null && $this->quantity !== null) {
            $this->sellingTotal = round($this->sellingUnitary * $this->quantity, 2);
        }
        
        // Recalcula resultado unitário se temos valores de venda e custo
        if ($this->sellingUnitary !== null && $this->costUnitary !== null) {
            $this->resultUnitary = round($this->sellingUnitary - $this->costUnitary, 2);
        }
        
        // Recalcula automaticamente a margem de contribuição
        $this->recalculateMargin();
        
        $this->touch();
    }



    /**
     * Atualiza o custo unitário e recalcula automaticamente os valores dependentes.
     */
    public function updateCostUnitary(?float $costUnitary): void
    {
        if ($costUnitary !== null && $costUnitary < 0) {
            throw new DomainException(
                'Custo unitário deve ser não negativo',
                'O custo unitário informado foi negativo.',
                'REVENDA_INVALID_COST_UNITARY'
            );
        }
        
        $this->costUnitary = $costUnitary;
        
        // Recalcula custo total se temos quantidade
        if ($this->costUnitary !== null && $this->quantity !== null) {
            $this->costTotal = round($this->costUnitary * $this->quantity, 2);
        }
        
        // Recalcula resultado unitário se temos valor de venda
        if ($this->sellingUnitary !== null && $this->costUnitary !== null) {
            $this->resultUnitary = round($this->sellingUnitary - $this->costUnitary, 2);
        }
        
        // Recalcula resultado total se temos totais
        if ($this->sellingTotal !== null && $this->costTotal !== null) {
            $this->resultTotal = round($this->sellingTotal - $this->costTotal, 2);
        }
        
        // Recalcula automaticamente a margem de contribuição
        $this->recalculateMargin();
        
        $this->touch();
    }

    /**
     * Atualiza as quantidades (principal e extra).
     */
    public function updateQuantities(?int $quantity, ?int $quantityExtra): void
    {
        if ($quantity !== null && $quantity <= 0) {
            throw new DomainException(
                'Quantidade deve ser maior que zero',
                'O valor informado para quantidade foi zero ou negativo.',
                'REVENDA_INVALID_QUANTITY'
            );
        }
        
        if ($quantityExtra !== null && $quantityExtra < 0) {
            throw new DomainException(
                'Quantidade extra deve ser não negativa',
                'O valor informado para quantidade extra foi negativo.',
                'REVENDA_INVALID_QUANTITY_EXTRA'
            );
        }
        
        $this->quantity = $quantity;
        $this->quantityExtra = $quantityExtra;
        
        // Recalcula totais se temos valores unitários
        if ($this->costUnitary !== null && $this->quantity !== null) {
            $this->costTotal = round($this->costUnitary * $this->quantity, 2);
        }
        
        if ($this->sellingUnitary !== null && $this->quantity !== null) {
            $this->sellingTotal = round($this->sellingUnitary * $this->quantity, 2);
        }
        
        // Recalcula resultados se temos totais
        if ($this->sellingTotal !== null && $this->costTotal !== null) {
            $this->resultTotal = round($this->sellingTotal - $this->costTotal, 2);
        }
        
        if ($this->sellingUnitary !== null && $this->costUnitary !== null) {
            $this->resultUnitary = round($this->sellingUnitary - $this->costUnitary, 2);
        }
        
        // Recalcula automaticamente a margem de contribuição
        $this->recalculateMargin();
        
        $this->touch();
    }

    /**
     * Recalcula a margem de contribuição automaticamente.
     * 
     * A margem de contribuição é calculada como: (resultUnitary / costUnitary) * 100
     * Representa o percentual de margem sobre o custo unitário.
     */
    private function recalculateMargin(): void
    {
        if ($this->resultUnitary !== null && $this->costUnitary !== null && $this->costUnitary > 0) {
            $this->resultCm = round(($this->resultUnitary / $this->costUnitary) * 100, 2);
        } else {
            $this->resultCm = null;
        }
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

    /**
     * Converte o objeto para array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idProject' => $this->idProject,
            'idKit' => $this->idKit,
            'quantity' => $this->quantity,
            'quantityExtra' => $this->quantityExtra,
            'costUnitary' => $this->costUnitary,
            'costFreightIn' => $this->costFreightIn,
            'costFreightInPercent' => $this->costFreightInPercent,
            'costTaxes' => $this->costTaxes,
            'costExtra' => $this->costExtra,
            'costTotal' => $this->costTotal,
            'sellingUnitary' => $this->sellingUnitary,
            'sellingFreightOut' => $this->sellingFreightOut,
            'sellingFreightOutPercent' => $this->sellingFreightOutPercent,
            'sellingTaxes' => $this->sellingTaxes,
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
