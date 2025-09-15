<?php

namespace Config;

use DgiiEcf\Config\DgiiEcf as BaseDgiiEcf;
use DgiiEcf\Core\Environment;

/**
 * Ejemplo de configuración para DGII ECF
 * 
 * Copia este archivo a app/Config/DgiiEcf.php y ajusta los valores según tu entorno
 */
class DgiiEcf extends BaseDgiiEcf
{
    /**
     * Ambiente por defecto (DEV, CERT, PROD)
     * DEV = Ambiente de pruebas
     * CERT = Ambiente de certificación  
     * PROD = Ambiente de producción
     */
    public Environment $defaultEnvironment = Environment::DEV;

    /**
     * Configuración del certificado
     * Puedes usar 'path' para archivo local o 'base64' para certificado codificado
     */
    public array $certificate = [
        // Opción 1: Archivo local
        'path' => APPPATH . '../certificates/mi_certificado.p12',
        'password' => 'mi_password_secreto',
        
        // Opción 2: Certificado en base64 (útil para variables de entorno)
        // 'base64' => getenv('DGII_CERTIFICATE_BASE64'),
        // 'password' => getenv('DGII_CERTIFICATE_PASSWORD'),
    ];

    /**
     * RNC del emisor (tu empresa)
     */
    public string $rncEmisor = '123456789'; // Reemplaza con tu RNC

    /**
     * Configuración de timeouts para peticiones HTTP
     */
    public array $httpConfig = [
        'timeout' => 60,        // Aumentar si hay problemas de timeout
        'verify_ssl' => true,   // Mantener en true para seguridad
        'retry_attempts' => 3,  // Reintentos automáticos
    ];

    /**
     * Configuración de logging
     */
    public array $logging = [
        'enabled' => true,
        'level' => 'info',      // debug, info, warning, error
        'path' => WRITEPATH . 'logs/dgii-ecf/',
    ];

    /**
     * Configuración de cache para mejorar performance
     */
    public array $cache = [
        'enabled' => true,
        'ttl' => 3600,         // 1 hora
        'prefix' => 'dgii_ecf_',
    ];

    /**
     * Configuración para códigos QR
     */
    public array $qrCode = [
        'size' => 200,          // Tamaño en píxeles
        'format' => 'png',      // png o svg
        'error_correction' => 'L', // L, M, Q, H
    ];

    /**
     * Configuración de validaciones
     */
    public array $validation = [
        'validateXmlStructure' => true,  
        'validateSignatures' => true,   
        'validateCertificates' => true, 
    ];
}

/* 
EJEMPLO DE USO CON VARIABLES DE ENTORNO (.env):

# Certificado
DGII_CERTIFICATE_PATH="/path/to/certificate.p12"
DGII_CERTIFICATE_PASSWORD="mi_password"
DGII_CERTIFICATE_BASE64="base64_encoded_certificate_content"

# Configuración
DGII_RNC_EMISOR="123456789"
DGII_ENVIRONMENT="DEV"

# Luego en el config:
public array $certificate = [
    'path' => getenv('DGII_CERTIFICATE_PATH'),
    'password' => getenv('DGII_CERTIFICATE_PASSWORD'),
    'base64' => getenv('DGII_CERTIFICATE_BASE64'),
];

public string $rncEmisor = getenv('DGII_RNC_EMISOR');
*/
