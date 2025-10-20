<?php

namespace Battuta\Api\Domain\Project\DTO;

/**
 * DTO para filtros de consulta de projetos.
 * 
 * Encapsula todos os critérios de busca disponíveis para a entidade Project,
 * permitindo filtros por identificadores, status, cliente, datas e texto.
 * Usado pelo ProjectRepository::list() para construir queries dinâmicas.
 */
final class ProjectFilter
{
    public function __construct(
        /** Filtro por ID específico */
        public ?int $id = null,
        
        /** Filtro por UUID específico */
        public ?string $uuid = null,
        
        /** Filtro por ID do cliente */
        public ?int $idCustomer = null,
        
        /** Filtro por nome (busca parcial/LIKE) */
        public ?string $name = null,
        
        /** Filtro por descrição (busca parcial/LIKE) */
        public ?string $description = null,
        
        /** Filtro por status específico */
        public ?string $status = null,
        
        /** Filtro por múltiplos status */
        public ?array $statusIn = null,
        
        /** Data de registro - início do período */
        public ?string $registeredFrom = null,
        
        /** Data de registro - fim do período */
        public ?string $registeredTo = null,
        
        /** Data de atualização - início do período */
        public ?string $updatedFrom = null,
        
        /** Data de atualização - fim do período */
        public ?string $updatedTo = null,
        
        /** Busca textual geral (nome OU descrição) */
        public ?string $search = null,
        
        /** Ordenação (ex: 'name ASC', 'registered_at DESC') */
        public ?string $orderBy = null,
        
        /** Limite de resultados */
        public ?int $limit = null,
        
        /** Offset para paginação */
        public ?int $offset = null,
        
        /** Incluir apenas projetos ativos (status != 'DELETED') */
        public ?bool $activeOnly = null,
        
        /** Filtro por lista de IDs */
        public ?array $idsIn = null,
        
        /** Filtro por lista de UUIDs */
        public ?array $uuidsIn = null,
        
        /** Filtro por lista de IDs de clientes */
        public ?array $customerIdsIn = null
    ) {}
    
    /**
     * Verifica se algum filtro foi aplicado.
     */
    public function hasFilters(): bool
    {
        return $this->id !== null
            || $this->uuid !== null
            || $this->idCustomer !== null
            || $this->name !== null
            || $this->description !== null
            || $this->status !== null
            || $this->statusIn !== null
            || $this->registeredFrom !== null
            || $this->registeredTo !== null
            || $this->updatedFrom !== null
            || $this->updatedTo !== null
            || $this->search !== null
            || $this->activeOnly !== null
            || $this->idsIn !== null
            || $this->uuidsIn !== null
            || $this->customerIdsIn !== null;
    }
    
    /**
     * Retorna filtros de data aplicados.
     */
    public function hasDateFilters(): bool
    {
        return $this->registeredFrom !== null
            || $this->registeredTo !== null
            || $this->updatedFrom !== null
            || $this->updatedTo !== null;
    }
    
    /**
     * Retorna se há filtros de busca textual.
     */
    public function hasTextSearch(): bool
    {
        return $this->name !== null
            || $this->description !== null
            || $this->search !== null;
    }
    
    /**
     * Factory para criar filtro apenas com busca por identificador.
     */
    public static function byIdentifier(string $identifier): self
    {
        // Tenta determinar se é ID numérico ou UUID
        if (is_numeric($identifier)) {
            return new self(id: (int)$identifier);
        }
        return new self(uuid: $identifier);
    }
    
    /**
     * Factory para criar filtro por status.
     */
    public static function byStatus(string $status): self
    {
        return new self(status: $status);
    }
    
    /**
     * Factory para criar filtro por cliente.
     */
    public static function byCustomer(int $idCustomer): self
    {
        return new self(idCustomer: $idCustomer);
    }
    
    /**
     * Factory para criar filtro de busca textual.
     */
    public static function bySearch(string $search): self
    {
        return new self(search: $search);
    }
    
    /**
     * Factory para criar filtro apenas de projetos ativos.
     */
    public static function activeOnly(): self
    {
        return new self(activeOnly: true);
    }
}