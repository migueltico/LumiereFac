<?php

namespace models\hacienda;

class HaciendaKey
{
    private const TIPO_CODIGO = array('FE' => '01', 'ND' => '02', 'NC' => '03', 'TE' => '04');

    public static function numeroConsecutivo($sucursal, $terminal, $tipo, $consecutivo)
    {
        $codigo = self::TIPO_CODIGO[$tipo] ?? null;
        if ($codigo === null) throw new \InvalidArgumentException('Tipo de comprobante inválido.');
        return str_pad((string) $sucursal, 3, '0', STR_PAD_LEFT)
            . str_pad((string) $terminal, 5, '0', STR_PAD_LEFT)
            . $codigo
            . str_pad((string) $consecutivo, 10, '0', STR_PAD_LEFT);
    }

    public static function generar($fecha, $identificacion, $tipo, $sucursal, $terminal, $consecutivo, $situacion = '1', $pais = '506')
    {
        $codigo = self::TIPO_CODIGO[$tipo] ?? null;
        if ($codigo === null) throw new \InvalidArgumentException('Tipo de comprobante inválido.');
        $timestamp = is_numeric($fecha) ? (int) $fecha : strtotime((string) $fecha);
        if (!$timestamp) throw new \InvalidArgumentException('Fecha inválida para la clave.');
        $identificacion = preg_replace('/\D+/', '', (string) $identificacion);
        if ($identificacion === '') throw new \InvalidArgumentException('La identificación del emisor es obligatoria.');
        $consecutivoNumero = str_pad((string) $consecutivo, 10, '0', STR_PAD_LEFT);
        $seguridad = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $clave = $pais
            . date('dmy', $timestamp)
            . str_pad(substr($identificacion, -12), 12, '0', STR_PAD_LEFT)
            . str_pad((string) $sucursal, 3, '0', STR_PAD_LEFT)
            . str_pad((string) $terminal, 5, '0', STR_PAD_LEFT)
            . $codigo
            . $consecutivoNumero
            . $situacion
            . $seguridad;
        if (!preg_match('/^\d{50}$/', $clave)) throw new \RuntimeException('La clave generada no tiene 50 dígitos.');
        return array('clave' => $clave, 'consecutivo' => self::numeroConsecutivo($sucursal, $terminal, $tipo, $consecutivo));
    }
}
