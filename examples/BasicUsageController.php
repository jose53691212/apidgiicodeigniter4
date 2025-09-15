<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use DgiiEcf\DgiiEcf;
use DgiiEcf\Core\Environment;

/**
 * Controlador de ejemplo para uso básico de DGII ECF
 */
class BasicUsageController extends Controller
{
    /**
     * Ejemplo básico de envío de factura electrónica
     */
    public function sendInvoice()
    {
        try {
            // 1. Configurar los datos de la factura
            $invoiceData = [
                'Encabezado' => [
                    'Version' => '1.0',
                    'IdDoc' => [
                        'TipoeCF' => '31',
                        'eNCF' => 'E310000000001',
                        'FechaVencimientoSecuencia' => '31-12-2024',
                        'IndicadorEnvioDiferido' => '0',
                        'IndicadorMontoGravado' => '1',
                        'TipoIngresos' => '01',
                        'TipoPago' => '1',
                        'FormaPago' => '01'
                    ],
                    'Emisor' => [
                        'RNCEmisor' => config('DgiiEcf')->rncEmisor,
                        'RazonSocialEmisor' => 'EMPRESA EJEMPLO SRL',
                        'DireccionEmisor' => 'Calle Principal #123, Santo Domingo',
                        'Municipio' => 'SANTO DOMINGO ESTE',
                        'Provincia' => 'SANTO DOMINGO',
                        'RepublicaDominicana' => 'DO'
                    ],
                    'Comprador' => [
                        'RNCComprador' => '987654321',
                        'RazonSocialComprador' => 'CLIENTE EJEMPLO SAS',
                        'DireccionComprador' => 'Av. Ejemplo #456',
                        'Municipio' => 'SANTIAGO',
                        'Provincia' => 'SANTIAGO',
                        'RepublicaDominicana' => 'DO'
                    ],
                    'Totales' => [
                        'MontoGravadoTotal' => '100000.00',
                        'MontoGravadoI1' => '100000.00',
                        'MontoGravado2' => '0.00',
                        'MontoGravado3' => '0.00',
                        'MontoExento' => '0.00',
                        'ITBIS1' => '18000.00',
                        'ITBIS2' => '0.00',
                        'ITBIS3' => '0.00',
                        'TotalITBIS' => '18000.00',
                        'MontoTotal' => '118000.00'
                    ]
                ],
                'DetallesItems' => [
                    'Item' => [
                        [
                            'NumeroLinea' => '1',
                            'CodigoItem' => 'PROD001',
                            'DescripcionItem' => 'Producto de ejemplo',
                            'CantidadItem' => '1',
                            'UnidadMedida' => 'Unidad',
                            'PrecioUnitarioItem' => '100000.00',
                            'DescuentoMonto' => '0.00',
                            'SubTotal' => '100000.00',
                            'ITBIS' => '18000.00',
                            'TotalItem' => '118000.00'
                        ]
                    ]
                ]
            ];

            // 2. Obtener servicios de DGII ECF
            $ecf = DgiiEcf::ecf();
            $transformer = DgiiEcf::transformer();
            $signature = DgiiEcf::signature();

            // 3. Autenticar con DGII
            $tokenData = $ecf->authenticate();
            
            if (!$tokenData) {
                throw new \Exception('Error al autenticar con DGII');
            }

            // 4. Convertir JSON a XML
            $xmlInvoice = $transformer->json2xml($invoiceData);

            // 5. Firmar el documento
            $signedXml = $signature->signXml($xmlInvoice, 'ECF');

            // 6. Enviar a DGII
            $fileName = config('DgiiEcf')->rncEmisor . 'E310000000001.xml';
            $response = $ecf->sendElectronicDocument($signedXml, $fileName);

            // 7. Retornar respuesta
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Factura enviada exitosamente',
                'data' => [
                    'trackId' => $response?->trackId,
                    'token' => $tokenData->token,
                    'response' => $response
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Error enviando factura: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error al enviar la factura: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Ejemplo de consulta de estado por Track ID
     */
    public function checkStatus()
    {
        try {
            $trackId = $this->request->getGet('trackId');
            
            if (empty($trackId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Track ID es requerido'
                ])->setStatusCode(400);
            }

            $ecf = DgiiEcf::ecf();
            
            // Autenticar primero
            $ecf->authenticate();
            
            // Consultar estado
            $status = $ecf->statusTrackId($trackId);

            return $this->response->setJSON([
                'success' => true,
                'data' => $status
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Error consultando estado: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error al consultar estado: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Ejemplo de generación de código QR
     */
    public function generateQRCode()
    {
        try {
            $qrGenerator = DgiiEcf::qrGenerator();
            
            // Datos de ejemplo
            $rncEmisor = config('DgiiEcf')->rncEmisor;
            $rncComprador = '987654321';
            $encf = 'E310000000001';
            $montoTotal = 118000.00;
            $fechaEmision = '2024-01-15';
            $fechaFirma = '2024-01-15';
            $codigoSeguridad = 'ABC123';
            $environment = Environment::DEV;

            // Generar URL del QR
            $qrUrl = $qrGenerator::generateEcfQRCodeURL(
                $rncEmisor,
                $rncComprador,
                $encf,
                $montoTotal,
                $fechaEmision,
                $fechaFirma,
                $codigoSeguridad,
                $environment
            );

            // Generar imagen base64 del QR
            $qrImage = $qrGenerator::generateQRCodeImage($qrUrl);

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'qr_url' => $qrUrl,
                    'qr_image_base64' => $qrImage
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Error generando QR: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error al generar código QR: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Ejemplo de validación de certificado
     */
    public function validateCertificate()
    {
        try {
            $p12Reader = DgiiEcf::p12Reader();
            $config = DgiiEcf::config();

            // Obtener información del certificado
            if (!empty($config->certificate['path'])) {
                $certInfo = $p12Reader->getCertificateInfo($config->certificate['path']);
            } elseif (!empty($config->certificate['base64'])) {
                $certInfo = $p12Reader->getCertificateInfoFromBase64($config->certificate['base64']);
            } else {
                throw new \Exception('Configuración de certificado no válida');
            }

            // Verificar si el certificado está vigente
            $now = new \DateTime();
            $isValid = $certInfo['validTo'] > $now;

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'certificate_info' => $certInfo,
                    'is_valid' => $isValid,
                    'expires_in_days' => $certInfo['validTo']->diff($now)->days
                ]
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Error validando certificado: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error al validar certificado: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
}
