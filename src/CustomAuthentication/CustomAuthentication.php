<?php

namespace DgiiEcf\CustomAuthentication;

use DgiiEcf\Core\P12ReaderData;
use DgiiEcf\Signature\Signature;
use DgiiEcf\Utils\RandomGenerator;
use DgiiEcf\Utils\DateTimeUtils;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Core\JWK;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\JWSVerifier;
use Jose\Component\Signature\Serializer\CompactSerializer;
use DOMDocument;
use DOMXPath;
use DateTime;
use DateTimeZone;
use Exception;

/**
 * Autenticación personalizada para generar y verificar tokens
 */
class CustomAuthentication
{
    private P12ReaderData $cert;

    public function __construct(P12ReaderData $cert)
    {
        if (!$cert->getPrivateKey() || !$cert->getPublicKey()) {
            throw new Exception('La clave del certificado y PEM no están definidos');
        }
        $this->cert = $cert;
    }

    /**
     * Genera una semilla XML para autenticación
     */
    public function generateSeed(): string
    {
        // Generar valor aleatorio en base64
        $randomValue = RandomGenerator::generateRandomBase64(128);

        // Generar fecha formateada con zona horaria de República Dominicana
        $date = new DateTime('now', new DateTimeZone('America/Santo_Domingo'));
        $formattedDate = $date->format('Y-m-d\TH:i:sP');

        return sprintf(
            '<?xml version="1.0" encoding="utf-8"?>' . "\n" .
            '<SemillaModel xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema">' . "\n" .
            '    <valor>%s</valor>' . "\n" .
            '    <fecha>%s</fecha>' . "\n" .
            '</SemillaModel>',
            $randomValue,
            $formattedDate
        );
    }

    /**
     * Verifica una semilla firmada y genera un token JWT
     * 
     * @param string $signedXml XML firmado de la semilla
     * @return string Token JWT
     */
    public function verifySignedSeed(string $signedXml): string
    {
        try {
            $dom = new DOMDocument();
            if (!$dom->loadXML($signedXml)) {
                throw new Exception('Error al cargar el XML firmado');
            }

            $xpath = new DOMXPath($dom);

            // Extraer elementos
            $valorNode = $xpath->query('//SemillaModel/valor')->item(0);
            $digestValueNode = $xpath->query("//*[local-name()='DigestValue']")->item(0);
            $signatureValueNode = $xpath->query("//*[local-name()='SignatureValue']")->item(0);

            if (!$valorNode || !$digestValueNode || !$signatureValueNode) {
                throw new Exception('Elementos XML requeridos no encontrados');
            }

            $valor = $valorNode->textContent;
            $digestValue = trim($digestValueNode->textContent);
            $signatureValue = trim($signatureValueNode->textContent);

            // Calcular digest con canonicalización actualizada
            $calculatedDigest = $this->canonicalizeXmlFn($signedXml);

            if ($calculatedDigest !== $digestValue) {
                throw new Exception(
                    "Digest no coincide.\nCalculado: {$calculatedDigest}\nEsperado: {$digestValue}"
                );
            }

            // Generar token Bearer si la validación pasa
            return $this->generateJWT([
                'valor' => $valor,
                'timestamp' => (new DateTime())->format('c')
            ]);

        } catch (Exception $e) {
            throw new Exception('Verificación falló: ' . $e->getMessage());
        }
    }

    /**
     * Canonicaliza el XML para calcular el digest
     */
    private function canonicalizeXmlFn(string $signedXml): string
    {
        try {
            $dom = new DOMDocument();
            $dom->loadXML($signedXml);

            $xpath = new DOMXPath($dom);
            
            // Remover el nodo de firma
            $signatureNodes = $xpath->query("//*[local-name()='Signature']");
            foreach ($signatureNodes as $signatureNode) {
                if ($signatureNode->parentNode) {
                    $signatureNode->parentNode->removeChild($signatureNode);
                }
            }

            $originalXMLDoc = $dom->saveXML();

            if (!$this->cert->getPrivateKey() || !$this->cert->getCertificate()) {
                throw new Exception('La clave del certificado y PEM no están definidos');
            }

            // Re-firmar el XML original para obtener el valor del digest
            $signature = new Signature($this->cert->getPrivateKey(), $this->cert->getCertificate());
            $newSignedXml = $signature->signXml($originalXMLDoc, 'SemillaModel');
            
            $newDom = new DOMDocument();
            $newDom->loadXML($newSignedXml);
            
            $newXpath = new DOMXPath($newDom);
            $digestValueNode = $newXpath->query("//*[local-name()='DigestValue']")->item(0);
            
            return $digestValueNode ? trim($digestValueNode->textContent) : '';

        } catch (Exception $e) {
            throw new Exception('Verificación falló: ' . $e->getMessage());
        }
    }

    /**
     * Genera un token JWT
     */
    private function generateJWT(array $payload): string
    {
        // Crear el algoritmo manager
        $algorithmManager = new AlgorithmManager([
            new RS256(),
        ]);

        // Crear JWK desde la clave privada
        $jwk = $this->createJWKFromPrivateKey($this->cert->getPrivateKey());

        // Crear el payload con expiración
        $payload['iat'] = time();
        $payload['exp'] = time() + 3600; // 1 hora

        // Crear JWS Builder
        $jwsBuilder = new JWSBuilder($algorithmManager);

        // Construir y firmar el JWS
        $jws = $jwsBuilder
            ->create()
            ->withPayload(json_encode($payload))
            ->addSignature($jwk, ['alg' => 'RS256'])
            ->build();

        // Serializar
        $serializer = new CompactSerializer();
        return $serializer->serialize($jws);
    }

    /**
     * Verifica un token JWT
     */
    public function verifyToken(string $token): array
    {
        try {
            if (!$this->cert->getPublicKey()) {
                throw new Exception('La clave pública no está definida');
            }

            // Crear el algoritmo manager
            $algorithmManager = new AlgorithmManager([
                new RS256(),
            ]);

            // Deserializar el token
            $serializer = new CompactSerializer();
            $jws = $serializer->unserialize($token);

            // Crear JWK desde la clave pública
            $jwk = $this->createJWKFromPublicKey($this->cert->getPublicKey());

            // Verificar el JWS
            $jwsVerifier = new JWSVerifier($algorithmManager);
            $isValid = $jwsVerifier->verifyWithKey($jws, $jwk, 0);

            if (!$isValid) {
                throw new Exception('Token inválido');
            }

            // Decodificar el payload
            $payload = json_decode($jws->getPayload(), true);
            
            // Verificar expiración
            $currentTime = time();
            $isExpired = isset($payload['exp']) ? $payload['exp'] < $currentTime : true;

            return [
                'decoded' => $payload,
                'isExpired' => $isExpired
            ];

        } catch (Exception $e) {
            throw new Exception('Verificación de token falló: ' . $e->getMessage());
        }
    }

    /**
     * Crea un JWK desde una clave privada PEM
     */
    private function createJWKFromPrivateKey(string $privateKeyPem): JWK
    {
        return JWK::createFromPEM($privateKeyPem);
    }

    /**
     * Crea un JWK desde una clave pública PEM
     */
    private function createJWKFromPublicKey(string $publicKeyPem): JWK
    {
        return JWK::createFromPEM($publicKeyPem);
    }
}
