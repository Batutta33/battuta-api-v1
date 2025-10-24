<?php

namespace Battuta\Api\Domain\Project\Model;

use Battuta\Api\Domain\Shared\Exception\DomainException;

/**
 * Aggregate Root: ProjectFreight
 *
 * Representa informações de frete vinculadas a logística e resale de um projeto.
 *
 * O frete contém informações detalhadas sobre origem, destino, carga e custos
 * de transporte associados a uma logística ou resale específica.
 *
 * Responsabilidades:
 * - Manter informações de origem e destino do frete.
 * - Gerenciar dados da carga (dimensões, peso, descrição).
 * - Controlar custos de frete.
 * - Garantir integridade referencial com logística e resale.
 *
 * Regras de domínio:
 * - Deve estar associado a uma logística OU resale (não ambos).
 * - Dimensões e peso da carga devem ser positivos quando informados.
 * - Custo de frete deve ser não negativo.
 * - CEPs devem ter formato válido quando informados.
 *
 * Mapeamento de schema (tabela `project_freight`):
 *   id, id_logistics, id_resale, description,
 *   origin_city, origin_state, origin_zip,
 *   destination_city, destination_state, destination_zip,
 *   cargo_description, cargo_height, cargo_width, cargo_depth, cargo_weight,
 *   cost_freight, updated_at, registered_at
 */
final class ProjectFreight
{
    // ───────────────────────────────────────────────
    // Propriedades
    // ───────────────────────────────────────────────

