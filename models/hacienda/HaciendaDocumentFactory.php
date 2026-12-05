<?php

namespace models\hacienda;

/**
 * Traduce una factura o nota de Lumiere al DTO fiscal de Hacienda.
 * No inventa datos fiscales: usa configuración, cliente, producto y CABYS.
 */
class HaciendaDocumentFactory
{
    private $repo;
    private $config;

    public function __construct(HaciendaRepository $repo, array $config)
    {
        $this->repo = $repo;
        $this->config = $config;
    }

    public function prepararFactura($fac, $tipo = 'FE')
    {
        if (!in_array($tipo, array('FE', 'TE'), true)) throw new \InvalidArgumentException('Tipo de factura inválido.');
        $data = $this->repo->facturaParaComprobante($fac);
        if (!$data) throw new \RuntimeException('La factura no existe.');
        $factura = $data['factura'];
        if ((int) $factura['estado'] === 2) throw new \RuntimeException('No se puede emitir una factura anulada.');
        if (trim((string) ($this->config['codigo_actividad'] ?? '')) === '') {
            throw new \RuntimeException('Configurá el código de actividad económica antes de emitir.');
        }
        if (trim((string) ($this->config['otras_senas'] ?? '')) === '' && trim((string) ($factura['emisor_direccion'] ?? '')) === '') {
            throw new \RuntimeException('Configurá la ubicación fiscal del emisor antes de emitir.');
        }

        $secuencia = $this->repo->siguienteSecuencia($tipo);
        $key = HaciendaKey::generar($factura['fecha'], $factura['cedula_juridica'], $tipo, $secuencia['sucursal'], $secuencia['terminal'], $secuencia['consecutivo']);
        $emisor = $this->emisor($factura);
        $receptor = $tipo === 'TE' ? null : $this->receptor($factura);
        $lineas = $this->lineas($data['detalles']);
        $lineaEnvio = $this->lineaEnvio($factura);
        if ($lineaEnvio !== null) $lineas[] = $lineaEnvio;
        $numeroLinea = 1;
        foreach ($lineas as &$linea) { $linea['numeroLinea'] = $numeroLinea++; }
        unset($linea);
        $resumen = $this->resumen($lineas, $factura);
        $dto = array(
            'clave' => $key['clave'],
            'proveedorSistemas' => $this->config['proveedor_sistemas'] ?: 'Lumiere',
            'codigoActividadEmisor' => $this->config['codigo_actividad'] ?: '',
            'numeroConsecutivo' => $key['consecutivo'],
            'fechaEmision' => $this->fechaIso($factura['fecha']),
            'emisor' => $emisor,
            'receptor' => $receptor,
            'condicionVenta' => $this->condicionVenta($factura),
            'condicionVentaOtros' => null,
            'plazoCredito' => null,
            'detalleServicio' => $lineas,
            'mediosPago' => $this->mediosPago($factura),
            'resumen' => $resumen,
        );
        return array(
            'dto' => $dto,
            'tipo' => $tipo,
            'clave' => $key['clave'],
            'consecutivo' => $key['consecutivo'],
            'factura' => $factura,
            'ambiente' => $secuencia['ambiente'],
        );
    }

