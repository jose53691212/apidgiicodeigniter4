<?php

namespace DgiiEcf\Transformers;

use SimpleXMLElement;
use DOMDocument;
use Exception;

/**
 * Transformador para convertir entre JSON y XML
 */
class Transformer
{
    /**
     * Convierte un array/objeto PHP a XML
     * @param array|object $dataObject Datos a convertir
     * @param bool $round Si redondear números decimales
     */
    public function json2xml($dataObject, bool $round = false): string
    {
        $data = [];
        
        // Agregar declaración XML
        $data['_declaration'] = [
            '_attributes' => [
                'version' => '1.0',
                'encoding' => 'utf-8'
            ]
        ];

        // Fusionar con los datos del objeto
        if (is_object($dataObject)) {
            $dataObject = (array) $dataObject;
        }
        
        $data = array_merge($data, $dataObject);

        return $this->arrayToXml($data, $round);
    }

    /**
     * Convierte XML a array/objeto PHP
     * @param string $xml Contenido XML
     */
    public function xml2Json(string $xml): array
    {
        try {
            $xmlObj = simplexml_load_string($xml);
            if ($xmlObj === false) {
                throw new Exception('XML inválido');
            }

            return $this->xmlToArray($xmlObj);
        } catch (Exception $e) {
            throw new Exception("Error convirtiendo XML a JSON: " . $e->getMessage());
        }
    }

    /**
     * Convierte array a XML
     */
    private function arrayToXml(array $data, bool $round = false, ?SimpleXMLElement $xmlObj = null, ?string $rootName = null): string
    {
        if ($xmlObj === null) {
            // Buscar el elemento raíz (que no sea _declaration)
            foreach ($data as $key => $value) {
                if ($key !== '_declaration') {
                    $rootName = $key;
                    break;
                }
            }
            
            if (!$rootName) {
                throw new Exception('No se encontró elemento raíz en los datos');
            }

            $xml = '<?xml version="1.0" encoding="utf-8"?>';
            $xml .= $this->buildXmlFromArray([$rootName => $data[$rootName]], $round);
            return $xml;
        }

        return '';
    }

    /**
     * Construye XML desde un array
     */
    private function buildXmlFromArray(array $data, bool $round = false, int $depth = 0): string
    {
        $xml = '';
        $indent = str_repeat('  ', $depth);

        foreach ($data as $key => $value) {
            if ($key === '_declaration' || $key === '_attributes') {
                continue;
            }

            if (is_array($value)) {
                if (isset($value['_attributes'])) {
                    $attributes = $this->buildAttributes($value['_attributes']);
                    unset($value['_attributes']);
                } else {
                    $attributes = '';
                }

                if (empty($value) || (count($value) === 1 && isset($value[0]) && $value[0] === '')) {
                    $xml .= "{$indent}<{$key}{$attributes}/>\n";
                } else {
                    $xml .= "{$indent}<{$key}{$attributes}>\n";
                    $xml .= $this->buildXmlFromArray($value, $round, $depth + 1);
                    $xml .= "{$indent}</{$key}>\n";
                }
            } else {
                $value = $this->formatValue($value, $round);
                $xml .= "{$indent}<{$key}>{$value}</{$key}>\n";
            }
        }

        return $xml;
    }

    /**
     * Construye atributos XML
     */
    private function buildAttributes(array $attributes): string
    {
        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= " {$key}=\"{$value}\"";
        }
        return $attrs;
    }

    /**
     * Formatea un valor según las reglas especificadas
     */
    private function formatValue($value, bool $round): string
    {
        if ($round && is_numeric($value) && strpos($value, '.') !== false) {
            return number_format((float)$value, 2, '.', '');
        }
        
        return htmlspecialchars((string)$value, ENT_XML1, 'UTF-8');
    }

    /**
     * Convierte SimpleXMLElement a array
     */
    private function xmlToArray(SimpleXMLElement $xmlObj): array
    {
        $array = [];
        
        // Obtener atributos
        $attributes = $xmlObj->attributes();
        if ($attributes) {
            foreach ($attributes as $key => $value) {
                $array['_attributes'][$key] = (string)$value;
            }
        }

        // Obtener elementos hijos
        $children = $xmlObj->children();
        if ($children) {
            foreach ($children as $child) {
                $childName = $child->getName();
                $childArray = $this->xmlToArray($child);
                
                if (isset($array[$childName])) {
                    if (!is_array($array[$childName]) || !isset($array[$childName][0])) {
                        $array[$childName] = [$array[$childName]];
                    }
                    $array[$childName][] = $childArray;
                } else {
                    $array[$childName] = $childArray;
                }
            }
        }

        // Si no hay hijos ni atributos, devolver el valor del texto
        if (empty($array)) {
            return (string)$xmlObj;
        }

        // Si solo hay texto y atributos, agregar el texto como '_text'
        $text = trim((string)$xmlObj);
        if ($text !== '' && !empty($array)) {
            $array['_text'] = $text;
        }

        return $array;
    }
}
