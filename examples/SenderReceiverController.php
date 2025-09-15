<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use DgiiEcf\DgiiEcf;
use DgiiEcf\SenderReceiver\ReceivedStatus;
use DgiiEcf\SenderReceiver\NoReceivedCode;

/**
 * Controlador de ejemplo para comunicación emisor-receptor
 */
class SenderReceiverController extends Controller
{
    /**
     * Endpoint para recibir e-CF de otros emisores
     * Ruta: POST /fe/recepcion/api/ecf
     */
    public function receiveEcf()
    {
        try {
            $senderReceiver = DgiiEcf::senderReceiver();
            $signature = DgiiEcf::signature();
            
            // Obtener datos de la petición
            $contentType = $this->request->getHeaderLine('Content-Type');
            $body = $this->request->getBody();
            
            // Parsear el multipart para extraer el XML
            $parsedData = $senderReceiver->parseMultipart($body, $contentType);
            $xmlContent = $parsedData['xmlContent'];
            $fileName = $parsedData['filename'];

            // Tu RNC como receptor
            $receptorRNC = config('DgiiEcf')->rncEmisor;
            
            // Estado inicial: recibido
            $status = ReceivedStatus::E_CF_RECIBIDO;
            $code = null;

            // Validaciones personalizadas (opcional)
            try {
                // 1. Validar estructura XML
                if (!DgiiEcf::xmlUtils()::validateEcfStructure($xmlContent)) {
                    $status = ReceivedStatus::E_CF_NO_RECIBIDO;
                    $code = NoReceivedCode::ERROR_ESPECIFICACION;
                }

                // 2. Validar firma digital
                if ($status === ReceivedStatus::E_CF_RECIBIDO) {
                    if (!DgiiEcf::signatureUtils()::hasValidSignature($xmlContent)) {
                        $status = ReceivedStatus::E_CF_NO_RECIBIDO;
                        $code = NoReceivedCode::ERROR_FIRMA_DIGITAL;
                    }
                }

                // 3. Validar duplicados (implementar lógica según tu BD)
                if ($status === ReceivedStatus::E_CF_RECIBIDO) {
                    // Ejemplo: verificar en base de datos si ya existe
                    // if ($this->isDuplicateInvoice($xmlContent)) {
                    //     $status = ReceivedStatus::E_CF_NO_RECIBIDO;
                    //     $code = NoReceivedCode::ENVIO_DUPLICADO;
                    // }
                }

            } catch (\Exception $e) {
                log_message('error', 'Error validando e-CF: ' . $e->getMessage());
                $status = ReceivedStatus::E_CF_NO_RECIBIDO;
                $code = NoReceivedCode::ERROR_ESPECIFICACION;
            }

            // Generar respuesta ARECF
            $arecfXml = $senderReceiver->getECFDataFromXML(
                $xmlContent,
                $receptorRNC,
                $status,
                $code
            );

            // Firmar la respuesta ARECF
            $signedArecf = $signature->signXml($arecfXml, 'ARECF');

            // Guardar en base de datos (implementar según tu modelo)
            // $this->saveReceivedInvoice($xmlContent, $status, $code);

            // Log de la operación
            log_message('info', "e-CF recibido: {$fileName}, Estado: {$status->getDescription()}");

            // Retornar respuesta firmada
            return $this->response
                ->setContentType('application/xml')
                ->setBody($signedArecf);

        } catch (\Exception $e) {
            log_message('error', 'Error procesando e-CF recibido: ' . $e->getMessage());
            
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'error' => 'Error interno del servidor'
                ]);
        }
    }

    /**
     * Endpoint para autenticación emisor-receptor
     * Ruta: GET /fe/autenticacion/api/semilla
     */
    public function getSeed()
    {
        try {
            $customAuth = DgiiEcf::customAuthentication();
            
            // Generar semilla
            $seed = $customAuth->generateSeed();
            
            return $this->response
                ->setContentType('application/xml')
                ->setBody($seed);

        } catch (\Exception $e) {
            log_message('error', 'Error generando semilla: ' . $e->getMessage());
            
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'error' => 'Error generando semilla'
                ]);
        }
    }

    /**
     * Endpoint para validación de certificado emisor-receptor
     * Ruta: POST /fe/autenticacion/api/validacioncertificado
     */
    public function validateCertificate()
    {
        try {
            $customAuth = DgiiEcf::customAuthentication();
            
            // Obtener XML firmado del multipart
            $contentType = $this->request->getHeaderLine('Content-Type');
            $body = $this->request->getBody();
            
            $senderReceiver = DgiiEcf::senderReceiver();
            $parsedData = $senderReceiver->parseMultipart($body, $contentType);
            $signedSeed = $parsedData['xmlContent'];

            // Verificar semilla y generar token
            $token = $customAuth->verifySignedSeed($signedSeed);

            return $this->response->setJSON([
                'token' => $token,
                'expira' => date('Y-m-d H:i:s', time() + 3600),
                'expedido' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Error validando certificado: ' . $e->getMessage());
            
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'error' => 'Certificado inválido: ' . $e->getMessage()
                ]);
        }
    }

    /**
     * Endpoint para recibir aprobaciones comerciales
     * Ruta: POST /fe/aprobacioncomercial/api/ecf
     */
    public function receiveCommercialApproval()
    {
        try {
            // Verificar token de autorización
            $authHeader = $this->request->getHeaderLine('Authorization');
            if (empty($authHeader)) {
                return $this->response
                    ->setStatusCode(401)
                    ->setJSON(['error' => 'Token de autorización requerido']);
            }

            $token = str_replace('Bearer ', '', $authHeader);
            
            // Validar token
            $customAuth = DgiiEcf::customAuthentication();
            $tokenData = $customAuth->verifyToken($token);
            
            if ($tokenData['isExpired']) {
                return $this->response
                    ->setStatusCode(401)
                    ->setJSON(['error' => 'Token expirado']);
            }

            // Procesar aprobación comercial
            $senderReceiver = DgiiEcf::senderReceiver();
            $contentType = $this->request->getHeaderLine('Content-Type');
            $body = $this->request->getBody();
            
            $parsedData = $senderReceiver->parseMultipart($body, $contentType);
            $xmlContent = $parsedData['xmlContent'];

            // Guardar aprobación comercial (implementar según tu modelo)
            // $this->saveCommercialApproval($xmlContent);

            log_message('info', 'Aprobación comercial recibida');

            return $this->response->setJSON([
                'codigo' => '01',
                'estado' => 'Aprobación Comercial Aprobada.',
                'mensaje' => ['Aprobación procesada exitosamente']
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Error procesando aprobación comercial: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'codigo' => '02',
                'estado' => 'Aprobacion Comercial Rechazada.',
                'mensaje' => ['Error interno: ' . $e->getMessage()]
            ]);
        }
    }

    /**
     * Método auxiliar para verificar duplicados (implementar según tu lógica)
     */
    private function isDuplicateInvoice(string $xmlContent): bool
    {
        // Extraer e-NCF del XML
        $dom = new \DOMDocument();
        $dom->loadXML($xmlContent);
        
        $encfNodes = $dom->getElementsByTagName('eNCF');
        if ($encfNodes->length === 0) {
            return false;
        }
        
        $encf = $encfNodes->item(0)->textContent;
        
        // Verificar en base de datos (ejemplo)
        // $model = new InvoiceModel();
        // return $model->where('encf', $encf)->countAllResults() > 0;
        
        return false; // Placeholder
    }

    /**
     * Método auxiliar para guardar factura recibida (implementar según tu modelo)
     */
    private function saveReceivedInvoice(string $xmlContent, ReceivedStatus $status, ?NoReceivedCode $code): void
    {
        // Implementar lógica de guardado según tu modelo de datos
        // Ejemplo:
        // $model = new ReceivedInvoiceModel();
        // $model->insert([
        //     'xml_content' => $xmlContent,
        //     'status' => $status->value,
        //     'error_code' => $code?->value,
        //     'received_at' => date('Y-m-d H:i:s')
        // ]);
    }
}
