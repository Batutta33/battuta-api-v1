<?php
namespace Contabipro\ApiV1\Infra\Dfe;

use Contabipro\ApiV1\Domain\Dfe\DfeType;
use Contabipro\ApiV1\Domain\Dfe\DTO\DfeConfig;
use Contabipro\ApiV1\Contracts\Dfe\DfeConfigProviderPort;

/**
 * ProfileRegistry
 * - Guarda vários perfis técnicos por (tipo DFe + cod_ibge_municipio).
 * - Faz lookup com fallback para default por tipo.
 * - Permite registrar/atualizar perfis em runtime (útil em testes/deploys).
 */
final class DfeConfigProvider implements DfeConfigProviderPort
{
    /** @var array<int, array<string, DfeConfig>> Ex.: [3550308 => ['nfse-abrasf-2.04' => DfeConfig]] */
    private array $byIbge = [];

    /** @var array<string, DfeConfig> Fallbacks por tipo. Ex.: ['nfe' => DfeConfig] */
    private array $defaults = [];

    public function __construct()
    {
        // ===== Defaults mínimos baseados no seu código legado =====

        // NFSe Abrasf 2.04 (default)
        $this->defaults['nfse-abrasf-2.04'] = new DfeConfig(
            endpoint:   'https://www.issnetonline.com.br/homologaabrasf/webservicenfse204/nfse.asmx',
            envelope:   'soap11',
            namespaces: [
                'xmlns:soap' => 'http://schemas.xmlsoap.org/soap/envelope/',
                'xmlns'      => 'http://nfse.abrasf.org.br',
            ],
            // assinatura padrão usada no seu fluxo NFSe
            sign: ['algo'=>'sha1','doc'=>'nfse','ref'=>'InfDeclaracaoPrestacaoServico','id'=>'Rps']
        );

        // NFe (default: MT homologação)
        $this->defaults['nfe'] = new DfeConfig(
            endpoint:   'https://homologacao.sefaz.mt.gov.br/nfews/v2/services/NfeAutorizacao4?wsdl',
            envelope:   'soap11',
            namespaces: [
                'xmlns:soap' => 'http://schemas.xmlsoap.org/soap/envelope/',
                'xmlns'      => 'http://www.portalfiscal.inf.br/nfe',
            ],
            // assinatura padrão usada no seu fluxo NFe
            sign: ['algo'=>'sha1','doc'=>'nfe','ref'=>'infNFe','id'=>'NFe']
        );

        // GTIN (default SOAP 1.2 + action)
        $this->defaults['gtin'] = new DfeConfig(
            endpoint:   'https://dfe-servico.svrs.rs.gov.br/ws/ccgConsGTIN/ccgConsGTIN.asmx',
            envelope:   'soap12',
            namespaces: [
                'xmlns:soap12' => 'http://www.w3.org/2003/05/soap-envelope',
                'xmlns:xsd'    => 'http://www.w3.org/2001/XMLSchema',
                'xmlns:xsi'    => 'http://www.w3.org/2001/XMLSchema-instance',
            ],
            action: 'http://www.portalfiscal.inf.br/nfe/wsdl/ccgConsGtin/ccgConsGTIN'
        );

        // ===== Exemplos de overrides por município (adicione quando necessário) =====
        // $this->byIbge[3550308]['nfse-abrasf-2.04'] = new DfeConfig(...); // São Paulo/SP
        // $this->byIbge[5103403]['nfe']              = new DfeConfig(...); // Cuiabá/MT
    }

    /**
     * Retorna o profile técnico para (tipo, cod_ibge).
     * 1) Tenta específico do município.
     * 2) Cai no default do tipo.
     * Lança exceção se nada for encontrado (evita silêncio).
     */
    public function for(DfeType $type, int $codIbge): DfeConfig
    {
        $t = $type->value;

        if (isset($this->byIbge[$codIbge][$t])) {
            return $this->byIbge[$codIbge][$t];
        }

        if (isset($this->defaults[$t])) {
            return $this->defaults[$t];
        }

        throw new \RuntimeException("Profile não encontrado para {$t} (IBGE={$codIbge}).");
    }

    /**
     * Registra/atualiza um profile específico para (tipo, cod_ibge).
     * Útil para testes, migrações ou quando você carrega configs dinamicamente.
     */
    public function setForIbge(DfeType $type, int $codIbge, DfeConfig $config): void
    {
        $this->byIbge[$codIbge][$type->value] = $config;
    }

    /**
     * Define/atualiza o profile default de um tipo (usado como fallback).
     */
    public function setDefault(DfeType $type, DfeConfig $config): void
    {
        $this->defaults[$type->value] = $config;
    }
}