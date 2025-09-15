# Changelog

Todos los cambios notables en este proyecto serán documentados en este archivo.

## [1.0.0] - 2025-01-15

### Agregado
- ✅ **Librería completa portada desde Node.js/TypeScript a PHP/CodeIgniter 4**
- ✅ **Clase ECF principal** para manejo de facturación electrónica
- ✅ **P12Reader** para lectura de certificados digitales
- ✅ **Signature** para firma digital de documentos XML
- ✅ **Transformer** para conversión JSON ↔ XML
- ✅ **RestApi** para comunicación con servicios DGII
- ✅ **SenderReceiver** para comunicación emisor-receptor
- ✅ **CustomAuthentication** para autenticación personalizada con JWT
- ✅ **Utilidades completas**:
  - DateTimeUtils (manejo de fechas)
  - SignatureUtils (utilidades de firma)
  - QRCodeGenerator (generación de códigos QR)
  - XmlUtils (manipulación XML)
  - RandomGenerator (generación de valores aleatorios)

### Funcionalidades Implementadas
- ✅ **Autenticación con DGII** usando certificados .p12
- ✅ **Envío de comprobantes fiscales electrónicos** (e-CF)
- ✅ **Facturas de crédito fiscal** (ECF31)
- ✅ **Facturas de consumo** (ECF32) y resúmenes (RFCE)
- ✅ **Consulta de estado** de comprobantes por Track ID
- ✅ **Consulta de estado e-CF** por RNC y e-NCF
- ✅ **Obtener directorio de clientes**
- ✅ **Aprobaciones comerciales**
- ✅ **Anulación de rangos** de secuencias
- ✅ **Generación de códigos QR** para comprobantes
- ✅ **Validación de certificados XML**

### Ambientes Soportados
- ✅ **DEV** (Desarrollo/Pruebas)
- ✅ **CERT** (Certificación)
- ✅ **PROD** (Producción)

### Configuración
- ✅ **Configuración flexible** via archivos de config
- ✅ **Soporte para variables de entorno**
- ✅ **Configuración de certificados** (archivo local o base64)
- ✅ **Configuración de logging** y cache
- ✅ **Proveedor de servicios** para CodeIgniter 4

### Ejemplos y Documentación
- ✅ **Controladores de ejemplo** completos
- ✅ **Configuración de ejemplo**
- ✅ **README completo** con guías de uso
- ✅ **Guía de instalación** detallada
- ✅ **Ejemplos de comunicación** emisor-receptor

### Dependencias PHP
- ✅ **phpseclib/phpseclib** (^3.0) - Manejo de certificados
- ✅ **guzzlehttp/guzzle** (^7.0) - Cliente HTTP
- ✅ **robrichards/xmlseclibs** (^3.1) - Firma digital XML
- ✅ **spomky-labs/jose** (^11.0) - JWT
- ✅ **chillerlan/php-qrcode** (^4.3) - Generación QR
- ✅ **ramsey/uuid** (^4.0) - Generación UUID

### Compatibilidad
- ✅ **PHP 8.1+** requerido
- ✅ **CodeIgniter 4.3+** requerido
- ✅ **100% compatible** con funcionalidad original Node.js

---

## Comparación con Librería Original

| Característica | Node.js Original | CodeIgniter 4 Port |
|----------------|------------------|-------------------|
| Autenticación DGII | ✅ | ✅ |
| Firma Digital | ✅ | ✅ |
| Envío e-CF | ✅ | ✅ |
| Consultas Estado | ✅ | ✅ |
| Códigos QR | ✅ | ✅ |
| Emisor-Receptor | ✅ | ✅ |
| JWT Custom Auth | ✅ | ✅ |
| Transformers | ✅ | ✅ |
| Múltiples Ambientes | ✅ | ✅ |
| Configuración | ✅ | ✅ |
| Ejemplos | ✅ | ✅ |
| Documentación | ✅ | ✅ |

**Estado: COPIA EXACTA COMPLETA** ✅

---

## Créditos

- **Librería original**: [dgii-ecf](https://github.com/victors1681/dgii-ecf) por Victor Santos
- **Port a CodeIgniter 4**: Esta implementación completa
