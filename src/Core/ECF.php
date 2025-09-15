<?php

namespace DgiiEcf\Core;

use DgiiEcf\Networking\RestApi;
use DgiiEcf\Signature\Signature;
use DgiiEcf\Core\P12ReaderData;
use DgiiEcf\Core\Environment;
use DgiiEcf\Networking\Types\AuthToken;
use DgiiEcf\Networking\Types\InvoiceResponse;
use DgiiEcf\Networking\Types\TrackingStatusResponse;
use DgiiEcf\Networking\Types\ServiceDirectoryResponse;
use DgiiEcf\Networking\Types\InvoiceSummaryResponse;
use DgiiEcf\Networking\Types\InquiryStatusResponse;
use DgiiEcf\Networking\Types\CommercialApprovalResponse;
use DgiiEcf\Networking\Types\VoidNCFResponse;
use DgiiEcf\Networking\Types\InquiryInvoiceSummary;
use Exception;

/**
 * Clase principal para manejar la facturación electrónica con DGII
 */
class ECF
{
    private RestApi $api;
    private P12ReaderData $p12ReaderData;

    public function __construct(
        P12ReaderData $p12ReaderData,
        Environment $environment = Environment::DEV,
        ?string $accessToken = null
    ) {
        $this->api = new RestApi($environment, $accessToken);
        $this->p12ReaderData = $p12ReaderData;
    }

    /**
     * Autenticación contra DGII o compradores
     * @param string|null $buyerHost Opcional - Si se define, la autenticación será contra el HOST del comprador
     */
    public function authenticate(?string $buyerHost = null): ?AuthToken
    {
        try {
            // Obtener el XML semilla
            $seedXml = $this->api->getSeedApi($buyerHost);
            
            if (empty($seedXml)) {
                throw new Exception('XML semilla no está definido');
            }

            if (!$this->p12ReaderData->isValid()) {
                throw new Exception('La clave del certificado y PEM no están definidos');
            }

            // Firmar la semilla
            $signature = new Signature(
                $this->p12ReaderData->getPrivateKey(),
                $this->p12ReaderData->getCertificate()
            );
            $seedSigned = $signature->signXml($seedXml, 'SemillaModel');

            // Obtener el token
            $tokenData = $this->api->getAuthTokenApi($seedSigned, $buyerHost);

            if (!$tokenData) {
                throw new Exception('No se pudo obtener el token');
            }

            // Establecer token en las peticiones
            $this->api->setAuthToken($tokenData->token);

            return $tokenData;
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Enviar documento electrónico firmado a DGII
     * @param string $signedXml XML firmado de la factura
     * @param string $fileName Composición del nombre del archivo: RNC+e-NCF.xml
     * @param string|null $buyerHost Opcional - HOST del comprador
     */
    public function sendElectronicDocument(
        string $signedXml,
        string $fileName,
        ?string $buyerHost = null
    ): ?InvoiceResponse {
        try {
            return $this->api->sendElectronicDocumentApi($signedXml, $fileName, $buyerHost);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Enviar resumen para facturas < 250K pesos
     */
    public function sendSummary(string $signedXml, string $fileName): ?InvoiceSummaryResponse
    {
        try {
            return $this->api->sendSummaryApi($signedXml, $fileName);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Obtener estado usando el track ID generado después de enviar un documento
     */
    public function statusTrackId(string $trackId): ?TrackingStatusResponse
    {
        try {
            return $this->api->statusTrackIdApi($trackId);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Consulta de estado de e-CF
     * Servicio web responsable de responder la validez o estado de un e‐CF
     */
    public function inquiryStatus(
        string $rncEmisor,
        string $ncfElectronico,
        ?string $rncComprador = null,
        ?string $codigoSeguridad = null
    ): ?InquiryStatusResponse {
        try {
            return $this->api->inquiryStatusApi($rncEmisor, $ncfElectronico, $rncComprador, $codigoSeguridad);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Obtener todos los track IDs
     */
    public function trackStatuses(string $rncEmisor, string $encf): ?array
    {
        try {
            return $this->api->getAllTrackingncfApi($rncEmisor, $encf);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Obtener directorio de clientes
     */
    public function getCustomerDirectory(string $rnc): ?array
    {
        try {
            return $this->api->getCustomerDirectoryApi($rnc);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Consulta de Resumen de Factura (RFCE)
     * SOLO DISPONIBLE EN AMBIENTE DE PRODUCCIÓN
     */
    public function getSummaryInvoiceInquiry(
        string $rncEmisor,
        string $encf,
        string $codSeguridadECF
    ): ?InquiryInvoiceSummary {
        try {
            return $this->api->getSummaryInvoiceInquiryApi($rncEmisor, $encf, $codSeguridadECF);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Enviar aprobación comercial
     */
    public function sendCommercialApproval(string $signedXml, string $fileName): ?CommercialApprovalResponse
    {
        try {
            return $this->api->sendCommercialApprovalApi($signedXml, $fileName);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Anular rangos de secuencias no utilizados (e‐NCF)
     */
    public function voidENCF(string $signedXml, string $fileName): ?VoidNCFResponse
    {
        try {
            return $this->api->voidENCFApi($signedXml, $fileName);
        } catch (Exception $e) {
            throw $e;
        }
    }
}
