<?php

namespace DgiiEcf\Utils;

use DgiiEcf\Core\Environment;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Generador de códigos QR para comprobantes fiscales electrónicos
 */
class QRCodeGenerator
{
    /**
     * Genera URL de código QR para Factura de Consumo (FC)
     * 
     * @param string $rncEmisor RNC del emisor
     * @param string $encf e-NCF
     * @param float $montoTotal Monto total
     * @param string $codigoSeguridad Código de seguridad (6 dígitos)
     * @param Environment $environment Ambiente
     * @return string URL del código QR
     */
    public static function generateFcQRCodeURL(
        string $rncEmisor,
        string $encf,
        float $montoTotal,
        string $codigoSeguridad,
        Environment $environment
    ): string {
        $baseUrl = $environment->getFcBaseUrl();
        $envPath = strtolower($environment->value);
        
        return urlencode(
            "{$baseUrl}/{$envPath}/consultatimbrefc?" .
            "rncemisor={$rncEmisor}&" .
            "encf={$encf}&" .
            "montototal={$montoTotal}&" .
            "codigoseguridad={$codigoSeguridad}"
        );
    }

    /**
     * Genera URL de código QR para e-CF (Crédito Fiscal)
     * 
     * @param string $rncEmisor RNC del emisor
     * @param string $rncComprador RNC del comprador
     * @param string $encf e-NCF
     * @param float $montoTotal Monto total
     * @param string $fechaEmision Fecha de emisión (YYYY-MM-DD)
     * @param string $fechaFirma Fecha de firma (YYYY-MM-DD)
     * @param string $codigoSeguridad Código de seguridad
     * @param Environment $environment Ambiente
     * @return string URL del código QR
     */
    public static function generateEcfQRCodeURL(
        string $rncEmisor,
        string $rncComprador,
        string $encf,
        float $montoTotal,
        string $fechaEmision,
        string $fechaFirma,
        string $codigoSeguridad,
        Environment $environment
    ): string {
        $baseUrl = $environment->getBaseUrl();
        
        // Determinar parámetro del comprador según el tipo de e-NCF
        $rncCompradorParam = '';
        if (!preg_match('/E43|E47/i', $encf) && !empty($rncComprador)) {
            $rncCompradorParam = "rnccomprador={$rncComprador}&";
        }

        // Determinar el path basado en el ambiente
        $ambientePath = $environment === Environment::PROD ? 'ecf' : 'certecf';
        
        return urlencode(
            "{$baseUrl}/{$ambientePath}/ConsultaTimbre?" .
            "rncemisor={$rncEmisor}&" .
            $rncCompradorParam .
            "encf={$encf}&" .
            "fechaemision={$fechaEmision}&" .
            "montototal={$montoTotal}&" .
            "fechafirma={$fechaFirma}&" .
            "codigoseguridad={$codigoSeguridad}"
        );
    }

    /**
     * Genera imagen de código QR
     * 
     * @param string $url URL a codificar
     * @param int $size Tamaño del código QR (por defecto 200px)
     * @return string Código QR en formato base64
     */
    public static function generateQRCodeImage(string $url, int $size = 200): string
    {
        $options = new QROptions([
            'version' => 5,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => QRCode::ECC_L,
            'scale' => $size / 25, // Escala basada en el tamaño deseado
            'imageBase64' => true,
        ]);

        return (new QRCode($options))->render($url);
    }

    /**
     * Genera código QR en formato SVG
     * 
     * @param string $url URL a codificar
     * @param int $size Tamaño del código QR
     * @return string Código QR en formato SVG
     */
    public static function generateQRCodeSVG(string $url, int $size = 200): string
    {
        $options = new QROptions([
            'version' => 5,
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_L,
            'svgViewBoxSize' => $size,
        ]);

        return (new QRCode($options))->render($url);
    }
}