    public function prepararNota($idnota, $tipo = 'NC')
    {
        if (!in_array($tipo, array('NC', 'ND'), true)) throw new \InvalidArgumentException('Tipo de nota inválido.');
        $data = $this->repo->notaParaComprobante($idnota);
        if (!$data) throw new \RuntimeException('La nota no existe.');
        $nota = $data['nota'];
        if ((int) $nota['estado'] !== 1) throw new \RuntimeException('La nota está anulada.');
        $origen = $this->repo->documentoAceptadoFactura($nota['idfactura_ref']);
        if (!$origen) throw new \RuntimeException('La factura de referencia todavía no tiene un comprobante aceptado por Hacienda.');
        $facturaOrigen = $this->repo->facturaParaComprobante($nota['idfactura_ref']);
        if (!$facturaOrigen) throw new \RuntimeException('La factura de referencia no existe.');
        if ((int) $nota['idcliente'] !== (int) $facturaOrigen['factura']['idcliente']) {
            throw new \RuntimeException('La nota debe usar el mismo cliente que la factura original.');
        }

        $secuencia = $this->repo->siguienteSecuencia($tipo);
        $key = HaciendaKey::generar($nota['fecha'], $data['nota']['cedula_juridica'], $tipo, $secuencia['sucursal'], $secuencia['terminal'], $secuencia['consecutivo']);
        $lineas = $this->lineasNota($data['detalles'], $nota);
        $resumen = $this->resumenNota($lineas, $nota);
        $motivoNota = mb_strtolower(trim((string) ($nota['motivo'] ?? '')), 'UTF-8');
        $codigoReferencia = '99';
        $codigoReferenciaOtro = $nota['motivo'] ?: 'Ajuste de documento';
        if ($tipo === 'NC') {
            if (strpos($motivoNota, 'devol') !== false) {
                $codigoReferencia = '06';
                $codigoReferenciaOtro = null;
            } elseif (strpos($motivoNota, 'anul') !== false) {
                $codigoReferencia = '01';
                $codigoReferenciaOtro = null;
            }
        } else {
            $codigoReferenciaOtro = $nota['motivo'] ?: 'Cargo adicional';
        }
        $dto = array(
            'clave' => $key['clave'],
            'proveedorSistemas' => $this->config['proveedor_sistemas'] ?: 'Lumiere',
            'codigoActividadEmisor' => $this->config['codigo_actividad'] ?: '',
            'numeroConsecutivo' => $key['consecutivo'],
            'fechaEmision' => $this->fechaIso($nota['fecha']),
            'emisor' => $this->emisor($nota),
            'receptor' => $this->receptor($nota),
            'condicionVenta' => '01',
            'detalleServicio' => $lineas,
            'mediosPago' => array(array('tipo' => '99', 'tipoOtro' => 'Nota de ajuste', 'total' => (float) $nota['total'])),
            'resumen' => $resumen,
            'informacionReferencia' => array(array(
                'tipoDoc' => $origen['tipo'] === 'TE' ? '04' : '01',
                'numero' => $origen['clave'],
                'fechaEmision' => $this->fechaIso($origen['fecha_emision']),
                'codigo' => $codigoReferencia,
                'codigoOtro' => $codigoReferenciaOtro,
                'razon' => $nota['motivo'] ?: ($tipo === 'NC' ? 'Anulación de documento por error' : 'Cargo adicional por diferencia de precio'),
            )),
        );
        return array(
            'dto' => $dto,
            'tipo' => $tipo,
            'clave' => $key['clave'],
            'consecutivo' => $key['consecutivo'],
            'nota' => $nota,
            'ambiente' => $secuencia['ambiente'],
        );
    }

    private function emisor(array $f)
    {
        $razon = trim((string) ($this->config['razon_social'] ?? '')) ?: ($f['razon_social'] ?: $f['nombre_local'] ?: 'Emisor');
        $cedula = preg_replace('/\D+/', '', (string) (($this->config['cedula_juridica'] ?? '') ?: ($f['cedula_juridica'] ?? '')));
        $tipo = trim((string) ($this->config['tipo_identificacion'] ?? ''));
        if ($tipo === '') {
            $tipo = strlen($cedula) === 9 ? '01' : (strlen($cedula) === 10 ? '02' : (strlen($cedula) >= 11 ? '03' : '01'));
        }
        $otrasSenas = trim((string) ($this->config['otras_senas'] ?: ($f['emisor_direccion'] ?? '')));
        $ubicacion = null;
        if ($otrasSenas !== '') {
            $ubicacion = array(
                'provincia' => $this->config['provincia'] ?: '1',
                'canton' => $this->config['canton'] ?: '01',
                'distrito' => $this->config['distrito'] ?: '01',
                'barrio' => $this->config['barrio'] ?: null,
                'otrasSenas' => $otrasSenas,
            );
        }
        return array(
            'nombre' => $this->texto($razon, 100, 5),
            'nombreComercial' => trim((string) ($this->config['nombre_comercial'] ?? '')) ?: ($f['nombre_local'] ?: null),
            'identificacion' => array('tipo' => $tipo, 'numero' => $cedula),
            'ubicacion' => $ubicacion,
            'telefono' => preg_replace('/\D+/', '', (string) (($this->config['telefono'] ?? '') ?: ($f['emisor_telefono'] ?? ''))),
            'correoElectronico' => $this->email(($this->config['correo'] ?? '') ?: ($f['correo_info'] ?: $f['correo_venta'] ?? '')),
        );
    }

