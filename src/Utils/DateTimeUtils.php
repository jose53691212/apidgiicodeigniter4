<?php

namespace DgiiEcf\Utils;

use DateTime;
use DateTimeZone;

/**
 * Utilidades para manejo de fechas y hora
 */
class DateTimeUtils
{
    private const TIMEZONE = 'America/Santo_Domingo';

    /**
     * Obtiene la fecha y hora actual formateada para República Dominicana
     */
    public static function getCurrentFormattedDateTime(): string
    {
        $dateTime = new DateTime('now', new DateTimeZone(self::TIMEZONE));
        return $dateTime->format('d-m-Y H:i:s');
    }

    /**
     * Obtiene la fecha actual formateada para República Dominicana
     */
    public static function getCurrentFormattedDate(): string
    {
        $dateTime = new DateTime('now', new DateTimeZone(self::TIMEZONE));
        return $dateTime->format('d-m-Y');
    }

    /**
     * Convierte una fecha a formato ISO 8601 para XML
     */
    public static function toIso8601(DateTime $dateTime): string
    {
        return $dateTime->format('Y-m-d\TH:i:sP');
    }

    /**
     * Convierte una fecha desde formato DD-MM-YYYY a DateTime
     */
    public static function fromDMYFormat(string $dateString): DateTime
    {
        return DateTime::createFromFormat('d-m-Y', $dateString, new DateTimeZone(self::TIMEZONE));
    }

    /**
     * Convierte una fecha desde formato DD-MM-YYYY HH:MM:SS a DateTime
     */
    public static function fromDMYHMSFormat(string $dateTimeString): DateTime
    {
        return DateTime::createFromFormat('d-m-Y H:i:s', $dateTimeString, new DateTimeZone(self::TIMEZONE));
    }
}
