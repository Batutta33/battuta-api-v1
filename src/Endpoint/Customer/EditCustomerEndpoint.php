<?php

namespace Battuta\Api\Endpoint\Customer;

use Battuta\Api\Application\Audit\AuditService;
use Battuta\Api\Application\Customer\CustomerService;
use Battuta\Api\Infra\Http\HttpServer\Parsers\JsonBodyParser;
use Battuta\Api\Infra\Http\HttpServer\Parsers\Exception\MissingFieldException;
use Battuta\Api\Util\ApiResponse;

/**
 * Endpoint para edição de cliente existente (atualização parcial).
 */
final class EditCustomerEndpoint
{
    public function __construct(
        private AuditService    $audit,
        private CustomerService $customers
    ) {}

    public function handle(array $claims = [], $params = null): void
    {
        $this->audit->info('Solicitação de edição de cliente recebida', 'Iniciando processamento de edição de cliente', null, null, __FILE__, __LINE__, ['phase' => 'start', 'endpoint' => self::class]);

        $req = JsonBodyParser::fromRequest();

        // Identificador obrigatório (id numérico ou uuid)
        $identifier = $params['id'] ?? null;
        if (!$identifier) {
            $this->audit->warning('Campo obrigatório ausente', 'Campo id é obrigatório para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Campo obrigatório ausente: id');
        }

        // Campos opcionais
        $cnpj = $req['cnpj'] ?? null;
        $name = $req['name'] ?? null;
        $brandName = array_key_exists('brand_name', $req) ? $req['brand_name'] : null;
        $repName = array_key_exists('representative_name', $req) ? $req['representative_name'] : null;
        $repPhone = array_key_exists('representative_phone', $req) ? $req['representative_phone'] : null;
        $repEmail = array_key_exists('representative_email', $req) ? $req['representative_email'] : null;
        $repDept = array_key_exists('representative_department', $req) ? $req['representative_department'] : null;
        $status = array_key_exists('status', $req) ? $req['status'] : null;

        // Verifica se pelo menos um campo foi fornecido
        if ($cnpj === null && $name === null && $brandName === null && $repName === null && $repPhone === null && $repEmail === null && $repDept === null && $status === null) {
            $this->audit->warning('Nenhum campo para edição', 'Pelo menos um campo deve ser fornecido para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Pelo menos um campo deve ser fornecido para edição: cnpj, name, brand_name, representative_name, representative_phone, representative_email, representative_department ou status');
        }

        // Aplica edição via serviço (parcial)
        $updated = $this->customers->editCustomer($identifier, $cnpj, $name, $brandName, $repName, $repPhone, $repEmail, $repDept, $status);

        $this->audit->info('Cliente editado com sucesso', 'Cliente atualizado no sistema', null, null, __FILE__, __LINE__, ['phase' => 'post-edit', 'status' => 'success', 'uuid' => $updated->uuid()->value(), 'endpoint' => self::class]);

        // Monta payload compatível com o endpoint de busca
        $data = [
            'uuid' => $updated->uuid()->value(),
            'cnpj' => $updated->cnpj()->value(),
            'name' => $updated->name()->value(),
            'brand_name' => $updated->brandName()?->value(),
            'representative_name' => $updated->representativeName()?->value(),
            'representative_phone' => $updated->representativePhone()?->value(),
            'representative_email' => $updated->representativeEmail()?->value(),
            'representative_department' => $updated->representativeDepartment()?->value(),
            'status' => $updated->status(),
            'created_at' => $updated->registeredAt(),
            'updated_at' => $updated->updatedAt()
        ];

        ApiResponse::json(200, [
            'message' => 'Cliente editado com sucesso',
            'payload' => $data
        ]);
    }
}