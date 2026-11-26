<?php

namespace models;

use config\helper as h;
use config\conexion;

class estadisticasModel
{
    public static function getMoreSalesPerMonth()
    {
        $con = new conexion();
        $sql = "SELECT p.idproducto AS id, p.descripcion_short AS descripcion, p.codigo,
            SUM(df.cantidad) AS cantidad_Total
            FROM detalle_factura AS df
            INNER JOIN facturas AS f ON df.idfactura = f.consecutivo
            INNER JOIN producto AS p ON df.idproducto = p.idproducto
            WHERE f.formatDate > NOW() - INTERVAL 1 MONTH
            GROUP BY p.idproducto, p.descripcion_short, p.codigo
            ORDER BY cantidad_total DESC
            LIMIT 6";
        return $con->SQND("$sql");
    }
    public static function getLastWeekSales()
    {
        $firstday = date('Y-m-d', strtotime("this week")); 
        $lastday = date('Y-m-d', strtotime("this week + 6 days")); 
        $con = new conexion();
        $sql="SELECT COUNT(idfactura) AS cantidad, DAYOFWEEK(f.formatDate) -1 AS dia, f.formatDate AS fecha FROM facturas AS f 
        WHERE f.formatDate 
        BETWEEN  '$firstday' AND '$lastday' 
        GROUP BY f.formatDate";
        return $con->SQND("$sql");
    }
    /**
     * Reporte totales factura por dia
     */
    public static function rxfacDia($init, $end)
    {
        $con = new conexion();
        $return = $con->SPCALL("CALL sp_reporteDiario('$init', '$end')");
        return $return;
    }
}
