<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta del estado de seguimiento
 */
class TrackingStatusResponse
{
    public function __construct(
        public readonly string $trackId,
        public readonly int $codigo,
        public readonly string $estado,
        public readonly string $rnc,
        public readonly string $encf,
        public readonly bool $secuenciaUtilizada,
        public readonly string $fechaRecepcion,
        public readonly ?array $mensajes = null
    ) {}

    /**
     * Verifica si el estado es aceptado
     */
    public function isAccepted(): bool
    {
        return $this->codigo === 1 && $this->estado === 'Aceptado';
    }

    /**
     * Verifica si el estado es rechazado
     */
    public function isRejected(): bool
    {
        return $this->codigo === 2 && $this->estado === 'Rechazado';
    }

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['trackId'] ?? '',
            $data['codigo'] ?? 0,
            $data['estado'] ?? '',
            $data['rnc'] ?? '',
            $data['encf'] ?? '',
            $data['secuenciaUtilizada'] ?? false,
            $data['fechaRecepcion'] ?? '',
            $data['mensajes'] ?? null
        );
    }
}
