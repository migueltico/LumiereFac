<?php

namespace models;

use config\helper as help;
use config\conexion;

class clientesModel
{
    /**
     * Obtiene La lista de clientes
     */
    public static function getClientes()
    {
        $con = new conexion();
        return $con->SQND("SELECT * FROM cliente");
    }
    /**
     * Obtiene la lista de clientes paginada (con busqueda opcional)
     */
    public static function getClientesPaginados($search, $nowPage, $limit = 20)
    {
        $con = new conexion();
        $search = trim(str_replace("'", "''", $search));
        $cantToshow = $limit;

        $total = $con->SQR_ONEROW("SELECT COUNT(c.idcliente) AS cantidad FROM cliente AS c WHERE (c.nombre LIKE '%$search%' OR c.cedula LIKE '%$search%') AND c.estado = 1");
        $totalRows = $total['data']['cantidad'];
        $paginacion = help::paginacion($totalRows, $cantToshow, $nowPage);
        $paginacion['limit'] = $cantToshow;
        $init = $paginacion['InitLimit'];

        $result = $con->SQND("SELECT c.idcliente, c.nombre, c.cedula, c.telefono, c.email, c.direccion FROM cliente AS c WHERE (c.nombre LIKE '%$search%' OR c.cedula LIKE '%$search%') AND c.estado = 1 ORDER BY c.idcliente ASC LIMIT $init, $cantToshow");

        return array(
            "data" => $result['data'],
            "rows" => $result['rows'],
            "cantidad" => $totalRows,
            "nowPage" => $nowPage,
            "paginacion" => $paginacion,
            "nextpage" => (int) $nowPage + 1,
            "previouspage" => (int) $nowPage - 1,
            "error" => 0,
            "msg" => "Se encontro resultado"
        );
    }
    /**
     * Obtiene el cliente
     */
    public static function getClienteById($id)
    {
        $con = new conexion();
        return $con->SPCALLR("CALL sp_getClienteById(:id)", $id);
    }
    /**
     * Inserta un nuevo cliente
     */
    public static function addNewClient($datos)
    {
        $con = new conexion();
        $sql = "INSERT INTO cliente(nombre, cedula, telefono, direccion, email, creado_por, modificado_por) 
                VALUES ( :nombre, :cedula, :telefono, :direccion, :email, :id, :id)";
        return $con->SQ($sql, $datos);
    }
    /**
     * actualiza un cliente
     */
    public static function updateClienteById($datos)
    {
        $con = new conexion();
        return $con->SPCALLNR("CALL sp_updateClienteById(:nombre, :cedula, :telefono, :direccion, :email, :id, :idcliente)", $datos);
    }
    /**
     * Deshabilita un cliente (no se borra: conserva su historial de facturas).
     */
    public static function deleteCliente($id, $userId)
    {
        $con = new conexion();
        return $con->SQ(
            "UPDATE cliente SET estado = 0, modificado_por = :usuario WHERE idcliente = :id",
            array(':id' => (int) $id, ':usuario' => (int) $userId)
        );
    }
    /**
     * obtiene todos los productos segun el resultado
     *
     * @return void
     */
    public static function searchClient($data, $nowPage, $limit = 20)
    {
        $con = new conexion();
        $cantToshow = $limit;
        $totalRows = $con->SQR_ONEROW("SELECT COUNT(c.idcliente) AS cantidad FROM cliente AS c WHERE (c.nombre LIKE '%$data%' OR c.cedula LIKE '%$data%') AND c.estado = 1");
        $totalRows = $totalRows['data']['cantidad'];
        $paginacion = help::paginacion($totalRows, $cantToshow, $nowPage);
        $paginacion['limit'] = $cantToshow;
        $init = $paginacion['InitLimit'];
        $result = $con->SPCALL("CALL sp_searchClient('%$data%',$init ,$cantToshow)");

        if ($result['error'] == '00000'  &&  $result['rows'] > 0) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "paginacion" => $paginacion, "nextpage" => (int) $nowPage + 1, "previouspage" => (int) $nowPage - 1, "error" => 0, "msg" => "Se encontro resultado");
        } else if ($result['error'] !== '00000' || $result['data'] == false) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "paginacion" => 0, "error" => 1,   "errorData" => $result, "msg" => "No se encontro el Producto disponible o no existe");
        }
    }
}
