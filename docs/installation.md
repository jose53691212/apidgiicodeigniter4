# Guía de Instalación Completa

## Requisitos del Sistema

### Requisitos Mínimos

- **PHP**: 8.1 o superior
- **CodeIgniter**: 4.3 o superior
- **Extensiones PHP requeridas**:
  - `openssl` (para manejo de certificados)
  - `dom` (para procesamiento XML)
  - `curl` (para peticiones HTTP)
  - `gd` o `imagick` (para generación de códigos QR)
  - `json` (normalmente incluido)
  - `mbstring` (para manejo de strings)

### Verificar Extensiones

```bash
php -m | grep -E "(openssl|dom|curl|gd|json|mbstring)"
```

## Instalación

### 1. Instalar via Composer

```bash
composer require dgii-ecf/codeigniter4
```

### 2. Configuración Inicial

#### A. Copiar Archivo de Configuración

```bash
# Desde la raíz de tu proyecto CodeIgniter 4
cp vendor/dgii-ecf/codeigniter4/examples/config_example.php app/Config/DgiiEcf.php
```

#### B. Configurar Certificado Digital

Tienes dos opciones para configurar tu certificado:

**Opción 1: Archivo Local**

```php
// app/Config/DgiiEcf.php
public array $certificate = [
    'path' => APPPATH . '../certificates/mi_certificado.p12',
    'password' => 'mi_password_secreto',
];
```

**Opción 2: Base64 (recomendado para producción)**

```php
// app/Config/DgiiEcf.php
public array $certificate = [
    'base64' => getenv('DGII_CERTIFICATE_BASE64'),
    'password' => getenv('DGII_CERTIFICATE_PASSWORD'),
];
```

#### C. Configurar Variables de Entorno

Crea o edita tu archivo `.env`:

```env
# Certificado DGII
DGII_CERTIFICATE_PATH="/ruta/completa/al/certificado.p12"
DGII_CERTIFICATE_PASSWORD="tu_password_del_certificado"
DGII_CERTIFICATE_BASE64="base64_encoded_certificate_content"

# Configuración de empresa
DGII_RNC_EMISOR="tu_rnc_emisor"
DGII_ENVIRONMENT="DEV"  # DEV, CERT, o PROD

# Configuración opcional
DGII_TIMEOUT="60"
DGII_ENABLE_CACHE="true"
DGII_ENABLE_LOGGING="true"
```

### 3. Estructura de Directorios Recomendada

```
project_root/
├── app/
│   ├── Config/
│   │   └── DgiiEcf.php          # Tu configuración
│   └── Controllers/
│       ├── InvoiceController.php # Tus controladores
│       └── ReceiverController.php
├── certificates/                 # Directorio para certificados
│   └── mi_certificado.p12       # Tu certificado (NO incluir en git)
├── writable/
│   └── logs/
│       └── dgii-ecf/            # Logs de la librería
└── vendor/
    └── dgii-ecf/codeigniter4/   # Librería instalada
```

### 4. Configuración de Seguridad

#### A. Proteger Certificados

```bash
# Crear directorio para certificados
mkdir certificates
chmod 700 certificates

# Establecer permisos restrictivos al certificado
chmod 600 certificates/mi_certificado.p12
```

#### B. Gitignore

Agregar a tu `.gitignore`:

```gitignore
# Certificados DGII
certificates/
*.p12
*.pfx

# Variables de entorno
.env

# Logs específicos
writable/logs/dgii-ecf/
```

### 5. Configuración Avanzada

#### A. Configuración con Variables de Entorno

```php
<?php
// app/Config/DgiiEcf.php

namespace Config;

use DgiiEcf\Config\DgiiEcf as BaseDgiiEcf;
use DgiiEcf\Core\Environment;

class DgiiEcf extends BaseDgiiEcf
{
    public Environment $defaultEnvironment;
    
    public function __construct()
    {
        parent::__construct();
        
        // Configurar ambiente desde .env
        $env = getenv('DGII_ENVIRONMENT') ?: 'DEV';
        $this->defaultEnvironment = match($env) {
            'PROD' => Environment::PROD,
            'CERT' => Environment::CERT,
            default => Environment::DEV
        };
    }

    public array $certificate = [
        'path' => null,     // Se configurará en __construct
        'password' => null, // Se configurará en __construct
        'base64' => null,   // Se configurará en __construct
    ];

    public string $rncEmisor = '';

    public function __construct()
    {
        parent::__construct();
        
        // Configurar certificado desde variables de entorno
        $this->certificate = [
            'path' => getenv('DGII_CERTIFICATE_PATH') ?: null,
            'password' => getenv('DGII_CERTIFICATE_PASSWORD') ?: '',
            'base64' => getenv('DGII_CERTIFICATE_BASE64') ?: null,
        ];
        
        $this->rncEmisor = getenv('DGII_RNC_EMISOR') ?: '';
        
        // Configuración HTTP desde .env
        if ($timeout = getenv('DGII_TIMEOUT')) {
            $this->httpConfig['timeout'] = (int)$timeout;
        }
        
        // Configuración de cache desde .env
        if (getenv('DGII_ENABLE_CACHE') === 'false') {
            $this->cache['enabled'] = false;
        }
        
        // Configuración de logging desde .env
        if (getenv('DGII_ENABLE_LOGGING') === 'false') {
            $this->logging['enabled'] = false;
        }
    }
}
```

