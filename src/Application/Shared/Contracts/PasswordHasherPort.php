<?php

namespace Battuta\Api\Application\Shared\Contracts;

/**
 * Porta de hashing de senhas baseada em Argon2id.
 *
 * Objetivo:
 *  - Abstrair o algoritmo/parametrização do hash para a camada de Application;
 *  - Permitir verificação, rehash condicional e centralização de opções;
 *  - Facilitar a troca/ajuste de política de senha sem acoplar ao PHP nativo.
 */
interface PasswordHasherPort
{
    /**
     * Gera o hash seguro para o texto informado (ex.: senha) usando Argon2id.
     *
     * @param string     $plain    Texto em claro a ser protegido.
     * @param array|null $options  Parâmetros de Argon2id (memory_cost, time_cost, threads). Opcional.
     * @return string              Hash gerado, incluindo metadados do algoritmo.
     */
    public function hash(string $plain, ?array $options = null): string;

    /**
     * Verifica se o texto informado corresponde ao hash armazenado.
     *
     * @param string $plain Texto em claro para verificação.
     * @param string $hash  Hash previamente armazenado.
     * @return bool         True se corresponder; false caso contrário.
     */
    public function verify(string $plain, string $hash): bool;

    /**
     * Indica se o hash existente precisa ser refeito (rehash) com base nas opções atuais.
     *
     * @param string     $hash    Hash existente.
     * @param array|null $options Parâmetros desejados para Argon2id. Opcional.
     * @return bool               True se rehash for recomendado; false caso contrário.
     */
    public function needsRehash(string $hash, ?array $options = null): bool;

    /**
     * Retorna as opções padrão atualmente adotadas para Argon2id.
     *
     * @return array { memory_cost:int, time_cost:int, threads:int }
     */
    public function defaultOptions(): array;
}