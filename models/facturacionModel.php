<?php

namespace models;

use config\helper as h;
use config\conexion;
use DateTime;
use models\adminModel as admin;

class facturacionModel
{
    /**
     * Obtiene el usuario que coincida con los datos proporcionados
     *
     * @param string $user
     * @param string $pass
     * @return void
     */
    private static function sentenciaOk($resultado)
    {
        return is_array($resultado) && isset($resultado['error']) && $resultado['error'] === '00000';
    }

    private static function diasDevolucion()
    {
        return max(1, min(365, \models\configuracionModel::entero('devolucion_dias', 21)));
    }

    /**
     * Fecha desde la que corre el plazo de devolucion.
     *
     * En una venta normal es la fecha de la factura. En un apartado el
     * cliente recibe el producto cuando termina de pagarlo, asi que el
     * plazo corre desde el ultimo abono y no desde que se abrio.
     *
     * @param array    $factura Fila de la factura (consecutivo, tipo, fecha).
     * @param conexion $con     Conexion abierta.
     * @return string Fecha en formato Y-m-d H:i:s.
     */
    private static function fechaBaseDevolucion(array $factura, conexion $con)
    {
        $fecha = (string) ($factura['fecha'] ?? '');
        if ((int) ($factura['tipo'] ?? 0) !== 3) {
            return $fecha;
        }
        // Si la tienda marco el retiro, esa es la fecha exacta.
        if (!empty($factura['fecha_retiro'])) {
            return (string) $factura['fecha_retiro'];
        }
        $ultimo = $con->SQR_ONEROW_PARAMS(
            "SELECT MAX(fecha) AS ultima FROM recibos WHERE idfactura = :fac",
            array(':fac' => (int) ($factura['consecutivo'] ?? 0))
        );
        $ultima = $ultimo['data']['ultima'] ?? null;
        return !empty($ultima) ? (string) $ultima : $fecha;
    }

    /**
     * Marca que el cliente retiro el apartado.
     *
     * Solo se permite cuando el apartado ya esta pagado y no fue retirado
     * antes. La fecha de retiro es la que usa el plazo de devolucion.
     *
     * @param int $fac       Consecutivo de la factura.
     * @param int $usuarioId Usuario que registra el retiro.
     * @return array
     */
    public static function marcarRetiroApartado($fac, $usuarioId = 0)
    {
        $fac = (int) $fac;
        if ($fac <= 0) {
            return array('ok' => false, 'msg' => 'El apartado no es válido.');
        }
        $con = new conexion();
        $factura = $con->SQR_ONEROW_PARAMS(
            "SELECT f.consecutivo, f.tipo, f.estado, f.fecha_retiro,
                    (f.total - COALESCE((SELECT SUM(r.abono) FROM recibos r WHERE r.idfactura = f.consecutivo), 0)) AS saldo
             FROM facturas f WHERE f.consecutivo = :fac LIMIT 1",
            array(':fac' => $fac)
        );
        if ((int) ($factura['rows'] ?? 0) !== 1) {
            return array('ok' => false, 'msg' => 'El apartado no existe.');
        }
        $fila = $factura['data'];
        if ((int) $fila['tipo'] !== 3) {
            return array('ok' => false, 'msg' => 'La factura no es un apartado.');
        }
        if ((int) $fila['estado'] === 2) {
            return array('ok' => false, 'msg' => 'No se puede registrar el retiro de un apartado cancelado.');
        }
        if (!empty($fila['fecha_retiro'])) {
            return array('ok' => false, 'msg' => 'El apartado ya fue marcado como retirado.');
        }
        if ((float) ($fila['saldo'] ?? 1) > 0.005) {
            return array('ok' => false, 'msg' => 'El apartado todavía tiene saldo pendiente.');
        }

        $update = $con->SQ(
            "UPDATE facturas SET fecha_retiro = NOW() WHERE consecutivo = :fac AND fecha_retiro IS NULL",
            array(':fac' => $fac)
        );
        if (!self::sentenciaOk($update)) {
            return array('ok' => false, 'msg' => 'No se pudo registrar el retiro.');
        }
        $retiro = $con->SQR_ONEROW_PARAMS(
            "SELECT DATE_FORMAT(fecha_retiro, '%d-%m-%Y %h:%i %p') AS retiro FROM facturas WHERE consecutivo = :fac",
            array(':fac' => $fac)
        );
        return array(
            'ok' => true,
            'msg' => 'Retiro registrado. La devolución corre desde esa fecha.',
            'fecha_retiro' => $retiro['data']['retiro'] ?? '',
        );
    }

    private static function diasApartado()
    {
        return max(1, min(365, \models\configuracionModel::entero('apartado_dias', 30)));
    }

