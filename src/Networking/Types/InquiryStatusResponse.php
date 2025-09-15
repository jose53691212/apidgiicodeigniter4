<?php

namespace DgiiEcf\Networking\Types;

/**
 * Respuesta de consulta de estado
 */
class InquiryStatusResponse
{
    public function __construct(
        public readonly int $codigo,
        public readonly string $estado,
        public readonly ?string $rncEmisor = null,
        public readonly ?string $ncfElectronico = null,
        public readonly ?float $montoTotal = null,
        public readonly ?float $totalITBIS = null,
        public readonly ?string $fechaEmision = null,
        public readonly ?string $fechaFirma = null,
        public readonly ?string $rncComprador = null,
        public readonly ?string $codigoSeguridad = null,
        public readonly ?string $idExtranjero = null
    ) {}

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['codigo'] ?? 0,
            $data['estado'] ?? '',
            $data['rncEmisor'] ?? null,
            $data['ncfElectronico'] ?? null,
            isset($data['montoTotal']) ? (float)$data['montoTotal'] : null,
            isset($data['totalITBIS']) ? (float)$data['totalITBIS'] : null,
            $data['fechaEmision'] ?? null,
            $data['fechaFirma'] ?? null,
            $data['rncComprador'] ?? null,
            $data['codigoSeguridad'] ?? null,
            $data['idExtranjero'] ?? null
        );
    }
}
