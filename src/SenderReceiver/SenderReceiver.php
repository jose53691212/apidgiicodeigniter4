<?php

namespace DgiiEcf\SenderReceiver;

use DgiiEcf\Utils\DateTimeUtils;
use DgiiEcf\Transformers\Transformer;
use DOMDocument;
use Exception;

/**
 * Enumeración de códigos de no recibido
 */
enum NoReceivedCode: string
{
    case ERROR_ESPECIFICACION = '1';
    case ERROR_FIRMA_DIGITAL = '2';
    case ENVIO_DUPLICADO = '3';
    case RNC_COMPRADOR_NO_CORRESPONDE = '4';

    public function getDescription(): string
    {
        return match($this) {
            self::ERROR_ESPECIFICACION => 'Error de especificación',
            self::ERROR_FIRMA_DIGITAL => 'Error de Firma Digital',
            self::ENVIO_DUPLICADO => 'Envío duplicado',
            self::RNC_COMPRADOR_NO_CORRESPONDE => 'RNC Comprador no corresponde'
        };
    }
}

/**
 * Enumeración de estados de recepción
 */
enum ReceivedStatus: string
{
    case E_CF_RECIBIDO = '0';
    case E_CF_NO_RECIBIDO = '1';

    public function getDescription(): string
    {
        return match($this) {
            self::E_CF_RECIBIDO => 'e-CF Recibido',
            self::E_CF_NO_RECIBIDO => 'e-CF No Recibido'
        };
    }
}

/**
 * Clase para manejar comunicación emisor-receptor
 */
class SenderReceiver
{
    /** Tipos de e-NCF que no deberíamos recibir */
    private const EXCLUDED_ENCF_TYPES = ['32', '41', '43', '45', '46', '47'];
    
    /** Tipos de e-NCF válidos */
    private const VALID_ENCF_TYPES = ['31', '33', '34', '44'];

    /**
     * Parsea contenido multipart/form-data para obtener el XML
     * 
     * @param string $body Contenido del cuerpo de la petición
     * @param string $contentType Tipo de contenido
     * @param bool $isBase64Encoded Si el contenido está codificado en base64
     * @return array Array con filename y xmlContent
     */
    public function parseMultipart(string $body, string $contentType, bool $isBase64Encoded = false): array
    {
        // En una implementación real, necesitarías una librería para parsear multipart
        // Por simplicidad, esta es una implementación básica
        
        if ($isBase64Encoded) {
            $body = base64_decode($body);
        }

        // Buscar el boundary del multipart
        preg_match('/boundary=([^;]+)/', $contentType, $matches);
        if (!isset($matches[1])) {
            throw new Exception('Boundary no encontrado en Content-Type');
        }

        $boundary = trim($matches[1], '"');
        $parts = explode("--{$boundary}", $body);

        $filename = '';
        $xmlContent = '';

        foreach ($parts as $part) {
            if (empty(trim($part)) || trim($part) === '--') {
                continue;
            }

            if (strpos($part, 'Content-Disposition') !== false) {
                // Extraer filename
                if (preg_match('/filename="([^"]+)"/', $part, $filenameMatches)) {
                    $filename = $filenameMatches[1];
                }

                // Extraer contenido XML
                $headerEndPos = strpos($part, "\r\n\r\n");
                if ($headerEndPos !== false) {
                    $xmlContent = trim(substr($part, $headerEndPos + 4));
                }
            }
        }

        if (empty($filename) || empty($xmlContent)) {
            throw new Exception('Datos de formulario incompletos');
        }

        return [
            'filename' => $filename,
            'xmlContent' => $xmlContent
        ];
    }

    /**
     * Parsea un string XML simple a DOMDocument
     * 
     * @param string $xmlString Contenido XML
     * @return DOMDocument Documento DOM
     */
    public function simpleXMLParseBody(string $xmlString): DOMDocument
    {
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        if (!$dom->loadXML($xmlString)) {
            throw new Exception('Error al parsear el XML');
        }

        return $dom;
    }

    /**
     * Crea una respuesta XML para el endpoint receptor
     * 
     * @param string|DOMDocument $xml XML o documento DOM
     * @param string $receptorRNC RNC del receptor
     * @param ReceivedStatus $status Estado de recepción
     * @param NoReceivedCode|null $code Código de motivo no recibido
     * @return string XML de respuesta ARECF (no firmado)
     */
    public function getECFDataFromXML(
        $xml,
        string $receptorRNC,
        ReceivedStatus $status,
        ?NoReceivedCode $code = null
    ): string {
        $xmlDoc = $xml instanceof DOMDocument ? $xml : $this->simpleXMLParseBody($xml);

        // Extraer datos del XML
        $eNCF = $this->getElementText($xmlDoc, 'eNCF');
        $tipoeCF = $this->getElementText($xmlDoc, 'TipoeCF');
        $rncEmisor = $this->getElementText($xmlDoc, 'RNCEmisor');
        $rncComprador = $this->getElementText($xmlDoc, 'RNCComprador');

        // Validaciones
        if ($tipoeCF && in_array($tipoeCF, self::EXCLUDED_ENCF_TYPES)) {
            $code = NoReceivedCode::ERROR_ESPECIFICACION;
            $status = ReceivedStatus::E_CF_NO_RECIBIDO;
        }

        if ($receptorRNC !== $rncComprador) {
            $code = NoReceivedCode::RNC_COMPRADOR_NO_CORRESPONDE;
            $status = ReceivedStatus::E_CF_NO_RECIBIDO;
        }

        // Construir respuesta
        $response = [
            'ARECF' => [
                'DetalleAcusedeRecibo' => [
                    'Version' => '1.0',
                    'RNCEmisor' => $rncEmisor,
                    'RNCComprador' => $rncComprador,
                    'eNCF' => $eNCF,
                    'Estado' => $status->value,
                    'FechaHoraAcuseRecibo' => DateTimeUtils::getCurrentFormattedDateTime()
                ]
            ]
        ];

        // Agregar código de motivo solo si hay error
        if ($code !== null) {
            $response['ARECF']['DetalleAcusedeRecibo']['CodigoMotivoNoRecibido'] = $code->value;
        }

        // Convertir a XML
        $transformer = new Transformer();
        return $transformer->json2xml($response);
    }

    /**
     * Extrae el texto de un elemento XML
     * 
     * @param DOMDocument $xmlDoc Documento XML
     * @param string $tagName Nombre del tag
     * @return string Texto del elemento
     */
    private function getElementText(DOMDocument $xmlDoc, string $tagName): string
    {
        $elements = $xmlDoc->getElementsByTagName($tagName);
        if ($elements->length > 0) {
            return $elements->item(0)->textContent;
        }
        return '';
    }

    /**
     * Valida si un tipo de e-NCF es válido para recepción
     * 
     * @param string $tipoeCF Tipo de e-CF
     * @return bool True si es válido
     */
    public function isValidEncfType(string $tipoeCF): bool
    {
        return in_array($tipoeCF, self::VALID_ENCF_TYPES);
    }

    /**
     * Valida si un tipo de e-NCF debe ser excluido
     * 
     * @param string $tipoeCF Tipo de e-CF
     * @return bool True si debe ser excluido
     */
    public function isExcludedEncfType(string $tipoeCF): bool
    {
        return in_array($tipoeCF, self::EXCLUDED_ENCF_TYPES);
    }
}
