<?php

namespace DgiiEcf\Networking\Types;

/**
 * Estructura para token de autenticación
 */
class AuthToken
{
    public function __construct(
        public readonly string $token,
        public readonly string $expira,
        public readonly string $expedido
    ) {}

    /**
     * Verifica si el token ha expirado
     */
    public function isExpired(): bool
    {
        $expirationDate = \DateTime::createFromFormat('Y-m-d H:i:s', $this->expira);
        return $expirationDate && $expirationDate < new \DateTime();
    }

    /**
     * Crea instancia desde array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['token'] ?? '',
            $data['expira'] ?? '',
            $data['expedido'] ?? ''
        );
    }
}
