<?php

namespace Contabipro\ApiV1\Domain\Dfe;

use Contabipro\ApiV1\Contracts\Dfe\{DfePreValidatorPort, DfeXmlBuilderPort, DfeXmlSignerPort, DfeEnvelopeBuilderPort, DfeParserPort, DfeConfigProviderPort};
use Contabipro\ApiV1\Domain\Dfe\DTO\DfeResult;


final class DfeProcessor
{
    public function __construct(
        private DfePreValidatorPort         $validator,
        private DfeXmlBuilderPort           $xmlBuilder,
        private DfeXmlSignerPort            $xmlSigner,
        private DfeEnvelopeBuilderPort      $envelopes,
        private DfeParserPort               $parser,
        private DfeConfigProviderPort       $profiles
    ) {}

    /** Prepara NFe: valida → profile → xml → (assina) → envelope */
    public function prepararNfe(array $payload, int $codIbge, ?string $certPem, ?string $keyPem): array
    {
        $this->validator->validate(DfeType::NFE, $payload);
        $profile  = $this->profiles->for(DfeType::NFE, $codIbge);
        $xml      = $this->xmlBuilder->fromArray($payload);

        if ($profile->sign && $certPem && $keyPem) {
            $xml = $this->xmlSigner->sign($xml, $profile->sign, $certPem, $keyPem);
        }

        $envelope = $this->envelopes->make($profile->envelope, $profile->namespaces, $xml, $profile->action);
        return [$profile, $envelope];
    }

    /** Interpreta resposta NFe */
    public function interpretarNfe(string $respXml): DfeResult
    {
        return $this->parser->parse(DfeType::NFE, $respXml);
    }

    /** Prepara NFSe Abrasf 2.04 */
    public function prepararNfseAbrasf204(array $payload, int $codIbge, ?string $certPem, ?string $keyPem): array
    {
        $this->validator->validate(DfeType::NFSE_ABRASF_204, $payload);
        $profile  = $this->profiles->for(DfeType::NFSE_ABRASF_204, $codIbge);
        $xml      = $this->xmlBuilder->fromArray($payload);

        if ($profile->sign && $certPem && $keyPem) {
            $xml = $this->xmlSigner->sign($xml, $profile->sign, $certPem, $keyPem);
        }

        $envelope = $this->envelopes->make($profile->envelope, $profile->namespaces, $xml, $profile->action);
        return [$profile, $envelope];
    }

    public function interpretarNfse(string $respXml): DfeResult
    {
        return $this->parser->parse(DfeType::NFSE_ABRASF_204, $respXml);
    }

    /** Prepara GTIN (normalmente sem assinatura) */
    public function prepararGtin(array $payload, int $codIbge): array
    {
        $this->validator->validate(DfeType::GTIN, $payload);
        $profile  = $this->profiles->for(DfeType::GTIN, $codIbge);
        $xml      = $this->xmlBuilder->fromArray($payload);
        $envelope = $this->envelopes->make($profile->envelope, $profile->namespaces, $xml, $profile->action);
        return [$profile, $envelope];
    }

    public function interpretarGtin(string $respXml): DfeResult
    {
        return $this->parser->parse(DfeType::GTIN, $respXml);
    }
}









// namespace Contabipro\ApiV1\Domain\Dfe;

// use Contabipro\ApiV1\Infra\Dfe\{
//     DfeXmlBuilder,
//     DfeXmlSigner,
//     DfeEnvelopeBuilder,
//     DfeTransmitter,
//     DfeParser,
//     DfeConfigProvider
// };

// /**
//  * Orquestra a operação:
//  * payload (pré-ajustado) -> XML -> (assina) -> Envelope -> Transmissão -> Parser -> DfeResult
//  * Mantido direto e simples.
//  */
// final class DfeService
// {
//     public function __construct(
//         private DfeValidator        $validator,
//         private DfeXmlBuilder       $xmlBuilder,
//         private DfeXmlSigner        $xmlSigner,
//         private DfeEnvelopeBuilder  $envelopes,
//         private DfeTransmitter      $transmitter,
//         private DfeParser           $parser,
//         private DfeConfigProvider   $profiles
//     ) {}

//     /**
//      * Emissão de NFe.
//      * @param array $payload  Array já ajustado por UF/município ANTES desta chamada.
//      * @param int   $codIbge  Código IBGE do município.
//      * @param string|null $certPem Caminho cert (se aplicável).
//      * @param string|null $keyPem  Caminho key (se aplicável).
//      */
//     public function emitirNfe(array $payload, int $codIbge, ?string $certPem, ?string $keyPem): DfeResult
//     {
//         $this->validator->validate(DfeType::NFE, $payload);

//         // 1) Profile técnico por município
//         $profile = $this->profiles->for(DfeType::NFE, $codIbge);

//         // 2) Array -> XML
//         $xml = $this->xmlBuilder->fromArray($payload);

//         // 3) Assina (se o profile exigir)
//         if ($profile->sign && $certPem && $keyPem) {
//             $xml = $this->xmlSigner->sign($xml, $profile->sign, $certPem, $keyPem);
//         }

//         // 4) Envelope SOAP
//         $envelope = $this->envelopes->make($profile->envelope, $profile->namespaces, $xml, $profile->action);

//         // 5) Transmite
//         $respXml = $this->transmitter->send($profile->endpoint, $envelope, $profile->headers, $certPem, $keyPem);

//         // 6) Parser por tipo
//         return $this->parser->parse(DfeType::NFE, $respXml);
//     }

//     /**
//      * Emissão de NFSe Abrasf 2.04.
//      */
//     public function emitirNfseAbrasf204(array $payload, int $codIbge, ?string $certPem, ?string $keyPem): DfeResult
//     {
//         $this->validator->validate(DfeType::NFSE_ABRASF_204, $payload);

//         $profile = $this->profiles->for(DfeType::NFSE_ABRASF_204, $codIbge);

//         $xml = $this->xmlBuilder->fromArray($payload);


//         if ($profile->sign && $certPem && $keyPem) {
//             $xml = $this->xmlSigner->sign($xml, $profile->sign, $certPem, $keyPem);
//         }

//         $envelope = $this->envelopes->make($profile->envelope, $profile->namespaces, $xml, $profile->action);

//         $respXml = $this->transmitter->send($profile->endpoint, $envelope, $profile->headers, $certPem, $keyPem);

//         return $this->parser->parse(DfeType::NFSE_ABRASF_204, $respXml);
//     }

//     /**
//      * Consulta GTIN.
//      * GTIN normalmente não exige assinatura; mantém simples.
//      */
//     public function consultarGtin(array $payload, int $codIbge, ?string $certPem = null, ?string $keyPem = null): DfeResult
//     {
//         $this->validator->validate(DfeType::GTIN, $payload);

//         $profile = $this->profiles->for(DfeType::GTIN, $codIbge);

//         $xml = $this->xmlBuilder->fromArray($payload);

//         $envelope = $this->envelopes->make($profile->envelope, $profile->namespaces, $xml, $profile->action);

//         $respXml = $this->transmitter->send($profile->endpoint, $envelope, $profile->headers, $certPem, $keyPem);

//         return $this->parser->parse(DfeType::GTIN, $respXml);
//     }
// }