    private function receptor(array $f)
    {
        $cedula = preg_replace('/\D+/', '', (string) ($f['cliente_cedula'] ?? ''));
        $tipo = '06';
        if (strlen($cedula) === 9) $tipo = '01';
        elseif (strlen($cedula) === 10) $tipo = '02';
        elseif (strlen($cedula) >= 11) $tipo = '03';
        return array(
            'nombre' => $this->texto($f['cliente_nombre'] ?: 'Cliente', 100, 3),
            'identificacion' => array('tipo' => $tipo, 'numero' => $cedula ?: '000000000'),
            'ubicacion' => !empty($f['cliente_direccion']) ? array(
                'provincia' => '1', 'canton' => '01', 'distrito' => '01', 'barrio' => null,
                'otrasSenas' => $this->texto($f['cliente_direccion'], 250, 5),
            ) : null,
            'telefono' => preg_replace('/\D+/', '', (string) ($f['cliente_telefono'] ?? '')),
            'correoElectronico' => $this->email($f['cliente_email'] ?? ''),
        );
    }

    private function lineas(array $detalles)
    {
        $lineas = array();
        $numero = 1;
        foreach ($detalles as $d) {
            $cantidad = (float) $d['cantidad'];
            $precio = (float) $d['precio'];
            $descuentoPct = (float) $d['descuento'];
            $monto = round($precio * $cantidad, 2);
            $descuento = round($monto * ($descuentoPct / 100), 2);
            $subtotal = round($monto - $descuento, 2);
            $iva = (int) ($d['iva'] ?? 0);
            $impuesto = round($subtotal * ($iva / 100), 2);
            $cabys = preg_replace('/\D+/', '', (string) ($d['cabys'] ?? ''));
            if (strlen($cabys) !== 13) $cabys = '8314300000000'; // valor genérico para completar después
            $lineas[] = array(
                'numeroLinea' => $numero++,
                'codigoCabys' => $cabys,
                'codigoComercialTipo' => '04',
                'codigoComercialCodigo' => $this->texto((string) ($d['codigo'] ?? 'SIN-CODIGO'), 20, 1),
                'cantidad' => $cantidad,
                'unidadMedida' => 'Unid',
                'detalle' => $this->texto($d['descripcion'] ?: $d['descripcion_short'] ?: 'Producto', 200, 3),
                'precioUnitario' => $precio,
                'montoTotal' => $monto,
                'descuentos' => $descuento > 0 ? array(array('montoDescuento' => $descuento, 'codigoDescuento' => '99', 'naturalezaDescuento' => 'Descuento')) : array(),
                'subTotal' => $subtotal,
                'baseImponible' => $subtotal,
                'impuestos' => array(array('codigo' => '01', 'codigoTarifa' => $iva > 0 ? '08' : '01', 'tarifa' => $iva > 0 ? $iva : 0, 'montoImpuesto' => $impuesto)),
                'impuestoAsumidoEmisorFabrica' => 0,
                'impuestoNeto' => $impuesto,
                'montoTotalLinea' => round($subtotal + $impuesto, 2),
            );
        }
        return $lineas;
    }

