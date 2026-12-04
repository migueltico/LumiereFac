<?php

namespace models;

use config\helper as h;
use config\conexion;

class reportesModel
{
    public static function getRols()
    {
        $con = new conexion();
        return $con->SQND("SELECT * FROM rol");
    }
    /**
     * Reporte totales factura por dia
     */
    public static function rxfacDia($init, $end)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "CALL sp_reporteDiario(:inicio, :fin)",
            array(':inicio' => (string) $init, ':fin' => (string) $end)
        );
    }
    /**
     * Reporte totales factura por dia detalle
     */
    public static function rxfacDiaDetalle($init, $end)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "CALL sp_reporteDiarioDetallado(:inicio, :fin)",
            array(':inicio' => (string) $init, ':fin' => (string) $end)
        );
    }
    /**
     * Reporte totales factura por dia detalle por metodo pago
     */
    public static function rxfacDiaDetalleMetodoPago($init, $end, $metodo)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "CALL sp_reporteFacturaDetallada_por_metodo_pago(:inicio, :fin, :metodo)",
            array(':inicio' => (string) $init, ':fin' => (string) $end, ':metodo' => (int) $metodo)
        );
    }
    /**
     * Reporte ventas por cliente
     */
    public static function rxFacturasXCliente($init, $end)
    {
        $con = new conexion();
        $idgenerico = $con->SQR_ONEROW("SELECT idclienteGenerico FROM generalinfo WHERE idgeneral = 1");
        $id = $idgenerico['data']['idclienteGenerico'];
        $Sql = "SELECT DATE_FORMAT(f.fecha, '%d/%m/%Y %h:%i %p') as fecha, f.consecutivo as factura, c.nombre, c.telefono, f.total
                FROM `facturas` AS f
                INNER JOIN cliente AS c
                ON c.idcliente = f.idcliente
                WHERE f.formatDate BETWEEN :inicio AND :fin
                  AND f.idcliente <> :idGenerico";
        $return = $con->SQND_PARAMS($Sql, array(
            ':inicio' => (string) $init,
            ':fin' => (string) $end,
            ':idGenerico' => (int) $id
        ));
        return $return;
    }
}
