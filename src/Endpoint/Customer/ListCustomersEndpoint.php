<?php

namespace Battuta\Api\Endpoint\Customer;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Customer\CustomerService;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint de listagem de clientes.
 *
 * Permite filtrar por status (active/inactive/all) e retorna dados
 * estruturados para resposta JSON.
 */
final class ListCustomersEndpoint
{
    public function __construct(
        private CustomerService $customers,
        private AuditService    $audit
    ) {}

    public function handle(array $claims = [], array $params = []): void
    {
        // Normaliza parâmetro de status
        $statusParam = strtolower($params['status'] ?? 'all');

        // Auditoria de início
        $this->audit->info('Listagem de clientes', 'Iniciando listagem de clientes', null, null, __FILE__, __LINE__, ['phase' => 'pre-list', 'status' => $statusParam, 'endpoint' => self::class]);

        // Seleciona origem conforme filtro
        switch ($statusParam) {
            case 'active':
            case 'ativo':
                $list = $this->customers->activeList();
                $successMessage = 'Clientes ativos listados com sucesso';
                break;
            case 'inactive':
            case 'inativo':
                $list = $this->customers->inactiveList();
                $successMessage = 'Clientes inativos listados com sucesso';
                break;
            case 'all':
            case 'todos':
            default:
                $list = $this->customers->listCustomers();
                $successMessage = 'Clientes listados com sucesso';
                break;
        }

        // Formata dados para resposta
        $data = [];
        foreach ($list as $c) {
            $data[] = [
                'uuid' => $c->uuid()->value(),
                'cnpj' => $c->cnpj()->value(),
                'name' => $c->name()->value(),
                'brand_name' => $c->brandName()?->value(),
                'representative_name' => $c->representativeName()?->value(),
                'representative_phone' => $c->representativePhone()?->value(),
                'representative_email' => $c->representativeEmail()?->value(),
                'representative_department' => $c->representativeDepartment()?->value(),
                'status' => $c->status(),
                'created_at' => $c->registeredAt(),
                'updated_at' => $c->updatedAt()
            ];
        }

        // Auditoria de sucesso
        $this->audit->info('Clientes listados com sucesso', 'Lista de clientes obtida', null, null, __FILE__, __LINE__, ['phase' => 'post-list', 'count' => count($data), 'status' => $statusParam, 'endpoint' => self::class]);

        // Resposta
        ApiResponse::json(200, [
            'message' => $successMessage,
            'data' => $data,
            'total' => count($data)
        ]);
    }
}