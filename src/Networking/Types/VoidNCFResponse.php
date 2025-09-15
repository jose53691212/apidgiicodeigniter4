<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta de anulación de NCF
 */
class VoidNCFResponse
{
    public function __construct(
        public readonly string $rnc,
        public readonly string $codigo,
        public readonly string $nombre,
        public readonly array $mensajes
    ) {}

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['rnc'] ?? '',
            $data['codigo'] ?? '',
            $data['nombre'] ?? '',
            $data['mensajes'] ?? []
        );
    }
}
