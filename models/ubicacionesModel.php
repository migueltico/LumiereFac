<?php

namespace models;

use config\conexion;

/**
 * Catálogo geográfico de Costa Rica (provincias, cantones y distritos).
 * Los datos se importan con tools/import_geo_cr.mjs.
 */
class ubicacionesModel
{
    public static function provincias()
    {
        $con = new conexion();
        $result = $con->SQND_PARAMS(
            "SELECT id_provincia AS id, CAST(id_provincia AS CHAR) AS codigo, nombre
             FROM cr_provincias ORDER BY id_provincia",
            array()
        );
        return $result['data'] ?? array();
    }

    public static function cantones($provincia = 0)
    {
        $con = new conexion();
        $provincia = (int) $provincia;
        if ($provincia > 0) {
            $result = $con->SQND_PARAMS(
                "SELECT id_canton AS id, id_provincia, codigo, nombre
                 FROM cr_cantones WHERE id_provincia = :provincia
                 ORDER BY id_canton",
                array(':provincia' => $provincia)
            );
        } else {
            $result = $con->SQND_PARAMS(
                "SELECT id_canton AS id, id_provincia, codigo, nombre
                 FROM cr_cantones ORDER BY id_provincia, id_canton",
                array()
            );
        }
        return $result['data'] ?? array();
    }

    public static function distritos($canton = 0)
    {
        $con = new conexion();
        $canton = (int) $canton;
        if ($canton > 0) {
            $result = $con->SQND_PARAMS(
                "SELECT id_distrito AS id, id_canton, id_provincia, codigo, nombre
                 FROM cr_distritos WHERE id_canton = :canton
                 ORDER BY id_distrito",
                array(':canton' => $canton)
            );
        } else {
            $result = $con->SQND_PARAMS(
                "SELECT id_distrito AS id, id_canton, id_provincia, codigo, nombre
                 FROM cr_distritos ORDER BY id_canton, id_distrito",
                array()
            );
        }
        return $result['data'] ?? array();
    }

    public static function arbol()
    {
        $provincias = self::provincias();
        $cantones = self::cantones();
        $distritos = self::distritos();

        $arbol = array('actualizado' => date('c'), 'provincias' => array());
        foreach ($provincias as $provincia) {
            $idProvincia = (int) $provincia['id'];
            $arbol['provincias'][(string) $idProvincia] = array(
                'nombre' => $provincia['nombre'],
                'cantones' => array(),
            );
        }
        foreach ($cantones as $canton) {
            $idProvincia = (int) $canton['id_provincia'];
            if (!isset($arbol['provincias'][(string) $idProvincia])) continue;
            $codigo = (string) $canton['codigo'];
            $arbol['provincias'][(string) $idProvincia]['cantones'][$codigo] = array(
                'id' => (int) $canton['id'],
                'nombre' => $canton['nombre'],
                'distritos' => array(),
            );
        }
        foreach ($distritos as $distrito) {
            $idProvincia = (int) $distrito['id_provincia'];
            $idCanton = (int) $distrito['id_canton'];
            $codigoCanton = str_pad((string) ($idCanton % 100), 2, '0', STR_PAD_LEFT);
            if (!isset($arbol['provincias'][(string) $idProvincia]['cantones'][$codigoCanton])) continue;
            $codigo = (string) $distrito['codigo'];
            $arbol['provincias'][(string) $idProvincia]['cantones'][$codigoCanton]['distritos'][$codigo] = $distrito['nombre'];
        }
        return $arbol;
    }
}