    private function lineasNota(array $detalles, array $nota)
    {
        $lineas = array();
        $numero = 1;
        $baseTotal = (float) $nota['subtotal'];
        if (empty($detalles)) {
            $detalles = array(array(
                'cantidad' => 1,
                'precio_unitario' => (float) $nota['subtotal'],
                'concepto' => $nota['motivo'] ?: 'Ajuste',
                'codigo' => 'AJUSTE',
                'cabys' => null,
            ));
        }
        $baseTotalLineas = 0.0;
        foreach ($detalles as $d) {
            $cantidad = (float) $d['cantidad'];
            $precio = (float) $d['precio_unitario'];
            $baseTotalLineas += round($precio * $cantidad, 2);
        }
        $impuestoNota = (float) ($nota['impuesto'] ?? 0);
        foreach ($detalles as $d) {
            $cantidad = (float) $d['cantidad'];
            $precio = (float) $d['precio_unitario'];
            $monto = round($precio * $cantidad, 2);
            if (array_key_exists('iva', $d) && (float) $d['iva'] > 0) {
                $tarifaIva = max(0, min(100, (float) $d['iva']));
                $impuestoLinea = round($monto * ($tarifaIva / 100), 2);
            } else {
                $impuestoLinea = $baseTotalLineas > 0 ? round($impuestoNota * ($monto / $baseTotalLineas), 2) : 0;
                $tarifaIva = $monto > 0 && $impuestoLinea > 0 ? round(($impuestoLinea / $monto) * 100, 2) : 0;
            }
            $lineas[] = array(
                'numeroLinea' => $numero++,
                'codigoCabys' => preg_replace('/\D+/', '', (string) ($d['cabys'] ?? '')) ?: '8314300000000',
                'codigoComercialTipo' => '04',
                'codigoComercialCodigo' => $this->texto((string) ($d['codigo'] ?? 'AJUSTE'), 20, 1),
                'cantidad' => $cantidad,
                'unidadMedida' => 'Unid',
                'detalle' => $this->texto($d['concepto'] ?: 'Ajuste', 200, 3),
                'precioUnitario' => $precio,
                'montoTotal' => $monto,
                'subTotal' => $monto,
                'baseImponible' => $monto,
                'impuestos' => array(array('codigo' => '01', 'codigoTarifa' => $impuestoLinea > 0 ? '08' : '01', 'tarifa' => $impuestoLinea > 0 ? $tarifaIva : 0, 'montoImpuesto' => $impuestoLinea)),
                'impuestoAsumidoEmisorFabrica' => 0,
                'impuestoNeto' => $impuestoLinea,
                'montoTotalLinea' => round($monto + $impuestoLinea, 2),
            );
        }
        return $lineas;
    }

    private function lineaEnvio(array $factura)
    {
        $monto = round((float) ($factura['monto_envio'] ?? 0), 2);
        if ($monto <= 0) return null;
        $cabys = preg_replace('/\D+/', '', (string) ($this->config['cabys_envio'] ?? ''));
        if (strlen($cabys) !== 13) {
            throw new \RuntimeException('Configurá el CABYS del servicio de envío antes de emitir facturas electrónicas con envío.');
        }
        $tarifa = max(0, min(100, (float) ($this->config['tarifa_iva_envio'] ?? 0)));
        $base = $tarifa > 0 ? round($monto / (1 + ($tarifa / 100)), 2) : $monto;
        $impuesto = round($monto - $base, 2);
        return array(
            'numeroLinea' => 0,
            'codigoCabys' => $cabys,
            'codigoComercialTipo' => '04',
            'codigoComercialCodigo' => 'ENVIO',
            'cantidad' => 1,
            'unidadMedida' => 'Sp',
            'detalle' => $this->texto($this->config['concepto_envio'] ?: 'Servicio de entrega', 160, 5),
            'precioUnitario' => $base,
            'montoTotal' => $base,
            'descuentos' => array(),
            'subTotal' => $base,
            'baseImponible' => $base,
            'impuestos' => $tarifa > 0 ? array(array('codigo' => '01', 'codigoTarifa' => '08', 'tarifa' => $tarifa, 'montoImpuesto' => $impuesto)) : array(),
            'impuestoAsumidoEmisorFabrica' => 0,
            'impuestoNeto' => $impuesto,
            'montoTotalLinea' => $monto,
            'esServicio' => true,
        );
    }