    public static function setFacHeader($data, $items)
    {
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            $requestId = isset($data[':request_id']) ? trim((string) $data[':request_id']) : '';

            // La columna request_id es aditiva. Si la migración todavía no se ha
            // aplicado, el sistema sigue funcionando sin idempotencia.
            static $tieneRequestId = null;
            if ($tieneRequestId === null) {
                $columna = $con->SQR_ONEROW("SHOW COLUMNS FROM facturas LIKE 'request_id'");
                $tieneRequestId = ($columna['rows'] > 0);
            }

            // Si este intento ya se registró, devolver la factura existente.
            if ($tieneRequestId && $requestId !== '') {
                $existente = $con->SQR_ONEROW_PARAMS(
                    "SELECT consecutivo FROM facturas WHERE request_id = :requestId LIMIT 1",
                    array(':requestId' => $requestId)
                );
                if ($existente['rows'] > 0) {
                    if ($txStarted) $con->commit();
                    return array(
                        'error' => '00000',
                        'errorMsg' => array('00000', null, null),
                        'rows' => 1,
                        'estado' => true,
                        'duplicada' => true,
                        'data' => array('fac' => (int) $existente['data']['consecutivo'])
                    );
                }
            }

            // Bloquea el consecutivo mientras esta factura se está creando.
            // Sin esto, dos cajas pueden leer el mismo número.
            $conse = $con->SQR_ONEROW("SELECT * FROM consecutivos WHERE idconsecutivos = 1 FOR UPDATE");
            if (empty($conse['data']) || !isset($conse['data']['fac'])) {
                throw new \RuntimeException('No se pudo obtener el consecutivo de facturación.');
            }
            $consecutivo = ((int) $conse['data']['fac']) + 1;
            $data[':consecutivo'] = $consecutivo;

            $clienteExiste = $con->SQR_ONEROW_PARAMS(
                "SELECT idcliente FROM cliente WHERE idcliente = :id LIMIT 1",
                array(':id' => (int) ($data[':idcliente'] ?? 0))
            );
            if ((int) ($clienteExiste['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('El cliente de la factura no existe.');
            }
            if ((float) ($data[':total'] ?? 0) <= 0) {
                throw new \RuntimeException('El total de la factura debe ser mayor a cero.');
            }
            // El estado se deriva del tipo de venta, nunca del JSON del cliente.
            $data[':estado'] = ((int) ($data[':tipo'] ?? 0) === 1) ? 1 : 0;

            $newSaldo = $data[':new_saldo'] ?? 0;
            $hasSaldo = !empty($data[':hasSaldo']);
            $saldo_ref = (int) ($data[':saldo_ref'] ?? 0);
            $saldo = (float) ($data[':saldo'] ?? 0);
            $idusuario = $data[':idusuario'] ?? (int) $_SESSION['id'];

            if ($hasSaldo) {
                // El saldo a favor se valida y se descuenta en el servidor.
                // Nunca se acepta new_saldo ni un monto mayor al disponible.
                if ($saldo_ref <= 0 || $saldo <= 0) {
                    throw new \RuntimeException('El saldo a favor no es válido.');
                }
                $devolucion = $con->SQR_ONEROW_PARAMS(
                    "SELECT d.fac, d.Saldo, d.fechaMaxReclamo, f.idcliente
                     FROM devoluciones d
                     INNER JOIN facturas f ON f.consecutivo = d.fac
                     WHERE d.fac = :fac
                     LIMIT 1 FOR UPDATE",
                    array(':fac' => $saldo_ref)
                );
                if ((int) ($devolucion['rows'] ?? 0) !== 1) {
                    throw new \RuntimeException('La factura de la que se quiere usar saldo no tiene devolución.');
                }
                $zonaCR = new \DateTimeZone('America/Costa_Rica');
                $hoyCR = (new \DateTime('now', $zonaCR))->format('Y-m-d');
                if (!empty($devolucion['data']['fechaMaxReclamo']) && $hoyCR > $devolucion['data']['fechaMaxReclamo']) {
                    throw new \RuntimeException('El saldo a favor ya venció.');
                }
                if ((int) $devolucion['data']['idcliente'] !== (int) ($data[':idcliente'] ?? 0)) {
                    throw new \RuntimeException('El saldo a favor pertenece a otro cliente.');
                }
                $saldoDisponible = (float) $devolucion['data']['Saldo'];
                if ($saldo > $saldoDisponible) {
                    throw new \RuntimeException('El saldo a favor solicitado supera el disponible.');
                }
                // El valor autoritativo restante lo calcula el servidor.
                $newSaldo = $saldoDisponible - $saldo;
            }

            unset($data[':new_saldo'], $data[':hasSaldo']);
            $data[':formatDate'] = date("Y-m-d");

            if (!$tieneRequestId) {
                unset($data[':request_id']);
            }

            $columnaRequest = $tieneRequestId ? ", request_id" : "";
            $valorRequest = $tieneRequestId ? ", :request_id" : "";

            $headerSql = "
            INSERT INTO facturas
            (consecutivo,idcaja,idusuario,idcliente,impuesto,descuento,total,tipo,modalidad_pago,efectivo,tarjeta,transferencia,sinpe,banco_transferencia,
            referencia_transferencia,monto_transferencia,referencia_sinpe,monto_sinpe,numero_tarjeta,monto_tarjeta,monto_efectivo,monto_envio,envio_persona,envio_telefono,envio_direccion,envio_referencia,envio_notas,estado,comentario,multipago_String,multipago,multipago_total,formatDate, saldo, saldo_ref$columnaRequest)
            VALUE (:consecutivo, :idcaja, :idusuario, :idcliente, :impuesto, :descuento, :total, :tipo, :modalidad_pago, :efectivo, :tarjeta, :transferencia, :sinpe, :banco_transferencia, :referencia_transferencia, :monto_transferencia, :referencia_sinpe, :monto_sinpe, :numero_tarjeta,
            :monto_tarjeta, :monto_efectivo, :monto_envio, :envio_persona, :envio_telefono, :envio_direccion, :envio_referencia, :envio_notas, :estado, :comentario, :multipago_string, :multipago, :multipago_total, :formatDate, :saldo, :saldo_ref$valorRequest);";
            $result = $con->SQ($headerSql, $data);

            if (!self::sentenciaOk($result)) {
                // Si otra petición ganó la carrera del mismo token, se
                // devuelve la factura que ya quedó registrada.
                if ($tieneRequestId && $requestId !== '') {
                    $existente = $con->SQR_ONEROW_PARAMS(
                        "SELECT consecutivo FROM facturas WHERE request_id = :requestId LIMIT 1",
                        array(':requestId' => $requestId)
                    );
                    if ($existente['rows'] > 0) {
                        if ($txStarted) $con->commit();
                        return array(
                            'error' => '00000',
                            'errorMsg' => array('00000', null, null),
                            'rows' => 1,
                            'estado' => true,
                            'duplicada' => true,
                            'data' => array('fac' => (int) $existente['data']['consecutivo'])
                        );
                    }
                }
                throw new \RuntimeException('No se pudo insertar el encabezado de la factura.');
            }

            $updateConsecutivo = $con->SQ(
                "UPDATE consecutivos SET fac = :consecutivo",
                array(':consecutivo' => (int) $consecutivo)
            );
            if (!self::sentenciaOk($updateConsecutivo)) {
                throw new \RuntimeException('No se pudo actualizar el consecutivo de facturación.');
            }

            if ($hasSaldo) {
                $sqlTransaccion = "INSERT INTO transacciones_saldos (fac, ref, saldoUsado, saldoPendiente, idusuario) VALUES (:fac, :ref, :saldoUsado, :saldoPendiente, :idusuario)";
                $transaccion = $con->SQ($sqlTransaccion, array(
                    ':fac' => $consecutivo,
                    ':ref' => $saldo_ref,
                    ':saldoUsado' => $saldo,
                    ':saldoPendiente' => $newSaldo,
                    ':idusuario' => $idusuario
                ));
                if (!self::sentenciaOk($transaccion)) {
                    throw new \RuntimeException('No se pudo registrar el saldo utilizado.');
                }
                $newDetalles = $con->SQ(
                    "UPDATE devoluciones SET Saldo = :saldo WHERE fac = :fac",
                    array(':saldo' => $newSaldo, ':fac' => $saldo_ref)
                );
                if (!self::sentenciaOk($newDetalles)) {
                    throw new \RuntimeException('No se pudo actualizar el saldo de la devolución.');
                }
            }

            if (empty($items['items']) || !is_array($items['items'])) {
                throw new \RuntimeException('La factura no tiene productos.');
            }

            // Valores de descuento configurados y de ofertas vigentes. El
            // navegador no puede inventar un porcentaje arbitrario.
            $descuentosPermitidos = array(0.0);
            $descuentosDb = $con->SQND("SELECT descuento FROM descuentos WHERE activo = 1");
            foreach ($descuentosDb['data'] as $descuentoDb) {
                $descuentosPermitidos[] = (float) $descuentoDb['descuento'];
            }
            $ofertasDb = $con->SQND("SELECT descuento FROM ofertas");
            foreach ($ofertasDb['data'] as $ofertaDb) {
                $descuentosPermitidos[] = (float) $ofertaDb['descuento'];
            }

            $totalCalculado = 0.0;
            $baseCalculada = 0.0;
            foreach ($items['items'] as $item) {
                $idproducto = (int) ($item['id'] ?? 0);
                $cantidad = (int) ($item['cantidad'] ?? 0);
                $precioItem = (float) str_replace(",", "", (string) ($item['precio'] ?? 0));
                $descuentoItem = (float) rtrim((string) ($item['descuento'] ?? 0), "%");
                $ivaItem = (int) ($item['iva'] ?? 0);
                $totalItem = (float) str_replace(",", "", (string) ($item['total_iva'] ?? 0));

                if ($idproducto <= 0 || $cantidad <= 0 || $precioItem < 0) {
                    throw new \RuntimeException('Hay un producto inválido en la factura.');
                }
                $productoExiste = $con->SQR_ONEROW_PARAMS(
                    "SELECT p.idproducto, p.codigo, p.descripcion, p.descripcion_short, p.stock, p.precio_venta, p.iva, p.activado_iva,
                            d.descuento AS descuento_producto
                     FROM producto p
                     LEFT JOIN descuentos d ON d.iddescuento = p.iddescuento
                     WHERE p.idproducto = :id LIMIT 1 FOR UPDATE",
                    array(':id' => $idproducto)
                );
                if ((int) ($productoExiste['rows'] ?? 0) !== 1) {
                    throw new \RuntimeException('El producto ' . $idproducto . ' no existe.');
                }
                $stockActual = (int) $productoExiste['data']['stock'];
                if ($stockActual < $cantidad) {
                    $nombreProducto = trim((string) (($productoExiste['data']['codigo'] ?? '') . ' - ' . ($productoExiste['data']['descripcion_short'] ?? $productoExiste['data']['descripcion'] ?? '')));
                    throw new \RuntimeException('No se puede facturar: ' . ($nombreProducto !== '' ? $nombreProducto : 'producto ' . $idproducto) . ' no tiene stock suficiente. Disponible: ' . $stockActual . ', solicitado: ' . $cantidad . '.');
                }

                $precioCatalogo = (float) $productoExiste['data']['precio_venta'];
                $ivaCatalogo = (int) $productoExiste['data']['activado_iva'] === 1
                    ? (int) $productoExiste['data']['iva']
                    : 0;
                if (abs($precioItem - $precioCatalogo) > 0.01) {
                    throw new \RuntimeException('El precio del producto ' . $idproducto . ' no coincide con el catálogo.');
                }
                if ($ivaItem !== $ivaCatalogo) {
                    throw new \RuntimeException('El IVA del producto ' . $idproducto . ' no coincide con el catálogo.');
                }
                $descuentoProducto = (float) ($productoExiste['data']['descuento_producto'] ?? 0);
                $descuentoValido = abs($descuentoItem - $descuentoProducto) <= 0.01;
                if (!$descuentoValido) {
                    foreach ($descuentosPermitidos as $descuentoPermitido) {
                        if (abs($descuentoItem - $descuentoPermitido) <= 0.01) {
                            $descuentoValido = true;
                            break;
                        }
                    }
                }
                if (!$descuentoValido) {
                    throw new \RuntimeException('El descuento del producto ' . $idproducto . ' no está permitido.');
                }

                $factorDescuento = 1 - ($descuentoItem / 100);
                $factorIva = 1 + ($ivaItem / 100);
                $baseLinea = round($precioItem * $factorDescuento * $cantidad, 2);
                $totalLineaCalculado = round($precioItem * $factorDescuento * $factorIva * $cantidad, 2);
                if (abs($totalLineaCalculado - $totalItem) > 0.05) {
                    throw new \RuntimeException('El total de la línea del producto ' . $idproducto . ' no coincide.');
                }
                $totalCalculado += $totalLineaCalculado;
                $baseCalculada += $baseLinea;

                $insert = $con->SQ(
                    "INSERT INTO detalle_factura (idfactura, idproducto, cantidad, precio, descuento, iva, total, fecha)
                    VALUE (:idfactura, :idproducto, :cantidad, :precio, :descuento, :iva, :total, :fecha)",
                    array(
                        ':idfactura' => $consecutivo,
                        ':idproducto' => $idproducto,
                        ':cantidad' => $cantidad,
                        ':precio' => $precioItem,
                        ':descuento' => (int) round($descuentoItem),
                        ':iva' => $ivaItem,
                        ':total' => $totalItem,
                        ':fecha' => date("Y-m-d")
                    )
                );
                if (!self::sentenciaOk($insert)) {
                    $detalleError = 'error de base de datos';
                    if (is_array($insert)) {
                        $detalleError = (string) (($insert['errorMsg'][2] ?? null) ?: ($insert['errorMsg'][1] ?? null) ?: ($insert['error'] ?? $detalleError));
                    }
                    throw new \RuntimeException('No se pudo insertar el detalle de la factura: ' . $detalleError);
                }

                // Descuento atómico del stock para evitar pérdidas por concurrencia.
                $updateStock = $con->SQ(
                    "UPDATE producto SET stock = stock - :cantidad WHERE idproducto = :idproducto",
                    array(':cantidad' => $cantidad, ':idproducto' => $idproducto)
                );
                if (!self::sentenciaOk($updateStock)) {
                    throw new \RuntimeException('No se pudo actualizar el stock del producto ' . $idproducto . '.');
                }
            }

            $montoEnvio = (float) ($data[':monto_envio'] ?? 0);
            $totalDeclarado = (float) ($data[':total'] ?? 0);
            $ivaDeclarado = (float) ($data[':impuesto'] ?? 0);
            $ivaCalculado = round($totalCalculado - $baseCalculada, 2);
            if (abs($ivaCalculado - $ivaDeclarado) > 0.05) {
                throw new \RuntimeException('El IVA de la factura no coincide con el detalle.');
            }
            if (abs(($totalCalculado + $montoEnvio) - $totalDeclarado) > 0.05) {
                throw new \RuntimeException('El total de la factura no coincide con los productos y el envío.');
            }

            $result['data']['fac'] = $consecutivo;
            if ($txStarted) {
                $con->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if ($txStarted) {
                $con->rollBack();
            }
            return array(
                'error' => 'FAC0002',
                'errorMsg' => array('FAC0002', null, $e->getMessage()),
                'rows' => 0,
                'estado' => false,
                'data' => array('fac' => 0),
                'msg' => 'No se pudo generar la factura. La operación fue revertida: ' . $e->getMessage()
            );
        }
    }

    public static function getReciboByFactura($fac)
    {
        $con = new conexion();
        $recibo = $con->SQR_ONEROW("SELECT * FROM recibos WHERE idfactura = " . (int) $fac . " ORDER BY idrecibo ASC LIMIT 1");
        return $recibo['rows'] > 0 ? $recibo['data'] : null;
    }

    public static function setAbonoRecibo($data, $abono)
    {
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            if (!$abono) {
                unset($data[':idusuario']);
                unset($data[':idcliente']);
                unset($data[':impuesto']);
                unset($data[':descuento']);
                unset($data[':total']);
                unset($data[':tipo']);
                unset($data[':estado']);
                unset($data[':comentario']);
                unset($data[':idcaja']);
                unset($data[':monto_envio']);
                unset($data[':saldo_ref']);
                unset($data[':new_saldo']);
                unset($data[':hasSaldo']);
                unset($data[':saldo']);
                unset($data[':modalidad_pago']);
                unset($data[':envio_persona']);
                unset($data[':envio_telefono']);
                unset($data[':envio_direccion']);
                unset($data[':envio_referencia']);
                unset($data[':envio_notas']);
                unset($data[':request_id']);
                $data[':idusuario'] = $_SESSION['id'];
            }
            $data[':fechaFormat'] = date("Y-m-d");
            $data[':idcaja'] = $_SESSION['idcaja'];

            $recibo = $con->SQ(
                "INSERT INTO recibos (idfactura, abono, efectivo, fechaFormat, tarjeta, transferencia, sinpe, monto_transferencia, monto_sinpe, monto_tarjeta, monto_efectivo,
                numero_tarjeta,banco_transferencia, referencia_transferencia, referencia_sinpe, idusuario, idcaja, multipago_string, multipago, multipago_total)
                VALUES (:idfactura, :abono, :efectivo, :fechaFormat, :tarjeta, :transferencia, :sinpe, :monto_transferencia, :monto_sinpe, :monto_tarjeta, :monto_efectivo,:numero_tarjeta,:banco_transferencia,
                 :referencia_transferencia, :referencia_sinpe, :idusuario, :idcaja, :multipago_string, :multipago, :multipago_total)",
                $data
            );
            if (!self::sentenciaOk($recibo)) {
                throw new \RuntimeException('No se pudo insertar el recibo del abono.');
            }

            $id = $_SESSION['id'];
            $idfactura = (int) $data[':idfactura'];
            $sql = "SELECT MAX(r.idrecibo) AS idrecibo,
                    (SELECT SUM(sr.abono) FROM recibos AS sr WHERE sr.idfactura = :idfacturaGrupo GROUP BY sr.idfactura) AS AbonoTotal,
                    (SELECT f.total FROM facturas AS f WHERE f.consecutivo = :idfacturaTotal) AS total,
                    (SELECT DATE_FORMAT(DATE_ADD(f1.fecha, INTERVAL " . self::diasApartado() . " DAY),'%d-%m-%Y') FROM facturas AS f1 WHERE f1.consecutivo = :idfacturaFecha) AS fecha_final
                    FROM recibos AS r WHERE r.idfactura = :idfacturaRecibo";
            $parametrosRecibo = array(
                ':idfacturaGrupo' => $idfactura,
                ':idfacturaTotal' => $idfactura,
                ':idfacturaFecha' => $idfactura,
                ':idfacturaRecibo' => $idfactura
            );

            // El recibo recién insertado en esta misma conexión es la fuente
            // correcta del id. Antes se usaba MAX(idrecibo) por usuario, que
            // podía devolver el recibo de otra caja o de otra petición.
            $idreciboInsertado = (int) ($recibo['lastID'] ?? 0);
            if ($idreciboInsertado <= 0) {
                $idreciboInsertado = (int) $con->con->lastInsertId();
            }
            $extraData = $con->SQR_ONEROW_PARAMS($sql, $parametrosRecibo);
            if ($idreciboInsertado <= 0 || $extraData['rows'] == 0) {
                throw new \RuntimeException('No se pudo consultar el recibo generado.');
            }

            $recibo['idrecibo'] = $idreciboInsertado;
            $recibo['AbonoTotal'] = $extraData['data']['AbonoTotal'];
            $recibo['total'] = $extraData['data']['total'];
            $recibo['fecha_final'] = $extraData['data']['fecha_final'];

            // Un envío puede quedar pagado pero todavía pendiente de entrega.
            // Solo el apartado se cierra automáticamente al completar su saldo.
            $tipoFactura = $con->SQR_ONEROW_PARAMS(
                "SELECT tipo FROM facturas WHERE consecutivo = :idfactura LIMIT 1",
                array(':idfactura' => $idfactura)
            );
            $esApartado = (int) ($tipoFactura['data']['tipo'] ?? 0) === 3;
            if ($esApartado && (float) $recibo['AbonoTotal'] >= (float) $recibo['total'] - 0.005) {
                $actualizacion = $con->SQ(
                    'UPDATE facturas SET estado = 1 WHERE consecutivo = :idfactura',
                    array(":idfactura" => $idfactura)
                );
                if (!self::sentenciaOk($actualizacion)) {
                    throw new \RuntimeException('No se pudo actualizar el estado del apartado.');
                }
            }

            if ($txStarted) $con->commit();
            return $recibo;
        } catch (\Throwable $e) {
            if ($txStarted) $con->rollBack();
            return array(
                'error' => 'ABONO0001',
                'errorMsg' => array('ABONO0001', null, $e->getMessage()),
                'estado' => false,
                'rows' => 0,
                'msg' => 'No se pudo registrar el abono. La operación fue revertida.'
            );
        }
    }

