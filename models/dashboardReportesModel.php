<?php

namespace models;

use config\conexion;

class dashboardReportesModel
{
    public static function getProductos($start, $end)
    {
        $con = new conexion();
        $params = array(':start' => $start, ':end' => $end);

        $kpis = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(DISTINCT f.consecutivo) AS facturas,
                    COALESCE(SUM(d.cantidad), 0) AS unidades,
                    COALESCE(SUM(d.total), 0) AS ventas,
                    COUNT(DISTINCT d.idproducto) AS productos
             FROM detalle_factura d
             INNER JOIN facturas f ON f.consecutivo = d.idfactura
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :start AND :end",
            $params
        );

        $productos = $con->SQND_PARAMS(
            "SELECT p.idproducto, p.codigo, p.descripcion_short, p.marca, p.estilo, p.stock,
                    COALESCE(SUM(d.cantidad), 0) AS unidades,
                    COALESCE(SUM(d.total), 0) AS ventas,
                    COUNT(DISTINCT f.consecutivo) AS facturas
             FROM detalle_factura d
             INNER JOIN facturas f ON f.consecutivo = d.idfactura
             INNER JOIN producto p ON p.idproducto = d.idproducto
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :start AND :end
             GROUP BY p.idproducto, p.codigo, p.descripcion_short, p.marca, p.estilo, p.stock
             ORDER BY ventas DESC, unidades DESC
             LIMIT 100",
            $params
        );

        $categorias = $con->SQND_PARAMS(
            "SELECT COALESCE(c.descripcion, 'Sin categoría') AS categoria,
                    COALESCE(SUM(d.total), 0) AS ventas,
                    COALESCE(SUM(d.cantidad), 0) AS unidades
             FROM detalle_factura d
             INNER JOIN facturas f ON f.consecutivo = d.idfactura
             INNER JOIN producto p ON p.idproducto = d.idproducto
             LEFT JOIN categoria c ON c.idcategoria = p.idcategoria
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :start AND :end
             GROUP BY c.idcategoria, c.descripcion
             ORDER BY ventas DESC",
            $params
        );

        $diario = $con->SQND_PARAMS(
            "SELECT f.formatDate AS fecha,
                    COALESCE(SUM(d.total), 0) AS ventas,
                    COALESCE(SUM(d.cantidad), 0) AS unidades
             FROM detalle_factura d
             INNER JOIN facturas f ON f.consecutivo = d.idfactura
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :start AND :end
             GROUP BY f.formatDate
             ORDER BY f.formatDate ASC",
            $params
        );

        return array(
            'kpis' => $kpis['data'] ?? array(),
            'productos' => $productos['data'] ?? array(),
            'categorias' => $categorias['data'] ?? array(),
            'diario' => $diario['data'] ?? array(),
        );
    }

    public static function getVendedores($start, $end)
    {
        $con = new conexion();
        $params = array(':start' => $start, ':end' => $end);

        $kpis = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(DISTINCT f.consecutivo) AS facturas,
                    COALESCE(SUM(f.total), 0) AS ventas,
                    COUNT(DISTINCT f.idusuario) AS vendedores
             FROM facturas f
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :start AND :end",
            $params
        );

        $vendedores = $con->SQND_PARAMS(
            "SELECT u.idusuario,
                    COALESCE(NULLIF(u.nombre, ''), u.usuario, CONCAT('Usuario ', u.idusuario)) AS vendedor,
                    COUNT(DISTINCT f.consecutivo) AS facturas,
                    COALESCE(SUM(f.total), 0) AS ventas,
                    COALESCE(AVG(f.total), 0) AS ticket,
                    COALESCE(SUM(COALESCE(f.monto_efectivo, 0) + COALESCE(f.monto_tarjeta, 0) + COALESCE(f.monto_transferencia, 0) + COALESCE(f.monto_sinpe, 0) + COALESCE(f.multipago_total, 0)), 0) AS cobrado
             FROM facturas f
             INNER JOIN usuario u ON u.idusuario = f.idusuario
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :start AND :end
             GROUP BY u.idusuario, u.nombre, u.usuario
             ORDER BY ventas DESC, facturas DESC",
            $params
        );

        $diario = $con->SQND_PARAMS(
            "SELECT f.formatDate AS fecha,
                    COALESCE(SUM(f.total), 0) AS ventas,
                    COUNT(DISTINCT f.consecutivo) AS facturas
             FROM facturas f
             WHERE f.estado <> 2 AND f.formatDate BETWEEN :start AND :end
             GROUP BY f.formatDate
             ORDER BY f.formatDate ASC",
            $params
        );

        return array(
            'kpis' => $kpis['data'] ?? array(),
            'vendedores' => $vendedores['data'] ?? array(),
            'diario' => $diario['data'] ?? array(),
        );
    }

    public static function getMensuales($year)
    {
        $con = new conexion();
        $params = array(':year' => (int) $year);

        $mensual = $con->SQND_PARAMS(
            "SELECT MONTH(f.formatDate) AS mes,
                    COUNT(DISTINCT f.consecutivo) AS facturas,
                    COALESCE(SUM(f.total), 0) AS ventas,
                    COALESCE(AVG(f.total), 0) AS ticket,
                    COALESCE(SUM(df.unidades), 0) AS unidades
             FROM facturas f
             LEFT JOIN (
                SELECT idfactura, SUM(cantidad) AS unidades
                FROM detalle_factura
                GROUP BY idfactura
             ) df ON df.idfactura = f.consecutivo
             WHERE f.estado <> 2 AND YEAR(f.formatDate) = :year
             GROUP BY MONTH(f.formatDate)
             ORDER BY mes ASC",
            $params
        );

        $anterior = $con->SQND_PARAMS(
            "SELECT MONTH(f.formatDate) AS mes,
                    COALESCE(SUM(f.total), 0) AS ventas
             FROM facturas f
             WHERE f.estado <> 2 AND YEAR(f.formatDate) = :year
             GROUP BY MONTH(f.formatDate)
             ORDER BY mes ASC",
            array(':year' => (int) $year - 1)
        );

        return array(
            'mensual' => $mensual['data'] ?? array(),
            'anterior' => $anterior['data'] ?? array(),
        );
    }
}
