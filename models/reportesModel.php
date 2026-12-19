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
        // SP sp_reporteDiario migrado a codigo PHP
        // Antes armaba una tabla temporal con las facturas y los recibos del
        // periodo y la agrupaba por fecha. El mismo resultado sale de un
        // UNION ALL sobre una tabla derivada, sin crear ni borrar tablas.
        return $con->SQND_PARAMS(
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
  AND f.tipo <> 3
                 UNION ALL
                 SELECT CAST(r.monto_efectivo AS DECIMAL(10,2)),
                        CAST(r.monto_tarjeta AS DECIMAL(10,2)),
                        CAST(r.monto_transferencia AS DECIMAL(10,2)),
                        CAST(r.monto_sinpe AS DECIMAL(10,2)),
                        CAST(COALESCE(r.multipago_total,0) AS DECIMAL(10,2)), r.fechaFormat
                 FROM recibos AS r
                 WHERE r.fechaFormat BETWEEN :inicio AND :fin
                   AND r.idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)
             ) t
             GROUP BY t.fecha",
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
        // SP sp_reporteDiarioDetallado migrado a codigo PHP
        // Antes armaba una tabla temporal de 24 columnas con las facturas y los
        // recibos del periodo. Aqui se arma la misma tabla como derivada.
        return $con->SQND_PARAMS(
            "SELECT t.* FROM (
                 SELECT f.consecutivo AS docNum, NULL AS docRef,
                        CAST(f.monto_efectivo AS DECIMAL(10,2)) AS efectivo,
                        CAST(f.monto_tarjeta AS DECIMAL(10,2)) AS tarjeta,
                        CAST(f.monto_transferencia AS DECIMAL(10,2)) AS transferencia,
                        CAST(f.monto_sinpe AS DECIMAL(10,2)) AS sinpe,
                        CAST(COALESCE(f.multipago_total,0) AS DECIMAL(10,2)) AS multipago_total,
                        f.referencia_transferencia AS referencia_t, f.referencia_sinpe AS referencia_s,
                        f.banco_transferencia AS banco,
                        CAST(f.descuento AS DECIMAL(10,2)) AS descuento,
                        CAST(f.impuesto AS DECIMAL(10,2)) AS impuesto,
                        CAST(f.monto_efectivo + f.monto_tarjeta + f.monto_transferencia + f.monto_sinpe AS DECIMAL(10,2)) AS total,
                        (CASE
                            WHEN f.tipo = 1 THEN 'Compra'
                            WHEN f.tipo = 2 THEN 'Envio'
                            WHEN f.tipo = 3 THEN 'Apartado'
                         END) AS tipoDoc,
                        'FAC' AS doc, f.efectivo AS t_efectivo, f.tarjeta AS t_tarjeta,
                        f.transferencia AS t_transferencia, f.sinpe AS t_sinpe, f.idcaja AS caja,
                        f.formatDate AS fecha, f.fecha AS fechaTime,
                        f.numero_tarjeta AS n_tarjeta, f.multipago_string AS n_tarjeta_multi
                 FROM facturas AS f
                 WHERE f.formatDate BETWEEN :inicio AND :fin AND f.estado <> 2
  AND f.tipo <> 3
                 UNION ALL
                 SELECT r.idrecibo, r.idfactura,
                        CAST(r.monto_efectivo AS DECIMAL(10,2)),
                        CAST(r.monto_tarjeta AS DECIMAL(10,2)),
                        CAST(r.monto_transferencia AS DECIMAL(10,2)),
                        CAST(r.monto_sinpe AS DECIMAL(10,2)),
                        CAST(COALESCE(r.multipago_total,0) AS DECIMAL(10,2)),
                        r.referencia_transferencia, r.referencia_sinpe, r.banco_transferencia,
                        CAST(0 AS DECIMAL(10,2)), CAST(0 AS DECIMAL(10,2)),
                        CAST(r.monto_efectivo + r.monto_tarjeta + r.monto_transferencia + r.monto_sinpe AS DECIMAL(10,2)),
                        'Abono', 'RECIBO',
                        r.efectivo, r.tarjeta, r.transferencia, r.sinpe, r.idcaja,
                        r.fechaFormat, r.fecha, r.numero_tarjeta, r.multipago_string
                 FROM recibos AS r
                 WHERE r.fechaFormat BETWEEN :inicio AND :fin
                   AND r.idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)
             ) t
             ORDER BY t.fechaTime DESC",
            array(':inicio' => (string) $init, ':fin' => (string) $end)
        );
    }
    /**
     * Reporte totales factura por dia detalle por metodo pago
     */
    public static function rxfacDiaDetalleMetodoPago($init, $end, $metodo)
    {
        $con = new conexion();
        // SP sp_reporteFacturaDetallada_por_metodo_pago migrado a codigo PHP
        // Antes armaba una tabla temporal y luego la filtraba por metodo de pago
        // en el propio SELECT. Aqui el filtro viaja en el WHERE de cada parte.
        return $con->SQND_PARAMS(
            "SELECT t.* FROM (
                 SELECT f.consecutivo AS docNum,
                        CAST(f.monto_efectivo AS DECIMAL(10,2)) AS efectivo,
                        CAST(f.monto_tarjeta + COALESCE(f.multipago_total,0) AS DECIMAL(10,2)) AS tarjeta,
                        CAST(f.monto_transferencia AS DECIMAL(10,2)) AS transferencia,
                        CAST(f.monto_sinpe AS DECIMAL(10,2)) AS sinpe,
                        CAST(f.monto_efectivo + f.monto_tarjeta + COALESCE(f.multipago_total,0)
                            + f.monto_transferencia + f.monto_sinpe AS DECIMAL(10,2)) AS total,
                        (CASE
                            WHEN f.tipo = 1 THEN 'Compra'
                            WHEN f.tipo = 2 THEN 'Envio'
                            WHEN f.tipo = 3 THEN 'Apartado'
                         END) AS tipoDoc,
                        'FAC' AS doc, f.efectivo AS t_efectivo, f.tarjeta AS t_tarjeta,
                        f.transferencia AS t_transferencia, f.sinpe AS t_sinpe, f.idcaja AS caja,
                        f.formatDate AS fecha, f.fecha AS fechaTime
                 FROM facturas AS f
                 WHERE f.formatDate BETWEEN :inicio AND :fin AND f.estado <> 2
  AND f.tipo <> 3
                   AND (CASE
                        WHEN :metodo = 1 THEN f.efectivo = 1
                        WHEN :metodo = 2 THEN f.tarjeta = 1
                        WHEN :metodo = 3 THEN f.transferencia = 1
                        WHEN :metodo = 4 THEN f.sinpe = 1
                     END)
                 UNION ALL
                 SELECT r.idrecibo,
                        CAST(r.monto_efectivo AS DECIMAL(10,2)),
                        CAST(r.monto_tarjeta + COALESCE(r.multipago_total,0) AS DECIMAL(10,2)),
                        CAST(r.monto_transferencia AS DECIMAL(10,2)),
                        CAST(r.monto_sinpe AS DECIMAL(10,2)),
                        CAST(r.monto_efectivo + r.monto_tarjeta + COALESCE(r.multipago_total,0)
                            + r.monto_transferencia + r.monto_sinpe AS DECIMAL(10,2)),
                        'Abono', 'RECIBO',
                        r.efectivo, r.tarjeta, r.transferencia, r.sinpe, r.idcaja,
                        r.fechaFormat, r.fecha
                 FROM recibos AS r
                 WHERE r.fechaFormat BETWEEN :inicio AND :fin
                   AND r.idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)
                   AND (CASE
                        WHEN :metodo = 1 THEN r.efectivo = 1
                        WHEN :metodo = 2 THEN r.tarjeta = 1
                        WHEN :metodo = 3 THEN r.transferencia = 1
                        WHEN :metodo = 4 THEN r.sinpe = 1
                     END)
             ) t
             ORDER BY t.fecha DESC",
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
                    FROM facturas WHERE estado <> 2 AND tipo <> 3 AND formatDate BETWEEN :i1 AND :e1
                    UNION ALL
                    SELECT 'Tarjeta' AS metodo, (monto_tarjeta + COALESCE(multipago_total, 0)) AS monto
                    FROM facturas WHERE estado <> 2 AND tipo <> 3 AND formatDate BETWEEN :i1 AND :e1
                    UNION ALL
                    SELECT 'Transferencia' AS metodo, monto_transferencia AS monto
                    FROM facturas WHERE estado <> 2 AND tipo <> 3 AND formatDate BETWEEN :i1 AND :e1
                    UNION ALL
                    SELECT 'SINPE' AS metodo, monto_sinpe AS monto
                    FROM facturas WHERE estado <> 2 AND tipo <> 3 AND formatDate BETWEEN :i1 AND :e1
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
