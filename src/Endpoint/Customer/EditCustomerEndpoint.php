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
        $brandName = array_key_exists('brandName', $req) ? $req['brandName'] : null;
        $repName = array_key_exists('representativeName', $req) ? $req['representativeName'] : null;
        $repPhone = array_key_exists('representativePhone', $req) ? $req['representativePhone'] : null;
        $repEmail = array_key_exists('representativeEmail', $req) ? $req['representativeEmail'] : null;
        $repDept = array_key_exists('representativeDepartment', $req) ? $req['representativeDepartment'] : null;
        $status = array_key_exists('status', $req) ? $req['status'] : null;

        // Verifica se pelo menos um campo foi fornecido
        if ($cnpj === null && $name === null && $brandName === null && $repName === null && $repPhone === null && $repEmail === null && $repDept === null && $status === null) {
            $this->audit->warning('Nenhum campo para edição', 'Pelo menos um campo deve ser fornecido para edição', null, null, __FILE__, __LINE__, ['phase' => 'validation', 'endpoint' => self::class]);
            throw new MissingFieldException('Pelo menos um campo deve ser fornecido para edição: cnpj, name, brandName, representativeName, representativePhone, representativeEmail, representativeDepartment ou status');
        }

        // Aplica edição via serviço (parcial)
        $updated = $this->customers->editCustomer($identifier, $cnpj, $name, $brandName, $repName, $repPhone, $repEmail, $repDept, $status);

        $this->audit->info('Cliente editado com sucesso', 'Cliente atualizado no sistema', null, null, __FILE__, __LINE__, ['phase' => 'post-edit', 'status' => 'success', 'uuid' => $updated->uuid()->value(), 'endpoint' => self::class]);

        // Monta payload compatível com o endpoint de busca
        $data = [
            'uuid' => $updated->uuid()->value(),
            'cnpj' => $updated->cnpj()->value(),
            'name' => $updated->name()->value(),
            'brandName' => $updated->brandName()?->value(),
            'representativeName' => $updated->representativeName()?->value(),
            'representativePhone' => $updated->representativePhone()?->value(),
            'representativeEmail' => $updated->representativeEmail()?->value(),
            'representativeDepartment' => $updated->representativeDepartment()?->value(),
            'status' => $updated->status(),
            'registeredAt' => $updated->registeredAt(),
            'updatedAt' => $updated->updatedAt()
        ];

        ApiResponse::json(200, [
            'message' => 'Cliente editado com sucesso',
            'payload' => $data
        ]);
    }
}
