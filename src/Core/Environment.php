<?php

namespace DgiiEcf\Core;

/**
 * Enumeración de ambientes disponibles para DGII ECF
 */
enum Environment: string
{
    case DEV = 'testecf';
    case CERT = 'certecf';
    case PROD = 'ecf';

    /**
     * Obtiene la URL base para el ambiente
     */
    public function getBaseUrl(): string
    {
        return match($this) {
            self::DEV => 'https://ecf.dgii.gov.do/testecf',
            self::CERT => 'https://ecf.dgii.gov.do/certecf',
            self::PROD => 'https://ecf.dgii.gov.do/ecf'
        };
    }

    /**
     * Obtiene la URL base para FC (Factura de Consumo)
     */
    public function getFcBaseUrl(): string
    {
        return match($this) {
            self::DEV => 'https://fc.dgii.gov.do/testecf',
            self::CERT => 'https://fc.dgii.gov.do/certecf',
            self::PROD => 'https://fc.dgii.gov.do/ecf'
        };
    }

    /**
     * Obtiene la URL base para servicios de estado
     */
    public function getStatusBaseUrl(): string
    {
        return 'https://ecf.dgii.gov.do';
    }
}
