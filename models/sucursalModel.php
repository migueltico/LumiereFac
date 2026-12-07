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
        // SP InsertSucursal migrado a codigo PHP
        // INSERT INTO sucursal (descripcion, ubicacion, telefono, creado_por, modificado_por)
        // VALUES(param1,param2,param3,param4,param5);
        $sql = "INSERT INTO sucursal (descripcion, ubicacion, telefono, creado_por, modificado_por)
                VALUES (:sucursal, :ubicacion, :tel, :creado_por, :modificado_por)";
        return $con->SPCALLR($sql, $sucursal);
    }
    public static function updateSucursal($sucursal)
    {
        $con = new conexion();
        // El SP updateSucursal NO existe en la base (error 1305: PROCEDURE maindb.updateSucursal
        // does not exist), por lo que esta ruta devolvia error 500. Se implementa aqui el
        // UPDATE equivalente al patron de sp_updateClienteById / sp_updateCategoria:
        // los mismos campos que inserta InsertSucursal (descripcion, ubicacion, telefono)
        // mas modificado_por, filtrando por la clave primaria idsucursal.
        $sql = "UPDATE sucursal AS s
                SET s.descripcion = :sucursal, s.ubicacion = :ubicacion, s.telefono = :tel,
                    s.modificado_por = :modificado_por
                WHERE s.idsucursal = :idsucursal";
        return $con->SPCALLR($sql, $sucursal);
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

