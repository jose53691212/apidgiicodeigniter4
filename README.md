# DGII ECF para CodeIgniter 4

[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.1-blue.svg)](https://php.net)
[![CodeIgniter Version](https://img.shields.io/badge/CodeIgniter-%3E%3D4.3-red.svg)](https://codeigniter.com)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

Librería PHP para facturación electrónica con la **Dirección General de Impuestos Internos (DGII)** de República Dominicana, especialmente diseñada para **CodeIgniter 4**.

Esta librería es una **copia exacta** de la funcionalidad de la librería original [dgii-ecf](https://github.com/victors1681/dgii-ecf) de Node.js/TypeScript, pero portada completamente a PHP para CodeIgniter 4.

## 🚀 Características

- ✅ **Autenticación con DGII** usando certificados digitales (.p12)
- ✅ **Firma digital** de documentos XML usando XMLDSig
- ✅ **Envío de comprobantes fiscales electrónicos** (e-CF)
- ✅ **Facturas de crédito fiscal** (ECF31)
- ✅ **Facturas de consumo** (ECF32) y resúmenes (RFCE)
- ✅ **Consulta de estado** de comprobantes
- ✅ **Generación de códigos QR** para comprobantes
- ✅ **Comunicación emisor-receptor**
- ✅ **Aprobaciones comerciales**
- ✅ **Anulación de rangos** de secuencias
- ✅ **Autenticación personalizada** con JWT
- ✅ **Ambientes múltiples** (DEV, CERT, PROD)
- ✅ **Cache y logging** integrados
- ✅ **Configuración flexible**

## 📋 Requisitos

- PHP 8.1 o superior
- CodeIgniter 4.3 o superior
- Extensiones PHP: `openssl`, `dom`, `curl`, `gd` (para QR)
- Certificado digital válido (.p12) emitido por DigiFirma

## 📦 Instalación

### Via Composer

```bash
composer require dgii-ecf/codeigniter4
```

### Configuración

1. **Copiar el archivo de configuración:**

```bash
cp vendor/dgii-ecf/codeigniter4/examples/config_example.php app/Config/DgiiEcf.php
```

2. **Configurar tu certificado y datos en `app/Config/DgiiEcf.php`:**

```php
<?php

namespace Config;

use DgiiEcf\Config\DgiiEcf as BaseDgiiEcf;
use DgiiEcf\Core\Environment;

class DgiiEcf extends BaseDgiiEcf
{
    public Environment $defaultEnvironment = Environment::DEV;
    
    public array $certificate = [
        'path' => APPPATH . '../certificates/mi_certificado.p12',
        'password' => 'mi_password_secreto',
    ];
    
    public string $rncEmisor = '123456789'; // Tu RNC
}
```

3. **Registrar el proveedor de servicios (opcional):**

En `app/Config/Services.php`:

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseService;
use DgiiEcf\Providers\DgiiEcfServiceProvider;

class Services extends BaseService
{
    // Extender servicios de DGII ECF
    public static function dgiiEcf(bool $getShared = true)
    {
        return DgiiEcfServiceProvider::ecf($getShared);
    }
}
```

## 🎯 Uso Básico

### 1. Envío de Factura Electrónica

```php
<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use DgiiEcf\DgiiEcf;

class InvoiceController extends Controller
{
    public function sendInvoice()
    {
        try {
            // 1. Preparar datos de la factura
            $invoiceData = [
                'Encabezado' => [
                    'Version' => '1.0',
                    'IdDoc' => [
                        'TipoeCF' => '31',
                        'eNCF' => 'E310000000001',
                        // ... más campos
                    ],
                    'Emisor' => [
                        'RNCEmisor' => config('DgiiEcf')->rncEmisor,
                        'RazonSocialEmisor' => 'MI EMPRESA SRL',
                        // ... más campos
                    ],
                    // ... más secciones
                ]
            ];

            // 2. Obtener servicios
            $ecf = DgiiEcf::ecf();
            $transformer = DgiiEcf::transformer();
            $signature = DgiiEcf::signature();

            // 3. Autenticar con DGII
            $tokenData = $ecf->authenticate();

            // 4. Convertir JSON a XML
            $xmlInvoice = $transformer->json2xml($invoiceData);

            // 5. Firmar documento
            $signedXml = $signature->signXml($xmlInvoice, 'ECF');

            // 6. Enviar a DGII
            $fileName = config('DgiiEcf')->rncEmisor . 'E310000000001.xml';
            $response = $ecf->sendElectronicDocument($signedXml, $fileName);

            return $this->response->setJSON([
                'success' => true,
                'trackId' => $response?->trackId
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }
}
```

### 2. Consultar Estado de Factura

```php
public function checkStatus()
{
    $trackId = $this->request->getGet('trackId');
    
    $ecf = DgiiEcf::ecf();
    $ecf->authenticate();
    
    $status = $ecf->statusTrackId($trackId);
    
    return $this->response->setJSON($status);
}
```

### 3. Generar Código QR

```php
public function generateQR()
{
    $qrGenerator = DgiiEcf::qrGenerator();
    
    $qrUrl = $qrGenerator::generateEcfQRCodeURL(
        '123456789',     // RNC emisor
        '987654321',     // RNC comprador
        'E310000000001', // e-NCF
        118000.00,       // Monto total
        '2024-01-15',    // Fecha emisión
        '2024-01-15',    // Fecha firma
        'ABC123',        // Código seguridad
        Environment::DEV
    );
    
    $qrImage = $qrGenerator::generateQRCodeImage($qrUrl);
    
    return $this->response->setJSON([
        'qr_url' => $qrUrl,
        'qr_image' => $qrImage
    ]);
}
```

## 🔧 Servicios Disponibles

### Acceso Directo

```php
// Servicio principal ECF
$ecf = DgiiEcf::ecf();

// Lector de certificados
$p12Reader = DgiiEcf::p12Reader();

// Firmador de documentos
$signature = DgiiEcf::signature();

// Transformador JSON/XML
$transformer = DgiiEcf::transformer();

// Comunicación emisor-receptor
$senderReceiver = DgiiEcf::senderReceiver();

// Autenticación personalizada
$customAuth = DgiiEcf::customAuthentication();
```

### Utilidades

```php
// Utilidades de fecha
$dateUtils = DgiiEcf::dateUtils();
$currentDateTime = $dateUtils::getCurrentFormattedDateTime();

// Utilidades de firma
$signatureUtils = DgiiEcf::signatureUtils();
$securityCode = $signatureUtils::getCodeSixDigitFromSignature($signedXml);

// Generador de QR
$qrGenerator = DgiiEcf::qrGenerator();

// Utilidades XML
$xmlUtils = DgiiEcf::xmlUtils();

// Generador aleatorio
$randomGen = DgiiEcf::randomGenerator();
```

## 🌐 Comunicación Emisor-Receptor

Para implementar endpoints de receptor:

```php
<?php

namespace App\Controllers;

use DgiiEcf\DgiiEcf;
use DgiiEcf\SenderReceiver\ReceivedStatus;

class ReceiverController extends Controller
{
    // GET /fe/autenticacion/api/semilla
    public function getSeed()
    {
        $customAuth = DgiiEcf::customAuthentication();
        $seed = $customAuth->generateSeed();
        
        return $this->response
            ->setContentType('application/xml')
            ->setBody($seed);
    }
    
    // POST /fe/autenticacion/api/validacioncertificado
    public function validateCertificate()
    {
        $customAuth = DgiiEcf::customAuthentication();
        // Procesar multipart y validar...
        $token = $customAuth->verifySignedSeed($signedSeed);
        
        return $this->response->setJSON([
            'token' => $token,
            'expira' => date('Y-m-d H:i:s', time() + 3600)
        ]);
    }
    
    // POST /fe/recepcion/api/ecf
    public function receiveEcf()
    {
        $senderReceiver = DgiiEcf::senderReceiver();
        
        // Procesar e-CF recibido...
        $arecfXml = $senderReceiver->getECFDataFromXML(
            $xmlContent,
            $receptorRNC,
            ReceivedStatus::E_CF_RECIBIDO
        );
        
        // Firmar y retornar ARECF
        $signature = DgiiEcf::signature();
        $signedArecf = $signature->signXml($arecfXml, 'ARECF');
        
        return $this->response
            ->setContentType('application/xml')
            ->setBody($signedArecf);
    }
}
```

## ⚙️ Configuración Avanzada

### Variables de Entorno

```env
# .env
DGII_CERTIFICATE_PATH="/path/to/certificate.p12"
DGII_CERTIFICATE_PASSWORD="mi_password"
DGII_RNC_EMISOR="123456789"
DGII_ENVIRONMENT="DEV"
```

### Configuración con Variables de Entorno

```php
// app/Config/DgiiEcf.php
public array $certificate = [
    'path' => getenv('DGII_CERTIFICATE_PATH'),
    'password' => getenv('DGII_CERTIFICATE_PASSWORD'),
];

public string $rncEmisor = getenv('DGII_RNC_EMISOR');
```

## 🧪 Ambientes

- **DEV** (`Environment::DEV`): Ambiente de desarrollo/pruebas
- **CERT** (`Environment::CERT`): Ambiente de certificación
- **PROD** (`Environment::PROD`): Ambiente de producción

## 📚 Documentación Adicional

- [Guía de Instalación Completa](docs/installation.md)
- [Ejemplos Avanzados](docs/examples.md)
- [API Reference](docs/api.md)
- [Comunicación Emisor-Receptor](docs/sender-receiver.md)
- [Troubleshooting](docs/troubleshooting.md)

## 🔒 Seguridad

- ⚠️ **Nunca** hardcodees contraseñas de certificados en el código
- ⚠️ **Usa variables de entorno** para datos sensibles
- ⚠️ **Mantén los certificados** en ubicaciones seguras
- ⚠️ **Valida siempre** las firmas digitales recibidas

## 🤝 Contribuir

Las contribuciones son bienvenidas. Por favor:

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/nueva-caracteristica`)
3. Commit tus cambios (`git commit -am 'Agregar nueva característica'`)
4. Push a la rama (`git push origin feature/nueva-caracteristica`)
5. Abre un Pull Request

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Ver [LICENSE](LICENSE) para más detalles.

## 🙏 Créditos

- **Librería original**: [dgii-ecf](https://github.com/victors1681/dgii-ecf) por [Victor Santos](https://github.com/victors1681)
- **Portado a CodeIgniter 4**: Esta implementación

## 📞 Soporte

- **Documentación DGII**: [Facturación Electrónica](https://dgii.gov.do/cicloContribuyente/facturacion/comprobantesFiscalesElectronicosE-CF/Paginas/default.aspx)
- **Issues**: [GitHub Issues](https://github.com/dgii-ecf/codeigniter4/issues)

---

⭐ **¿Te gusta este proyecto?** ¡Dale una estrella en GitHub!
