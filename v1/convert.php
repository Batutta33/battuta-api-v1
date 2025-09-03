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

function convertPfxToPem($pfxFilePath, $pfxPassword, $outputDir, $name)
{
    // Read the PFX file
    $pfxContent = file_get_contents($pfxFilePath);

    if ($pfxContent === false) {
        throw new Exception("Could not read the PFX file.");
    }

    // Extract the certificates and private key from the PFX file
    $certificates = [];
    if (!openssl_pkcs12_read($pfxContent, $certificates, $pfxPassword)) {
        throw new Exception("Could not parse the PFX file. Check the password.");
    }

    // Save the certificate to a PEM file
    $certificatePem = $certificates['cert'];
    $certificateFile = $outputDir . '/' . $name . '.pem';
    if (file_put_contents($certificateFile, $certificatePem) === false) {
        throw new Exception("Could not write the certificate PEM file.");
    }

    // Save the private key to a PEM file
    $privateKeyPem = $certificates['pkey'];
    $privateKeyFile = $outputDir . '/' . $name . '.key.pem';
    if (file_put_contents($privateKeyFile, $privateKeyPem) === false) {
        throw new Exception("Could not write the private key PEM file.");
    }

    // Save the CA certificates (if present) to a PEM file
    // if (isset($certificates['extracerts']) && !empty($certificates['extracerts'])) {
    //     $caCertificatesPem = implode("\n", $certificates['extracerts']);
    //     $caCertificatesFile = $outputDir . '/ca_certificates.pem';
    //     if (file_put_contents($caCertificatesFile, $caCertificatesPem) === false) {
    //         throw new Exception("Could not write the CA certificates PEM file.");
    //     }
    // }

    // Parse the certificate to extract owner document and validity
    $certData = openssl_x509_parse($certificatePem);

    // Extract owner document (CPF or CNPJ)
    $ownerDocument = null;
    if (isset($certData['subject']['1.2.840.113549.1.9.1'])) {
        $ownerDocument = $certData['subject']['1.2.840.113549.1.9.1']; // OID for emailAddress
    }
    if (isset($certData['subject']['2.5.4.5'])) {
        $ownerDocument = $certData['subject']['2.5.4.5']; // OID for serialNumber, often used for CPF/CNPJ in Brazilian certificates
    }

    // Extract validity period
    $validFrom = date('Y-m-d H:i:s', $certData['validFrom_time_t']);
    $validTo = date('Y-m-d H:i:s', $certData['validTo_time_t']);

    return [
        'private_key' => $privateKeyFile,
        'certificate' => $certificateFile,
        'ca_certificates' => $caCertificatesFile ?? null,
        'owner_document' => $ownerDocument,
        'valid_from' => $validFrom,
        'valid_to' => $validTo
    ];
}

// Example usage
try {
    $pfxFilePath = '/var/www/contabipro/api.contabipro.com.br/v1/certs/aaa.pfx';
    $pfxPassword = 'Edu133102';
    $outputDir = '/var/www/contabipro/api.contabipro.com.br/v1/certs';
    $name = 'eduardoAAA';

    $pemFiles = convertPfxToPem($pfxFilePath, $pfxPassword, $outputDir, $name);

    echo "PEM files generated successfully:\n";
    echo "Private Key: " . $pemFiles['private_key'] . "\n";
    echo "Certificate: " . $pemFiles['certificate'] . "\n";
    if ($pemFiles['ca_certificates']) {
        echo "CA Certificates: " . $pemFiles['ca_certificates'] . "\n";
    }
    echo "Owner Document: " . $pemFiles['owner_document'] . "\n";
    echo "Valid From: " . $pemFiles['valid_from'] . "\n";
    echo "Valid To: " . $pemFiles['valid_to'] . "\n";
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
