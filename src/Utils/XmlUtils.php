<?php

namespace DgiiEcf\Utils;

use DOMDocument;
use DOMXPath;
use Exception;

/**
 * Utilidades para manejo de XML
 */
class XmlUtils
{
    /**
     * Convierte ECF32 a RFCE para envío como resumen
     * 
     * @param string $ecf32Xml XML ECF32 firmado
     * @return array Array con xml (RFCE) y codigoSeguridad
     */
    public static function convertECF32ToRFCE(string $ecf32Xml): array
    {
        $dom = new DOMDocument();
        if (!$dom->loadXML($ecf32Xml)) {
            throw new Exception('Error al cargar XML ECF32');
        }

        $xpath = new DOMXPath($dom);

        // Extraer datos necesarios del ECF32
        $rncEmisor = self::getXPathValue($xpath, '//RNCEmisor');
        $eNCF = self::getXPathValue($xpath, '//eNCF');
        $montoTotal = self::getXPathValue($xpath, '//MontoTotal');
        $fechaEmision = self::getXPathValue($xpath, '//FechaEmision');

        // Obtener código de seguridad de la firma
        $codigoSeguridad = SignatureUtils::getCodeSixDigitFromSignature($ecf32Xml);

        // Crear estructura RFCE
        $rfce = [
            'RFCE' => [
                'DetalleRFCE' => [
                    'Version' => '1.0',
                    'RNCEmisor' => $rncEmisor,
                    'eNCF' => $eNCF,
                    'MontoTotal' => $montoTotal,
                    'FechaEmision' => $fechaEmision,
                    'CodigoSeguridad' => $codigoSeguridad,
                    'FechaGeneracion' => DateTimeUtils::getCurrentFormattedDate()
                ]
            ]
        ];

        // Convertir a XML
        $transformer = new \DgiiEcf\Transformers\Transformer();
        $rfceXml = $transformer->json2xml($rfce);

        return [
            'xml' => $rfceXml,
            'securityCode' => $codigoSeguridad
        ];
    }

    /**
     * Extrae el contenido XML del cuerpo de respuesta
     * 
     * @param string $rawBody Cuerpo de respuesta crudo
     * @param string $lastTagName Último tag a buscar (por defecto ACECF)
     * @return string Contenido XML extraído
     */
    public static function getXmlFromBodyResponse(string $rawBody, string $lastTagName = 'ACECF'): string
    {
        $startIdx = strpos($rawBody, '<?xml');
        if ($startIdx === false) {
            throw new Exception('No se encontró declaración XML en el cuerpo de respuesta');
        }

        $endIdx = strrpos($rawBody, "</{$lastTagName}>");
        if ($endIdx === false) {
            throw new Exception("No se encontró el tag de cierre {$lastTagName}");
        }

        $endIdx += strlen("</{$lastTagName}>");
        
        return substr($rawBody, $startIdx, $endIdx - $startIdx);
    }

    /**
     * Edita el valor de un elemento XML
     * 
     * @param string $xml Contenido XML
     * @param string $elementName Nombre del elemento
     * @param string $newValue Nuevo valor
     * @return string XML modificado
     */
    public static function editXmlValue(string $xml, string $elementName, string $newValue): string
    {
        $dom = new DOMDocument();
        if (!$dom->loadXML($xml)) {
            throw new Exception('Error al cargar XML');
        }

        $elements = $dom->getElementsByTagName($elementName);
        if ($elements->length === 0) {
            throw new Exception("Elemento {$elementName} no encontrado");
        }

        $elements->item(0)->textContent = $newValue;
        
        return $dom->saveXML();
    }

    /**
     * Valida la estructura básica de un XML ECF
     * 
     * @param string $xml Contenido XML
     * @return bool True si la estructura es válida
     */
    public static function validateEcfStructure(string $xml): bool
    {
        try {
            $dom = new DOMDocument();
            if (!$dom->loadXML($xml)) {
                return false;
            }

            $xpath = new DOMXPath($dom);

            // Validar elementos básicos requeridos
            $requiredElements = [
                '//Version',
                '//TipoeCF',
                '//eNCF',
                '//RNCEmisor',
                '//MontoTotal'
            ];

            foreach ($requiredElements as $element) {
                if ($xpath->query($element)->length === 0) {
                    return false;
                }
            }

            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Obtiene el valor de un XPath
     * 
     * @param DOMXPath $xpath Objeto XPath
     * @param string $query Consulta XPath
     * @return string Valor encontrado o cadena vacía
     */
    private static function getXPathValue(DOMXPath $xpath, string $query): string
    {
        $nodes = $xpath->query($query);
        return $nodes->length > 0 ? $nodes->item(0)->textContent : '';
    }
}
