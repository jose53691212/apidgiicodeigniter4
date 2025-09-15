<?php

namespace DgiiEcf\Utils;

use DOMDocument;
use Exception;

/**
 * Utilidades para manejo de firmas digitales
 */
class SignatureUtils
{
    /**
     * Obtiene los primeros 6 dígitos del hash del SignatureValue
     * Código de Seguridad para facturas de consumo electrónica menor a DOP$250 mil
     * 
     * @param string $signedXml XML firmado
     * @return string Primeros 6 dígitos del hash
     */
    public static function getCodeSixDigitFromSignature(string $signedXml): string
    {
        $dom = new DOMDocument();
        if (!$dom->loadXML($signedXml)) {
            throw new Exception('Error al cargar el XML');
        }

        $signatureValues = $dom->getElementsByTagName('SignatureValue');
        if ($signatureValues->length === 0) {
            throw new Exception('SignatureValue no encontrado en el XML');
        }

        $signatureValue = $signatureValues->item(0)->textContent;
        if (empty($signatureValue)) {
            throw new Exception('SignatureValue está vacío');
        }

        return substr($signatureValue, 0, 6);
    }

    /**
     * Valida si un XML contiene una firma digital válida
     * 
     * @param string $signedXml XML firmado
     * @return bool True si contiene firma válida
     */
    public static function hasValidSignature(string $signedXml): bool
    {
        try {
            $dom = new DOMDocument();
            if (!$dom->loadXML($signedXml)) {
                return false;
            }

            // Verificar que existan los elementos de firma
            $signatures = $dom->getElementsByTagName('Signature');
            if ($signatures->length === 0) {
                return false;
            }

            $signatureValues = $dom->getElementsByTagName('SignatureValue');
            if ($signatureValues->length === 0) {
                return false;
            }

            $digestValues = $dom->getElementsByTagName('DigestValue');
            if ($digestValues->length === 0) {
                return false;
            }

            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Extrae el certificado X509 de un XML firmado
     * 
     * @param string $signedXml XML firmado
     * @return string|null Certificado X509 en formato PEM o null si no se encuentra
     */
    public static function extractX509Certificate(string $signedXml): ?string
    {
        try {
            $dom = new DOMDocument();
            if (!$dom->loadXML($signedXml)) {
                return null;
            }

            $x509Certificates = $dom->getElementsByTagName('X509Certificate');
            if ($x509Certificates->length === 0) {
                return null;
            }

            $certData = $x509Certificates->item(0)->textContent;
            if (empty($certData)) {
                return null;
            }

            // Agregar headers PEM si no existen
            if (strpos($certData, '-----BEGIN CERTIFICATE-----') === false) {
                $certData = "-----BEGIN CERTIFICATE-----\n" . 
                           chunk_split($certData, 64, "\n") . 
                           "-----END CERTIFICATE-----";
            }

            return $certData;
        } catch (Exception $e) {
            return null;
        }
    }
}
