<?php

namespace DgiiEcf;

/**
 * Clase principal de DGII ECF para CodeIgniter 4
 * 
 * Esta clase proporciona una interfaz simplificada para acceder a todos los servicios
 * de la librería DGII ECF en aplicaciones CodeIgniter 4.
 */
class DgiiEcf
{
    /**
     * Obtiene una instancia del servicio ECF principal
     */
    public static function ecf(): \DgiiEcf\Core\ECF
    {
        return \DgiiEcf\Providers\DgiiEcfServiceProvider::ecf();
    }

    /**
     * Obtiene una instancia del lector de certificados P12
     */
    public static function p12Reader(): \DgiiEcf\Core\P12Reader
    {
        return \DgiiEcf\Providers\DgiiEcfServiceProvider::p12Reader();
    }

    /**
     * Obtiene una instancia del firmador de documentos
     */
    public static function signature(
        ?string $privateKey = null,
        ?string $certificate = null
    ): \DgiiEcf\Signature\Signature {
        return \DgiiEcf\Providers\DgiiEcfServiceProvider::signature($privateKey, $certificate);
    }

    /**
     * Obtiene una instancia del transformador JSON/XML
     */
    public static function transformer(): \DgiiEcf\Transformers\Transformer
    {
        return \DgiiEcf\Providers\DgiiEcfServiceProvider::transformer();
    }

    /**
     * Obtiene una instancia del manejador emisor-receptor
     */
    public static function senderReceiver(): \DgiiEcf\SenderReceiver\SenderReceiver
    {
        return \DgiiEcf\Providers\DgiiEcfServiceProvider::senderReceiver();
    }

    /**
     * Obtiene una instancia de autenticación personalizada
     */
    public static function customAuthentication(): \DgiiEcf\CustomAuthentication\CustomAuthentication
    {
        return \DgiiEcf\Providers\DgiiEcfServiceProvider::customAuthentication();
    }

    /**
     * Obtiene la configuración de DGII ECF
     */
    public static function config(): \DgiiEcf\Config\DgiiEcf
    {
        return \DgiiEcf\Providers\DgiiEcfServiceProvider::config();
    }

    /**
     * Acceso directo a utilidades de fecha y hora
     */
    public static function dateUtils(): string
    {
        return \DgiiEcf\Utils\DateTimeUtils::class;
    }

    /**
     * Acceso directo a utilidades de firma
     */
    public static function signatureUtils(): string
    {
        return \DgiiEcf\Utils\SignatureUtils::class;
    }

    /**
     * Acceso directo a generador de QR
     */
    public static function qrGenerator(): string
    {
        return \DgiiEcf\Utils\QRCodeGenerator::class;
    }

    /**
     * Acceso directo a utilidades XML
     */
    public static function xmlUtils(): string
    {
        return \DgiiEcf\Utils\XmlUtils::class;
    }

    /**
     * Acceso directo a generador aleatorio
     */
    public static function randomGenerator(): string
    {
        return \DgiiEcf\Utils\RandomGenerator::class;
    }
}
