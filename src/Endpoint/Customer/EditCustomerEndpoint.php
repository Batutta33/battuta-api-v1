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
        $cnpj = array_key_exists('cnpj', $req) ? (isset($req['cnpj']) ? (string)$req['cnpj'] : null) : null;
        $name = array_key_exists('name', $req) ? (isset($req['name']) ? (string)$req['name'] : null) : null;
        $brandName = array_key_exists('brandName', $req) ? (isset($req['brandName']) ? (string)$req['brandName'] : null) : null;
        $repName = array_key_exists('representativeName', $req) ? (isset($req['representativeName']) ? (string)$req['representativeName'] : null) : null;
        $repPhone = array_key_exists('representativePhone', $req) ? (isset($req['representativePhone']) ? (string)$req['representativePhone'] : null) : null;
        $repEmail = array_key_exists('representativeEmail', $req) ? (isset($req['representativeEmail']) ? (string)$req['representativeEmail'] : null) : null;
        $repDept = array_key_exists('representativeDepartment', $req) ? (isset($req['representativeDepartment']) ? (string)$req['representativeDepartment'] : null) : null;
        $status = array_key_exists('status', $req) ? (isset($req['status']) ? (string)$req['status'] : null) : null;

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
        ], false);
    }
}
