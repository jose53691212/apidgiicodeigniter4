<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta al enviar una factura electrónica
 */
class InvoiceResponse
{
    public function __construct(
        public readonly ?string $trackId = null,
        public readonly ?string $error = null,
        public readonly ?array $mensajes = null
    ) {}

    /**
     * Verifica si la respuesta fue exitosa
     */
    public function isSuccess(): bool
    {
        return !empty($this->trackId) && empty($this->error);
    }

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['trackId'] ?? null,
            $data['error'] ?? null,
            $data['mensajes'] ?? null
        );
    }
}
