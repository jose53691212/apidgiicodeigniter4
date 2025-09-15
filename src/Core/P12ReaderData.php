<?php

namespace DgiiEcf\Core;

/**
 * Clase de datos para almacenar información del certificado P12
 */
class P12ReaderData
{
    public function __construct(
        public readonly ?string $key,
        public readonly ?string $cert,
        public readonly ?string $publicKey = null
    ) {}

    /**
     * Verifica si los datos del certificado están completos
     */
    public function isValid(): bool
    {
        return !empty($this->key) && !empty($this->cert);
    }

    /**
     * Obtiene la clave privada
     */
    public function getPrivateKey(): ?string
    {
        return $this->key;
    }

    /**
     * Obtiene el certificado
     */
    public function getCertificate(): ?string
    {
        return $this->cert;
    }

    /**
     * Obtiene la clave pública
     */
    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }
}
