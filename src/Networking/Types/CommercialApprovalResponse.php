<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta de aprobación comercial
 */
class CommercialApprovalResponse
{
    public function __construct(
        public readonly string $codigo,
        public readonly string $estado,
        public readonly array $mensaje
    ) {}

    /**
     * Verifica si fue aprobado
     */
    public function isApproved(): bool
    {
        return $this->codigo === '01' && $this->estado === 'Aprobación Comercial Aprobada.';
    }

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['codigo'] ?? '',
            $data['estado'] ?? '',
            $data['mensaje'] ?? []
        );
    }
}