    public static function getFacturaForDevolution($fac)
    {

        $con = new conexion();
        $fac = (int) $fac;
        $header = $con->SQR_ONEROW_PARAMS(
            "SELECT *, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') fechaFormat
FROM facturas f
             INNER JOIN cliente c ON c.idcliente = f.idcliente
             WHERE consecutivo = :fac",
            array(':fac' => $fac)
        );
        $data = array();
        if ($header['rows'] > 0) {
            $factura = $header['data'];
            // El plazo de devolucion de un apartado corre desde su ultimo
            // abono, no desde que se abrio: la pantalla debe mostrar la
            // misma fecha que valida el servidor.
            $zonaCR = new \DateTimeZone('America/Costa_Rica');
            $fechaBase = new \DateTime(self::fechaBaseDevolucion($factura, $con), $zonaCR);
            $factura['fecha_final'] = $fechaBase
                ->modify('+' . self::diasDevolucion() . ' days')
                ->format('d-m-Y');
            $factura['dateNow'] = date("d-m-Y");
            // $factura['dateNow'] = "12-12-2020";
            $id = (int) $factura['consecutivo'];
            $detalis = $con->SQND("SELECT p.codigo, d.idproducto, p.descripcion,p.descripcion_short, p.marca, p.estilo, d.cantidad, d.descuento, d.iva, d.precio, d.total 
            FROM detalle_factura d 
            INNER JOIN producto p 
            ON p.idproducto = d.idproducto 
            WHERE d.idfactura =$id");
            if ($detalis['rows'] > 0) {
                $factura['details'] = $detalis['data'];
            }
            $data = $factura;
            $data['hasDevolution'] = false;
            //verificamos si existe una devolucion ligada a la factura
            $facDevolution = $con->SQR_ONEROW_PARAMS("SELECT * FROM devoluciones WHERE fac = :fac", array(':fac' => $fac));
            if ($facDevolution['rows'] > 0) {
                $data['hasDevolution'] = true;
                $data['devolucion_details'] = $facDevolution['data'];
                $idDevolucion = (int) $facDevolution['data']['idDevolucion'];
                $facDevolution = $con->SQND_PARAMS(
                    "SELECT * FROM detalles_devoluciones WHERE idDevolucion = :id",
                    array(':id' => $idDevolucion)
                );
                $data['productosDevoluciones'] =  $facDevolution['data'];
                $data['detailsOriginal'] = $data['details'];
                //recorre cada row de productos de la factura
                foreach ($data['details'] as $key => $product) {
                    $data['details'][$key]['originalCant'] = $product['cantidad'];
                    //recorre por cada producto de la factura original, recorre las devoluciones y verifica si son iguales y le reduce la cantidad
                    foreach ($data['productosDevoluciones'] as $productDevolution) {
                        if ($product['idproducto'] == $productDevolution['idProducto']) {
                            $data['details'][$key]['originalCant'] = $product['cantidad'];
                            if ($product['cantidad'] > 0) {
                                $data['details'][$key]['cantidad'] = (int)($data['details'][$key]['cantidad'] - $productDevolution['cantidad']);
                            }
                        }
                    }
                }
            }
        } else {
            $data = null;
        }
        return $data;
    }
    public static function setDevolucion($data)
    {
        $fac = (int) trim((string) ($data['fac'] ?? '0'));
        $date = \DateTime::createFromFormat('d-m-Y', (string) ($data['fechaMax'] ?? ''));
        if (!$date || $fac <= 0) {
            return array("estado" => false, "saveLogData" => array(), "error" => "Datos de devolución inválidos");
        }
        if (empty($data['items']) || !is_array($data['items'])) {
            return array("estado" => false, "saveLogData" => array(), "error" => "La devolución no tiene productos.");
        }

        $fechaMax = $date->format('Y-m-d');
        $iduser = (int) $_SESSION['id'];
        $total = (float) ($data['total'] ?? 0);
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            // Validar contra la factura real, no contra lo que mande el navegador.
            $factura = $con->SQR_ONEROW_PARAMS(
                "SELECT consecutivo, total, tipo, estado, fecha, fecha_retiro
                 FROM facturas WHERE consecutivo = :fac LIMIT 1 FOR UPDATE",
                array(':fac' => $fac)
            );
            if ((int) ($factura['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('La factura no existe.');
            }
            if ((int) ($factura['data']['estado'] ?? 0) === 2) {
                throw new \RuntimeException('No se puede devolver una factura cancelada.');
            }

            // La fecha máxima se calcula en el servidor; no se confía en la
            // fecha enviada por el navegador. La regla se toma de la configuración del sistema.
            $zonaCR = new \DateTimeZone('America/Costa_Rica');
            $fechaFactura = new \DateTime(self::fechaBaseDevolucion($factura['data'], $con), $zonaCR);
            $fechaMaxPermitida = (clone $fechaFactura)->modify('+' . self::diasDevolucion() . ' days');
            $hoy = new \DateTime('now', $zonaCR);
            if ($hoy->format('Y-m-d') > $fechaMaxPermitida->format('Y-m-d')) {
                throw new \RuntimeException('La factura ya superó el plazo máximo de ' . self::diasDevolucion() . ' días para devolución.');
            }
            $fechaMax = $fechaMaxPermitida->format('Y-m-d');

            $detallesFactura = $con->SQND_PARAMS(
                "SELECT idproducto, SUM(cantidad) cantidad, SUM(total) total
                 FROM detalle_factura
                 WHERE idfactura = :fac
                 GROUP BY idproducto",
                array(':fac' => $fac)
            );
            $cantidadesFacturadas = array();
            $totalesFacturados = array();
            foreach ($detallesFactura['data'] as $detalle) {
                $cantidadesFacturadas[(int) $detalle['idproducto']] = (int) $detalle['cantidad'];
                $totalesFacturados[(int) $detalle['idproducto']] = (float) $detalle['total'];
            }
            if (empty($cantidadesFacturadas)) {
                throw new \RuntimeException('La factura no tiene productos para devolver.');
            }

            $devueltos = $con->SQND_PARAMS(
                "SELECT dd.idProducto, SUM(dd.cantidad) cantidad
                 FROM detalles_devoluciones dd
                 INNER JOIN devoluciones d ON d.idDevolucion = dd.idDevolucion
                 WHERE d.fac = :fac
                 GROUP BY dd.idProducto",
                array(':fac' => $fac)
            );
            $cantidadesDevueltas = array();
            foreach ($devueltos['data'] as $detalle) {
                $cantidadesDevueltas[(int) $detalle['idProducto']] = (int) $detalle['cantidad'];
            }

            $solicitados = array();
            $totalItems = 0.0;
            $reembolsos = array();
            foreach ($data['items'] as $row) {
                $idproducto = (int) ($row['idproducto'] ?? 0);
                $cant = (int) ($row['cant'] ?? 0);
                if ($idproducto <= 0 || $cant <= 0) {
                    throw new \RuntimeException('Hay un producto o cantidad inválida en la devolución.');
                }
                if (!isset($cantidadesFacturadas[$idproducto]) || $cantidadesFacturadas[$idproducto] <= 0) {
                    throw new \RuntimeException('El producto ' . $idproducto . ' no pertenece a la factura.');
                }
                if (isset($solicitados[$idproducto])) {
                    throw new \RuntimeException('El producto ' . $idproducto . ' está repetido en la devolución.');
                }
                $solicitados[$idproducto] = $cant;
                $disponible = $cantidadesFacturadas[$idproducto] - ($cantidadesDevueltas[$idproducto] ?? 0);
                if ($cant > $disponible) {
                    throw new \RuntimeException(
                        'La cantidad a devolver del producto ' . $idproducto . ' supera lo facturado.'
                    );
                }
                // El reembolso se calcula desde detalle_factura, no desde el
                // monto que mande el navegador.
                $reembolso = round(
                    ($totalesFacturados[$idproducto] / $cantidadesFacturadas[$idproducto]) * $cant,
                    2
                );
                $reembolsos[$idproducto] = $reembolso;
                $totalItems += $reembolso;
            }
            if (abs($totalItems - $total) > 0.05) {
                throw new \RuntimeException('El total de la devolución no coincide con los productos seleccionados.');
            }
            $total = round($totalItems, 2);

            $result = $con->SQR_ONEROW_PARAMS("SELECT * FROM devoluciones WHERE fac = :fac", array(':fac' => $fac));

            if ($result['rows'] == 0) {
                $newDevolucion = $con->SQ(
                    "INSERT INTO devoluciones (fac, fechaMaxReclamo, idUsuario, total, Saldo)
                     VALUES (:fac, :fechaMax, :idUsuario, :total, :saldo)",
                    array(':fac' => $fac, ':fechaMax' => $fechaMax, ':idUsuario' => $iduser, ':total' => $total, ':saldo' => $total)
                );
                if (!self::sentenciaOk($newDevolucion)) {
                    throw new \RuntimeException('No se pudo crear el encabezado de la devolución.');
                }
                $idDevolucion = (int) $con->con->lastInsertId();
            } else {
                $idDevolucion = (int) $result['data']['idDevolucion'];
            }

            $montoTotal = 0.0;
            foreach ($data['items'] as $row) {
                $idproducto = (int) ($row['idproducto'] ?? 0);
                $cant = (int) ($row['cant'] ?? 0);
                $monto = (float) ($reembolsos[$idproducto] ?? 0);
                if ($idproducto <= 0 || $cant <= 0) {
                    throw new \RuntimeException('Hay un producto o cantidad inválida en la devolución.');
                }
                $newDetalles = $con->SQ(
                    "INSERT INTO detalles_devoluciones (idDevolucion, idProducto, cantidad, monto)
                     VALUES (:idDevolucion, :idProducto, :cantidad, :monto)",
                    array(':idDevolucion' => $idDevolucion, ':idProducto' => $idproducto, ':cantidad' => $cant, ':monto' => $monto)
                );
                if (!self::sentenciaOk($newDetalles)) {
                    throw new \RuntimeException('No se pudo insertar el detalle de la devolución.');
                }
                $updateProduct = $con->SQ(
                    "UPDATE producto SET stock = stock + :cantidad WHERE idproducto = :id",
                    array(':cantidad' => $cant, ':id' => $idproducto)
                );
                if (!self::sentenciaOk($updateProduct)) {
                    throw new \RuntimeException('No se pudo devolver el stock del producto ' . $idproducto . '.');
                }
                $montoTotal += $monto;
            }

            if ($result['rows'] > 0) {
                $newSaldo = (float) $result['data']['Saldo'] + $total;
                $newTotal = (float) $result['data']['total'] + $total;
                $actualizacion = $con->SQ(
                    "UPDATE devoluciones SET total = :total, Saldo = :saldo WHERE fac = :fac",
                    array(':total' => $newTotal, ':saldo' => $newSaldo, ':fac' => $fac)
                );
                if (!self::sentenciaOk($actualizacion)) {
                    throw new \RuntimeException('No se pudo actualizar el saldo de la devolución.');
                }
            }

            $saveLogs = array();
            $saveLogs['newDevolucion'] = admin::saveLog(
                "Insertar",
                "Facturacion",
                "se genera una devolucion a la factura #$fac",
                json_encode($data),
                $_SESSION['id']
            );

            if ($txStarted) $con->commit();
            return array("estado" => true, "saveLogData" => $saveLogs, "idDevolucion" => $idDevolucion, "total" => round($montoTotal, 2));
        } catch (\Throwable $e) {
            if ($txStarted) $con->rollBack();
            return array(
                "estado" => false,
                "saveLogData" => array(),
                "error" => "No se pudo aplicar la devolución. La operación fue revertida: " . $e->getMessage()
            );
        }
    }

    public static function saldoDevoluciones($fac)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS(
            "SELECT * FROM devoluciones WHERE fac = :fac LIMIT 1",
            array(':fac' => (int) $fac)
        );
    }
    public static function setFirstAbonoRecibo()
    {
        $con = new conexion();
        $data = $con->SPCALL("SELECT *,f.estado AS fac_estado FROM  facturas AS f INNER JOIN cliente AS c ON c.idcliente = f.idcliente WHERE f.estado = 0 AND f.tipo > 1");
        return $data;
    }

    public static function getFacToRePrint(int $fac): array
    {
        $con = new conexion();
        $facHeader = $con->SPCALL("SELECT *, c.nombre cliente, u.nombre cajero, f.consecutivo fac,f.impuesto, f.fecha, f.descuento,  f.monto_efectivo, f.monto_tarjeta, 
        f.monto_transferencia, f.monto_sinpe, f.referencia_sinpe, f.monto_envio, f.total, f.tipo, f.multipago_string otherCards
        FROM facturas f 
        INNER JOIN cliente c ON c.idcliente = f.idcliente 
        INNER JOIN usuario u ON u.idusuario = f.idusuario 
        WHERE f.consecutivo = $fac");

        $facRows = $con->SPCALL("SELECT d.idproducto id, p.codigo cod, CONCAT( p.descripcion_short , ' | ' , p.estilo) descripcion , t.talla, d.cantidad, d.iva, d.descuento, 
                                    d.precio, ((d.precio) - (d.precio) * (d.descuento /100) ) subtotal ,d.total total_iva FROM detalle_factura d 
                                    INNER JOIN producto p ON p.idproducto = d.idproducto 
                                    INNER JOIN tallas t ON t.idtallas = p.idtalla 
                                    WHERE d.idfactura =$fac");

        return array("header" => $facHeader, "rows" => $facRows);
    }
    public static function getHistorialDiario($start = null, $end = null)
    {
        if ($start  == null && $end == null) {
            $start = date('Y-m-d');
            $end = date('Y-m-d');
        }
        $con = new conexion();
        $iduser = $_SESSION['id'];
        $rol = (int)$_SESSION['idrol'];

        $nameRol = strtoupper($_SESSION['rolname']);
        $find   = 'ADMIN';
        $pos = strpos($nameRol, $find);
        $sql  = "SELECT f.*, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat, c.nombre cliente FROM facturas f LEFT JOIN cliente c on c.idcliente = f.idcliente WHERE formatDate BETWEEN '$start' AND '$end' AND idusuario = $iduser AND f.estado <> '2' ORDER BY consecutivo DESC";
        $sql1 = "SELECT f.*, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat, c.nombre cliente FROM facturas f LEFT JOIN cliente c on c.idcliente = f.idcliente WHERE formatDate BETWEEN '$start' AND '$end' AND f.estado <> '2' ORDER BY consecutivo DESC";
        $sql2 = "SELECT f.*, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat, c.nombre cliente FROM facturas f LEFT JOIN cliente c on c.idcliente = f.idcliente WHERE formatDate BETWEEN '$start' AND '$end' AND idusuario = $iduser AND f.estado <> '2' ORDER BY consecutivo DESC";
        if ($pos === false) {
            $sql = $sql2;
        } else {
            $sql = $sql1; //admin
        }


        $header = $con->SPCALL($sql);
        $data = array();
        if ($header['rows'] > 0) {
            foreach ($header['data'] as $factura) {
                $id = (int) $factura['consecutivo'];
                $tipo = (int) $factura['tipo'];
                $detalis = $con->SQND("SELECT p.codigo, d.idproducto, p.descripcion, p.marca, p.estilo, d.cantidad, d.descuento, d.iva, d.precio, d.total, t.talla FROM detalle_factura d 
                INNER JOIN producto p ON p.idproducto = d.idproducto 
                INNER JOIN tallas t ON t.idtallas = p.idtalla 
                WHERE d.idfactura =$id");
                if ($detalis['rows'] > 0) {
                    $factura['details'] = $detalis['data'];
                } else {
                    $factura['details'] = $detalis['data'];
                }
                if ($tipo == 3) {
                    $recibosList = $con->SQND("SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat,  (SELECT SUM(r2.abono) FROM recibos AS r2 WHERE idfactura =$id ) AS fullAbono  FROM recibos r WHERE r.idfactura =$id");
                    $factura['fullAbono'] = $recibosList['data'][0]['fullAbono'];
                    $factura['recibos'] = $recibosList['data'];
                }
                array_push($data, $factura);
            }
        }
        return $data;
    }
    public static function getUltimaFacturaUsuario($idusuario)
    {
        $con = new conexion();
        $res = $con->SQR_ONEROW_PARAMS(
            "SELECT consecutivo, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') AS fecha
             FROM facturas
             WHERE idusuario = :id AND tipo <> 3 AND estado <> 2
             ORDER BY consecutivo DESC LIMIT 1",
            array(':id' => (int) $idusuario)
        );
        return ($res['rows'] ?? 0) > 0 ? $res['data'] : null;
    }

    public static function lastFactRePrint()
    {
        $con = new conexion();
        $iduser = $_SESSION['id'];
        $header = $con->SPCALL("SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat, fecha FROM facturas  WHERE  idusuario = $iduser AND tipo <> 3 ORDER BY consecutivo DESC LIMIT 100");
        $data = array();
        if ($header['rows'] > 0) {
            foreach ($header['data'] as $factura) {
                $id = (int) $factura['consecutivo'];
                $tipo = (int) $factura['tipo'];
                $detalis = $con->SQND("SELECT p.codigo, d.idproducto, p.descripcion, p.marca, p.estilo, d.cantidad, d.descuento, d.iva, d.precio, d.total, t.talla FROM detalle_factura d 
                INNER JOIN producto p ON p.idproducto = d.idproducto 
                INNER JOIN tallas t ON t.idtallas = p.idtalla 
                WHERE d.idfactura =$id");
                if ($detalis['rows'] > 0) {
                    $factura['details'] = $detalis['data'];
                }
                if ($tipo == 3) {
                    $recibosList = $con->SQND("SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat,  (SELECT SUM(r2.abono) FROM recibos AS r2 WHERE idfactura =$id ) AS fullAbono  FROM recibos r WHERE r.idfactura =$id");
                    $factura['fullAbono'] = $recibosList['data'][0]['fullAbono'];
                    $factura['recibos'] = $recibosList['data'];
                }
                array_push($data, $factura);
            }
        }
        return $data;
    }
    public static function searchFacByNumber($fac)
    {
        $con = new conexion();
        $iduser = $_SESSION['id'];
        $header = $con->SPCALL("SELECT f.*, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat, fecha, c.nombre cliente FROM facturas as f
        LEFT JOIN cliente c ON c.idcliente = f.idcliente 
        WHERE consecutivo = $fac");
        $data = array();
        if ($header['rows'] > 0) {
            foreach ($header['data'] as $factura) {
                $id = (int) $factura['consecutivo'];
                $tipo = (int) $factura['tipo'];
                $detalis = $con->SQND("SELECT p.codigo, d.idproducto, p.descripcion, p.marca, p.estilo, d.cantidad, d.descuento, d.iva, d.precio, d.total, t.talla FROM detalle_factura d 
                INNER JOIN producto p ON p.idproducto = d.idproducto 
                INNER JOIN tallas t ON t.idtallas = p.idtalla 
                WHERE d.idfactura =$id");
                if ($detalis['rows'] > 0) {
                    $factura['details'] = $detalis['data'];
                } else {
                    $factura['details'] = $detalis['data'];
                }
                if ($tipo == 3) {
                    $recibosList = $con->SQND("SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat,  (SELECT SUM(r2.abono) FROM recibos AS r2 WHERE idfactura =$id ) AS fullAbono  FROM recibos r WHERE r.idfactura =$id");
                    $factura['fullAbono'] = $recibosList['data'][0]['fullAbono'];
                    $factura['recibos'] = $recibosList['data'];
                }
                array_push($data, $factura);
            }
        }
        return $data;
    }
    public static function apartadosSinCancelar()
    {
        $con = new conexion();
        $iduser = $_SESSION['id'];
        $header = $con->SPCALL("SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat, DATE_FORMAT(DATE_ADD(fecha, INTERVAL " . self::diasApartado() . " DAY),'%d-%m-%Y') AS fecha_final FROM facturas  WHERE idusuario=$iduser AND tipo = 3 ORDER BY consecutivo DESC LIMIT 100");
        $data = array();
        if ($header['rows'] > 0) {
            foreach ($header['data'] as $factura) {
                $id = (int) $factura['consecutivo'];
                $tipo = (int) $factura['tipo'];
                $detalis = $con->SQND("SELECT p.codigo, d.idproducto, p.descripcion, p.marca, p.estilo, d.cantidad, d.descuento, d.iva, d.precio, d.total FROM detalle_factura d INNER JOIN producto p ON p.idproducto = d.idproducto WHERE d.idfactura =$id");
                if ($detalis['rows'] > 0) {
                    $factura['details'] = $detalis['data'];
                }
                if ($tipo == 3) {
                    $recibosList = $con->SQND("SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat,  (SELECT SUM(r2.abono) FROM recibos AS r2 WHERE idfactura =$id ) AS fullAbono  FROM recibos r WHERE r.idfactura =$id");
                    $factura['fullAbono'] = $recibosList['data'][0]['fullAbono'];
                    $factura['recibos'] = $recibosList['data'];
                }
                array_push($data, $factura);
            }
        }
        return $data;
    }
    public static function getPendingFac()
    {
        $con = new conexion();
        $data = $con->SPCALL("SELECT f.idfactura,f.consecutivo,DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') as fecha,f.tipo, c.nombre,f.total,f.estado AS fac_estado,IF(SUM(f.efectivo + f.tarjeta + f.transferencia + f.sinpe + COALESCE(f.multipago_total, 0)) = 0, 0, 1) AS cancelado 
                            FROM  facturas AS f INNER JOIN cliente AS c ON c.idcliente = f.idcliente 
                            WHERE f.estado = 0 AND NOT(f.tipo= 1) GROUP BY f.consecutivo ORDER BY f.tipo DESC
        ");
        return $data;
    }
    public static function pendientesProductos($id)
    {
        $con = new conexion();
        $data = $con->SPCALL("SELECT df.*, p.descripcion, p.idtalla, (IF(p.iva>0,1,0)) AS iva, p.iddescuento,(IF(p.iddescuento>0,1,0)) AS descuento, t.talla FROM detalle_factura AS df 
        INNER JOIN producto AS p ON p.idproducto = df.idproducto 
        INNER JOIN tallas AS t ON t.idtallas = p.idtalla
        WHERE  df.idfactura = $id");
        return $data;
    }
    public static function getPendingFacById($id)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS(
            "SELECT consecutivo, tipo, estado,
                    (efectivo + tarjeta + transferencia + sinpe + COALESCE(multipago_total, 0)) AS pagado
             FROM facturas WHERE consecutivo = :id LIMIT 1",
            array(':id' => (int) $id)
        );
    }

    public static function changeStateFac($data)
    {
        $con = new conexion();
        $data = $con->SQ(
            "UPDATE facturas
             SET estado = 1
             WHERE consecutivo = :consecutivo
               AND tipo = 2
               AND estado = 0
               AND (efectivo + tarjeta + transferencia + sinpe + COALESCE(multipago_total, 0)) > 0",
            $data
        );
        return $data;
    }

    /**
     * Cancela una factura de envío o un apartado todavía pendiente y
     * devuelve al stock todas sus líneas. Es idempotente por estado.
     */
    public static function getFacturasParaConciliacionCaja($idcaja)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "SELECT f.consecutivo, f.total,
                    f.monto_efectivo, f.monto_tarjeta, f.monto_transferencia, f.monto_sinpe, COALESCE(f.multipago_total, 0) AS multipago_total,
                    (f.monto_efectivo + f.monto_tarjeta + COALESCE(f.multipago_total, 0) + f.monto_transferencia + f.monto_sinpe) AS pago,
                    DATE_FORMAT(f.fecha, '%d/%m/%Y %h:%i:%s %p') AS fecha_format,
                    u.nombre AS usuario, c.nombre AS cliente
             FROM facturas f
             LEFT JOIN usuario u ON u.idusuario = f.idusuario
             LEFT JOIN cliente c ON c.idcliente = f.idcliente
             WHERE f.idcaja = :idcaja AND f.estado <> 2
             ORDER BY f.fecha DESC, f.consecutivo DESC",
            array(':idcaja' => (int) $idcaja)
        );
    }

    public static function getCajaById($idcaja)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS(
            "SELECT c.*, u.nombre AS usuario
             FROM cajas c
             LEFT JOIN usuario u ON u.idusuario = c.idusuario_openbox
             WHERE c.idcaja = :idcaja
             LIMIT 1",
            array(':idcaja' => (int) $idcaja)
        );
    }

    public static function getMovimientosCaja($idcaja)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "SELECT idmovimiento, tipo, categoria, monto, referencia, comentario, fecha
             FROM movimientos_caja
             WHERE idcaja = :idcaja AND estado = 1
             ORDER BY idmovimiento DESC",
            array(':idcaja' => (int) $idcaja)
        );
    }

    public static function totalMovimientosCaja($idcaja)
    {
        $con = new conexion();
        $result = $con->SQR_ONEROW_PARAMS(
            "SELECT COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE -monto END), 0) AS neto
             FROM movimientos_caja
             WHERE idcaja = :idcaja AND estado = 1",
            array(':idcaja' => (int) $idcaja)
        );
        return (float) ($result['data']['neto'] ?? 0);
    }

    public static function agregarMovimientoCaja($data)
    {
        $idcaja = (int) ($data[':idcaja'] ?? 0);
        $tipo = (string) ($data[':tipo'] ?? '');
        $categoria = trim((string) ($data[':categoria'] ?? ''));
        $monto = (float) ($data[':monto'] ?? 0);
        $categorias = array('Correos', 'Gasolina', 'Compras', 'Devolución', 'Otro');
        if ($idcaja <= 0 || !in_array($tipo, array('ingreso', 'egreso'), true)
            || !in_array($categoria, $categorias, true) || $monto <= 0) {
            return array('error' => 'CAJA_MOV_DATOS', 'msg' => 'Movimiento de caja inválido.');
        }
        $con = new conexion();
        $caja = $con->SQR_ONEROW_PARAMS(
            "SELECT idcaja FROM cajas WHERE idcaja = :id AND estado = 1 LIMIT 1",
            array(':id' => $idcaja)
        );
        if ((int) ($caja['rows'] ?? 0) !== 1) {
            return array('error' => 'CAJA_MOV_CERRADA', 'msg' => 'La caja ya está cerrada.');
        }
        $insert = $con->SQ(
            "INSERT INTO movimientos_caja (idcaja, tipo, categoria, monto, referencia, comentario, idusuario)
             VALUES (:idcaja, :tipo, :categoria, :monto, :referencia, :comentario, :idusuario)",
            array(
                ':idcaja' => $idcaja,
                ':tipo' => $tipo,
                ':categoria' => $categoria,
                ':monto' => round($monto, 2),
                ':referencia' => trim((string) ($data[':referencia'] ?? '')),
                ':comentario' => trim((string) ($data[':comentario'] ?? '')),
                ':idusuario' => (int) ($data[':idusuario'] ?? 0),
            )
        );
        if (!self::sentenciaOk($insert)) {
            return array('error' => 'CAJA_MOV_ERROR', 'msg' => 'No se pudo guardar el movimiento.');
        }
        return array('error' => '00000', 'id' => (int) ($insert['lastID'] ?? 0), 'msg' => 'Movimiento guardado.');
    }

    public static function eliminarMovimientoCaja($id, $idcaja)
    {
        $con = new conexion();
        $result = $con->SQ(
            "UPDATE movimientos_caja
             SET estado = 0
             WHERE idmovimiento = :id AND idcaja = :idcaja AND estado = 1",
            array(':id' => (int) $id, ':idcaja' => (int) $idcaja)
        );
        if (!self::sentenciaOk($result)) {
            return array('error' => 'CAJA_MOV_ERROR', 'msg' => 'No se pudo quitar el movimiento.');
        }
        return array('error' => '00000', 'msg' => 'Movimiento eliminado.');
    }

    /**
     * Completa la referencia de una factura cobrada por SINPE que quedó
     * registrada como pendiente.
     */
    public static function actualizarReferenciaSinpe($fac, $referencia)
    {
        $fac = (int) $fac;
        $referencia = trim((string) $referencia);
        if ($fac <= 0 || $referencia === '' || strlen($referencia) > 80) {
            return array('error' => 'SINPE_DATOS', 'msg' => 'Número de factura o referencia inválidos.');
        }
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            $factura = $con->SQR_ONEROW_PARAMS(
                "SELECT consecutivo, sinpe, referencia_sinpe
                 FROM facturas WHERE consecutivo = :fac LIMIT 1 FOR UPDATE",
                array(':fac' => $fac)
            );
            if ((int) ($factura['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('La factura no existe.');
            }
            if ((int) $factura['data']['sinpe'] !== 1) {
                throw new \RuntimeException('La factura no fue pagada por SINPE.');
            }
            $actual = trim((string) ($factura['data']['referencia_sinpe'] ?? ''));
            if ($actual !== '' && $actual !== '0' && strtoupper($actual) !== 'PENDIENTE') {
                throw new \RuntimeException('Esta factura ya tiene una referencia registrada.');
            }
            $update = $con->SQ(
                "UPDATE facturas SET referencia_sinpe = :referencia WHERE consecutivo = :fac",
                array(':referencia' => $referencia, ':fac' => $fac)
            );
            if (!self::sentenciaOk($update)) {
                throw new \RuntimeException('No se pudo guardar la referencia de la factura.');
            }
            // Si el SINPE fue un abono de apartado, actualizar también sus recibos
            // que estén pendientes o vacíos.
            $con->SQ(
                "UPDATE recibos SET referencia_sinpe = :referencia
                 WHERE idfactura = :fac AND sinpe = 1
                   AND (referencia_sinpe IS NULL OR TRIM(referencia_sinpe) IN ('', '0', 'PENDIENTE', 'pendiente'))",
                array(':referencia' => $referencia, ':fac' => $fac)
            );
            if ($txStarted) {
                $con->commit();
            }
            return array('error' => '00000', 'fac' => $fac, 'msg' => 'Referencia SINPE actualizada.');
        } catch (\Throwable $e) {
            if ($txStarted) {
                $con->rollBack();
            }
            return array('error' => 'SINPE_ERROR', 'msg' => $e->getMessage());
        }
    }

    public static function cancelarFacturaPendiente($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array('error' => 'FAC_CANCEL_INVALIDO', 'msg' => 'Factura inválida.');
        }
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            $factura = $con->SQR_ONEROW_PARAMS(
                "SELECT consecutivo, tipo, estado FROM facturas
                 WHERE consecutivo = :id AND estado = 0 AND tipo IN (2, 3)
                 LIMIT 1 FOR UPDATE",
                array(':id' => $id)
            );
            if ((int) ($factura['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('La factura no está pendiente o no se puede cancelar.');
            }
            if ((int) $factura['data']['tipo'] === 3) {
                $abonos = $con->SQR_ONEROW_PARAMS(
                    "SELECT COUNT(*) total FROM recibos WHERE idfactura = :id",
                    array(':id' => $id)
                );
                if ((int) ($abonos['data']['total'] ?? 0) > 0) {
                    throw new \RuntimeException('El apartado tiene abonos. Gestioná la devolución del saldo antes de cancelarlo.');
                }
            }

            $detalles = $con->SQND_PARAMS(
                "SELECT idproducto, cantidad FROM detalle_factura WHERE idfactura = :id",
                array(':id' => $id)
            );
            if (empty($detalles['data'])) {
                throw new \RuntimeException('La factura no tiene productos para devolver al stock.');
            }
            foreach ($detalles['data'] as $detalle) {
                $idproducto = (int) $detalle['idproducto'];
                $cantidad = (int) $detalle['cantidad'];
                $devolucionStock = $con->SQ(
                    "UPDATE producto SET stock = stock + :cantidad WHERE idproducto = :id",
                    array(':cantidad' => $cantidad, ':id' => $idproducto)
                );
                if (!self::sentenciaOk($devolucionStock)) {
                    throw new \RuntimeException('No se pudo devolver el stock del producto ' . $idproducto . '.');
                }
            }

            $cambioEstado = $con->SQ(
                "UPDATE facturas SET estado = 2 WHERE consecutivo = :id AND estado = 0",
                array(':id' => $id)
            );
            if (!self::sentenciaOk($cambioEstado)) {
                throw new \RuntimeException('No se pudo marcar la factura como cancelada.');
            }

            if ($txStarted) {
                $con->commit();
            }
            return array('error' => '00000', 'fac' => $id, 'msg' => 'Factura cancelada y stock devuelto.');
        } catch (\Throwable $e) {
            if ($txStarted) {
                $con->rollBack();
            }
            return array('error' => 'FAC_CANCEL_ERROR', 'msg' => $e->getMessage());
        }
    }
    public static function setAbrirCaja($data)
    {
        $con = new conexion();
        $data = $con->SQ("INSERT INTO cajas (idusuario_openbox, idvendedor, caja_base, fecha_init, estado) VALUES (:id, :userId, :monto,:fecha_init, 0)", $data);
        return $data;
    }

    public static function abrirCajaEstado($data)
    {
        $con = new conexion();
        return $con->SQ(
            "UPDATE cajas
             SET estado = 1,
                 fecha_apertura = COALESCE(fecha_apertura, NOW())
             WHERE idcaja = :idcaja AND estado = 0",
            $data
        );
    }
    public static function obtenerEstadoCajaEstadoPagos2($data)
    {
        $con = new conexion();
        $data1 = $con->SRQ("SELECT (SUM(r.monto_efectivo)+IF((SELECT SUM(monto_efectivo) FROM recibos WHERE idcaja =:idcaja)>0,(SELECT SUM(monto_efectivo) FROM recibos WHERE idcaja =:idcaja),0)) AS total_efectivo,
        (SUM(r.monto_tarjeta)+IF((SELECT SUM(monto_tarjeta) FROM recibos WHERE idcaja =:idcaja)>0,(SELECT SUM(monto_tarjeta) FROM recibos WHERE idcaja =:idcaja),0)) AS total_tarjeta,
        (SUM(r.monto_transferencia) + IF((SELECT SUM(monto_transferencia) FROM recibos WHERE idcaja =:idcaja)>0,(SELECT SUM(monto_transferencia) FROM recibos WHERE idcaja =:idcaja),0)) AS total_transferencia
        FROM facturas AS r WHERE idcaja =:idcaja GROUP BY idcaja", $data);
        return $data1;
    }
    public static function obtenerEstadoCajaEstadoPagos($data)
    {
        $con = new conexion();

        $total_facturas="(SELECT SUM(total) FROM facturas WHERE idcaja =:idcaja AND estado <> 2)  AS total_facturas";
        $total_recibos="(SELECT SUM(abono) FROM recibos WHERE idcaja = :idcaja AND idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)) AS total_recibos";
        $recibos_monto_efectivo="(SELECT SUM(monto_efectivo) FROM recibos WHERE idcaja = :idcaja AND idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)) AS recibos_monto_efectivo";
        $recibos_monto_tarjeta="(SELECT SUM(monto_tarjeta) FROM recibos WHERE idcaja = :idcaja AND idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)) AS recibos_monto_tarjeta";
        $recibos_monto_transferencia="(SELECT SUM(monto_transferencia) FROM recibos WHERE idcaja = :idcaja AND idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)) AS recibos_monto_transferencia";
        $recibos_monto_sinpe="(SELECT SUM(monto_sinpe) FROM recibos WHERE idcaja = :idcaja AND idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)) AS recibos_monto_sinpe";
        $recibos_multipago_total="(SELECT SUM(multipago_total) FROM recibos WHERE idcaja = :idcaja AND idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)) AS recibos_multipago_total";
        $facturas_monto_efectivo="(SELECT SUM(monto_efectivo) FROM facturas WHERE idcaja = :idcaja AND tipo <> 3) AS facturas_monto_efectivo";
        $facturas_monto_transferencia="(SELECT SUM(monto_transferencia) FROM facturas WHERE idcaja = :idcaja AND tipo <> 3) AS facturas_monto_transferencia";
        $facturas_monto_sinpe="(SELECT SUM(monto_sinpe) FROM facturas WHERE idcaja = :idcaja AND tipo <> 3) AS facturas_monto_sinpe";
        $facturas_multipago_total="(SELECT SUM(multipago_total) FROM facturas WHERE idcaja = :idcaja AND tipo <> 3) AS facturas_multipago_total";
        $facturas_monto_tarjeta="(SELECT SUM(monto_tarjeta) FROM facturas WHERE idcaja = :idcaja AND tipo <> 3) AS facturas_monto_tarjeta";



        $totales = $con->SRQ("SELECT $total_facturas, $total_recibos, $recibos_monto_efectivo, $recibos_monto_tarjeta, $recibos_monto_transferencia, $recibos_monto_sinpe, $recibos_multipago_total, $facturas_monto_efectivo, $facturas_monto_transferencia, $facturas_monto_sinpe, $facturas_multipago_total, $facturas_monto_tarjeta", $data);

        $recibos_monto_efectivo = $totales['data']['recibos_monto_efectivo'];
        $recibos_monto_tarjeta = $totales['data']['recibos_monto_tarjeta'];
        $recibos_monto_transferencia = $totales['data']['recibos_monto_transferencia'];
        $recibos_monto_sinpe = $totales['data']['recibos_monto_sinpe'];
        $recibos_multipago_total = $totales['data']['recibos_multipago_total'];
        $facturas_monto_transferencia = $totales['data']['facturas_monto_transferencia'];
        $facturas_monto_sinpe = $totales['data']['facturas_monto_sinpe'];
        $facturas_monto_efectivo = $totales['data']['facturas_monto_efectivo'];
        $facturas_monto_tarjeta = $totales['data']['facturas_monto_tarjeta'];
        $facturas_multipago_total = $totales['data']['facturas_multipago_total'];
        $totalEfectivo = (float)($recibos_monto_efectivo + $facturas_monto_efectivo);
        $totalTarjeta = (float)($recibos_monto_tarjeta + $facturas_monto_tarjeta + $facturas_multipago_total + $recibos_multipago_total);
        $totalTransferencia = (float)($recibos_monto_transferencia + $facturas_monto_transferencia);
        $totalSinpe = (float)($recibos_monto_sinpe + $facturas_monto_sinpe);
        $totales['efectivo'] = $totalEfectivo;
        $totales['tarjeta'] = $totalTarjeta;
        $totales['transferencia'] = $totalTransferencia;
        $totales['sinpe'] = $totalSinpe;
        $totales['total_general'] = (float)($totalEfectivo + $totalTarjeta + $totalTransferencia + $totalSinpe);
        return $totales;
    }
    public static function getCajas()
    {
        $con = new conexion();
        $data = $con->SQND("SELECT c.*,u.nombre, u2.nombre AS nombre_vendedor 
        FROM  cajas AS c 
        INNER JOIN usuario AS u 
        ON u.idusuario = c.idusuario_openbox 
        INNER JOIN usuario AS u2 
        ON u2.idusuario = c.idvendedor WHERE c.estado NOT IN (3, 4)");
        return $data;
    }

    public static function getCajaPendiente($id)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS(
            "SELECT idcaja, idusuario_openbox, idvendedor, caja_base, fecha_init, fecha_apertura, fecha_cierre, estado
             FROM cajas WHERE idcaja = :id AND estado = 0",
            array(':id' => (int) $id)
        );
    }

    /**
     * Cancela una caja que todavía estaba pendiente de apertura.
     * No se elimina físicamente: queda con estado 4 y fuera de la UI.
     */
    public static function cancelarCajaPendiente($id)
    {
        $con = new conexion();
        return $con->SQ(
            "UPDATE cajas SET estado = 4 WHERE idcaja = :id AND estado = 0",
            array(':id' => (int) $id)
        );
    }
    public static function getCajasIDUpdate()
    {
        $con = new conexion();
        $data = $con->SQND("SELECT c.idcaja FROM cajas c WHERE c.estado = 1");
        return $data;
    }
    public static function updateCajasTotal($id, $total)
    {
        $con = new conexion();
        $data = $con->SQ(
            "UPDATE cajas SET total_facturado = :total WHERE idcaja = :id AND estado = 1",
            array(':total' => (float) $total, ':id' => (int) $id)
        );
        return $data;
    }
    public static function getLastMonthCajas()
    {
        return self::getCajasByRange(date('Y-m-d', strtotime('-1 month')), date('Y-m-d'));
    }

    /**
     * Historial de cajas cerradas en un rango de fechas (inclusive).
     */
    /**
     * Consulta de cuenta: clientes, facturas, abonos y saldos.
     */
    public static function buscarClientesConsulta($busqueda, $limite = 12)
    {
        $con = new conexion();
        $busqueda = trim((string) $busqueda);
        if ($busqueda === '') return array();
        $q = '%' . $busqueda . '%';
        $res = $con->SQND_PARAMS(
            "SELECT idcliente, nombre, cedula, telefono, email
             FROM cliente
             WHERE estado = 1
               AND (nombre LIKE :q OR cedula LIKE :q OR telefono LIKE :q OR email LIKE :q)
             ORDER BY CASE WHEN cedula = :exacto THEN 0 WHEN nombre = :exactoNombre THEN 0 ELSE 1 END, nombre ASC
             LIMIT " . (int) max(1, min(30, $limite)),
            array(':q' => $q, ':exacto' => $busqueda, ':exactoNombre' => $busqueda)
        );
        return $res['data'] ?? array();
    }

    public static function buscarFacturaConsulta($fac)
    {
        $con = new conexion();
        $res = $con->SQR_ONEROW_PARAMS(
            "SELECT f.consecutivo, f.idcliente, c.nombre AS cliente, c.cedula, c.telefono, c.email
             FROM facturas f
             INNER JOIN cliente c ON c.idcliente = f.idcliente
             WHERE f.consecutivo = :fac LIMIT 1",
            array(':fac' => (int) $fac)
        );
        return ($res['rows'] ?? 0) > 0 ? $res['data'] : null;
    }

    public static function getCuentaClienteConsulta($idcliente, $facDestacada = 0)
    {
        $con = new conexion();
        $idcliente = (int) $idcliente;
        $clienteRes = $con->SQR_ONEROW_PARAMS(
            "SELECT idcliente, nombre, cedula, telefono, email, direccion
             FROM cliente WHERE idcliente = :id LIMIT 1",
            array(':id' => $idcliente)
        );
        if ((int) ($clienteRes['rows'] ?? 0) !== 1) return null;
        $cliente = $clienteRes['data'];
        $facturasRes = $con->SQND_PARAMS(
            "SELECT f.consecutivo, f.fecha, f.tipo, f.estado, f.total,
                    COALESCE(SUM(r.abono), 0) AS abonado,
                    (f.total - COALESCE(SUM(r.abono), 0)) AS saldo
             FROM facturas f
             LEFT JOIN recibos r ON r.idfactura = f.consecutivo
             WHERE f.idcliente = :id
               AND f.estado <> 2
             GROUP BY f.consecutivo
             ORDER BY f.consecutivo DESC
             LIMIT 80",
            array(':id' => $idcliente)
        );
        $facturas = $facturasRes['data'] ?? array();
        $ids = array();
        foreach ($facturas as $f) $ids[] = (int) $f['consecutivo'];
        $recibosPorFac = array();
        if ($ids) {
            $recibos = $con->SQND_PARAMS(
                "SELECT r.idfactura, r.abono, DATE_FORMAT(r.fecha, '%d-%m-%Y %h:%i %p') AS fecha_format,
                        r.efectivo, r.tarjeta, r.transferencia, r.sinpe,
                        r.monto_efectivo, r.monto_tarjeta, r.monto_transferencia, r.monto_sinpe,
                        r.referencia_sinpe, r.referencia_transferencia, r.banco_transferencia,
                        COALESCE(u.nombre, u.usuario, 'Sistema') AS usuario
                 FROM recibos r
                 LEFT JOIN usuario u ON u.idusuario = r.idusuario
                 WHERE r.idfactura IN (" . implode(',', array_map('intval', $ids)) . ")
                 ORDER BY r.idrecibo ASC",
                array()
            );
            foreach (($recibos['data'] ?? array()) as $r) {
                $recibosPorFac[(int) $r['idfactura']][] = $r;
            }
        }
        foreach ($facturas as &$f) {
            $f['recibos'] = $recibosPorFac[(int) $f['consecutivo']] ?? array();
            $f['destacada'] = $facDestacada > 0 && (int) $f['consecutivo'] === (int) $facDestacada;
        }
        unset($f);
        $devolucionesRes = $con->SQND_PARAMS(
            "SELECT d.idDevolucion, d.fac, d.fechaDevolucion, d.fechaMaxReclamo, d.total, d.Saldo
             FROM devoluciones d
             INNER JOIN facturas f ON f.consecutivo = d.fac
             WHERE f.idcliente = :id AND d.Saldo > 0
             ORDER BY d.fechaMaxReclamo ASC",
            array(':id' => $idcliente)
        );
        $totalFacturado = 0.0;
        $totalAbonado = 0.0;
        $saldoPendiente = 0.0;
        foreach ($facturas as $f) {
            $totalFacturado += (float) $f['total'];
            $totalAbonado += (float) $f['abonado'];
            $saldoPendiente += max(0, (float) $f['saldo']);
        }
        return array(
            'cliente' => $cliente,
            'facturas' => $facturas,
            'devoluciones' => $devolucionesRes['data'] ?? array(),
            'resumen' => array(
                'facturas' => count($facturas),
                'total' => $totalFacturado,
                'abonado' => $totalAbonado,
                'saldo' => $saldoPendiente,
            ),
        );
    }

    /**
     * Saldos a favor (devoluciones con saldo pendiente), con búsqueda por
     * cliente/cédula/factura y filtro por vigencia.
     */
    public static function getSaldosFavorPaginado($hoy, $busqueda = '', $estado = 'todos', $limite = 20, $offset = 0)
    {
        $con = new conexion();
        $where = array("d.Saldo > 0");
        $params = array();
        if ($estado === 'vigentes') {
            $where[] = "d.fechaMaxReclamo >= :hoy";
            $params[':hoy'] = $hoy;
        } elseif ($estado === 'vencidos') {
            $where[] = "d.fechaMaxReclamo < :hoy";
            $params[':hoy'] = $hoy;
        }
        $busqueda = trim((string) $busqueda);
        if ($busqueda !== '') {
            $where[] = "(c.nombre LIKE :q OR c.cedula LIKE :q OR c.telefono LIKE :q OR c.email LIKE :q OR CAST(d.fac AS CHAR) LIKE :q)";
            $params[':q'] = '%' . $busqueda . '%';
        }
        $whereSql = implode(' AND ', $where);
        $from = "FROM devoluciones d
                 INNER JOIN facturas f ON f.consecutivo = d.fac
                 LEFT JOIN cliente c ON c.idcliente = f.idcliente";
        $totalRes = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) AS total $from WHERE $whereSql", $params);
        $total = (int) ($totalRes['data']['total'] ?? 0);

        $limite = max(1, min(100, (int) $limite));
        $offset = max(0, (int) $offset);
        $paramsOrden = $params;
        $paramsOrden[':hoyOrden'] = $hoy;
        $paramsOrden[':hoyDif'] = $hoy;
        $rows = $con->SQND_PARAMS(
            "SELECT d.fac, d.fechaDevolucion, d.fechaMaxReclamo, d.total, d.Saldo,
                    f.idcliente, COALESCE(NULLIF(c.nombre, ''), 'Cliente sin nombre') AS nombre,
                    c.cedula, c.telefono, c.email,
                    DATEDIFF(d.fechaMaxReclamo, :hoyDif) AS dias_restantes
             $from
             WHERE $whereSql
             ORDER BY (d.fechaMaxReclamo < :hoyOrden) ASC, d.fechaMaxReclamo ASC, d.Saldo DESC
             LIMIT $limite OFFSET $offset",
            $paramsOrden
        );
        return array('data' => $rows['data'] ?? array(), 'total' => $total);
    }

    /**
     * Últimas facturas de un cliente junto con sus devoluciones vigentes.
     * Se usa en Cambio o devoluciones para mostrar el contexto del cliente y
     * dejar elegir una factura que realmente tenga saldo disponible.
     */
    public static function getFacturasSaldoCliente($idcliente, $limite = 12)
    {
        $con = new conexion();
        $limite = max(1, min(30, (int) $limite));
        $facturas = $con->SQND_PARAMS(
            "SELECT f.consecutivo, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') AS fecha,
                    f.fecha AS fecha_base, f.total, f.tipo, f.estado,
                    COALESCE(SUM(r.abono), 0) AS abonado
             FROM facturas f
             LEFT JOIN recibos r ON r.idfactura = f.consecutivo
             WHERE f.idcliente = :idcliente
             GROUP BY f.consecutivo
             ORDER BY f.consecutivo DESC
             LIMIT $limite",
            array(':idcliente' => (int) $idcliente)
        );
        $hoy = (new \DateTime('now', new \DateTimeZone('America/Costa_Rica')))->format('Y-m-d');
        $devoluciones = $con->SQND_PARAMS(
            "SELECT d.fac, d.Saldo, d.fechaMaxReclamo
             FROM devoluciones d
             INNER JOIN facturas f ON f.consecutivo = d.fac
             WHERE f.idcliente = :idcliente
               AND d.Saldo > 0
               AND d.fechaMaxReclamo >= :hoy",
            array(':idcliente' => (int) $idcliente, ':hoy' => $hoy)
        );
        $porFactura = array();
        foreach (($devoluciones['data'] ?? array()) as $dev) {
            $porFactura[(int) $dev['fac']] = $dev;
        }
        $filas = array();
        $vistas = array();
        foreach (($facturas['data'] ?? array()) as $factura) {
            $fac = (int) $factura['consecutivo'];
            $factura['saldo_favor'] = isset($porFactura[$fac]) ? (float) $porFactura[$fac]['Saldo'] : 0;
            $factura['fecha_max_reclamo'] = $porFactura[$fac]['fechaMaxReclamo'] ?? null;
            $filas[] = $factura;
            $vistas[$fac] = true;
        }
        // Un saldo puede estar en una factura más vieja que las últimas 12.
        // Se incorpora igual para que siempre se pueda aplicar.
        foreach ($porFactura as $fac => $dev) {
            if (isset($vistas[$fac])) continue;
            $extra = $con->SQR_ONEROW_PARAMS(
                "SELECT f.consecutivo, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') AS fecha,
                        f.fecha AS fecha_base, f.total, f.tipo, f.estado,
                        COALESCE(SUM(r.abono), 0) AS abonado
                 FROM facturas f
                 LEFT JOIN recibos r ON r.idfactura = f.consecutivo
                 WHERE f.consecutivo = :fac
                 GROUP BY f.consecutivo LIMIT 1",
                array(':fac' => (int) $fac)
            );
            if ((int) ($extra['rows'] ?? 0) === 1) {
                $factura = $extra['data'];
                $factura['saldo_favor'] = (float) $dev['Saldo'];
                $factura['fecha_max_reclamo'] = $dev['fechaMaxReclamo'];
                array_unshift($filas, $factura);
            }
        }
        return array('facturas' => $filas, 'hoy' => $hoy);
    }

    public static function getSaldosFavorStats($hoy)
    {
        $con = new conexion();
        $res = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(*) AS saldos,
                    COUNT(DISTINCT f.idcliente) AS clientes,
                    COALESCE(SUM(d.Saldo), 0) AS total,
                    SUM(CASE WHEN d.fechaMaxReclamo >= :hoy THEN 1 ELSE 0 END) AS vigentes,
                    SUM(CASE WHEN d.fechaMaxReclamo >= :hoy THEN d.Saldo ELSE 0 END) AS monto_vigente,
                    SUM(CASE WHEN d.fechaMaxReclamo < :hoy THEN 1 ELSE 0 END) AS vencidos
             FROM devoluciones d
             INNER JOIN facturas f ON f.consecutivo = d.fac
             WHERE d.Saldo > 0",
            array(':hoy' => $hoy)
        );
        $fila = $res['data'] ?? array();
        return array(
            'saldos' => (int) ($fila['saldos'] ?? 0),
            'clientes' => (int) ($fila['clientes'] ?? 0),
            'total' => (float) ($fila['total'] ?? 0),
            'vigentes' => (int) ($fila['vigentes'] ?? 0),
            'monto_vigente' => (float) ($fila['monto_vigente'] ?? 0),
            'vencidos' => (int) ($fila['vencidos'] ?? 0),
        );
    }

    public static function getCajasByRange($start, $end, $usuarioId = 0, $limit = 0, $offset = 0)
    {
        $con = new conexion();
        $filtro = " FROM cajas c
                INNER JOIN usuario u ON c.idusuario_openbox = u.idusuario
                LEFT JOIN (
                    SELECT idcaja,
                           SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE -monto END) AS neto,
                           GROUP_CONCAT(CONCAT(categoria, ': ', FORMAT(monto, 2)) ORDER BY idmovimiento SEPARATOR ' | ') AS detalle
                    FROM movimientos_caja
                    WHERE estado = 1
                    GROUP BY idcaja
                ) m ON m.idcaja = c.idcaja
                WHERE c.fecha_init BETWEEN :start AND :end
                  AND c.estado = 3";
        $parametros = array(':start' => $start, ':end' => $end);
        if ((int) $usuarioId > 0) {
            $filtro .= " AND c.idusuario_openbox = :usuario";
            $parametros[':usuario'] = (int) $usuarioId;
        }
        $total = null;
        if ((int) $limit > 0) {
            $cuenta = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) total" . $filtro, $parametros);
            $total = (int) ($cuenta['data']['total'] ?? 0);
        }
        $sql = "SELECT c.idcaja, u.nombre, c.caja_base, c.efectivo, c.tarjetas,
                       c.transferencias, c.sinpes, c.total_facturado, c.diferencia, c.comentario,
                       c.motivo_diferencia, c.fecha_init, c.fecha_apertura, c.fecha_cierre, c.estado,
                       COALESCE(m.neto, 0) AS movimientos_neto, m.detalle AS movimientos_detalle,
                       (SELECT COALESCE(SUM(f.monto_efectivo + f.monto_tarjeta + COALESCE(f.multipago_total, 0) + f.monto_transferencia + f.monto_sinpe), 0)
                        FROM facturas f WHERE f.idcaja = c.idcaja AND f.estado <> 2) AS pagos_facturas_actuales,
                       (SELECT COALESCE(SUM(r.monto_efectivo + r.monto_tarjeta + COALESCE(r.multipago_total, 0) + r.monto_transferencia + r.monto_sinpe), 0)
                        FROM recibos r WHERE r.idcaja = c.idcaja
                          AND r.idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)) AS pagos_recibos_actuales" . $filtro . " ORDER BY c.idcaja DESC";
        if ((int) $limit > 0) {
            $limit = (int) $limit;
            $offset = max(0, (int) $offset);
            $sql .= " LIMIT $limit OFFSET $offset";
        }
        $resultado = $con->SQND_PARAMS($sql, $parametros);
        if ($total !== null) {
            $resultado['total'] = $total;
        }
        return $resultado;
    }
    public static function reemplazarMovimientosCierre($con, $idCaja, $movimientos)
    {
        // Los movimientos del modal son un borrador: al confirmar el cierre
        // reemplazan cualquier movimiento previo que haya quedado en la caja.
        $con->SQ(
            "UPDATE movimientos_caja SET estado = 0 WHERE idcaja = :idcaja AND estado = 1",
            array(':idcaja' => (int) $idCaja)
        );
        foreach ($movimientos as $mov) {
            $insert = $con->SQ(
                "INSERT INTO movimientos_caja
                    (idcaja, tipo, categoria, monto, referencia, comentario, idusuario, estado)
                 VALUES (:idcaja, :tipo, :categoria, :monto, :referencia, :comentario, :idusuario, 1)",
                array(
                    ':idcaja' => (int) $idCaja,
                    ':tipo' => $mov['tipo'],
                    ':categoria' => $mov['categoria'],
                    ':monto' => $mov['monto'],
                    ':referencia' => $mov['referencia'],
                    ':comentario' => $mov['comentario'] ?? '',
                    ':idusuario' => (int) ($_SESSION['id'] ?? 0),
                )
            );
            if (!self::sentenciaOk($insert)) {
                throw new \RuntimeException('No se pudo guardar un movimiento de caja.');
            }
        }
    }

