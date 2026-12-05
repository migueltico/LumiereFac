<?php

namespace models;

use config\conexion;
use models\adminModel as admin;

class notasModel
{
    public static function getNotas($inicio, $fin, $tipo = '', $estado = '', $buscar = '', $pagina = 1, $porPagina = 25)
    {
        $where = array("n.formatDate BETWEEN :inicio AND :fin");
        $params = array(':inicio' => $inicio, ':fin' => $fin);

        if ($tipo !== '' && in_array($tipo, array('credito', 'debito'), true)) {
            $where[] = "n.tipo = :tipo";
            $params[':tipo'] = $tipo;
        }
        if ($estado !== '') {
            $where[] = "n.estado = :estado";
            $params[':estado'] = (int) $estado;
        }
        if ($buscar !== '') {
            $where[] = "(CAST(n.consecutivo AS CHAR) LIKE :buscar OR n.serie LIKE :buscar2 OR c.nombre LIKE :buscar3 OR CAST(n.idfactura_ref AS CHAR) LIKE :buscar4 OR n.detalle LIKE :buscar5)";
            $like = '%' . $buscar . '%';
            $params[':buscar'] = $like;
            $params[':buscar2'] = $like;
            $params[':buscar3'] = $like;
            $params[':buscar4'] = $like;
            $params[':buscar5'] = $like;
        }

        $pagina = max(1, (int) $pagina);
        $porPagina = max(10, min(100, (int) $porPagina));
        $offset = ($pagina - 1) * $porPagina;
        $whereSql = implode(' AND ', $where);
        $con = new conexion();
        $total = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(*) AS total
             FROM notas_credito_debito n
             INNER JOIN cliente c ON c.idcliente = n.idcliente
             WHERE $whereSql",
            $params
        );

        $filas = $con->SQND_PARAMS(
            "SELECT n.*, c.nombre AS cliente, u.nombre AS usuario,
                    (SELECT fd.estado FROM fe_documentos fd WHERE fd.idnota_ref = n.idnota ORDER BY fd.idfe DESC LIMIT 1) AS fe_estado,
                    (SELECT fd.clave FROM fe_documentos fd WHERE fd.idnota_ref = n.idnota ORDER BY fd.idfe DESC LIMIT 1) AS fe_clave,
                    DATE_FORMAT(n.fecha, '%d/%m/%Y %h:%i %p') AS fecha_format
             FROM notas_credito_debito n
             INNER JOIN cliente c ON c.idcliente = n.idcliente
             LEFT JOIN usuario u ON u.idusuario = n.idusuario
             WHERE $whereSql
             ORDER BY n.fecha DESC, n.idnota DESC
             LIMIT $porPagina OFFSET $offset",
            $params
        );

        $resumen = $con->SQR_ONEROW_PARAMS(
            "SELECT SUM(CASE WHEN n.tipo = 'credito' AND n.estado = 1 THEN n.total ELSE 0 END) AS creditos,
                    SUM(CASE WHEN n.tipo = 'debito' AND n.estado = 1 THEN n.total ELSE 0 END) AS debitos,
                    COUNT(*) AS cantidad
             FROM notas_credito_debito n
             INNER JOIN cliente c ON c.idcliente = n.idcliente
             WHERE $whereSql
             ",
            $params
        );

