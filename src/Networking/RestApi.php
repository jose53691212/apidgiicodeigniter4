<?php

namespace DgiiEcf\Networking;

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
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Exception;

/**
 * Cliente REST para la API de DGII
 */
class RestApi
{
    private Environment $environment;
    private Client $client;
    private ?string $authToken = null;

    public function __construct(Environment $environment, ?string $accessToken = null)
    {
        $this->environment = $environment;
        $this->client = new Client([
            'timeout' => 30,
            'verify' => true
        ]);
        
        if ($accessToken) {
            $this->authToken = $accessToken;
        }
    }

    /**
     * Establece el token de autenticación
     */
    public function setAuthToken(string $token): void
    {
        $this->authToken = $token;
    }

    /**
     * Obtiene la URL base para el ambiente
     */
    private function getBaseUrl(): string
    {
        return $this->environment->getBaseUrl();
    }

    /**
     * Construye la URL completa del recurso
     */
    private function getResource(Endpoints $endpoint): string
    {
        return $this->getBaseUrl() . '/' . $endpoint->value;
    }

    /**
     * Construye la URL para endpoints de comprador
     */
    private function getBuyerResource(EndpointsSenderReceiver $endpoint): string
    {
        return '/' . $endpoint->value;
    }

    /**
     * Obtiene headers por defecto
     */
    private function getDefaultHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => 'DGII-ECF-CI4/1.0'
        ];

        if ($this->authToken) {
            $headers['Authorization'] = 'Bearer ' . $this->authToken;
        }

        return $headers;
    }

    /**
     * Obtiene el XML semilla inicial
     */
    public function getSeedApi(?string $buyerHost = null): ?string
    {
        try {
            $url = $buyerHost 
                ? $buyerHost . $this->getBuyerResource(EndpointsSenderReceiver::SEED)
                : $this->getResource(Endpoints::SEED);

            $response = $this->client->get($url, [
                'headers' => $this->getDefaultHeaders()
            ]);

            return $response->getBody()->getContents();
        } catch (RequestException $e) {
            throw new Exception('Error obteniendo semilla: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene el token de autenticación desde una semilla firmada
     */
    public function getAuthTokenApi(string $signedSeed, ?string $buyerHost = null): ?AuthToken
    {
        try {
            $url = $buyerHost 
                ? $buyerHost . $this->getBuyerResource(EndpointsSenderReceiver::VALIDATE_SEED)
                : $this->getResource(Endpoints::VALIDATE_SEED);

            $response = $this->client->post($url, [
                'headers' => array_merge($this->getDefaultHeaders(), [
                    'Content-Type' => 'multipart/form-data'
                ]),
                'multipart' => [
                    [
                        'name' => 'xml',
                        'contents' => $signedSeed,
                        'filename' => 'signed.xml',
                        'headers' => ['Content-Type' => 'application/xml']
                    ]
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return AuthToken::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error obteniendo token: ' . $e->getMessage());
        }
    }

    /**
     * Envía documento electrónico firmado
     */
    public function sendElectronicDocumentApi(
        string $signedXml,
        string $fileName,
        ?string $buyerHost = null
    ): ?InvoiceResponse {
        try {
            $url = $buyerHost 
                ? $buyerHost . $this->getBuyerResource(EndpointsSenderReceiver::SEND_INVOICE)
                : $this->getResource(Endpoints::SEND_INVOICE);

            $response = $this->client->post($url, [
                'headers' => $this->getDefaultHeaders(),
                'multipart' => [
                    [
                        'name' => 'xml',
                        'contents' => $signedXml,
                        'filename' => $fileName,
                        'headers' => ['Content-Type' => 'application/xml']
                    ]
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return InvoiceResponse::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error enviando documento: ' . $e->getMessage());
        }
    }

    /**
     * Envía resumen de factura
     */
    public function sendSummaryApi(string $signedXml, string $fileName): ?InvoiceSummaryResponse
    {
        try {
            $url = $this->environment->getFcBaseUrl() . '/' . Endpoints::SEND_SUMMARY->value;

            $response = $this->client->post($url, [
                'headers' => $this->getDefaultHeaders(),
                'multipart' => [
                    [
                        'name' => 'xml',
                        'contents' => $signedXml,
                        'filename' => $fileName,
                        'headers' => ['Content-Type' => 'application/xml']
                    ]
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return InvoiceSummaryResponse::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error enviando resumen: ' . $e->getMessage());
        }
    }

    /**
     * Consulta estado por track ID
     */
    public function statusTrackIdApi(string $trackId): ?TrackingStatusResponse
    {
        try {
            $response = $this->client->get($this->getResource(Endpoints::TRACK_RESULT_STATUS), [
                'headers' => $this->getDefaultHeaders(),
                'query' => ['trackId' => $trackId]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return TrackingStatusResponse::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error consultando estado: ' . $e->getMessage());
        }
    }

    /**
     * Consulta estado de e-CF
     */
    public function inquiryStatusApi(
        string $rncEmisor,
        string $ncfElectronico,
        ?string $rncComprador = null,
        ?string $codigoSeguridad = null
    ): ?InquiryStatusResponse {
        try {
            $query = [
                'rncEmisor' => $rncEmisor,
                'ncfElectronico' => $ncfElectronico
            ];

            if ($rncComprador) $query['rncComprador'] = $rncComprador;
            if ($codigoSeguridad) $query['codigoSeguridad'] = $codigoSeguridad;

            $response = $this->client->get($this->getResource(Endpoints::INQUIRY_STATUS), [
                'headers' => $this->getDefaultHeaders(),
                'query' => $query
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return InquiryStatusResponse::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error consultando estado e-CF: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene todos los track IDs para un NCF
     */
    public function getAllTrackingncfApi(string $rncEmisor, string $encf): ?array
    {
        try {
            $response = $this->client->get($this->getResource(Endpoints::ALL_TRACKING_ECF), [
                'headers' => $this->getDefaultHeaders(),
                'query' => [
                    'rncEmisor' => $rncEmisor,
                    'encf' => $encf
                ]
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (RequestException $e) {
            throw new Exception('Error obteniendo tracking: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene directorio de clientes
     */
    public function getCustomerDirectoryApi(string $rnc): ?array
    {
        try {
            $endpoint = $this->environment === Environment::PROD 
                ? Endpoints::DIRECTORY_PROD 
                : Endpoints::DIRECTORY_TEST_CERT;

            $response = $this->client->get($this->getResource($endpoint), [
                'headers' => $this->getDefaultHeaders(),
                'query' => ['rnc' => $rnc]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return array_map(fn($item) => ServiceDirectoryResponse::fromArray($item), $data);
        } catch (RequestException $e) {
            throw new Exception('Error obteniendo directorio: ' . $e->getMessage());
        }
    }

    /**
     * Consulta resumen de factura (solo producción)
     */
    public function getSummaryInvoiceInquiryApi(
        string $rncEmisor,
        string $encf,
        string $codSeguridadECF
    ): ?InquiryInvoiceSummary {
        try {
            $url = $this->environment->getFcBaseUrl() . Endpoints::INQUIRY_INVOICE_SUMMARY->value;

            $response = $this->client->get($url, [
                'headers' => $this->getDefaultHeaders(),
                'query' => [
                    'rnc_emisor' => $rncEmisor,
                    'encf' => $encf,
                    'cod_seguridad_eCF' => $codSeguridadECF
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return InquiryInvoiceSummary::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error consultando resumen: ' . $e->getMessage());
        }
    }

    /**
     * Envía aprobación comercial
     */
    public function sendCommercialApprovalApi(string $signedXml, string $fileName): ?CommercialApprovalResponse
    {
        try {
            $response = $this->client->post($this->getResource(Endpoints::COMMERCIAL_APPROVAL), [
                'headers' => $this->getDefaultHeaders(),
                'multipart' => [
                    [
                        'name' => 'xml',
                        'contents' => $signedXml,
                        'filename' => $fileName,
                        'headers' => ['Content-Type' => 'application/xml']
                    ]
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return CommercialApprovalResponse::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error enviando aprobación comercial: ' . $e->getMessage());
        }
    }

    /**
     * Anula rangos de e-NCF
     */
    public function voidENCFApi(string $signedXml, string $fileName): ?VoidNCFResponse
    {
        try {
            $response = $this->client->post($this->getResource(Endpoints::VOID), [
                'headers' => $this->getDefaultHeaders(),
                'multipart' => [
                    [
                        'name' => 'xml',
                        'contents' => $signedXml,
                        'filename' => $fileName,
                        'headers' => ['Content-Type' => 'application/xml']
                    ]
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return VoidNCFResponse::fromArray($data);
        } catch (RequestException $e) {
            throw new Exception('Error anulando e-NCF: ' . $e->getMessage());
        }
    }
}
