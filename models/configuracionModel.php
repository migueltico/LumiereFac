<?php

namespace models;

use config\conexion;

class configuracionModel
{
    private static $cache = null;

    public static function cargar()
    {
        if (self::$cache !== null) return self::$cache;
        $con = new conexion();
        $res = $con->SQND("SELECT clave, valor, tipo, grupo, etiqueta, descripcion, minimo, maximo, editable, orden FROM configuraciones ORDER BY grupo, orden, clave");
        self::$cache = array();
        foreach (($res['data'] ?? array()) as $fila) {
            self::$cache[(string) $fila['clave']] = $fila;
        }
        return self::$cache;
    }

    public static function todos()
    {
        return array_values(self::cargar());
    }

    public static function valor($clave, $porDefecto = null)
    {
        $config = self::cargar();
        if (!isset($config[(string) $clave])) return $porDefecto;
        return $config[(string) $clave]['valor'];
    }

    public static function entero($clave, $porDefecto = 0)
    {
        $valor = self::valor($clave, $porDefecto);
        return is_numeric($valor) ? (int) $valor : (int) $porDefecto;
    }

    public static function guardar($clave, $valor, $usuarioId = 0)
    {
        $con = new conexion();
        $res = $con->SQ(
            "UPDATE configuraciones SET valor = :valor, actualizado_por = :usuario WHERE clave = :clave",
            array(':valor' => (string) $valor, ':usuario' => (int) $usuarioId, ':clave' => (string) $clave)
        );
        self::$cache = null;
        return $res;
    }

    public static function invalidar()
    {
        self::$cache = null;
    }
}
