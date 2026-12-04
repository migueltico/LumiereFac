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

    public static function getClientesPaginados($pagina = 1, $porPagina = 20, $busqueda = '')
    {
        $con = new conexion();
        $porPagina = in_array((int) $porPagina, array(20, 50, 100), true) ? (int) $porPagina : 20;
        $pagina = max(1, (int) $pagina);
        $offset = ($pagina - 1) * $porPagina;
        $busqueda = trim((string) $busqueda);
        $where = '';
        $params = array();
        if ($busqueda !== '') {
            $where = " WHERE (nombre LIKE :busqueda OR cedula LIKE :busqueda OR telefono LIKE :busqueda OR email LIKE :busqueda)";
            $params[':busqueda'] = '%' . $busqueda . '%';
        }
        $cuenta = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) total FROM cliente" . $where, $params);
        $total = (int) ($cuenta['data']['total'] ?? 0);
        $sql = "SELECT * FROM cliente" . $where . " ORDER BY idcliente DESC LIMIT " . (int) $porPagina . " OFFSET " . (int) $offset;
        $data = $con->SQND_PARAMS($sql, $params);
        return array('data' => $data['data'], 'total' => $total, 'pagina' => $pagina, 'porPagina' => $porPagina);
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
     * obtiene todos los productos segun el resultado
     *
     * @return void
     */
    public static function searchClient($data, $nowPage)
    {
        $con = new conexion();
        $busqueda = '%' . trim((string) $data) . '%';
        $total = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(c.idcliente) AS cantidad
             FROM cliente AS c
             WHERE (c.nombre LIKE :busqueda OR c.cedula LIKE :busqueda)
               AND c.estado = 1",
            array(':busqueda' => $busqueda)
        );
        $totalRows = (int) ($total['data']['cantidad'] ?? 0);
        $paginacion = help::paginacion($totalRows, 12, (int) $nowPage);
        $init = (int) $paginacion['InitLimit'];
        $result = $con->SQND_PARAMS(
            "CALL sp_searchClient(:busqueda, :inicio, 12)",
            array(':busqueda' => $busqueda, ':inicio' => $init)
        );

        if ($result['error'] == '00000'  &&  $result['rows'] > 0) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "paginacion" => $paginacion, "nextpage" => (int) $nowPage + 1, "previouspage" => (int) $nowPage - 1, "error" => 0, "msg" => "Se encontro resultado");
        } else if ($result['error'] !== '00000' || $result['data'] == false) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "paginacion" => 0, "error" => 1,   "errorData" => $result, "msg" => "No se encontro el Producto disponible o no existe");
        }
    }
}

