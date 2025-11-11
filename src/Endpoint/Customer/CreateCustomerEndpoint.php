<?php

namespace Battuta\Api\Endpoint\Customer;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Customer\CustomerService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint de criação de cliente.
 *
 * Recebe JSON com campos obrigatórios (cnpj, name) e opcionais,
 * delega a criação ao CustomerService e retorna DTO de sucesso.
 */
final class CreateCustomerEndpoint
{
    public function __construct(
        private AuditService    $audit,
        private CustomerService $customers
    ) {}

    public function handle(array $claims = [], $params = null): void
    {
        // Auditoria de início
        $this->audit->info('Solicitação de criação de cliente recebida', 'Iniciando processamento de criação de cliente', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        // Parse do corpo JSON
        $req = JsonBodyParser::fromRequest();

        // Campos obrigatórios
        $cnpj = $req['cnpj'] ?? null;
        $name = $req['name'] ?? null;

        // Validação simples dos obrigatórios
        if (!$cnpj || !$name) {
            $missing = [];
            if (!$cnpj) $missing[] = 'cnpj';
            if (!$name) $missing[] = 'name';
            $this->audit->warning('Campos obrigatórios ausentes', 'Campos ausentes: ' . implode(', ', $missing), null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campos obrigatórios ausentes: ' . implode(', ', $missing));
        }

        // Campos opcionais
        $brandName = $req['brand_name'] ?? null;
        $repName = $req['representative_name'] ?? null;
        $repPhone = $req['representative_phone'] ?? null;
        $repEmail = $req['representative_email'] ?? null;
        $repDept = $req['representative_department'] ?? null;

        // Chamada ao serviço de aplicação
        $result = $this->customers->createCustomer($cnpj, $name, $brandName, $repName, $repPhone, $repEmail, $repDept);

        // Auditoria de sucesso
        $this->audit->info('Cliente criado com sucesso', 'Novo cliente registrado', null, null, __FILE__, __LINE__, ['phase' => 'post-creation', 'status' => 'success', 'uuid' => $result->uuid, 'endpoint' => self::class]);

        // Resposta
        ApiResponse::json(201, [
            'message' => 'Cliente criado com sucesso',
            'payload' => $result
        ]);
    }
}