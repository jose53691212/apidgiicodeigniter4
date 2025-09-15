<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta del resumen de factura
 */
class InvoiceSummaryResponse
{
    public function __construct(
        public readonly int $codigo,
        public readonly string $estado,
        public readonly string $encf,
        public readonly bool $secuenciaUtilizada,
        public readonly ?array $mensajes = null
    ) {}

    /**
     * Verifica si fue aceptado
     */
    public function isAccepted(): bool
    {
        return $this->estado === 'Aceptado';
    }

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['codigo'] ?? 0,
            $data['estado'] ?? '',
            $data['encf'] ?? '',
            $data['secuenciaUtilizada'] ?? false,
            $data['mensajes'] ?? null
        );
    }
}
