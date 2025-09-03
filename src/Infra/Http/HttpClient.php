<?php 

namespace Contabipro\ApiV1\Infra\Http;

class HttpClient
{
  public $ssl;
  public $ssl_key;
  public $ssl_password;
  public $endpoint;
  public $method;
  public $headers;
  public $body;

  function request()
  {
    $options[CURLOPT_URL] = $this->endpoint;
    $options[CURLOPT_RETURNTRANSFER] = true;
    $options[CURLOPT_ENCODING] = "";
    $options[CURLOPT_MAXREDIRS] = 10;
    $options[CURLOPT_TIMEOUT] = 0;
    $options[CURLOPT_FOLLOWLOCATION] = true;
    $options[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_1_1;
    $options[CURLOPT_CUSTOMREQUEST] = $this->method;

    //bloco de verificação do servidor de destino
    $options[CURLOPT_SSL_VERIFYPEER] = false;
    $options[CURLOPT_CAINFO] = ''; //certificados intermediários
    $options[CURLOPT_SSL_VERIFYHOST] = 2;

    //se possui certificado body
    if ($this->body) {
      $options[CURLOPT_POSTFIELDS] = $this->body;
    }
    //se possui certificado ssl
    if ($this->ssl) {
      $options[CURLOPT_SSLCERT] = $this->ssl;
    }
    //se possui chave privada do certificado ssl
    if ($this->ssl_key) {
      $options[CURLOPT_SSLKEY] = $this->ssl_key;
    }
    //se possui senha do certificado ssl
    if ($this->ssl_password) {
      $options[CURLOPT_SSLCERTPASSWD] =  $this->ssl_password; // para certificados .p12
      $options[CURLOPT_KEYPASSWD] =  $this->ssl_password; // para certificados .pem
    }
    //se possui headers
    if ($this->headers) {
      $options[CURLOPT_HTTPHEADER] = $this->headers;
    }

    //inclui os cabeçalhos da resposta
    $options[CURLOPT_HEADER] = true;

    $curl = curl_init();
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);

    //obtém o status HTTP da resposta
    $errno       = curl_errno($curl);
    $error       = curl_error($curl);
    $http_status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $hdr_size    = curl_getinfo($curl, CURLINFO_HEADER_SIZE);

    $header = ($response !== false) ? substr($response, 0, $hdr_size) : '';
    $body   = ($response !== false) ? substr($response, $hdr_size)    : '';

    curl_close($curl);

    // monta retorno
    return [
      'status' => $http_status,
      'errno'  => $errno,
      'error'  => $error,
      'header' => $header,
      'body'   => $body,
    ];
  }
}