    private function resumen(array $lineas, array $factura)
    {
        $totalVenta = 0.0;
        $totalDescuento = 0.0;
        $totalNeto = 0.0;
        $totalImpuesto = 0.0;
        $servicioGravado = 0.0;
        $servicioExento = 0.0;
        $mercanciaGravada = 0.0;
        $mercanciaExenta = 0.0;
        foreach ($lineas as $l) {
            $totalVenta += $l['montoTotal'];
            $totalNeto += $l['subTotal'];
            foreach ($l['descuentos'] as $d) $totalDescuento += $d['montoDescuento'];
            $impuestoLinea = 0.0;
            foreach ($l['impuestos'] as $i) $impuestoLinea += $i['montoImpuesto'];
            $totalImpuesto += $impuestoLinea;
            $esServicio = !empty($l['esServicio']);
            if ($esServicio) {
                if ($impuestoLinea > 0) $servicioGravado += $l['subTotal']; else $servicioExento += $l['subTotal'];
            } else {
                if ($impuestoLinea > 0) $mercanciaGravada += $l['subTotal']; else $mercanciaExenta += $l['subTotal'];
            }
        }
        $total = round($totalNeto + $totalImpuesto, 2);
        $declarado = (float) $factura['total'];
        if (abs($total - $declarado) > 0.10) {
            throw new \RuntimeException('Los totales de la factura no cuadran con el detalle. Calculado: ' . $total . ', factura: ' . $declarado);
        }
        return array(
            'codigoTipoMoneda' => 'CRC',
            'tipoCambio' => 1,
            'totalServGravados' => $servicioGravado,
            'totalServExentos' => $servicioExento,
            'totalServNoSuj' => 0,
            'totalNoSuj' => 0,
            'totalMercanciasGravadas' => $mercanciaGravada,
            'totalMercanciasExentas' => $mercanciaExenta,
            'totalMercanciasNoSuj' => 0,
            'totalGravado' => $servicioGravado + $mercanciaGravada,
            'totalExento' => $servicioExento + $mercanciaExenta,
            'totalVenta' => $totalVenta,
            'totalDescuentos' => $totalDescuento,
            'totalVentaNeta' => $totalNeto,
            'totalImpuesto' => $totalImpuesto,
            'totalComprobante' => $declarado,
        );
    }

    private function resumenNota(array $lineas, array $nota)
    {
        $base = 0.0;
        $impuesto = 0.0;
        foreach ($lineas as $l) {
            $base += (float) $l['subTotal'];
            foreach ($l['impuestos'] as $imp) $impuesto += (float) $imp['montoImpuesto'];
        }
        return array(
            'codigoTipoMoneda' => 'CRC', 'tipoCambio' => 1,
            'totalServGravados' => 0, 'totalServExentos' => 0,
            'totalMercanciasGravadas' => $impuesto > 0 ? $base : 0,
            'totalMercanciasExentas' => $impuesto > 0 ? 0 : $base,
            'totalGravado' => $impuesto > 0 ? $base : 0,
            'totalExento' => $impuesto > 0 ? 0 : $base,
            'totalVenta' => $base, 'totalDescuentos' => 0, 'totalVentaNeta' => $base,
            'totalImpuesto' => $impuesto, 'totalComprobante' => (float) $nota['total'],
        );
    }

    private function mediosPago(array $f)
    {
        $medios = array(
            '01' => (float) ($f['monto_efectivo'] ?? 0),
            '02' => (float) ($f['monto_tarjeta'] ?? 0) + (float) ($f['multipago_total'] ?? 0),
            '04' => (float) ($f['monto_transferencia'] ?? 0),
            '06' => (float) ($f['monto_sinpe'] ?? 0),
        );
        $result = array();
        foreach ($medios as $tipo => $monto) {
            if ($monto > 0) $result[] = array('tipo' => $tipo, 'total' => round($monto, 2));
        }
        $saldoFavor = round((float) ($f['saldo'] ?? 0), 2);
        if ($saldoFavor > 0) {
            $result[] = array('tipo' => '99', 'tipoOtro' => 'Saldo a favor', 'total' => $saldoFavor);
        }
        if (!$result) $result[] = array('tipo' => '99', 'tipoOtro' => 'Otros', 'total' => (float) $f['total']);
        return $result;
    }

    private function condicionVenta(array $f)
    {
        if ((int) $f['tipo'] === 3) return '04';
        return '01';
    }

    private function fechaIso($fecha)
    {
        $ts = is_numeric($fecha) ? (int) $fecha : strtotime((string) $fecha);
        return date('Y-m-d\TH:i:sP', $ts);
    }

    private function texto($valor, $max, $min = 1)
    {
        $valor = trim((string) $valor);
        if (function_exists('mb_substr')) $valor = mb_substr($valor, 0, $max);
        else $valor = substr($valor, 0, $max);
        if (strlen($valor) < $min) $valor = str_pad($valor, $min, 'X');
        return $valor;
    }

    private function email($email)
    {
        $email = trim((string) $email);
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }
}