#### B. Servicios Personalizados

```php
<?php
// app/Config/Services.php

namespace Config;

use CodeIgniter\Config\BaseService;
use DgiiEcf\Providers\DgiiEcfServiceProvider;

class Services extends BaseService
{
    /**
     * Servicio personalizado para DGII ECF
     */
    public static function dgiiEcf(bool $getShared = true)
    {
        return DgiiEcfServiceProvider::ecf($getShared);
    }
    
    /**
     * Servicio para firma de documentos
     */
    public static function dgiiSignature(bool $getShared = true)
    {
        return DgiiEcfServiceProvider::signature(null, null, $getShared);
    }
    
    /**
     * Servicio para transformación JSON/XML
     */
    public static function dgiiTransformer(bool $getShared = true)
    {
        return DgiiEcfServiceProvider::transformer($getShared);
    }
}
```

### 6. Validación de Instalación

Crea un controlador de prueba:

```php
<?php
// app/Controllers/DgiiTest.php

namespace App\Controllers;

use CodeIgniter\Controller;
use DgiiEcf\DgiiEcf;

class DgiiTest extends Controller
{
    public function testInstallation()
    {
        try {
            // 1. Verificar configuración
            $config = DgiiEcf::config();
            
            if (empty($config->rncEmisor)) {
                throw new \Exception('RNC emisor no configurado');
            }
            
            // 2. Verificar certificado
            $p12Reader = DgiiEcf::p12Reader();
            
            if (!empty($config->certificate['path'])) {
                $certInfo = $p12Reader->getCertificateInfo($config->certificate['path']);
            } elseif (!empty($config->certificate['base64'])) {
                $certInfo = $p12Reader->getCertificateInfoFromBase64($config->certificate['base64']);
            } else {
                throw new \Exception('Certificado no configurado');
            }
            
            // 3. Verificar servicios
            $ecf = DgiiEcf::ecf();
            $transformer = DgiiEcf::transformer();
            $signature = DgiiEcf::signature();
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Instalación correcta',
                'data' => [
                    'environment' => $config->defaultEnvironment->value,
                    'rnc_emisor' => $config->rncEmisor,
                    'certificate_valid_until' => $certInfo['validTo']->format('Y-m-d'),
                    'services_loaded' => [
                        'ecf' => class_basename($ecf),
                        'transformer' => class_basename($transformer),
                        'signature' => class_basename($signature),
                    ]
                ]
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error en la instalación: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
}
```

### 7. Prueba de Conectividad

```php
public function testConnectivity()
{
    try {
        $ecf = DgiiEcf::ecf();
        
        // Intentar autenticación (sin enviar documentos)
        $tokenData = $ecf->authenticate();
        
        return $this->response->setJSON([
            'success' => true,
            'message' => 'Conectividad con DGII exitosa',
            'token_expires' => $tokenData->expira
        ]);
        
    } catch (\Exception $e) {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Error de conectividad: ' . $e->getMessage()
        ])->setStatusCode(500);
    }
}
```

### 8. Rutas de Prueba

```php
// app/Config/Routes.php
$routes->group('dgii-test', function($routes) {
    $routes->get('installation', 'DgiiTest::testInstallation');
    $routes->get('connectivity', 'DgiiTest::testConnectivity');
});
```

Visita: `http://tu-dominio/dgii-test/installation`

### 9. Troubleshooting Común

#### Error: "Certificate key and Pem are not defined"
- Verificar ruta del certificado
- Verificar contraseña del certificado
- Verificar permisos del archivo

#### Error: "Unable to get pen certificate"
- Verificar que el archivo .p12 no esté corrupto
- Verificar contraseña correcta

#### Error: "Error al cargar el XML"
- Verificar extensión DOM habilitada
- Verificar formato de datos de entrada

#### Error de conectividad
- Verificar conexión a internet
- Verificar que no haya firewall bloqueando
- Verificar certificados SSL del sistema

### 10. Configuración de Producción

#### A. Variables de Entorno de Producción

```env
# Producción
DGII_ENVIRONMENT="PROD"
DGII_CERTIFICATE_BASE64="contenido_base64_del_certificado"
DGII_CERTIFICATE_PASSWORD="password_seguro"
DGII_RNC_EMISOR="tu_rnc_real"

# Configuración optimizada
DGII_TIMEOUT="30"
DGII_ENABLE_CACHE="true"
DGII_ENABLE_LOGGING="true"
```

#### B. Configuración de Logs

```php
// Configuración específica para producción
public array $logging = [
    'enabled' => true,
    'level' => 'warning', // Solo warnings y errores en producción
    'path' => WRITEPATH . 'logs/dgii-ecf/',
];
```

¡Tu instalación de DGII ECF para CodeIgniter 4 debería estar lista! 🚀