        return array(
            'data' => $filas['data'] ?? array(),
            'total' => (int) ($total['data']['total'] ?? 0),
            'page' => $pagina,
            'perPage' => $porPagina,
            'resumen' => $resumen['data'] ?? array('creditos' => 0, 'debitos' => 0, 'cantidad' => 0),
        );
    }

    public static function getNota($idnota)
    {
        $con = new conexion();
        $nota = $con->SQR_ONEROW_PARAMS(
            "SELECT n.*, c.nombre AS cliente, c.telefono, c.email,
                    u.nombre AS usuario,
                    DATE_FORMAT(n.fecha, '%d/%m/%Y %h:%i %p') AS fecha_format,
                    (SELECT fd.estado FROM fe_documentos fd WHERE fd.idnota_ref = n.idnota ORDER BY fd.idfe DESC LIMIT 1) AS fe_estado,
                    (SELECT fd.clave FROM fe_documentos fd WHERE fd.idnota_ref = n.idnota ORDER BY fd.idfe DESC LIMIT 1) AS fe_clave,
                    f.total AS factura_total, DATE_FORMAT(f.fecha, '%d/%m/%Y %h:%i %p') AS factura_fecha
             FROM notas_credito_debito n
             INNER JOIN cliente c ON c.idcliente = n.idcliente
             LEFT JOIN usuario u ON u.idusuario = n.idusuario
             INNER JOIN facturas f ON f.consecutivo = n.idfactura_ref
             WHERE n.idnota = :id",
            array(':id' => (int) $idnota)
        );
        if (empty($nota['data'])) return $nota;
        $detalle = $con->SQND_PARAMS(
            "SELECT d.*, p.codigo, p.descripcion_short
             FROM detalles_notas d
             LEFT JOIN producto p ON p.idproducto = d.idproducto
             WHERE d.idnota = :id
             ORDER BY d.iddetallenota ASC",
            array(':id' => (int) $idnota)
        );
        $nota['data']['lineas'] = $detalle['data'] ?? array();
        return $nota;
    }

    public static function getFacturaParaNota($fac)
    {
        $con = new conexion();
        $fac = (int) $fac;
        $factura = $con->SQR_ONEROW_PARAMS(
            "SELECT f.consecutivo, f.fecha, f.total, f.impuesto, f.estado, f.tipo,
                    DATE_FORMAT(f.fecha, '%d/%m/%Y %h:%i %p') AS fecha_format,
                    c.idcliente, c.nombre AS cliente, c.telefono,
                    COALESCE((SELECT SUM(n.total) FROM notas_credito_debito n
                              WHERE n.idfactura_ref = f.consecutivo AND n.tipo = 'credito' AND n.estado = 1), 0) AS notas_credito
             FROM facturas f
             INNER JOIN cliente c ON c.idcliente = f.idcliente
             WHERE f.consecutivo = :fac
             LIMIT 1",
            array(':fac' => $fac)
        );
        if (empty($factura['data'])) return $factura;
        $filas = $con->SQND_PARAMS(
            "SELECT d.idproducto, p.codigo, p.cabys, p.descripcion_short, d.cantidad, d.precio, d.iva, d.total
             FROM detalle_factura d
             INNER JOIN producto p ON p.idproducto = d.idproducto
             WHERE d.idfactura = :fac",
            array(':fac' => $fac)
        );
        $factura['data']['detalle'] = $filas['data'] ?? array();
        return $factura;
    }

    public static function getResumen()
    {
        $con = new conexion();
        return $con->SQR_ONEROW(
            "SELECT SUM(CASE WHEN tipo = 'credito' AND estado = 1 THEN total ELSE 0 END) AS creditos,
                    SUM(CASE WHEN tipo = 'debito' AND estado = 1 THEN total ELSE 0 END) AS debitos,
                    COUNT(*) AS cantidad
             FROM notas_credito_debito"
        );
    }

    public static function crearNota($entrada, $items = array(), $origen = 'manual', $iddevolucion = null)
    {
        $tipo = (string) ($entrada['tipo'] ?? '');
        $fac = (int) ($entrada['factura'] ?? 0);
        $motivo = trim((string) ($entrada['motivo'] ?? ''));
        $detalle = trim((string) ($entrada['detalle'] ?? ''));
        $total = round((float) ($entrada['total'] ?? 0), 2);
        $conIva = !empty($entrada['con_iva']);
        $requestId = trim((string) ($entrada['request_id'] ?? ''));
        $origen = in_array($origen, array('manual', 'devolucion'), true) ? $origen : 'manual';
        $iddevolucion = $iddevolucion ? (int) $iddevolucion : null;
        $idsucursal = (int) ($_SESSION['idsucursal'] ?? 1);

        if (!in_array($tipo, array('credito', 'debito'), true)) {
            return array('estado' => false, 'error' => 'El tipo de nota no es válido.');
        }
        if ($fac <= 0 || $motivo === '' || $total <= 0) {
            return array('estado' => false, 'error' => 'Completá la factura, el motivo y un monto mayor a cero.');
        }
        if (mb_strlen($motivo) > 80 || mb_strlen($detalle) > 255) {
            return array('estado' => false, 'error' => 'El motivo o la descripción superan el largo permitido.');
        }

        $con = new conexion();
        $tx = $con->beginTransaction();
        try {
            if ($requestId !== '') {
                $existente = $con->SQR_ONEROW_PARAMS(
                    "SELECT idnota, serie, consecutivo, tipo, total FROM notas_credito_debito WHERE request_id = :rid LIMIT 1",
                    array(':rid' => $requestId)
                );
                if (!empty($existente['data'])) {
                    if ($tx) $con->commit();
                    return array('estado' => true, 'duplicada' => true, 'data' => $existente['data']);
                }
            }

            $factura = $con->SQR_ONEROW_PARAMS(
                "SELECT f.consecutivo, f.total, f.impuesto, f.estado, f.idcliente, f.idcaja
                 FROM facturas f
                 WHERE f.consecutivo = :fac
                 LIMIT 1 FOR UPDATE",
                array(':fac' => $fac)
            );
            if (empty($factura['data'])) {
                throw new \RuntimeException('La factura de referencia no existe.');
            }
            if ((int) $factura['data']['estado'] === 2) {
                throw new \RuntimeException('No se puede emitir una nota sobre una factura anulada.');
            }

            if ($tipo === 'credito') {
                $usado = $con->SQR_ONEROW_PARAMS(
                    "SELECT COALESCE(SUM(total), 0) AS total FROM notas_credito_debito
                     WHERE idfactura_ref = :fac AND tipo = 'credito' AND estado = 1",
                    array(':fac' => $fac)
                );
                $disponible = (float) $factura['data']['total'] - (float) ($usado['data']['total'] ?? 0);
                if ($total > $disponible + 0.01) {
                    throw new \RuntimeException('El monto supera el disponible de la factura (₡' . number_format(max(0, $disponible), 2, '.', ',') . ').');
                }
            }

            $serie = $tipo === 'credito' ? 'NC' : 'ND';
            $consec = $con->SQR_ONEROW_PARAMS(
                "SELECT ultimo FROM notas_consecutivos
                 WHERE tipo = :tipo AND idsucursal = :sucursal AND serie = :serie
                 LIMIT 1 FOR UPDATE",
                array(':tipo' => $tipo, ':sucursal' => $idsucursal, ':serie' => $serie)
            );
            if (empty($consec['data'])) {
                $con->SQ(
                    "INSERT INTO notas_consecutivos (tipo, idsucursal, serie, ultimo) VALUES (:tipo, :sucursal, :serie, 0)",
                    array(':tipo' => $tipo, ':sucursal' => $idsucursal, ':serie' => $serie)
                );
                $ultimo = 0;
            } else {
                $ultimo = (int) $consec['data']['ultimo'];
            }
            $consecutivo = $ultimo + 1;
            $actualizar = $con->SQ(
                "UPDATE notas_consecutivos SET ultimo = :ultimo
                 WHERE tipo = :tipo AND idsucursal = :sucursal AND serie = :serie",
                array(':ultimo' => $consecutivo, ':tipo' => $tipo, ':sucursal' => $idsucursal, ':serie' => $serie)
            );
            if (!self::ok($actualizar)) throw new \RuntimeException('No se pudo reservar el consecutivo de la nota.');

            if (!empty($items)) {
                $subtotal = 0.0;
                $impuesto = 0.0;
                foreach ($items as $item) {
                    $baseItem = round((float) ($item['cantidad'] ?? 1) * (float) ($item['precio_unitario'] ?? 0), 2);
                    $ivaItem = max(0, min(100, (float) ($item['iva'] ?? 0)));
                    $subtotal += $baseItem;
                    $impuesto += round($baseItem * ($ivaItem / 100), 2);
                }
                $subtotal = round($subtotal, 2);
                $impuesto = round($impuesto, 2);
                $total = round($subtotal + $impuesto, 2);
                if ($total <= 0) throw new \RuntimeException('La nota no tiene un monto válido.');
            } else {
                $subtotal = $conIva ? round($total / 1.13, 2) : $total;
                $impuesto = $conIva ? round($total - $subtotal, 2) : 0.00;
            }
            $idusuario = (int) ($_SESSION['id'] ?? 0);
            $insertar = $con->SQ(
                "INSERT INTO notas_credito_debito
                 (tipo, idsucursal, serie, consecutivo, idfactura_ref, idcliente, idcaja, idusuario,
                  motivo, detalle, subtotal, impuesto, total, estado, origen, iddevolucion, request_id, formatDate)
                 VALUES
                 (:tipo, :idsucursal, :serie, :consecutivo, :factura, :cliente, :caja, :usuario,
                  :motivo, :detalle, :subtotal, :impuesto, :total, 1, :origen, :iddevolucion, :request_id, :formatDate)",
                array(
                    ':tipo' => $tipo,
                    ':idsucursal' => $idsucursal,
                    ':serie' => $serie,
                    ':consecutivo' => $consecutivo,
                    ':factura' => $fac,
                    ':cliente' => (int) $factura['data']['idcliente'],
                    ':caja' => !empty($factura['data']['idcaja']) ? (int) $factura['data']['idcaja'] : null,
                    ':usuario' => $idusuario,
                    ':motivo' => $motivo,
                    ':detalle' => $detalle,
                    ':subtotal' => $subtotal,
                    ':impuesto' => $impuesto,
                    ':total' => $total,
                    ':origen' => $origen,
                    ':iddevolucion' => $iddevolucion,
                    ':request_id' => $requestId !== '' ? $requestId : null,
                    ':formatDate' => date('Y-m-d'),
                )
            );
            if (!self::ok($insertar)) throw new \RuntimeException('No se pudo guardar la nota.');
            $idnota = (int) $con->con->lastInsertId();

            $detalleItems = !empty($items) ? $items : array(array(
                'concepto' => $motivo . ($detalle !== '' ? ' - ' . $detalle : ''),
                'cantidad' => 1,
                'precio_unitario' => $total,
                'total' => $total,
                'idproducto' => null,
            ));
            foreach ($detalleItems as $item) {
                $concepto = trim((string) ($item['concepto'] ?? 'Ajuste'));
                if (mb_strlen($concepto) > 200) $concepto = mb_substr($concepto, 0, 200);
                $cantidad = round((float) ($item['cantidad'] ?? 1), 2);
                $precio = round((float) ($item['precio_unitario'] ?? 0), 2);
                $totalItem = round((float) ($item['total'] ?? ($cantidad * $precio)), 2);
                $idproducto = !empty($item['idproducto']) ? (int) $item['idproducto'] : null;
                $con->SQ(
                    "INSERT INTO detalles_notas (idnota, idproducto, concepto, cantidad, precio_unitario, iva, total)
                     VALUES (:idnota, :producto, :concepto, :cantidad, :precio, :iva, :total)",
                    array(
                        ':idnota' => $idnota,
                        ':producto' => $idproducto,
                        ':concepto' => $concepto !== '' ? $concepto : 'Ajuste',
                        ':cantidad' => $cantidad,
                        ':precio' => $precio,
                        ':iva' => max(0, min(100, (float) ($item['iva'] ?? 0))),
                        ':total' => $totalItem,
                    )
                );
            }

            if ($tx) $con->commit();
            admin::saveLog(
                'Nuevo',
                'Notas',
                'Se emitió la nota ' . $serie . '-' . str_pad((string) $consecutivo, 6, '0', STR_PAD_LEFT) . ' para la factura #' . $fac,
                json_encode(array('tipo' => $tipo, 'fac' => $fac, 'total' => $total)),
                $idusuario
            );
            return array(
                'estado' => true,
                'data' => array(
                    'idnota' => $idnota,
                    'tipo' => $tipo,
                    'serie' => $serie,
                    'consecutivo' => $consecutivo,
                    'numero' => $serie . '-' . str_pad((string) $consecutivo, 6, '0', STR_PAD_LEFT),
                    'total' => $total,
                ),
            );
        } catch (\Throwable $e) {
            if ($tx) $con->rollBack();
            return array('estado' => false, 'error' => $e->getMessage());
        }
    }


    public static function crearNotaDevolucion($fac, $iddevolucion, $total)
    {
        $fac = (int) $fac;
        $iddevolucion = (int) $iddevolucion;
        $total = round((float) $total, 2);
        if ($fac <= 0 || $iddevolucion <= 0 || $total <= 0) {
            return array('estado' => false, 'error' => 'La devolución no tiene datos para generar una nota.');
        }
        $factura = self::getFacturaParaNota($fac);
        if (empty($factura['data'])) {
            return array('estado' => false, 'error' => 'No se encontró la factura de la devolución.');
        }
        $con = new conexion();
        $devueltos = $con->SQND_PARAMS(
            "SELECT dd.idProducto, dd.cantidad, dd.monto, df.precio, df.iva,
                    p.codigo, p.cabys, p.descripcion_short
             FROM detalles_devoluciones dd
             INNER JOIN detalle_factura df ON df.idfactura = :fac AND df.idproducto = dd.idProducto
             LEFT JOIN producto p ON p.idProducto = dd.idProducto
             WHERE dd.idDevolucion = :dev",
            array(':fac' => $fac, ':dev' => $iddevolucion)
        );
        $items = array();
        foreach (($devueltos['data'] ?? array()) as $d) {
            $cantidad = (float) ($d['cantidad'] ?? 0);
            if ($cantidad <= 0) continue;
            $ivaItem = max(0, min(100, (float) ($d['iva'] ?? 0)));
            $montoRefundido = (float) ($d['monto'] ?? 0);
            $precioBase = $cantidad > 0
                ? ($montoRefundido / (1 + ($ivaItem / 100)) / $cantidad)
                : 0;
            if ($precioBase <= 0) $precioBase = (float) ($d['precio'] ?? 0);
            $items[] = array(
                'idproducto' => (int) ($d['idProducto'] ?? 0),
                'concepto' => (string) ($d['descripcion_short'] ?? 'Producto devuelto'),
                'cantidad' => $cantidad,
                'precio_unitario' => round($precioBase, 2),
                'iva' => $ivaItem,
                'cabys' => (string) ($d['cabys'] ?? ''),
                'codigo' => (string) ($d['codigo'] ?? ''),
                'total' => round($precioBase * $cantidad, 2),
            );
        }
        $conIva = (float) ($factura['data']['impuesto'] ?? 0) > 0;
        return self::crearNota(array(
            'tipo' => 'credito',
            'factura' => $fac,
            'motivo' => 'Devolución',
            'detalle' => 'Nota generada por devolución #' . $iddevolucion,
            'total' => $total,
            'con_iva' => $conIva ? '1' : '0',
            'request_id' => 'DEV-' . $iddevolucion . '-' . (int) round($total * 100),
        ), $items, 'devolucion', $iddevolucion);
    }

    public static function anularNota($idnota)
    {
        $con = new conexion();
        $tx = $con->beginTransaction();
        try {
            $nota = $con->SQR_ONEROW_PARAMS(
                "SELECT idnota, estado FROM notas_credito_debito WHERE idnota = :id FOR UPDATE",
                array(':id' => (int) $idnota)
            );
            if (empty($nota['data'])) {
                if ($tx) $con->rollBack();
                return array('estado' => false, 'error' => 'La nota no existe.');
            }
            if ((int) $nota['data']['estado'] === 2) {
                if ($tx) $con->commit();
                return array('estado' => true, 'data' => $nota['data']);
            }
            $ok = $con->SQ(
                "UPDATE notas_credito_debito SET estado = 2 WHERE idnota = :id",
                array(':id' => (int) $idnota)
            );
            if (!self::ok($ok)) throw new \RuntimeException('No se pudo anular la nota.');
            if ($tx) $con->commit();
            admin::saveLog('Cancelar', 'Notas', 'Se anuló la nota #' . (int) $idnota, '{}', (int) ($_SESSION['id'] ?? 0));
            return array('estado' => true, 'data' => array('idnota' => (int) $idnota));
        } catch (\Throwable $e) {
            if ($tx) $con->rollBack();
            return array('estado' => false, 'error' => $e->getMessage());
        }
    }

    private static function ok($resultado)
    {
        return is_array($resultado) && ($resultado['estado'] ?? false) === true;
    }
}
