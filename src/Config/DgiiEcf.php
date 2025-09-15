<?php

namespace DgiiEcf\Config;

use CodeIgniter\Config\BaseConfig;
use DgiiEcf\Core\Environment;

/**
 * Configuración para DGII ECF
 */
class DgiiEcf extends BaseConfig
{
    /**
     * Ambiente por defecto (DEV, CERT, PROD)
     */
    public Environment $defaultEnvironment = Environment::DEV;

    /**
     * Configuración del certificado
     */
    public array $certificate = [
        'path' => '',           // Ruta del archivo .p12
        'password' => '',       // Contraseña del certificado
        'base64' => '',         // Certificado en base64 (alternativa a path)
    ];

    /**
     * RNC del emisor
     */
    public string $rncEmisor = '';

    /**
     * Configuración de timeouts para peticiones HTTP
     */
    public array $httpConfig = [
        'timeout' => 30,        // Timeout en segundos
        'verify_ssl' => true,   // Verificar certificados SSL
        'retry_attempts' => 3,  // Intentos de reintento
    ];

    /**
     * Configuración de logging
     */
    public array $logging = [
        'enabled' => true,      // Habilitar logging
        'level' => 'info',      // Nivel de log (debug, info, warning, error)
        'path' => WRITEPATH . 'logs/dgii-ecf/', // Directorio de logs
    ];

    /**
     * Configuración de cache
     */
    public array $cache = [
        'enabled' => true,      // Habilitar cache
        'ttl' => 3600,         // TTL por defecto en segundos
        'prefix' => 'dgii_ecf_', // Prefijo para claves de cache
    ];

    /**
     * URLs de servicios DGII (normalmente no necesitas cambiar esto)
     */
    public array $serviceUrls = [
        'dev' => [
            'base' => 'https://ecf.dgii.gov.do/testecf',
            'fc' => 'https://fc.dgii.gov.do/testecf',
            'status' => 'https://ecf.dgii.gov.do',
        ],
        'cert' => [
            'base' => 'https://ecf.dgii.gov.do/certecf',
            'fc' => 'https://fc.dgii.gov.do/certecf',
            'status' => 'https://ecf.dgii.gov.do',
        ],
        'prod' => [
            'base' => 'https://ecf.dgii.gov.do/ecf',
            'fc' => 'https://fc.dgii.gov.do/ecf',
            'status' => 'https://ecf.dgii.gov.do',
        ],
    ];

    /**
     * Configuración para generación de códigos QR
     */
    public array $qrCode = [
        'size' => 200,          // Tamaño por defecto en píxeles
        'format' => 'png',      // Formato por defecto (png, svg)
        'error_correction' => 'L', // Nivel de corrección de errores
    ];

    /**
     * Configuración de validaciones
     */
    public array $validation = [
        'validateXmlStructure' => true,  // Validar estructura XML
        'validateSignatures' => true,   // Validar firmas digitales
        'validateCertificates' => true, // Validar certificados
    ];
}
