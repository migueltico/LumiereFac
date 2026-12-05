<?php

namespace models;

use config\conexion;
use models\adminModel as admin;

class comprasModel
{
    public static function getCompras($inicio, $fin, $buscar = '', $pagina = 1, $porPagina = 25)
    {
        $where = array("c.fecha BETWEEN :inicio AND :fin");
        $params = array(':inicio' => $inicio, ':fin' => $fin);
        if ($buscar !== '') {
            $where[] = "(c.proveedor_nombre LIKE :buscar OR c.numero_factura LIKE :buscar2 OR CAST(c.idcompra AS CHAR) LIKE :buscar3)";
            $like = '%' . $buscar . '%';
            $params[':buscar'] = $like;
            $params[':buscar2'] = $like;
            $params[':buscar3'] = $like;
        }
        $pagina = max(1, (int) $pagina);
        $porPagina = max(10, min(100, (int) $porPagina));
        $offset = ($pagina - 1) * $porPagina;
        $whereSql = implode(' AND ', $where);
        $con = new conexion();
        $total = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(*) AS total, COALESCE(SUM(c.total), 0) AS monto,
                    COALESCE(SUM((SELECT COALESCE(SUM(d.cantidad), 0) FROM detalles_compras d WHERE d.idcompra = c.idcompra)), 0) AS unidades
             FROM compras c WHERE $whereSql",
            $params
        );
        $filas = $con->SQND_PARAMS(
            "SELECT c.*, COALESCE(u.nombre, u.usuario, 'Sistema') AS usuario,
                    DATE_FORMAT(c.fecha, '%d/%m/%Y') AS fecha_format,
                    COUNT(d.iddetallecompra) AS lineas,
                    COALESCE(SUM(d.cantidad), 0) AS unidades
             FROM compras c
             LEFT JOIN usuario u ON u.idusuario = c.idusuario
             LEFT JOIN detalles_compras d ON d.idcompra = c.idcompra
             WHERE $whereSql
             GROUP BY c.idcompra, c.idsucursal, c.proveedor_nombre, c.numero_factura, c.fecha,
                      c.subtotal, c.impuesto, c.total, c.estado, c.observaciones, c.idusuario,
                      c.request_id, c.creado_el, u.nombre, u.usuario
             ORDER BY c.fecha DESC, c.idcompra DESC
             LIMIT $porPagina OFFSET $offset",
            $params
        );
        return array(
            'data' => $filas['data'] ?? array(),
            'total' => (int) ($total['data']['total'] ?? 0),
            'monto' => (float) ($total['data']['monto'] ?? 0),
            'unidades' => (int) ($total['data']['unidades'] ?? 0),
            'page' => $pagina,
            'perPage' => $porPagina,
        );
    }

    public static function getCompra($idcompra)
    {
        $con = new conexion();
        $compra = $con->SQR_ONEROW_PARAMS(
            "SELECT c.*, COALESCE(u.nombre, u.usuario, 'Sistema') AS usuario,
                    DATE_FORMAT(c.fecha, '%d/%m/%Y') AS fecha_format
             FROM compras c
             LEFT JOIN usuario u ON u.idusuario = c.idusuario
             WHERE c.idcompra = :id",
            array(':id' => (int) $idcompra)
        );
        if (empty($compra['data'])) return $compra;
        $detalle = $con->SQND_PARAMS(
            "SELECT d.*, p.codigo, p.descripcion_short, p.marca
             FROM detalles_compras d
             INNER JOIN producto p ON p.idproducto = d.idproducto
             WHERE d.idcompra = :id
             ORDER BY d.iddetallecompra",
            array(':id' => (int) $idcompra)
        );
        $compra['data']['detalle'] = $detalle['data'] ?? array();
        return $compra;
    }

    public static function getProveedores()
    {
        $con = new conexion();
        return $con->SQND(
            "SELECT idproveedor, nombre, cedula, telefono, email, es_mock
             FROM proveedores WHERE estado = 1
             ORDER BY es_mock ASC, nombre ASC"
        )['data'] ?? array();
    }

    public static function crearProveedor($datos)
    {
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre) > 120) {
            return array('estado' => false, 'error' => 'El nombre del proveedor es obligatorio.');
        }
        $con = new conexion();
        $existe = $con->SQR_ONEROW_PARAMS(
            "SELECT idproveedor FROM proveedores WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1",
            array(':nombre' => $nombre)
        );
        if (!empty($existe['data'])) {
            return array('estado' => true, 'data' => $existe['data']);
        }
        $insert = $con->SQ(
            "INSERT INTO proveedores (nombre, cedula, telefono, email, contacto, es_mock, estado, creado_por)
             VALUES (:nombre, :cedula, :telefono, :email, :contacto, 0, 1, :usuario)",
            array(
                ':nombre' => $nombre,
                ':cedula' => trim((string) ($datos['cedula'] ?? '')) ?: null,
                ':telefono' => trim((string) ($datos['telefono'] ?? '')) ?: null,
                ':email' => trim((string) ($datos['email'] ?? '')) ?: null,
                ':contacto' => trim((string) ($datos['contacto'] ?? '')) ?: null,
                ':usuario' => (int) ($_SESSION['id'] ?? 0),
            )
        );
        if (!self::ok($insert)) return array('estado' => false, 'error' => 'No se pudo guardar el proveedor.');
        $id = (int) $con->con->lastInsertId();
        admin::saveLog('Nuevo', 'Compras', 'Se creó el proveedor ' . $nombre, json_encode(array('idproveedor' => $id)), (int) ($_SESSION['id'] ?? 0));
        return array('estado' => true, 'data' => array('idproveedor' => $id, 'nombre' => $nombre, 'es_mock' => 0));
    }

    public static function buscarProducto($texto)
    {
        $texto = trim((string) $texto);
        if ($texto === '') return array();
        $con = new conexion();
        $like = '%' . $texto . '%';
        $resultado = $con->SQND_PARAMS(
            "SELECT p.idproducto, p.codigo, p.descripcion_short, p.marca, p.stock,
                    p.precio_costo, p.precio_venta, t.talla
             FROM producto p
             LEFT JOIN tallas t ON t.idtallas = p.idtalla
             WHERE p.estado = 1
               AND (p.codigo LIKE :buscar OR p.descripcion LIKE :buscar2
                    OR p.descripcion_short LIKE :buscar3 OR p.marca LIKE :buscar4)
             ORDER BY p.descripcion_short ASC
             LIMIT 15",
            array(':buscar' => $like, ':buscar2' => $like, ':buscar3' => $like, ':buscar4' => $like)
        );
        return $resultado['data'] ?? array();
    }

    public static function crearCompra($entrada, $items)
    {
        $idproveedor = (int) ($entrada['idproveedor'] ?? 1);
        $proveedor = trim((string) ($entrada['proveedor'] ?? ''));
        $numeroFactura = trim((string) ($entrada['numero_factura'] ?? ''));
        $fecha = trim((string) ($entrada['fecha'] ?? ''));
        $observaciones = trim((string) ($entrada['observaciones'] ?? ''));
        $requestId = trim((string) ($entrada['request_id'] ?? ''));
        $modoIva = (string) ($entrada['modo_iva'] ?? '');
        if (!in_array($modoIva, array('incluido', 'agregado', 'sin_iva'), true)) {
            $modoIva = !empty($entrada['con_iva']) ? 'incluido' : 'sin_iva';
        }
        $idsucursal = (int) ($_SESSION['idsucursal'] ?? 1);

        $fechaObj = \DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fecha) {
            return array('estado' => false, 'error' => 'Completá una fecha válida.');
        }
        if (!is_array($items) || empty($items)) {
            return array('estado' => false, 'error' => 'Agregá al menos un producto a la compra.');
        }
        if (mb_strlen($proveedor) > 120 || mb_strlen($numeroFactura) > 60 || mb_strlen($observaciones) > 255) {
            return array('estado' => false, 'error' => 'Alguno de los campos supera el largo permitido.');
        }

        $con = new conexion();
        $tx = $con->beginTransaction();
        try {
            if ($requestId !== '') {
                $existente = $con->SQR_ONEROW_PARAMS(
                    "SELECT idcompra, total FROM compras WHERE request_id = :rid LIMIT 1",
                    array(':rid' => $requestId)
                );
                if (!empty($existente['data'])) {
                    if ($tx) $con->commit();
                    return array('estado' => true, 'duplicada' => true, 'data' => $existente['data']);
                }
            }

            $proveedorDb = $con->SQR_ONEROW_PARAMS(
                "SELECT idproveedor, nombre FROM proveedores WHERE idproveedor = :id AND estado = 1 LIMIT 1",
                array(':id' => $idproveedor)
            );
            if (empty($proveedorDb['data'])) {
                $proveedorDb = $con->SQR_ONEROW_PARAMS(
                    "SELECT idproveedor, nombre FROM proveedores WHERE idproveedor = 1 LIMIT 1",
                    array()
                );
            }
            if (!empty($proveedorDb['data'])) {
                $idproveedor = (int) $proveedorDb['data']['idproveedor'];
                $proveedor = (string) $proveedorDb['data']['nombre'];
            } elseif ($proveedor === '') {
                $proveedor = 'Proveedor ocasional';
                $idproveedor = 1;
            }

            $normalizados = array();
            $vistos = array();
            $total = 0.0;
            $unidades = 0;
            foreach ($items as $item) {
                $idproducto = (int) ($item['idproducto'] ?? 0);
                $cantidad = (int) ($item['cantidad'] ?? 0);
                $costo = round((float) ($item['costo_unitario'] ?? 0), 2);
                $actualiza = !empty($item['actualiza_costo']) ? 1 : 0;
                if ($idproducto <= 0 || $cantidad <= 0 || $costo <= 0) {
                    throw new \RuntimeException('Cada línea necesita una cantidad y un costo mayores a cero.');
                }
                if (isset($vistos[$idproducto])) {
                    throw new \RuntimeException('El mismo producto está repetido en la compra.');
                }
                $vistos[$idproducto] = true;
                $producto = $con->SQR_ONEROW_PARAMS(
                    "SELECT idproducto, stock FROM producto WHERE idproducto = :id AND estado = 1 LIMIT 1 FOR UPDATE",
                    array(':id' => $idproducto)
                );
                if (empty($producto['data'])) {
                    throw new \RuntimeException('Uno de los productos no existe o está inactivo.');
                }
                $subtotalLinea = round($cantidad * $costo, 2);
                $total += $subtotalLinea;
                $unidades += $cantidad;
                $normalizados[] = array(
                    'idproducto' => $idproducto,
                    'cantidad' => $cantidad,
                    'costo' => $costo,
                    'total' => $subtotalLinea,
                    'actualiza' => $actualiza,
                    'stock' => (int) ($producto['data']['stock'] ?? 0),
                );
            }

            $bruto = $total;
            if ($modoIva === 'incluido') {
                $subtotal = round($bruto / 1.13, 2);
                $impuesto = round($bruto - $subtotal, 2);
                $total = $bruto;
            } elseif ($modoIva === 'agregado') {
                $subtotal = round($bruto, 2);
                $impuesto = round($bruto * 0.13, 2);
                $total = round($bruto + $impuesto, 2);
            } else {
                $subtotal = round($bruto, 2);
                $impuesto = 0.00;
                $total = round($bruto, 2);
            }
            $idusuario = (int) ($_SESSION['id'] ?? 0);
            $insertar = $con->SQ(
                "INSERT INTO compras
                 (idsucursal, idproveedor, proveedor_nombre, numero_factura, fecha, subtotal, impuesto, total,
                  estado, observaciones, idusuario, request_id)
                 VALUES
                 (:sucursal, :idproveedor, :proveedor, :factura, :fecha, :subtotal, :impuesto, :total,
                  1, :observaciones, :usuario, :request_id)",
                array(
                    ':sucursal' => $idsucursal,
                    ':idproveedor' => $idproveedor,
                    ':proveedor' => $proveedor,
                    ':factura' => $numeroFactura !== '' ? $numeroFactura : null,
                    ':fecha' => $fecha,
                    ':subtotal' => $subtotal,
                    ':impuesto' => $impuesto,
                    ':total' => $total,
                    ':observaciones' => $observaciones !== '' ? $observaciones : null,
                    ':usuario' => $idusuario,
                    ':request_id' => $requestId !== '' ? $requestId : null,
                )
            );
            if (!self::ok($insertar)) throw new \RuntimeException('No se pudo guardar la compra.');
            $idcompra = (int) $con->con->lastInsertId();

            foreach ($normalizados as $item) {
                $stockAnterior = (int) ($item['stock'] ?? 0);
                $costoNeto = $modoIva === 'incluido' ? round($item['costo'] / 1.13, 2) : $item['costo'];
                $actualizar = $con->SQ(
                    "UPDATE producto
                     SET stock = stock + :cantidad,
                         precio_costo = IF(:actualiza_costo = 1, :costo, precio_costo)
                     WHERE idproducto = :id",
                    array(
                        ':cantidad' => $item['cantidad'],
                        ':actualiza_costo' => $item['actualiza'],
                        ':costo' => $costoNeto,
                        ':id' => $item['idproducto'],
                    )
                );
                if (!self::ok($actualizar)) throw new \RuntimeException('No se pudo actualizar el stock de un producto.');
                $con->SQ(
                    "INSERT INTO movimientos_inventario
                     (idproducto, tipo, referencia_tipo, referencia_id, cantidad, stock_anterior, stock_nuevo, costo_unitario, idusuario)
                     VALUES (:producto, 'compra', 'compra', :referencia, :cantidad, :anterior, :nuevo, :costo, :usuario)",
                    array(
                        ':producto' => $item['idproducto'],
                        ':referencia' => (string) $idcompra,
                        ':cantidad' => $item['cantidad'],
                        ':anterior' => $stockAnterior,
                        ':nuevo' => $stockAnterior + $item['cantidad'],
                        ':costo' => $costoNeto,
                        ':usuario' => $idusuario,
                    )
                );
                $detalle = $con->SQ(
                    "INSERT INTO detalles_compras (idcompra, idproducto, cantidad, costo_unitario, total, actualiza_costo)
                     VALUES (:compra, :producto, :cantidad, :costo, :total, :actualiza)",
                    array(
                        ':compra' => $idcompra,
                        ':producto' => $item['idproducto'],
                        ':cantidad' => $item['cantidad'],
                        ':costo' => $item['costo'],
                        ':total' => $item['total'],
                        ':actualiza' => $item['actualiza'],
                    )
                );
                if (!self::ok($detalle)) throw new \RuntimeException('No se pudo guardar el detalle de la compra.');
            }

            if ($tx) $con->commit();
            admin::saveLog(
                'Nuevo',
                'Inventario',
                'Se registró la compra #' . $idcompra . ' con ' . count($normalizados) . ' producto(s)',
                json_encode(array('proveedor' => $proveedor, 'total' => $total, 'unidades' => $unidades)),
                $idusuario
            );
            return array(
                'estado' => true,
                'data' => array(
                    'idcompra' => $idcompra,
                    'total' => $total,
                    'unidades' => $unidades,
                    'lineas' => count($normalizados),
                ),
            );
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
