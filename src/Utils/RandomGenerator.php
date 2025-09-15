<?php

namespace DgiiEcf\Utils;

/**
 * Generador de valores aleatorios
 */
class RandomGenerator
{
    /**
     * Genera una cadena alfanumérica aleatoria
     * 
     * @param int $length Longitud de la cadena (por defecto 6)
     * @return string Cadena alfanumérica aleatoria
     */
    public static function generateRandomAlphaNumeric(int $length = 6): string
    {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }
        
        return $randomString;
    }

    /**
     * Genera un UUID v4
     * 
     * @return string UUID v4
     */
    public static function generateUuid(): string
    {
        $data = random_bytes(16);
        
        // Establecer los bits de versión (4) y variante
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // versión 4
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variante RFC 4122
        
        return sprintf(
            '%08s-%04s-%04s-%04s-%12s',
            bin2hex(substr($data, 0, 4)),
            bin2hex(substr($data, 4, 2)),
            bin2hex(substr($data, 6, 2)),
            bin2hex(substr($data, 8, 2)),
            bin2hex(substr($data, 10, 6))
        );
    }

    /**
     * Genera un valor base64 aleatorio
     * 
     * @param int $bytes Número de bytes a generar
     * @return string Valor base64 aleatorio
     */
    public static function generateRandomBase64(int $bytes = 128): string
    {
        return base64_encode(random_bytes($bytes));
    }
}
