<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../vendor/autoload.php';

use Contabipro\ApiV1\Security\Endpoint;

$endpoint                   = new Endpoint;
$endpoint->method           = ['GET'];
$endpoint->authorization    = false;
$account                    = $endpoint->run();

use Contabipro\ApiV1\Domain\Dfe\DfeService;
use Contabipro\ApiV1\Domain\Dfe\DfeValidator;
use Contabipro\ApiV1\Domain\Dfe\DfeResult;
use Contabipro\ApiV1\Domain\Dfe\DfeType;
use Contabipro\ApiV1\Infra\Dfe\{
    DfeXmlBuilder,
    DfeXmlSigner,
    DfeEnvelopeBuilder,
    DfeTransmitter,
    DfeParser,
    DfeProfileRegistry
};


//dados do dfe
$payload = [
    //elemento raiz 'GerarNfse'
    'GerarNfse' => [
        'nfseCabecMsg' => [
            'cabecalho' => [
                '@attributes' => [
                    'xmlns' => 'http://www.abrasf.org.br/nfse.xsd',
                    'versao' => 2.04
                ],
                'versaoDados' => 2.04
            ]
        ],
        'nfseDadosMsg' => [
            'GerarNfseEnvio' => [
                '@attributes' => [
                    'xmlns' => 'http://www.abrasf.org.br/nfse.xsd'
                ],
                'Rps' => [
                    'InfDeclaracaoPrestacaoServico' => [
                        '@attributes' => [
                            'Id' => '45'
                        ],
                        'Rps' => [
                            'IdentificacaoRps' => [
                                'Numero' => 45,
                                'Serie' => '8',
                                'Tipo' => 1, //tipo do RPS, 1-Recibo Provisório de Serviços
                            ],
                            'DataEmissao' => '2025-08-18',
                            'Status' => 1, //1-normal, 2-cancelado
                        ],
                        'Competencia' => '2025-08-18',
                        'Servico' => [
                            'Valores' => [
                                'ValorServicos' => 100.00,
                                'ValorIss' => 5.00, //aliquota do serviço
                                'Aliquota' => 5.00, //aliquota do serviço
                            ],
                            'IssRetido' => 2, //1-retido na fonte, 2-não retido na fonte
                            'ItemListaServico' => '17.19', //subitem conforme LC 116/2003 formato NN.NN
                            'CodigoTributacaoMunicipio' => '1718', //código do serviço na prefeitura
                            'Discriminacao' => 'Serviço de apoio administrativo', //discriminação dos serviços prestados
                            'CodigoMunicipio' => 5103403, //código IBGE do município onde o serviço foi prestado
                            'ExigibilidadeISS' => 1, //1-exigível, 2-não incidência, 3-isenção, 4-exportação, 5-imunidade, 6-suspenso por dec. judicial, 7-suspenso por proc. adm.
                            'MunicipioIncidencia' => 5103403, //código IBGE do município onde é a incidência do imposto
                        ],
                        'Prestador' => [
                            'CpfCnpj' => [
                                'Cpf' => '00902417894',
                            ],
                            'InscricaoMunicipal' => '1252677',
                        ],
                        'TomadorServico' => [
                            'IdentificacaoTomador' => [
                                'CpfCnpj' => [
                                    'Cpf' => '73302139187',
                                ],
                            ],
                            'RazaoSocial' => 'Jeandré Lucas Dalexandre e Silva',
                            'Endereco' => [
                                'Endereco' => 'Rua das Brisas',
                                'Numero' => '45',
                                'Complemento' => 'AP1105T1',
                                'Bairro' => 'JD. Bom Clima',
                                'CodigoMunicipio' => 5103403,
                                'Uf' => 'MT',
                                'Cep' => '78048225',
                            ],
                            'Contato' => [
                                'Email' => 'jldlxs@gmail.com',
                            ],
                        ],
                        'OptanteSimplesNacional' => 2, //1-sim, 2-não
                        'IncentivoFiscal' => 2, //1-sim, 2-não
                    ],
                ],
            ],
        ],
    ]
];

// Código IBGE do município (ex.: Cuiabá/MT = 5103403)
$codIbge = 5103403;

// Caminhos do certificado e chave
$certPem = '/var/www/contabipro/api.contabipro.com.br/v1/certs/eduardoAAA.pem';
$keyPem  = '/var/www/contabipro/api.contabipro.com.br/v1/certs/eduardoAAA.key.pem';

// --- Montagem do serviço ---
$dfeService = new DfeService(
    new DfeValidator(),
    new DfeXmlBuilder(),
    new DfeXmlSigner(),
    new DfeEnvelopeBuilder(),
    new DfeTransmitter(),
    new DfeParser(),
    new DfeProfileRegistry()
);

// --- Execução ---
$result = $dfeService->emitirNfseAbrasf204($payload, $codIbge, $certPem, $keyPem);

// --- Retorno para o cliente ---
if ($result->ok) {
    /** @var Contabipro\ApiV1\Domain\Dfe\DfeNfseResult $data */
    $data = $result->data;
    var_dump($data);
    echo $data->numero;
    echo $data->codigoVerificacao;
} else {
    var_dump($result->errors);
}