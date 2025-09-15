<?php

namespace DgiiEcf\Signature;

use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;
use DOMDocument;
use DOMXPath;
use Exception;

/**
 * Clase para firmar documentos XML usando xmlseclibs
 */
class Signature
{
    private string $privateKey;
    private string $certificatePEM;

    public function __construct(string $privateKey, string $certificatePEM)
    {
        $this->privateKey = $privateKey;
        $this->certificatePEM = $certificatePEM;
    }

    /**
     * Firmar un documento XML
     * @param string $xml Contenido XML a firmar
     * @param string $rootElName Nombre del elemento raíz a firmar
     */
    public function signXml(string $xml, string $rootElName): string
    {
        try {
            // Crear DOMDocument
            $doc = new DOMDocument();
            $doc->formatOutput = false;
            $doc->preserveWhiteSpace = false;
            
            if (!$doc->loadXML($xml)) {
                throw new Exception('Error al cargar el XML');
            }

            // Limpiar nodos vacíos
            $this->cleanNodes($doc);

            // Crear objeto XMLSecurityDSig
            $objDSig = new XMLSecurityDSig();
            $objDSig->setCanonicalMethod(XMLSecurityDSig::C14N);

            // Agregar referencia al elemento raíz
            $objDSig->addReference(
                $doc,
                XMLSecurityDSig::SHA256,
                [
                    'http://www.w3.org/2000/09/xmldsig#enveloped-signature'
                ],
                [
                    'force_uri' => true,
                    'id_name' => $rootElName
                ]
            );

            // Crear nueva clave privada
            $objKey = new XMLSecurityKey(XMLSecurityKey::RSA_SHA256, ['type' => 'private']);
            $objKey->loadKey($this->privateKey, false);

            // Firmar el documento
            $objDSig->sign($objKey, $doc->documentElement);

            // Agregar certificado
            $objDSig->add509Cert($this->getCertificateWithoutHeaders($this->certificatePEM));

            return $doc->saveXML();
        } catch (Exception $e) {
            throw new Exception("Error al firmar XML: " . $e->getMessage());
        }
    }

    /**
     * Limpiar nodos vacíos y comentarios del XML
     */
    private function cleanNodes(DOMDocument $doc): void
    {
        $xpath = new DOMXPath($doc);
        
        // Eliminar comentarios
        $comments = $xpath->query('//comment()');
        foreach ($comments as $comment) {
            $comment->parentNode->removeChild($comment);
        }

        // Eliminar nodos de texto vacíos
        $emptyTextNodes = $xpath->query('//text()[normalize-space(.) = ""]');
        foreach ($emptyTextNodes as $textNode) {
            if ($textNode->parentNode) {
                $textNode->parentNode->removeChild($textNode);
            }
        }
    }

    /**
     * Obtiene el certificado sin las cabeceras BEGIN/END CERTIFICATE
     */
    private function getCertificateWithoutHeaders(string $certificate): string
    {
        $cert = str_replace(['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----'], '', $certificate);
        return str_replace(["\r", "\n", " "], '', $cert);
    }

    /**
     * Verificar la firma de un documento XML
     */
    public function verifySignature(string $signedXml): bool
    {
        try {
            $doc = new DOMDocument();
            $doc->loadXML($signedXml);

            $objXMLSecDSig = new XMLSecurityDSig();
            
            $objDSig = $objXMLSecDSig->locateSignature($doc);
            if (!$objDSig) {
                throw new Exception('No se encontró la firma en el XML');
            }

            $objXMLSecDSig->canonicalizeSignedInfo();
            
            $retVal = $objXMLSecDSig->validateReference();
            if (!$retVal) {
                throw new Exception('Referencia de firma inválida');
            }

            $objKey = $objXMLSecDSig->locateKey();
            if (!$objKey) {
                throw new Exception('No se encontró la clave en la firma');
            }

            return $objXMLSecDSig->verify($objKey) === 1;
        } catch (Exception $e) {
            throw new Exception("Error al verificar firma: " . $e->getMessage());
        }
    }
}
