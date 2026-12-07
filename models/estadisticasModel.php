<?php

namespace models;

use config\helper as h;
use config\conexion;

class estadisticasModel
{
    public static function getResumenDashboard()
    {
        $con = new conexion();
        $tz = new \DateTimeZone('America/Costa_Rica');
        $hoy = (new \DateTime('now', $tz))->format('Y-m-d');
        $mesInicio = (new \DateTime('now', $tz))->format('Y-m-01');

        $hoyDatos = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(*) AS facturas, COALESCE(SUM(total), 0) AS ventas
             FROM facturas WHERE estado <> 2 AND formatDate = :fecha",
            array(':fecha' => $hoy)
        );
        $mesDatos = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(*) AS facturas, COALESCE(SUM(total), 0) AS ventas
             FROM facturas WHERE estado <> 2 AND formatDate BETWEEN :inicio AND :hoy",
            array(':inicio' => $mesInicio, ':hoy' => $hoy)
        );
        $cajas = $con->SQR_ONEROW(
            "SELECT SUM(CASE WHEN estado = 1 THEN 1 ELSE 0 END) AS abiertas,
                    SUM(CASE WHEN estado = 0 THEN 1 ELSE 0 END) AS pendientes
             FROM cajas"
        );
        $pendientes = $con->SQR_ONEROW(
            "SELECT COUNT(*) AS facturas,
                    SUM(CASE WHEN tipo = 3 THEN 1 ELSE 0 END) AS apartados
             FROM facturas WHERE estado = 0"
        );
        $stock = $con->SQR_ONEROW(
            "SELECT COUNT(*) AS cantidad
             FROM producto
             WHERE estado = 1 AND COALESCE(min_stock, 0) > 0 AND stock <= min_stock"
        );
        $recientes = $con->SQND(
            "SELECT f.consecutivo, f.total, f.tipo,
                    DATE_FORMAT(f.fecha, '%d/%m/%Y %h:%i %p') AS fecha_format,
                    COALESCE(c.nombre, 'Cliente genérico') AS cliente,
                    COALESCE(u.nombre, u.usuario, 'Usuario') AS vendedor
             FROM facturas f
             LEFT JOIN cliente c ON c.idcliente = f.idcliente
             LEFT JOIN usuario u ON u.idusuario = f.idusuario
             WHERE f.estado <> 2
             ORDER BY f.fecha DESC, f.consecutivo DESC
             LIMIT 8"
        );
        $stockBajo = $con->SQND(
            "SELECT p.codigo, p.descripcion_short, p.stock, COALESCE(p.min_stock, 0) AS min_stock
             FROM producto p
             WHERE p.estado = 1 AND COALESCE(p.min_stock, 0) > 0 AND p.stock <= p.min_stock
             ORDER BY p.stock ASC, p.descripcion_short ASC
             LIMIT 8"
        );

        return array(
            'hoy' => $hoyDatos['data'] ?? array('facturas' => 0, 'ventas' => 0),
            'mes' => $mesDatos['data'] ?? array('facturas' => 0, 'ventas' => 0),
            'cajas' => $cajas['data'] ?? array('abiertas' => 0, 'pendientes' => 0),
            'pendientes' => $pendientes['data'] ?? array('facturas' => 0, 'apartados' => 0),
            'stock_bajo' => (int) ($stock['data']['cantidad'] ?? 0),
            'recientes' => $recientes['data'] ?? array(),
            'stock' => $stockBajo['data'] ?? array(),
        );
    }

    public static function getMoreSalesPerMonth()
    {
        $con = new conexion();
        $sql="SELECT df.idproducto AS id, p.descripcion_short AS descripcion, p.codigo,p.marca, p.estilo, p.idcategoria, SUM(df.cantidad) AS cantidad_Total, SUM(df.total) AS total, f.formatDate AS fecha
        FROM detalle_factura AS df 
        INNER JOIN facturas AS f 
        ON df.idfactura = f.consecutivo 
        INNER JOIN producto AS  p 
        ON df.idproducto = p.idproducto
        WHERE f.estado <> 2 AND f.formatDate BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE()
        GROUP BY p.idproducto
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
        // SP sp_reporteDiario migrado a codigo PHP
        // El SP armaba una tabla temporal con las facturas y los recibos del
        // periodo y la agrupaba por fecha. El mismo resultado sale de un
        // UNION ALL sobre una tabla derivada, sin crear ni borrar tablas.
        $return = $con->SQND_PARAMS(
            "SELECT SUM(t.efectivo) AS total_efectivo,
                    SUM(t.tarjeta + COALESCE(t.multipago_total,0)) AS total_tarjeta,
                    SUM(t.transferencia) AS total_transferencia,
                    SUM(t.sinpe) AS total_sinpe,
                    SUM(COALESCE(t.multipago_total,0)) AS total_multipago,
                    (SUM(t.efectivo) + SUM(t.tarjeta + COALESCE(t.multipago_total,0))
                        + SUM(t.transferencia) + SUM(t.sinpe)) AS total_diario,
                    t.fecha, COUNT(t.fecha) AS cantidad
             FROM (
                 SELECT CAST(f.monto_efectivo AS DECIMAL(10,2)) AS efectivo,
                        CAST(f.monto_tarjeta AS DECIMAL(10,2)) AS tarjeta,
                        CAST(f.monto_transferencia AS DECIMAL(10,2)) AS transferencia,
                        CAST(f.monto_sinpe AS DECIMAL(10,2)) AS sinpe,
                        CAST(COALESCE(f.multipago_total,0) AS DECIMAL(10,2)) AS multipago_total,
                        f.formatDate AS fecha
                 FROM facturas AS f
                 WHERE f.formatDate BETWEEN :inicio AND :fin AND f.estado <> 2
                 UNION ALL
                 SELECT CAST(r.monto_efectivo AS DECIMAL(10,2)),
                        CAST(r.monto_tarjeta AS DECIMAL(10,2)),
                        CAST(r.monto_transferencia AS DECIMAL(10,2)),
                        CAST(r.monto_sinpe AS DECIMAL(10,2)),
                        CAST(COALESCE(r.multipago_total,0) AS DECIMAL(10,2)), r.fechaFormat
                 FROM recibos AS r
                 WHERE r.fechaFormat BETWEEN :inicio AND :fin
                   AND r.idfactura IN (SELECT continuo FROM facturas WHERE estado <> 2)
             ) t
             GROUP BY t.fecha",
            array(':inicio' => (string) $init, ':fin' => (string) $end)
        );
        return $return;
    }
}
