<?php

namespace models;

use config\helper as h;
use config\conexion;

class sucursalModel
{
    /**
     * obtiene todas las sucursales
     *
     * @return void
     */
    public static function getSucursal()
    {
        $con = new conexion();

        return $con->SQND('SELECT * FROM sucursal WHERE estado = 1');
    }
    public static function getAllSucursal()
    {
        $con = new conexion();

        return $con->SQND('SELECT * FROM sucursal');
    }

    /**
     * obtiene todos los productos
     *
     * @return void
     */
    public static function setSucursal($sucursal)
    {
        $con = new conexion();
        return $con->SPCALLR("CALL InsertSucursal(:sucursal, :ubicacion, :tel, :creado_por, :modificado_por)", $sucursal);
    }
    public static function updateSucursal($sucursal)
    {
        $con = new conexion();
        return $con->SPCALLR("CALL updateSucursal(:sucursal, :ubicacion, :tel, :modificado_por, :idsucursal)", $sucursal);
    }
    public static function getSucursalById($id)
    {
        $con = new conexion();
        $datos[':id'] = (int) $id;
        return $con->SRQ('SELECT * FROM sucursal WHERE idsucursal = :id', $datos);
    }
    public static function deleteSucursal($id)
    {
        $con = new conexion();
        $datos[':id'] = (int) $id;
        return $con->SRQ('DELETE FROM sucursal WHERE idsucursal = :id', $datos);
    }

    public static function createNewDataBAse($dbname)
    {
        // Se retiró la creación automática de bases: incluía SQL concatenado
        // y podía crear bases arbitrarias. La creación debe hacerse por
        // migración/administración controlada.
        throw new \RuntimeException('La creación automática de bases de datos fue deshabilitada.');
    }}

