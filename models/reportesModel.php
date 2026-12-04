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
     * Historial de cajas del período, con totales y diferencias.
     */
    public static function rxCajas($init, $end)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "SELECT c.idcaja,
                    DATE_FORMAT(COALESCE(c.fecha_apertura, c.fecha_init), '%d/%m/%Y %h:%i %p') AS apertura,
                    DATE_FORMAT(c.fecha_cierre, '%d/%m/%Y %h:%i %p') AS cierre,
                    COALESCE(u.nombre, u.usuario, 'Usuario') AS usuario,
                    COALESCE(c.caja_base, 0) AS base,
                    COALESCE(c.total_facturado, 0) AS facturado,
                    (COALESCE(c.efectivo, 0) + COALESCE(c.tarjetas, 0) + COALESCE(c.transferencias, 0) + COALESCE(c.sinpes, 0)) AS contado,
                    COALESCE(c.diferencia, 0) AS diferencia,
                    c.estado
             FROM cajas c
             LEFT JOIN usuario u ON u.idusuario = c.idusuario_openbox
             WHERE DATE(COALESCE(c.fecha_apertura, c.fecha_init)) BETWEEN :inicio AND :fin
             ORDER BY COALESCE(c.fecha_apertura, c.fecha_init) DESC, c.idcaja DESC
             LIMIT 300",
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
     * Resumen de cobros por método de pago para un rango.
     * Incluye facturas y recibos de apartados.
     */
    public static function rxMetodosPago($init, $end)
    {
        $con = new conexion();
        $sql = "SELECT metodo, COUNT(*) AS operaciones, COALESCE(SUM(monto), 0) AS total
                FROM (
                    SELECT 'Efectivo' AS metodo, monto_efectivo AS monto
                    FROM facturas WHERE estado <> 2 AND formatDate BETWEEN :i1 AND :e1
                    UNION ALL
                    SELECT 'Tarjeta' AS metodo, (monto_tarjeta + COALESCE(multipago_total, 0)) AS monto
                    FROM facturas WHERE estado <> 2 AND formatDate BETWEEN :i1 AND :e1
                    UNION ALL
                    SELECT 'Transferencia' AS metodo, monto_transferencia AS monto
                    FROM facturas WHERE estado <> 2 AND formatDate BETWEEN :i1 AND :e1
                    UNION ALL
                    SELECT 'SINPE' AS metodo, monto_sinpe AS monto
                    FROM facturas WHERE estado <> 2 AND formatDate BETWEEN :i1 AND :e1
                    UNION ALL
                    SELECT 'Efectivo' AS metodo, r.monto_efectivo AS monto
                    FROM recibos r INNER JOIN facturas f ON f.consecutivo = r.idfactura
                    WHERE f.estado <> 2 AND r.fechaFormat BETWEEN :i2 AND :e2
                    UNION ALL
                    SELECT 'Tarjeta' AS metodo, (r.monto_tarjeta + COALESCE(r.multipago_total, 0)) AS monto
                    FROM recibos r INNER JOIN facturas f ON f.consecutivo = r.idfactura
                    WHERE f.estado <> 2 AND r.fechaFormat BETWEEN :i2 AND :e2
                    UNION ALL
                    SELECT 'Transferencia' AS metodo, r.monto_transferencia AS monto
                    FROM recibos r INNER JOIN facturas f ON f.consecutivo = r.idfactura
                    WHERE f.estado <> 2 AND r.fechaFormat BETWEEN :i2 AND :e2
                    UNION ALL
                    SELECT 'SINPE' AS metodo, r.monto_sinpe AS monto
                    FROM recibos r INNER JOIN facturas f ON f.consecutivo = r.idfactura
                    WHERE f.estado <> 2 AND r.fechaFormat BETWEEN :i2 AND :e2
                ) pagos
                WHERE monto > 0
                GROUP BY metodo
                ORDER BY total DESC";
        return $con->SQND_PARAMS($sql, array(
            ':i1' => (string) $init,
            ':e1' => (string) $end,
            ':i2' => (string) $init,
            ':e2' => (string) $end,
        ));
    }

    /**
     * Productos vendidos en un rango.
     */
    public static function rxProductos($init, $end)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "SELECT p.codigo, p.descripcion_short, p.marca,
                    COALESCE(SUM(d.cantidad), 0) AS unidades,
                    COALESCE(SUM(d.total), 0) AS ventas,
                    COUNT(DISTINCT f.consecutivo) AS facturas,
                    p.stock
             FROM detalle_factura d
             INNER JOIN facturas f ON f.consecutivo = d.idfactura
             INNER JOIN producto p ON p.idproducto = d.idproducto
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :inicio AND :fin
             GROUP BY p.idproducto, p.codigo, p.descripcion_short, p.marca, p.stock
             ORDER BY ventas DESC, unidades DESC
             LIMIT 200",
            array(':inicio' => (string) $init, ':fin' => (string) $end)
        );
    }

    /**
     * Clientes con más compras en un rango. Excluye al cliente genérico.
     */
    public static function rxClientes($init, $end)
    {
        $con = new conexion();
        $generico = $con->SQR_ONEROW("SELECT idclienteGenerico FROM generalinfo WHERE idgeneral = 1");
        $idGenerico = (int) ($generico['data']['idclienteGenerico'] ?? 0);
        return $con->SQND_PARAMS(
            "SELECT c.nombre, c.telefono,
                    COUNT(DISTINCT f.consecutivo) AS facturas,
                    COALESCE(SUM(f.total), 0) AS total,
                    COALESCE(AVG(f.total), 0) AS ticket,
                    MAX(f.formatDate) AS ultima_compra
             FROM facturas f
             INNER JOIN cliente c ON c.idcliente = f.idcliente
             WHERE f.estado <> 2
               AND f.formatDate BETWEEN :inicio AND :fin
               AND f.idcliente <> :generico
             GROUP BY c.idcliente, c.nombre, c.telefono
             ORDER BY total DESC, facturas DESC
             LIMIT 200",
            array(
                ':inicio' => (string) $init,
                ':fin' => (string) $end,
                ':generico' => $idGenerico,
            )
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
                  AND f.estado <> 2
                  AND f.idcliente <> :idGenerico";
        $return = $con->SQND_PARAMS($Sql, array(
            ':inicio' => (string) $init,
            ':fin' => (string) $end,
            ':idGenerico' => (int) $id
        ));
        return $return;
    }
}
