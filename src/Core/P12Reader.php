<?php

namespace DgiiEcf\Core;

use phpseclib3\File\X509;
use phpseclib3\Crypt\RSA;
use phpseclib3\File\ASN1;
use DgiiEcf\Core\P12ReaderData;
use Exception;

/**
 * Lector de certificados PKCS#12 (.p12)
 */
class P12Reader
{
    private string $passphrase;

    public function __construct(string $passphrase)
    {
        $this->passphrase = $passphrase;
    }

    /**
     * Obtiene la clave y certificado de un archivo .p12
     */
    public function getKeyFromFile(string $fileName): P12ReaderData
    {
        if (!file_exists($fileName)) {
            throw new Exception("Archivo de certificado no encontrado: {$fileName}");
        }

        $p12Content = file_get_contents($fileName);
        if ($p12Content === false) {
            throw new Exception("No se pudo leer el archivo de certificado");
        }

        return $this->getKeyFromContent($p12Content);
    }

    /**
     * Obtiene la clave y certificado de contenido .p12 en base64
     */
    public function getKeyFromStringBase64(string $p12Base64): P12ReaderData
    {
        $p12Content = base64_decode($p12Base64);
        if ($p12Content === false) {
            throw new Exception("Error al decodificar el certificado base64");
        }

        return $this->getKeyFromContent($p12Content);
    }

    /**
     * Procesa el contenido del certificado PKCS#12
     */
    private function getKeyFromContent(string $p12Content): P12ReaderData
    {
        // Parsear el archivo PKCS#12
        $pkcs12 = [];
        if (!openssl_pkcs12_read($p12Content, $pkcs12, $this->passphrase)) {
            throw new Exception("Error al leer el certificado PKCS#12. Verifique la contraseña.");
        }

        $privateKey = $pkcs12['pkey'] ?? null;
        $certificate = $pkcs12['cert'] ?? null;

        if (!$privateKey || !$certificate) {
            throw new Exception("No se pudo extraer la clave privada o el certificado");
        }

        // Obtener la clave pública del certificado
        $publicKey = $this->getPublicKeyFromCert($certificate);

        return new P12ReaderData($privateKey, $certificate, $publicKey);
    }

    /**
     * Extrae la clave pública de un certificado
     */
    private function getPublicKeyFromCert(string $certPem): string
    {
        $resource = openssl_pkey_get_public($certPem);
        if ($resource === false) {
            throw new Exception("Error al extraer la clave pública del certificado");
        }

        $keyDetails = openssl_pkey_get_details($resource);
        if ($keyDetails === false) {
            throw new Exception("Error al obtener los detalles de la clave pública");
        }

        return $keyDetails['key'];
    }

    /**
     * Obtiene información básica del certificado desde un archivo
     */
    public function getCertificateInfo(string $fileName): array
    {
        if (!file_exists($fileName)) {
            throw new Exception("Archivo de certificado no encontrado: {$fileName}");
        }

        $p12Content = file_get_contents($fileName);
        if ($p12Content === false) {
            throw new Exception("No se pudo leer el archivo de certificado");
        }

        return $this->getCertificateInfoFromContent($p12Content);
    }

    /**
     * Obtiene información básica del certificado desde contenido base64
     */
    public function getCertificateInfoFromBase64(string $p12Base64): array
    {
        $p12Content = base64_decode($p12Base64);
        if ($p12Content === false) {
            throw new Exception("Error al decodificar el certificado base64");
        }

        return $this->getCertificateInfoFromContent($p12Content);
    }

    /**
     * Extrae información del certificado
     */
    private function getCertificateInfoFromContent(string $p12Content): array
    {
        $pkcs12 = [];
        if (!openssl_pkcs12_read($p12Content, $pkcs12, $this->passphrase)) {
            throw new Exception("Error al leer el certificado PKCS#12");
        }

        $certificate = $pkcs12['cert'];
        $certData = openssl_x509_parse($certificate);
        
        if ($certData === false) {
            throw new Exception("Error al parsear el certificado");
        }

        return [
            'subject' => $this->formatDN($certData['subject']),
            'issuer' => $this->formatDN($certData['issuer']),
            'validFrom' => new \DateTime('@' . $certData['validFrom_time_t']),
            'validTo' => new \DateTime('@' . $certData['validTo_time_t']),
            'serialNumber' => $certData['serialNumber'] ?? $certData['serialNumberHex'] ?? ''
        ];
    }

    /**
     * Formatea un Distinguished Name
     */
    private function formatDN(array $dn): string
    {
        $parts = [];
        foreach ($dn as $key => $value) {
            $parts[] = "{$key}={$value}";
        }
        return implode(', ', $parts);
    }
}