    /** @var int|null Identificador técnico (auto-incremento) */
    private ?int $id;
    /** @var int|null Identificador da logística associada (FK opcional) */
    private ?int $idLogistics;
    /** @var int|null Identificador da resale associada (FK opcional) */
    private ?int $idResale;
    /** @var string|null Descrição do frete */
    private ?string $description;
    /** @var string|null Cidade de origem */
    private ?string $originCity;
    /** @var string|null Estado de origem */
    private ?string $originState;
    /** @var string|null CEP de origem */
    private ?string $originZip;
    /** @var string|null Cidade de destino */
    private ?string $destinationCity;
    /** @var string|null Estado de destino */
    private ?string $destinationState;
    /** @var string|null CEP de destino */
    private ?string $destinationZip;
    /** @var string|null Descrição da carga */
    private ?string $cargoDescription;
    /** @var float|null Altura da carga em metros */
    private ?float $cargoHeight;
    /** @var float|null Largura da carga em metros */
    private ?float $cargoWidth;
    /** @var float|null Profundidade da carga em metros */
    private ?float $cargoDepth;
    /** @var float|null Peso da carga em quilogramas */
    private ?float $cargoWeight;
    /** @var float|null Custo do frete */
    private ?float $costFreight;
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
        ?int $idLogistics,
        ?int $idResale,
        ?string $description,
        ?string $originCity,
        ?string $originState,
        ?string $originZip,
        ?string $destinationCity,
        ?string $destinationState,
        ?string $destinationZip,
        ?string $cargoDescription,
        ?float $cargoHeight,
        ?float $cargoWidth,
        ?float $cargoDepth,
        ?float $cargoWeight,
        ?float $costFreight,
        string $registeredAt,
        ?string $updatedAt
    ) {
        $this->id = $id;
        $this->idLogistics = $idLogistics;
        $this->idResale = $idResale;
        $this->description = $description;
        $this->originCity = $originCity;
        $this->originState = $originState;
        $this->originZip = $originZip;
        $this->destinationCity = $destinationCity;
        $this->destinationState = $destinationState;
        $this->destinationZip = $destinationZip;
        $this->cargoDescription = $cargoDescription;
        $this->cargoHeight = $cargoHeight;
        $this->cargoWidth = $cargoWidth;
        $this->cargoDepth = $cargoDepth;
        $this->cargoWeight = $cargoWeight;
        $this->costFreight = $costFreight;
        $this->registeredAt = $registeredAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Cria uma nova instância de frete de projeto.
     *
     * @throws DomainException Se alguma invariante for violada
     */
    public static function create(
        ?int $idLogistics = null,
        ?int $idResale = null,
        ?string $description = null,
        ?string $originCity = null,
        ?string $originState = null,
        ?string $originZip = null,
        ?string $destinationCity = null,
        ?string $destinationState = null,
        ?string $destinationZip = null,
        ?string $cargoDescription = null,
        ?float $cargoHeight = null,
        ?float $cargoWidth = null,
        ?float $cargoDepth = null,
        ?float $cargoWeight = null,
        ?float $costFreight = null
    ): self {
        // Validações
        if ($idLogistics === null && $idResale === null) {
            throw new DomainException(
                'Frete deve estar associado a uma logística ou resale.',
                'Nem id_logistics nem id_resale foram informados.',
                'FREIGHT_MISSING_ASSOCIATION'
            );
        }

        if ($idLogistics !== null && $idResale !== null) {
            throw new DomainException(
                'Frete não pode estar associado a logística e resale simultaneamente.',
                'Ambos id_logistics e id_resale foram informados.',
                'FREIGHT_MULTIPLE_ASSOCIATIONS'
            );
        }

        if ($idLogistics !== null && $idLogistics <= 0) {
            throw new DomainException(
                'ID da logística deve ser positivo.',
                'O valor de id da logística está zero ou negativo.',
                'FREIGHT_INVALID_LOGISTICS_ID'
            );
        }

        if ($idResale !== null && $idResale <= 0) {
            throw new DomainException(
                'ID da resale deve ser positivo.',
                'O valor de id da resale está zero ou negativo.',
                'FREIGHT_INVALID_RESALE_ID'
            );
        }

        if ($description !== null && strlen($description) > 2048) {
            throw new DomainException(
                'Descrição não pode exceder 2048 caracteres.',
                'A descrição informada é muito longa.',
                'FREIGHT_DESCRIPTION_TOO_LONG'
            );
        }

        if ($originCity !== null && strlen($originCity) > 100) {
            throw new DomainException(
                'Cidade de origem não pode exceder 100 caracteres.',
                'A cidade de origem informada é muito longa.',
                'FREIGHT_ORIGIN_CITY_TOO_LONG'
            );
        }

        if ($originState !== null && strlen($originState) > 100) {
            throw new DomainException(
                'Estado de origem não pode exceder 100 caracteres.',
                'O estado de origem informado é muito longo.',
                'FREIGHT_ORIGIN_STATE_TOO_LONG'
            );
        }

        if ($originZip !== null && strlen($originZip) > 12) {
            throw new DomainException(
                'CEP de origem não pode exceder 12 caracteres.',
                'O CEP de origem informado é muito longo.',
                'FREIGHT_ORIGIN_ZIP_TOO_LONG'
            );
        }

        if ($destinationCity !== null && strlen($destinationCity) > 100) {
            throw new DomainException(
                'Cidade de destino não pode exceder 100 caracteres.',
                'A cidade de destino informada é muito longa.',
                'FREIGHT_DESTINATION_CITY_TOO_LONG'
            );
        }

        if ($destinationState !== null && strlen($destinationState) > 100) {
            throw new DomainException(
                'Estado de destino não pode exceder 100 caracteres.',
                'O estado de destino informado é muito longo.',
                'FREIGHT_DESTINATION_STATE_TOO_LONG'
            );
        }

        if ($destinationZip !== null && strlen($destinationZip) > 12) {
            throw new DomainException(
                'CEP de destino não pode exceder 12 caracteres.',
                'O CEP de destino informado é muito longo.',
                'FREIGHT_DESTINATION_ZIP_TOO_LONG'
            );
        }

        if ($cargoDescription !== null && strlen($cargoDescription) > 1048) {
            throw new DomainException(
                'Descrição da carga não pode exceder 1048 caracteres.',
                'A descrição da carga informada é muito longa.',
                'FREIGHT_CARGO_DESCRIPTION_TOO_LONG'
            );
        }

        if ($cargoHeight !== null && $cargoHeight <= 0) {
            throw new DomainException(
                'Altura da carga deve ser positiva.',
                'O valor informado para a altura da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_HEIGHT'
            );
        }

        if ($cargoWidth !== null && $cargoWidth <= 0) {
            throw new DomainException(
                'Largura da carga deve ser positiva.',
                'O valor informado para a largura da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_WIDTH'
            );
        }

        if ($cargoDepth !== null && $cargoDepth <= 0) {
            throw new DomainException(
                'Profundidade da carga deve ser positiva.',
                'O valor informado para a profundidade da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_DEPTH'
            );
        }

        if ($cargoWeight !== null && $cargoWeight <= 0) {
            throw new DomainException(
                'Peso da carga deve ser positivo.',
                'O valor informado para o peso da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_WEIGHT'
            );
        }

        if ($costFreight !== null && $costFreight < 0) {
            throw new DomainException(
                'Custo do frete deve ser não negativo.',
                'O custo do frete informado é negativo.',
                'FREIGHT_INVALID_COST'
            );
        }

        $registeredAt = date('Y-m-d H:i:s');

        return new self(
            null, // id será definido pelo banco
            $idLogistics,
            $idResale,
            $description,
            $originCity,
            $originState,
            $originZip,
            $destinationCity,
            $destinationState,
            $destinationZip,
            $cargoDescription,
            $cargoHeight,
            $cargoWidth,
            $cargoDepth,
            $cargoWeight,
            $costFreight,
            $registeredAt,
            null
        );
    }

    /**
     * Reconstitui uma instância a partir de dados persistidos.
     */
    public static function rehydrate(
        int $id,
        ?int $idLogistics,
        ?int $idResale,
        ?string $description,
        ?string $originCity,
        ?string $originState,
        ?string $originZip,
        ?string $destinationCity,
        ?string $destinationState,
        ?string $destinationZip,
        ?string $cargoDescription,
        ?float $cargoHeight,
        ?float $cargoWidth,
        ?float $cargoDepth,
        ?float $cargoWeight,
        ?float $costFreight,
        string $registeredAt,
        ?string $updatedAt
    ): self {
        return new self(
            $id,
            $idLogistics,
            $idResale,
            $description,
            $originCity,
            $originState,
            $originZip,
            $destinationCity,
            $destinationState,
            $destinationZip,
            $cargoDescription,
            $cargoHeight,
            $cargoWidth,
            $cargoDepth,
            $cargoWeight,
            $costFreight,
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
    public function idLogistics(): ?int
    {
        return $this->idLogistics;
    }
    public function idResale(): ?int
    {
        return $this->idResale;
    }
    public function description(): ?string
    {
        return $this->description;
    }
    public function originCity(): ?string
    {
        return $this->originCity;
    }
    public function originState(): ?string
    {
        return $this->originState;
    }
    public function originZip(): ?string
    {
        return $this->originZip;
    }
    public function destinationCity(): ?string
    {
        return $this->destinationCity;
    }
    public function destinationState(): ?string
    {
        return $this->destinationState;
    }
    public function destinationZip(): ?string
    {
        return $this->destinationZip;
    }
    public function cargoDescription(): ?string
    {
        return $this->cargoDescription;
    }
    public function cargoHeight(): ?float
    {
        return $this->cargoHeight;
    }
    public function cargoWidth(): ?float
    {
        return $this->cargoWidth;
    }
    public function cargoDepth(): ?float
    {
        return $this->cargoDepth;
    }
    public function cargoWeight(): ?float
    {
        return $this->cargoWeight;
    }
    public function costFreight(): ?float
    {
        return $this->costFreight;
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
    // Métodos de Negócio
    // ───────────────────────────────────────────────

    /**
     * Atualiza a descrição do frete.
     */
    public function updateDescription(?string $description): void
    {
        if ($description !== null && strlen($description) > 2048) {
            throw new DomainException(
                'Descrição não pode exceder 2048 caracteres.',
                'A descrição informada é muito longa.',
                'FREIGHT_DESCRIPTION_TOO_LONG'
            );
        }
        $this->description = $description;
        $this->touch();
    }

    /**
     * Atualiza informações de origem.
     */
    public function updateOrigin(?string $city, ?string $state, ?string $zip): void
    {
        if ($city !== null && strlen($city) > 100) {
            throw new DomainException(
                'Cidade de origem não pode exceder 100 caracteres.',
                'A cidade de origem informada é muito longa.',
                'FREIGHT_ORIGIN_CITY_TOO_LONG'
            );
        }
        if ($state !== null && strlen($state) > 100) {
            throw new DomainException(
                'Estado de origem não pode exceder 100 caracteres.',
                'O estado de origem informado é muito longo.',
                'FREIGHT_ORIGIN_STATE_TOO_LONG'
            );
        }
        if ($zip !== null && strlen($zip) > 12) {
            throw new DomainException(
                'CEP de origem não pode exceder 12 caracteres.',
                'O CEP de origem informado é muito longo.',
                'FREIGHT_ORIGIN_ZIP_TOO_LONG'
            );
        }

        $this->originCity = $city;
        $this->originState = $state;
        $this->originZip = $zip;
        $this->touch();
    }

    /**
     * Atualiza informações de destino.
     */
    public function updateDestination(?string $city, ?string $state, ?string $zip): void
    {
        if ($city !== null && strlen($city) > 100) {
            throw new DomainException(
                'Cidade de destino não pode exceder 100 caracteres.',
                'A cidade de destino informada é muito longa.',
                'FREIGHT_DESTINATION_CITY_TOO_LONG'
            );
        }
        if ($state !== null && strlen($state) > 100) {
            throw new DomainException(
                'Estado de destino não pode exceder 100 caracteres.',
                'O estado de destino informado é muito longo.',
                'FREIGHT_DESTINATION_STATE_TOO_LONG'
            );
        }
        if ($zip !== null && strlen($zip) > 12) {
            throw new DomainException(
                'CEP de destino não pode exceder 12 caracteres.',
                'O CEP de destino informado é muito longo.',
                'FREIGHT_DESTINATION_ZIP_TOO_LONG'
            );
        }

        $this->destinationCity = $city;
        $this->destinationState = $state;
        $this->destinationZip = $zip;
        $this->touch();
    }

    /**
     * Atualiza informações da carga.
     */
    public function updateCargo(
        ?string $description,
        ?float $height,
        ?float $width,
        ?float $depth,
        ?float $weight
    ): void {
        if ($description !== null && strlen($description) > 1048) {
            throw new DomainException(
                'Descrição da carga não pode exceder 1048 caracteres.',
                'A descrição da carga informada é muito longa.',
                'FREIGHT_CARGO_DESCRIPTION_TOO_LONG'
            );
        }
        if ($height !== null && $height <= 0) {
            throw new DomainException(
                'Altura da carga deve ser positiva.',
                'O valor informado para a altura da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_HEIGHT'
            );
        }
        if ($width !== null && $width <= 0) {
            throw new DomainException(
                'Largura da carga deve ser positiva.',
                'O valor informado para a largura da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_WIDTH'
            );
        }
        if ($depth !== null && $depth <= 0) {
            throw new DomainException(
                'Profundidade da carga deve ser positiva.',
                'O valor informado para a profundidade da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_DEPTH'
            );
        }
        if ($weight !== null && $weight <= 0) {
            throw new DomainException(
                'Peso da carga deve ser positivo.',
                'O valor informado para o peso da carga está zero ou negativo.',
                'FREIGHT_INVALID_CARGO_WEIGHT'
            );
        }

        $this->cargoDescription = $description;
        $this->cargoHeight = $height;
        $this->cargoWidth = $width;
        $this->cargoDepth = $depth;
        $this->cargoWeight = $weight;
        $this->touch();
    }

    /**
     * Atualiza o custo do frete.
     */
    public function updateCostFreight(?float $costFreight): void
    {
        if ($costFreight !== null && $costFreight < 0) {
            throw new DomainException(
                'Custo do frete deve ser não negativo.',
                'O custo do frete informado é negativo.',
                'FREIGHT_INVALID_COST'
            );
        }
        $this->costFreight = $costFreight;
        $this->touch();
    }

    // ───────────────────────────────────────────────
    // Métodos Auxiliares
    // ───────────────────────────────────────────────

    /**
     * Atualiza o timestamp de modificação.
     */
    private function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    /**
     * Define o ID (usado pelo repositório após persistência).
     */
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /**
     * Calcula o volume da carga em metros cúbicos.
     */
    public function calculateCargoVolume(): ?float
    {
        if ($this->cargoHeight === null || $this->cargoWidth === null || $this->cargoDepth === null) {
            return null;
        }
        return $this->cargoHeight * $this->cargoWidth * $this->cargoDepth;
    }

    /**
     * Verifica se o frete está associado a uma logística.
     */
    public function isLogisticsFreight(): bool
    {
        return $this->idLogistics !== null;
    }

    /**
     * Verifica se o frete está associado a uma resale.
     */
    public function isResaleFreight(): bool
    {
        return $this->idResale !== null;
    }

    /**
     * Converte o objeto para array.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'idLogistics' => $this->idLogistics,
            'idResale' => $this->idResale,
            'description' => $this->description,
            'originCity' => $this->originCity,
            'originState' => $this->originState,
            'originZip' => $this->originZip,
            'destinationCity' => $this->destinationCity,
            'destinationState' => $this->destinationState,
            'destinationZip' => $this->destinationZip,
            'cargoDescription' => $this->cargoDescription,
            'cargoHeight' => $this->cargoHeight,
            'cargoWidth' => $this->cargoWidth,
            'cargoDepth' => $this->cargoDepth,
            'cargoWeight' => $this->cargoWeight,
            'costFreight' => $this->costFreight,
            'cargoVolume' => $this->calculateCargoVolume(),
            'registeredAt' => $this->registeredAt,
            'updatedAt' => $this->updatedAt
        ];
    }
}
