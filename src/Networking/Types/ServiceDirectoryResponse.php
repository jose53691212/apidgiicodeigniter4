<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta del directorio de servicios
 */
class ServiceDirectoryResponse
{
    public function __construct(
        public readonly string $nombre,
        public readonly string $rnc,
        public readonly string $urlRecepcion,
        public readonly string $urlAceptacion,
        public readonly string $urlOpcional
    ) {}

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['nombre'] ?? '',
            $data['rnc'] ?? '',
            $data['urlRecepcion'] ?? '',
            $data['urlAceptacion'] ?? '',
            $data['urlOpcional'] ?? ''
        );
    }
}
