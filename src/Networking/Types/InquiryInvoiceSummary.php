<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta de consulta de resumen de factura
 */
class InquiryInvoiceSummary
{
    public function __construct(
        public readonly string $rnc,
        public readonly string $encf,
        public readonly bool $secuenciaUtilizada,
        public readonly int $codigo,
        public readonly string $estado,
        public readonly ?array $mensajes = null
    ) {}

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['rnc'] ?? '',
            $data['encf'] ?? '',
            $data['secuenciaUtilizada'] ?? false,
            $data['codigo'] ?? 0,
            $data['estado'] ?? '',
            $data['mensajes'] ?? null
        );
    }
}
