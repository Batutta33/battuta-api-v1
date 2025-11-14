<?php

namespace Battuta\Api\Endpoint\Customer;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Customer\CustomerService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint de busca de cliente por identificador.
 *
 * Aceita `id` numérico ou `uuid` como parâmetro e retorna os dados
 * do cliente, emitindo 404 caso não encontrado.
 */
final class FindCustomerByIdEndpoint
{
    public function __construct(
        private CustomerService $customers,
        private AuditService    $audit
    ) {}

    public function handle(array $claims = [], array $params = []): void
    {
        // Auditoria de início
        $this->audit->info('Busca de cliente por id', 'Iniciando busca de cliente por id', null, null, __FILE__, __LINE__, ['phase' => 'pre-find', 'endpoint' => self::class]);

        // Captura parâmetro obrigatório
        $id = $params['id'] ?? null;
        if (!$id) {
            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: id', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campos obrigatórios ausentes: id');
        }

        // Procura cliente
        $c = $this->customers->findByIdentifier($id);
        if (!$c) {
            ApiResponse::json(404, [
                'message' => 'Cliente não encontrado'
            ]);
        }

        // Monta payload de resposta
        $data = [
            'uuid' => $c->uuid()->value(),
            'cnpj' => $c->cnpj()->value(),
            'name' => $c->name()->value(),
            'brandName' => $c->brandName()?->value(),
            'representativeName' => $c->representativeName()?->value(),
            'representativePhone' => $c->representativePhone()?->value(),
            'representativeEmail' => $c->representativeEmail()?->value(),
            'representativeDepartment' => $c->representativeDepartment()?->value(),
            'status' => $c->status(),
            'registeredAt' => $c->registeredAt(),
            'updatedAt' => $c->updatedAt()
        ];

        // Auditoria de sucesso
        $this->audit->info('Cliente encontrado com sucesso', 'Finalizando busca por cliente', null, null, __FILE__, __LINE__, ['phase' => 'post-find', 'id' => $id, 'endpoint' => self::class]);

        // Resposta
        ApiResponse::json(200, [
            'message' => 'Cliente encontrado com sucesso',
            'payload' => $data,
        ], false);
    }
}