    public static function cerrarCajafinal($datos, $con = null)
    {
        $con = $con ?: new conexion();
        $data = $con->SQ("UPDATE cajas SET total_facturado = :total_facturado, efectivo=:efectivo, tarjetas=:tarjeta, transferencias=:transferencia, sinpes=:sinpe, diferencia =:diferencia, comentario =:comentario, motivo_diferencia =:motivo, fecha_cierre = NOW(), estado =3 WHERE idcaja=:id ", $datos);
        return $data;
    }
    public static function cajaAsignada($datos)
    {
        $con = new conexion();
        $data = $con->SRQ("SELECT * from cajas AS c WHERE c.idvendedor = :id AND c.fecha_init =:fecha  AND c.estado = 1", $datos);
        return $data;
    }

    /**
     * Verifica que una caja siga abierta y pertenezca al usuario antes de
     * aceptar una factura. El booleano de sesión puede quedar viejo si la
     * caja se cierra en otra pestaña o si se llama el endpoint directamente.
     */
    public static function cajaAbiertaUsuarioFecha($idusuario, $fecha)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS(
            "SELECT idcaja FROM cajas
             WHERE idvendedor = :idusuario
               AND DATE(fecha_init) = :fecha
               AND estado IN (0, 1)
             LIMIT 1",
            array(':idusuario' => (int) $idusuario, ':fecha' => (string) $fecha)
        );
    }

    public static function cajaAbiertaUsuario($idcaja, $idusuario, $fecha = null, $forUpdate = false)
    {
        $con = new conexion();
        $fecha = $fecha ?: date('Y-m-d');
        $sql = "SELECT idcaja, idvendedor, caja_base
             FROM cajas
             WHERE idcaja = :idcaja
               AND idvendedor = :idusuario
               AND estado = 1
               AND DATE(fecha_init) = :fecha
             LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        return $con->SQR_ONEROW_PARAMS(
            $sql,
            array(
                ':idcaja' => (int) $idcaja,
                ':idusuario' => (int) $idusuario,
                ':fecha' => $fecha
            )
        );
    }
    public static function getApartadosHasClient($cliente)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "SELECT DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') as fecha,
                    DATE_FORMAT(DATE_ADD(f.fecha, INTERVAL " . self::diasApartado() . " DAY),'%d-%m-%Y') AS fecha_final,
                    f.consecutivo, f.total, f.idcliente, f.idusuario,
                    COALESCE(SUM(r.abono), 0) AS abonado
             FROM facturas AS f
             INNER JOIN recibos AS r ON r.idfactura = f.consecutivo
             WHERE f.idcliente = :cliente AND f.tipo = 3 AND f.estado = 0
             GROUP BY r.idfactura",
            array(':cliente' => (int) $cliente)
        );
    }
    public static function getSaldoPendienteFactura($fac)
    {
        $con = new conexion();
        // En un apartado (tipo 3) los pagos viven en recibos. Los montos de
        // la factura son el reflejo del primer abono: contarlos otra vez
        // hacia abajo el saldo y bloqueaba abonos que sí correspondian.
        // El envio (tipo 2) si cobra con los montos de la factura.
        $res = $con->SQR_ONEROW_PARAMS(
            "SELECT f.consecutivo, f.total, f.tipo, f.estado,
                    COALESCE((SELECT SUM(r.abono) FROM recibos r WHERE r.idfactura = f.consecutivo), 0) AS abonado,
                    CASE
                        WHEN f.tipo = 3 THEN
                            f.total - COALESCE((SELECT SUM(r.abono) FROM recibos r WHERE r.idfactura = f.consecutivo), 0)
                        ELSE
                            f.total - (f.monto_efectivo + f.monto_tarjeta + f.monto_transferencia + f.monto_sinpe + COALESCE(f.multipago_total, 0)
                             + COALESCE((SELECT SUM(r.abono) FROM recibos r WHERE r.idfactura = f.consecutivo), 0))
                    END AS saldo
             FROM facturas f
             WHERE f.consecutivo = :fac AND f.tipo IN (2, 3) AND f.estado = 0
             LIMIT 1",
            array(':fac' => (int) $fac)
        );
        return $res;
    }

    public static function getApartadoSaldoHasClientByFac($idfactura)
    {
        $con = new conexion();
        $query = "SELECT DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') as fecha,
                        DATE_FORMAT(DATE_ADD(f.fecha, INTERVAL " . self::diasApartado() . " DAY),'%d-%m-%Y') AS fecha_final,
                        f.consecutivo,
                        f.total,
                        f.idcliente,
                        f.idusuario,
                        COALESCE(SUM(r.abono), 0) AS abonado,
                        FORMAT(f.total - COALESCE(SUM(r.abono), 0), 2) AS saldo
                 FROM facturas AS f
                 INNER JOIN recibos AS r
                 ON r.idfactura = f.consecutivo
                 WHERE f.consecutivo = :idfactura
                   AND f.tipo = 3
                   AND f.estado = 0
                 GROUP BY r.idfactura";
        return $con->SQND_PARAMS($query, array(':idfactura' => (int) $idfactura));
    }
    public static function getProductsFromApartado($fac)
    {
        $con = new conexion();
        return $con->SQND_PARAMS(
            "SELECT d.*, p.descripcion_short
             FROM detalle_factura AS d
             INNER JOIN producto AS p ON d.idproducto = p.idproducto
             WHERE d.idfactura = :fac",
            array(':fac' => (int) $fac)
        );
    }
    public static function setAbono($fac)
    {
        return self::getProductsFromApartado($fac);
    }

    /**
     * Facturas pendientes paginadas.
     * Se conserva getPendingFac() para flujos existentes.
     */
    private static function expresionPagoPendiente($alias = 'f')
    {
        // Los campos efectivo/tarjeta/... son indicadores (0/1). El monto real
        // vive en monto_efectivo, monto_tarjeta, etc.
        return "(" . $alias . ".monto_efectivo + " . $alias . ".monto_tarjeta + " . $alias . ".monto_transferencia + " . $alias . ".monto_sinpe + COALESCE(" . $alias . ".multipago_total, 0) + COALESCE(rr.abono, 0))";
    }

    public static function getPendientesEstadisticas()
    {
        $con = new conexion();
        $pago = self::expresionPagoPendiente('f');
        $res = $con->SQR_ONEROW(
            "SELECT
                SUM(CASE WHEN f.inconcluso = 0 AND f.tipo = 2 AND $pago >= f.total - 0.005 THEN 1 ELSE 0 END) AS envios_listos,
                SUM(CASE WHEN f.inconcluso = 0 AND f.tipo = 2 AND $pago < f.total - 0.005 THEN 1 ELSE 0 END) AS envios_sin_pago,
                SUM(CASE WHEN f.inconcluso = 0 AND f.tipo = 3 THEN 1 ELSE 0 END) AS apartados,
                SUM(CASE WHEN f.inconcluso = 0 AND f.tipo IN (2, 3) AND $pago < f.total - 0.005 THEN f.total - $pago ELSE 0 END) AS monto_por_cobrar,
                SUM(CASE WHEN f.inconcluso = 0 THEN 1 ELSE 0 END) AS activos,
                SUM(CASE WHEN f.inconcluso = 1 THEN 1 ELSE 0 END) AS inconclusos,
                MIN(CASE WHEN f.inconcluso = 0 THEN f.fecha ELSE NULL END) AS fecha_mas_antigua
             FROM facturas f
             LEFT JOIN (SELECT idfactura, SUM(abono) AS abono FROM recibos GROUP BY idfactura) rr
                    ON rr.idfactura = f.consecutivo
             WHERE f.estado = 0 AND f.tipo IN (2, 3)"
        );
        $fila = $res['data'] ?? array();
        return array(
            'envios_listos' => (int) ($fila['envios_listos'] ?? 0),
            'envios_sin_pago' => (int) ($fila['envios_sin_pago'] ?? 0),
            'apartados' => (int) ($fila['apartados'] ?? 0),
            'monto_listo' => 0,
            'monto_por_cobrar' => (float) ($fila['monto_por_cobrar'] ?? 0),
            'fecha_mas_antigua' => $fila['fecha_mas_antigua'] ?? null,
            'activos' => (int) ($fila['activos'] ?? 0),
            'inconclusos' => (int) ($fila['inconclusos'] ?? 0),
        );
    }

    public static function getPendingFacPaginado($busqueda = '', $tipo = 0, $limit = 20, $offset = 0, $estado = 'todos', $vista = 'activos')
    {
        $con = new conexion();
        $where = " FROM facturas f
                   INNER JOIN cliente c ON c.idcliente = f.idcliente
                   LEFT JOIN (SELECT idfactura, SUM(abono) AS abono FROM recibos GROUP BY idfactura) rr
                          ON rr.idfactura = f.consecutivo
                   WHERE f.estado = 0 AND f.tipo IN (2, 3)";
        $params = array();
        if ($vista === 'inconclusos') {
            $where .= " AND f.inconcluso = 1";
        } elseif ($vista === 'activos') {
            $where .= " AND f.inconcluso = 0";
        }
        $tipo = (int) $tipo;
        if (in_array($tipo, array(2, 3), true)) {
            $where .= " AND f.tipo = :tipo";
            $params[':tipo'] = $tipo;
        }
        $pago = self::expresionPagoPendiente('f');
        if ($estado === 'envios_listos') {
            $where .= " AND f.tipo = 2 AND $pago >= f.total - 0.005";
        } elseif ($estado === 'envios_sin_pago') {
            $where .= " AND f.tipo = 2 AND $pago < f.total - 0.005";
        } elseif ($estado === 'apartados') {
            $where .= " AND f.tipo = 3";
        }
        $busqueda = trim((string) $busqueda);
        if ($busqueda !== '') {
            $where .= " AND (f.consecutivo LIKE :busqueda OR c.nombre LIKE :busqueda OR c.cedula LIKE :busqueda)";
            $params[':busqueda'] = '%' . $busqueda . '%';
        }
        $cuenta = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) total" . $where, $params);
        $total = (int) ($cuenta['data']['total'] ?? 0);
        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);
        $sql = "SELECT f.idfactura, f.consecutivo, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') AS fecha, f.fecha AS fecha_base,
                       f.tipo, c.nombre, c.cedula, f.total, f.estado AS fac_estado, f.inconcluso, f.inconcluso_el,
                       COALESCE((SELECT SUM(r.abono) FROM recibos r WHERE r.idfactura = f.consecutivo), 0) AS abonado,
                       $pago AS pagado,
                       (f.total - $pago) AS saldo
            " . $where . " ORDER BY f.fecha DESC, f.consecutivo DESC LIMIT $limit OFFSET $offset";
        $resultado = $con->SQND_PARAMS($sql, $params);
        return array('data' => $resultado['data'] ?? array(), 'total' => $total);
    }

    public static function getDatosEnvioFactura($fac)
    {
        $con = new conexion();
        $res = $con->SQR_ONEROW_PARAMS(
            "SELECT envio_persona, envio_telefono, envio_direccion, envio_referencia, envio_notas
             FROM facturas WHERE consecutivo = :fac LIMIT 1",
            array(':fac' => (int) $fac)
        );
        return (int) ($res['rows'] ?? 0) === 1 ? $res['data'] : null;
    }

    public static function getPendientesPanel($busqueda = '', $limit = 8, $offset = 0)
    {
        $con = new conexion();
        $pago = self::expresionPagoPendiente('f');
        $where = " FROM facturas f
                   INNER JOIN cliente c ON c.idcliente = f.idcliente
                   LEFT JOIN (SELECT idfactura, SUM(abono) AS abono FROM recibos GROUP BY idfactura) rr
                          ON rr.idfactura = f.consecutivo
                   WHERE f.estado = 0 AND f.tipo = 2 AND f.inconcluso = 0 AND f.enviado = 0";
        $params = array();
        $busqueda = trim((string) $busqueda);
        if ($busqueda !== '') {
            $where .= " AND (f.consecutivo LIKE :busqueda OR c.nombre LIKE :busqueda OR c.cedula LIKE :busqueda)";
            $params[':busqueda'] = '%' . $busqueda . '%';
        }
        $totalRes = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) AS total" . $where, $params);
        $total = (int) ($totalRes['data']['total'] ?? 0);
        $limit = max(1, min(30, (int) $limit));
        $offset = max(0, (int) $offset);
        $sql = "SELECT f.consecutivo, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') AS fecha,
                       c.nombre, c.cedula, f.total, f.enviado, $pago AS pagado,
                       (f.total - $pago) AS saldo
                " . $where . " ORDER BY f.fecha DESC, f.consecutivo DESC LIMIT $limit OFFSET $offset";
        $res = $con->SQND_PARAMS($sql, $params);
        return array('data' => $res['data'] ?? array(), 'total' => $total);
    }

    public static function marcarEnvioRealizado($fac)
    {
        $fac = (int) $fac;
        $con = new conexion();
        $existe = $con->SQR_ONEROW_PARAMS(
            "SELECT consecutivo FROM facturas
             WHERE consecutivo = :fac AND tipo = 2 AND estado = 0 AND enviado = 0 LIMIT 1",
            array(':fac' => $fac)
        );
        if ((int) ($existe['rows'] ?? 0) !== 1) {
            return array('error' => '00000', 'estado' => false, 'rows' => 0);
        }
        $res = $con->SQ(
            "UPDATE facturas SET enviado = 1, enviado_el = NOW()
             WHERE consecutivo = :fac AND tipo = 2 AND estado = 0 AND enviado = 0",
            array(':fac' => $fac)
        );
        if (!is_array($res) || ($res['error'] ?? '') !== '00000' || empty($res['estado'])) {
            return $res;
        }
        return array('error' => '00000', 'estado' => true, 'rows' => 1);
    }

    public static function marcarEntregaPendiente($fac)
    {
        $fac = (int) $fac;
        $con = new conexion();
        $pago = self::expresionPagoPendiente('f');
        $existe = $con->SQR_ONEROW_PARAMS(
            "SELECT f.consecutivo
             FROM facturas f
             LEFT JOIN (SELECT idfactura, SUM(abono) AS abono FROM recibos GROUP BY idfactura) rr
                    ON rr.idfactura = f.consecutivo
             WHERE f.consecutivo = :fac
               AND f.tipo = 2
               AND f.estado = 0
               AND $pago >= f.total - 0.005
             LIMIT 1",
            array(':fac' => $fac)
        );
        if ((int) ($existe['rows'] ?? 0) !== 1) {
            return array('error' => '00000', 'estado' => false, 'rows' => 0);
        }
        $res = $con->SQ(
            "UPDATE facturas
             SET estado = 1, inconcluso = 0, inconcluso_el = NULL
             WHERE consecutivo = :fac AND tipo = 2 AND estado = 0",
            array(':fac' => $fac)
        );
        if (!is_array($res) || ($res['error'] ?? '') !== '00000' || empty($res['estado'])) {
            return $res;
        }
        return array('error' => '00000', 'estado' => true, 'rows' => 1);
    }

    public static function reactivarPendienteInconcluso($fac)
    {
        $con = new conexion();
        return $con->SQ(
            "UPDATE facturas
             SET inconcluso = 0, inconcluso_el = NULL
             WHERE consecutivo = :fac AND estado = 0",
            array(':fac' => (int) $fac)
        );
    }

    /**
     * Historial de facturas paginado, respetando el alcance por rol.
     */
    public static function marcarFacturaProcesada($fac, $usuarioId = 0, $accion = null)
    {
        $fac = (int) $fac;
        if ($fac <= 0) return array('error' => true, 'msg' => 'Factura inválida.');
        $accion = in_array($accion, array('marcar', 'desmarcar'), true) ? $accion : null;
        $con = new conexion();
        $tx = $con->beginTransaction();
        try {
            $row = $con->SQR_ONEROW_PARAMS(
                "SELECT procesada FROM facturas WHERE consecutivo = :fac LIMIT 1 FOR UPDATE",
                array(':fac' => $fac)
            );
            if (empty($row['data'])) throw new \RuntimeException('La factura no existe.');
            $actual = (int) ($row['data']['procesada'] ?? 0) === 1;
            if ($accion === null) $accion = $actual ? 'desmarcar' : 'marcar';
            $nueva = $accion === 'marcar';
            $update = $con->SQ(
                "UPDATE facturas
                 SET procesada = :procesada,
                     procesada_el = :procesada_el,
                     procesada_por = :procesada_por
                 WHERE consecutivo = :fac",
                array(
                    ':procesada' => $nueva ? 1 : 0,
                    ':procesada_el' => $nueva ? date('Y-m-d H:i:s') : null,
                    ':procesada_por' => $nueva ? (int) $usuarioId : null,
                    ':fac' => $fac,
                )
            );
            $log = $con->SQ(
                "INSERT INTO facturas_procesadas_historial (idfactura, accion, fecha, idusuario)
                 VALUES (:fac, :accion, NOW(), :usuario)",
                array(':fac' => $fac, ':accion' => $nueva ? 'procesada' : 'desmarcada', ':usuario' => (int) $usuarioId)
            );
            $fecha = $con->SQR_ONEROW_PARAMS(
                "SELECT DATE_FORMAT(procesada_el, '%d-%m-%Y %h:%i %p') AS procesada_fecha
                 FROM facturas WHERE consecutivo = :fac LIMIT 1",
                array(':fac' => $fac)
            );
            if ($tx) $con->commit();
            return array(
                'error' => '00000',
                'procesada' => $nueva ? 1 : 0,
                'accion' => $accion,
                'procesada_fecha' => $nueva ? (string) ($fecha['data']['procesada_fecha'] ?? '') : '',
            );
        } catch (\Throwable $e) {
            if ($tx) $con->rollBack();
            return array('error' => true, 'msg' => $e->getMessage());
        }
    }

    public static function getHistorialDiarioPaginado($start, $end, $busqueda = '', $tipo = 0, $limit = 20, $offset = 0)
    {
        $con = new conexion();
        $where = " FROM facturas f LEFT JOIN cliente c ON c.idcliente = f.idcliente
                   WHERE f.formatDate BETWEEN :start AND :end AND f.estado <> '2'";
        $params = array(':start' => $start, ':end' => $end);
        $esAdmin = strpos(strtoupper((string) ($_SESSION['rolname'] ?? '')), 'ADMIN') !== false;
        if (!$esAdmin) {
            $where .= " AND f.idusuario = :idusuario";
            $params[':idusuario'] = (int) $_SESSION['id'];
        }
        $tipo = (int) $tipo;
        if (in_array($tipo, array(1, 2, 3), true)) {
            $where .= " AND f.tipo = :tipo";
            $params[':tipo'] = $tipo;
        }
        $busqueda = trim((string) $busqueda);
        if ($busqueda !== '') {
            $where .= " AND (f.consecutivo LIKE :busqueda OR c.nombre LIKE :busqueda)";
            $params[':busqueda'] = '%' . $busqueda . '%';
        }
        $cuenta = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) total" . $where, $params);
        $total = (int) ($cuenta['data']['total'] ?? 0);
        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);
        $sql = "SELECT f.*, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') fechaFormat, c.nombre cliente"
            . $where . " ORDER BY f.consecutivo DESC LIMIT $limit OFFSET $offset";
        $header = $con->SQND_PARAMS($sql, $params);
        $data = array();
        foreach (($header['data'] ?? array()) as $factura) {
            $id = (int) $factura['consecutivo'];
            $detalles = $con->SQND_PARAMS(
                "SELECT p.codigo, d.idproducto, p.descripcion, p.marca, p.estilo, d.cantidad,
                        d.descuento, d.iva, d.precio, d.total, t.talla
                 FROM detalle_factura d
                 INNER JOIN producto p ON p.idproducto = d.idproducto
                 INNER JOIN tallas t ON t.idtallas = p.idtalla
                 WHERE d.idfactura = :id",
                array(':id' => $id)
            );
            $factura['details'] = $detalles['data'];
            if ((int) $factura['tipo'] === 3) {
                $recibos = $con->SQND_PARAMS(
                    "SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat,
                            (SELECT SUM(r2.abono) FROM recibos r2 WHERE r2.idfactura = :id) AS fullAbono
                     FROM recibos r WHERE r.idfactura = :id",
                    array(':id' => $id)
                );
                $factura['fullAbono'] = $recibos['data'][0]['fullAbono'] ?? 0;
                $factura['recibos'] = $recibos['data'];
            }
            $data[] = $factura;
        }
        return array('data' => $data, 'total' => $total);
    }

    /**
     * Apartados paginados con filtro de estado y búsqueda.
     */
    public static function apartadosSinCancelarPaginado($busqueda = '', $estado = 'abiertos', $limit = 20, $offset = 0, $usuarioId = null)
    {
        $con = new conexion();
        $saldo = "(f.total - COALESCE(rr.abono, 0))";
        $where = " FROM facturas f
                   INNER JOIN cliente c ON c.idcliente = f.idcliente
                   LEFT JOIN (SELECT idfactura, SUM(abono) AS abono FROM recibos GROUP BY idfactura) rr
                          ON rr.idfactura = f.consecutivo
                   WHERE f.tipo = 3 AND f.estado <> 2";
        $params = array();
        $usuarioId = $usuarioId === null ? (int) $_SESSION['id'] : (int) $usuarioId;
        if ($usuarioId > 0) {
            $where .= " AND f.idusuario = :idusuario";
            $params[':idusuario'] = $usuarioId;
        }
        $busqueda = trim((string) $busqueda);
        if ($busqueda !== '') {
            $where .= " AND (f.consecutivo LIKE :busqueda OR c.nombre LIKE :busqueda)";
            $params[':busqueda'] = '%' . $busqueda . '%';
        }
        if ($estado === 'abiertos') {
            $where .= " AND $saldo > 0";
        } elseif ($estado === 'pagados') {
            $where .= " AND $saldo <= 0";
        } elseif ($estado === 'vencidos') {
            $where .= " AND $saldo > 0 AND DATE_ADD(f.fecha, INTERVAL " . self::diasApartado() . " DAY) < CURDATE()";
        }
        $cuenta = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) total" . $where, $params);
        $total = (int) ($cuenta['data']['total'] ?? 0);
        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);
        $sql = "SELECT f.*, c.nombre cliente, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') fechaFormat,
                       DATE_FORMAT(DATE_ADD(f.fecha, INTERVAL " . self::diasApartado() . " DAY),'%d-%m-%Y') AS fecha_final,
                       COALESCE(rr.abono, 0) AS fullAbono"
            . $where . " ORDER BY f.consecutivo DESC LIMIT $limit OFFSET $offset";
        $header = $con->SQND_PARAMS($sql, $params);
        $filas = $header['data'] ?? array();
        $ids = array();
        foreach ($filas as $fila) $ids[] = (int) $fila['consecutivo'];
        $detallesPorFac = array();
        $recibosPorFac = array();
        if ($ids) {
            $in = implode(',', array_map('intval', $ids));
            $detalles = $con->SQND("SELECT p.codigo, d.idfactura, d.idproducto, p.descripcion, p.marca, p.estilo, d.cantidad,
                                           d.descuento, d.iva, d.precio, d.total
                                    FROM detalle_factura d
                                    INNER JOIN producto p ON p.idproducto = d.idproducto
                                    WHERE d.idfactura IN ($in)");
            foreach (($detalles['data'] ?? array()) as $detalle) {
                $detallesPorFac[(int) $detalle['idfactura']][] = $detalle;
            }
            $recibos = $con->SQND("SELECT *, DATE_FORMAT(fecha,'%d-%m-%Y %h:%i %p') fechaFormat
                                   FROM recibos WHERE idfactura IN ($in) ORDER BY idrecibo ASC");
            foreach (($recibos['data'] ?? array()) as $recibo) {
                $recibosPorFac[(int) $recibo['idfactura']][] = $recibo;
            }
        }
        $data = array();
        foreach ($filas as $factura) {
            $id = (int) $factura['consecutivo'];
            $factura['details'] = $detallesPorFac[$id] ?? array();
            $factura['recibos'] = $recibosPorFac[$id] ?? array();
            $data[] = $factura;
        }
        return array('data' => $data, 'total' => $total);
    }

    /**
     * Últimas facturas para reimpresión, paginadas y con búsqueda.
     */
    public static function lastFactRePrintPaginado($busqueda = '', $limit = 20, $offset = 0)
    {
        $con = new conexion();
        $where = " FROM facturas f LEFT JOIN cliente c ON c.idcliente = f.idcliente
                   WHERE f.idusuario = :idusuario AND f.tipo <> 3";
        $params = array(':idusuario' => (int) $_SESSION['id']);
        $busqueda = trim((string) $busqueda);
        if ($busqueda !== '') {
            $where .= " AND (f.consecutivo LIKE :busqueda OR c.nombre LIKE :busqueda)";
            $params[':busqueda'] = '%' . $busqueda . '%';
        }
        $cuenta = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) total" . $where, $params);
        $total = (int) ($cuenta['data']['total'] ?? 0);
        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);
        $sql = "SELECT f.*, DATE_FORMAT(f.fecha,'%d-%m-%Y %h:%i %p') fechaFormat, c.nombre cliente"
            . $where . " ORDER BY f.consecutivo DESC LIMIT $limit OFFSET $offset";
        $header = $con->SQND_PARAMS($sql, $params);
        $data = array();
        foreach (($header['data'] ?? array()) as $factura) {
            $id = (int) $factura['consecutivo'];
            $detalles = $con->SQND_PARAMS(
                "SELECT p.codigo, d.idproducto, p.descripcion, p.marca, p.estilo, d.cantidad,
                        d.descuento, d.iva, d.precio, d.total, t.talla
                 FROM detalle_factura d
                 INNER JOIN producto p ON p.idproducto = d.idproducto
                 INNER JOIN tallas t ON t.idtallas = p.idtalla
                 WHERE d.idfactura = :id",
                array(':id' => $id)
            );
            $factura['details'] = $detalles['data'];
            $data[] = $factura;
        }
        return array('data' => $data, 'total' => $total);
    }
}






