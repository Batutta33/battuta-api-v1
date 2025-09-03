<?php
namespace Contabipro\ApiV1\Application\Dfe;

use Contabipro\ApiV1\Contracts\Dfe\DfeTransmitterPort;
use Contabipro\ApiV1\Domain\Dfe\DfeProcessor;
use Contabipro\ApiV1\Domain\Dfe\DTO\DfeResult;
use Contabipro\ApiV1\Domain\Shared\Exception\DomainException;
use Contabipro\ApiV1\Contracts\Transaction\TransactionManager; // se quiser transação curta

final class DfeService
{
    public function __construct(
        private DfeProcessor        $processor,
        private DfeTransmitterPort  $transmitter,
        private ?TransactionManager $transaction = null // opcional
    ) {}

    public function emitirNfe(array $payload, int $codIbge, ?string $certPem, ?string $keyPem): DfeResult
    {
        // Transação curta opcional (persistir intenção, etc.)
        if ($this->transaction) {
            [$profile, $envelope] = $this->transaction->within(fn () => $this->processor->prepararNfe($payload, $codIbge, $certPem, $keyPem));
        } else {
            [$profile, $envelope] = $this->processor->prepararNfe($payload, $codIbge, $certPem, $keyPem);
        }

        $respXml = $this->transmitter->send($profile->endpoint, $envelope, $profile->headers, $certPem, $keyPem);
        $result  = $this->processor->interpretarNfe($respXml);

        if (!$result->ok) {
            // Exemplo de regra de negócio negando prosseguimento
            throw new DomainException(
                'dfe_nfe_failed',
                'Emissão não concluída',
                'Não foi possível concluir a emissão da NFe. Verifique os dados e tente novamente.'
            );
        }
        return $result;
    }

    public function emitirNfseAbrasf204(array $payload, int $codIbge, ?string $certPem, ?string $keyPem): DfeResult
    {
        if ($this->transaction) {
            [$profile, $envelope] = $this->transaction->within(fn () => $this->processor->prepararNfseAbrasf204($payload, $codIbge, $certPem, $keyPem));
        } else {
            [$profile, $envelope] = $this->processor->prepararNfseAbrasf204($payload, $codIbge, $certPem, $keyPem);
        }

        $respXml = $this->transmitter->send($profile->endpoint, $envelope, $profile->headers, $certPem, $keyPem);
        $result  = $this->processor->interpretarNfse($respXml);

        if (!$result->ok) {
            throw new DomainException(
                'dfe_nfse_failed',
                'Emissão não concluída',
                'Não foi possível concluir a emissão da NFSe. Verifique os dados e tente novamente.'
            );
        }
        return $result;
    }

    public function consultarGtin(array $payload, int $codIbge): DfeResult
    {
        if ($this->transaction) {
            [$profile, $envelope] = $this->transaction->within(fn () => $this->processor->prepararGtin($payload, $codIbge));
        } else {
            [$profile, $envelope] = $this->processor->prepararGtin($payload, $codIbge);
        }

        $respXml = $this->transmitter->send($profile->endpoint, $envelope, $profile->headers);
        $result  = $this->processor->interpretarGtin($respXml);

        if (!$result->ok) {
            throw new DomainException(
                'dfe_gtin_failed',
                'Consulta não concluída',
                'Não foi possível concluir a consulta de GTIN. Tente novamente.'
            );
        }
        return $result;
    }
}