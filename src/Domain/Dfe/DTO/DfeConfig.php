<?php
namespace Contabipro\ApiV1\Domain\Dfe\DTO;

/**
 * DTO simples: descreve um profile técnico de integração DFe.
 * Mantido mínimo: endpoint, envelope, namespaces, action (opcional),
 * spec de assinatura (opcional) e headers extras (opcional).
 */
final class DfeConfig
{
    /**
     * @param string                 $endpoint   URL do webservice
     * @param 'soap11'|'soap12'      $envelope   Versão do SOAP
     * @param array<string,string>   $namespaces Namespaces do envelope
     * @param string|null            $action     Usado por alguns SOAP 1.2 (ex.: GTIN)
     * @param array<string,string>|null $sign    Ex.: ['algo'=>'sha1','doc'=>'nfse','ref'=>'InfDeclaracaoPrestacaoServico','id'=>'Rps']
     * @param array<int,string>      $headers    Headers extras específicos do provedor
     */
    public function __construct(
        public string  $endpoint,
        public string  $envelope,
        public array   $namespaces,
        public ?string $action  = null,
        public ?array  $sign    = null,
        public array   $headers = [],
    ) {}
}