<?php

namespace DgiiEcf\Providers;

use CodeIgniter\Config\BaseService;
use DgiiEcf\Core\ECF;
use DgiiEcf\Core\P12Reader;
use DgiiEcf\Core\Environment;
use DgiiEcf\Signature\Signature;
use DgiiEcf\Transformers\Transformer;
use DgiiEcf\SenderReceiver\SenderReceiver;
use DgiiEcf\CustomAuthentication\CustomAuthentication;
use DgiiEcf\Config\DgiiEcf as DgiiEcfConfig;

/**
 * Proveedor de servicios para DGII ECF
 */
class DgiiEcfServiceProvider extends BaseService
{
    /**
     * Obtiene una instancia del servicio ECF principal
     * 
     * @param bool $getShared Si obtener instancia compartida
     * @return ECF
     */
    public static function ecf(bool $getShared = true): ECF
    {
        if ($getShared) {
            return static::getSharedInstance('ecf');
        }

        $config = config('DgiiEcf');
        $p12Reader = static::p12Reader();
        
        // Leer certificado según configuración
        if (!empty($config->certificate['base64'])) {
            $certs = $p12Reader->getKeyFromStringBase64($config->certificate['base64']);
        } elseif (!empty($config->certificate['path'])) {
            $certs = $p12Reader->getKeyFromFile($config->certificate['path']);
        } else {
            throw new \Exception('Configuración de certificado no válida. Debe especificar path o base64.');
        }

        return new ECF($certs, $config->defaultEnvironment);
    }

    /**
     * Obtiene una instancia del lector de certificados P12
     * 
     * @param bool $getShared Si obtener instancia compartida
     * @return P12Reader
     */
    public static function p12Reader(bool $getShared = true): P12Reader
    {
        if ($getShared) {
            return static::getSharedInstance('p12Reader');
        }

        $config = config('DgiiEcf');
        
        if (empty($config->certificate['password'])) {
            throw new \Exception('Contraseña del certificado no configurada');
        }

        return new P12Reader($config->certificate['password']);
    }

    /**
     * Obtiene una instancia del firmador de documentos
     * 
     * @param string|null $privateKey Clave privada (opcional, se obtiene del certificado configurado)
     * @param string|null $certificate Certificado (opcional, se obtiene del certificado configurado)
     * @param bool $getShared Si obtener instancia compartida
     * @return Signature
     */
    public static function signature(
        ?string $privateKey = null,
        ?string $certificate = null,
        bool $getShared = true
    ): Signature {
        if ($getShared && $privateKey === null && $certificate === null) {
            return static::getSharedInstance('signature');
        }

        // Si no se proporcionan las claves, obtenerlas de la configuración
        if ($privateKey === null || $certificate === null) {
            $config = config('DgiiEcf');
            $p12Reader = static::p12Reader();
            
            if (!empty($config->certificate['base64'])) {
                $certs = $p12Reader->getKeyFromStringBase64($config->certificate['base64']);
            } elseif (!empty($config->certificate['path'])) {
                $certs = $p12Reader->getKeyFromFile($config->certificate['path']);
            } else {
                throw new \Exception('Configuración de certificado no válida');
            }

            $privateKey = $certs->getPrivateKey();
            $certificate = $certs->getCertificate();
        }

        return new Signature($privateKey, $certificate);
    }

    /**
     * Obtiene una instancia del transformador JSON/XML
     * 
     * @param bool $getShared Si obtener instancia compartida
     * @return Transformer
     */
    public static function transformer(bool $getShared = true): Transformer
    {
        if ($getShared) {
            return static::getSharedInstance('transformer');
        }

        return new Transformer();
    }

    /**
     * Obtiene una instancia del manejador emisor-receptor
     * 
     * @param bool $getShared Si obtener instancia compartida
     * @return SenderReceiver
     */
    public static function senderReceiver(bool $getShared = true): SenderReceiver
    {
        if ($getShared) {
            return static::getSharedInstance('senderReceiver');
        }

        return new SenderReceiver();
    }

    /**
     * Obtiene una instancia de autenticación personalizada
     * 
     * @param bool $getShared Si obtener instancia compartida
     * @return CustomAuthentication
     */
    public static function customAuthentication(bool $getShared = true): CustomAuthentication
    {
        if ($getShared) {
            return static::getSharedInstance('customAuthentication');
        }

        $config = config('DgiiEcf');
        $p12Reader = static::p12Reader();
        
        // Leer certificado según configuración
        if (!empty($config->certificate['base64'])) {
            $certs = $p12Reader->getKeyFromStringBase64($config->certificate['base64']);
        } elseif (!empty($config->certificate['path'])) {
            $certs = $p12Reader->getKeyFromFile($config->certificate['path']);
        } else {
            throw new \Exception('Configuración de certificado no válida');
        }

        return new CustomAuthentication($certs);
    }

    /**
     * Obtiene la configuración de DGII ECF
     * 
     * @return DgiiEcfConfig
     */
    public static function config(): DgiiEcfConfig
    {
        return config('DgiiEcf');
    }
}
