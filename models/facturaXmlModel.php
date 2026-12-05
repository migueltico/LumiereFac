<?php

namespace models;

use config\conexion;
use DOMDocument;

/**
 * Genera una estructura XML preliminar de factura basada en el esquema
 * de Hacienda v4.4. NO firma, NO envía y NO sustituye un comprobante válido.
 */
class facturaXmlModel
{
    private const NS = 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/facturaElectronica';
    private const NS_DS = 'http://www.w3.org/2000/09/xmldsig#';

    public static function generar($fac, $formulario = null)
    {
        $fac = (int) $fac;
        if ($fac <= 0) return null;
        $form = is_array($formulario) ? $formulario : array();
        $fv = function ($grupo, $campo, $fallback = '') use ($form) {
            if (isset($form[$grupo]) && is_array($form[$grupo]) && array_key_exists($campo, $form[$grupo])) {
                return (string) $form[$grupo][$campo];
            }
            return (string) $fallback;
        };

        $con = new conexion();
        $factura = $con->SQR_ONEROW_PARAMS(
            "SELECT f.*, c.nombre AS cliente, c.cedula AS cliente_cedula,
                    c.email AS cliente_email, c.telefono AS cliente_telefono, c.direccion AS cliente_direccion,
                    g.nombre_local, g.razon_social, g.cedula_juridica, g.telefono AS emisor_telefono,
                    g.direccion AS emisor_direccion, g.correo_info, g.correo_venta
             FROM facturas f
             INNER JOIN cliente c ON c.idcliente = f.idcliente
             CROSS JOIN generalinfo g
             WHERE f.consecutivo = :fac
             LIMIT 1",
            array(':fac' => $fac)
        );
        if (empty($factura['data'])) return null;
        $f = $factura['data'];
        $detalles = $con->SQND_PARAMS(
            "SELECT d.*, p.codigo, p.cabys, p.descripcion, p.descripcion_short, p.marca, p.estilo
             FROM detalle_factura d
             INNER JOIN producto p ON p.idproducto = d.idproducto
             WHERE d.idfactura = :fac
             ORDER BY d.iddetalle_factura ASC",
            array(':fac' => $fac)
        );
        $lineas = $detalles['data'] ?? array();

        if (!empty($form)) {
            if (!empty($form['lineas']) && is_array($form['lineas'])) {
                $lineas = $form['lineas'];
            }
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $doc->preserveWhiteSpace = false;
        $doc->appendChild($doc->createComment(
            'BORRADOR ESTRUCTURAL v4.4 - SIN FIRMA DIGITAL, SIN CLAVE VALIDADA Y SIN ENVIO A HACIENDA. ' .
            'No es un comprobante electronico valido. Generado por Lumiere el ' . date('Y-m-d H:i:s') . '.'
        ));
        $root = $doc->createElementNS(self::NS, 'FacturaElectronica');
        $root->setAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $doc->appendChild($root);

        $cedulaEmisor = self::soloDigitos($fv('emisor', 'numero_id', $f['cedula_juridica'] ?? ''));
        $cedulaEmisor = str_pad(substr($cedulaEmisor !== '' ? $cedulaEmisor : '000000000000', 0, 12), 12, '0', STR_PAD_LEFT);
        $numeroConsecutivo = $fv('factura', 'consecutivo', self::numeroConsecutivo($fac));
        $fechaBase = $fv('factura', 'fecha', $f['fecha'] ?? date('Y-m-d H:i:s'));
        $clave = $fv('factura', 'clave', self::clave($fechaBase, $cedulaEmisor, $numeroConsecutivo));
        $fechaEmision = $fv('factura', 'fecha_emision', self::fechaXml($fechaBase));

        self::nodo($doc, $root, 'Clave', $clave);
        self::nodo($doc, $root, 'ProveedorSistemas', $fv('factura', 'proveedor_sistemas', '000000000'));
        self::nodo($doc, $root, 'CodigoActividadEmisor', $fv('factura', 'codigo_actividad', '000000'));
        self::nodo($doc, $root, 'NumeroConsecutivo', $numeroConsecutivo);
        self::nodo($doc, $root, 'FechaEmision', $fechaEmision);

        $emisor = self::nodo($doc, $root, 'Emisor');
        self::nodo($doc, $emisor, 'Nombre', self::texto($fv('emisor', 'nombre', $f['razon_social'] ?: $f['nombre_local'] ?: 'Lumiere'), 100, 5));
        $idEmisor = self::nodo($doc, $emisor, 'Identificacion');
        self::nodo($doc, $idEmisor, 'Tipo', $fv('emisor', 'tipo_id', '02'));
        self::nodo($doc, $idEmisor, 'Numero', $cedulaEmisor);
        if ($fv('emisor', 'nombre_comercial', $f['nombre_local'] ?? '') !== '') self::nodo($doc, $emisor, 'NombreComercial', self::texto($fv('emisor', 'nombre_comercial', $f['nombre_local'] ?? ''), 80, 3));
        $ubicacionEmisor = self::nodo($doc, $emisor, 'Ubicacion');
        self::nodo($doc, $ubicacionEmisor, 'Provincia', $fv('emisor', 'provincia', '1'));
        self::nodo($doc, $ubicacionEmisor, 'Canton', $fv('emisor', 'canton', '01'));
        self::nodo($doc, $ubicacionEmisor, 'Distrito', $fv('emisor', 'distrito', '01'));
        self::nodo($doc, $ubicacionEmisor, 'Barrio', $fv('emisor', 'barrio', '01'));
        self::nodo($doc, $ubicacionEmisor, 'OtrasSenas', self::texto($fv('emisor', 'otras_senas', $f['emisor_direccion'] ?: 'Sin direccion registrada'), 250, 5));
        self::telefono($doc, $emisor, $fv('emisor', 'telefono', $f['emisor_telefono'] ?? ''));
        self::nodo($doc, $emisor, 'CorreoElectronico', self::email($fv('emisor', 'correo', $f['correo_info'] ?: $f['correo_venta'] ?: 'sin-correo@lumiere.local')));

        $receptor = self::nodo($doc, $root, 'Receptor');
        self::nodo($doc, $receptor, 'Nombre', self::texto($fv('receptor', 'nombre', $f['cliente'] ?: 'Cliente'), 100, 3));
        $idReceptor = self::nodo($doc, $receptor, 'Identificacion');
        $cedulaReceptor = self::soloDigitos($fv('receptor', 'numero_id', $f['cliente_cedula'] ?? ''));
        self::nodo($doc, $idReceptor, 'Tipo', $fv('receptor', 'tipo_id', $cedulaReceptor === '' ? '06' : (strlen($cedulaReceptor) === 9 ? '01' : '02')));
        self::nodo($doc, $idReceptor, 'Numero', $cedulaReceptor !== '' ? $cedulaReceptor : '000000000');
        $direccionReceptor = $fv('receptor', 'otras_senas', $f['cliente_direccion'] ?? '');
        if ($direccionReceptor !== '') {
            $ubicacionReceptor = self::nodo($doc, $receptor, 'Ubicacion');
            self::nodo($doc, $ubicacionReceptor, 'Provincia', $fv('receptor', 'provincia', '1'));
            self::nodo($doc, $ubicacionReceptor, 'Canton', $fv('receptor', 'canton', '01'));
            self::nodo($doc, $ubicacionReceptor, 'Distrito', $fv('receptor', 'distrito', '01'));
            self::nodo($doc, $ubicacionReceptor, 'Barrio', $fv('receptor', 'barrio', '01'));
            self::nodo($doc, $ubicacionReceptor, 'OtrasSenas', self::texto($direccionReceptor, 250, 5));
        }
        $telefonoReceptor = $fv('receptor', 'telefono', $f['cliente_telefono'] ?? '');
        if ($telefonoReceptor !== '') self::telefono($doc, $receptor, $telefonoReceptor);
        $correoReceptor = $fv('receptor', 'correo', $f['cliente_email'] ?? '');
        if ($correoReceptor !== '' && filter_var($correoReceptor, FILTER_VALIDATE_EMAIL)) {
            self::nodo($doc, $receptor, 'CorreoElectronico', self::texto($correoReceptor, 160, 3));
        }

        self::nodo($doc, $root, 'CondicionVenta', $fv('factura', 'condicion_venta', (int) $f['tipo'] === 3 ? '04' : '01'));
        $detalleServicio = self::nodo($doc, $root, 'DetalleServicio');
        $totalVenta = 0.0;
        $totalDescuentos = 0.0;
        $totalImpuesto = 0.0;
        $totalGravado = 0.0;
        $totalExento = 0.0;
        foreach ($lineas as $indice => $linea) {
            $cantidad = (float) ($linea['cantidad'] ?? 0);
            $precio = (float) ($linea['precio'] ?? 0);
            $descuentoPct = (float) ($linea['descuento'] ?? 0);
            $iva = (float) ($linea['iva'] ?? 0);
            $cabysLinea = preg_replace('/\D+/', '', (string) ($linea['cabys'] ?? ''));
            $unidadLinea = trim((string) ($linea['unidad'] ?? 'Unid')) ?: 'Unid';
            $detalleLinea = (string) ($linea['detalle'] ?? ($linea['descripcion'] ?? $linea['descripcion_short'] ?? 'Producto'));
            $monto = round($precio * $cantidad, 2);
            $descuento = round($monto * ($descuentoPct / 100), 2);
            $subtotal = round($monto - $descuento, 2);
            $impuesto = round($subtotal * ($iva / 100), 2);
            $totalLinea = round($subtotal + $impuesto, 2);
            $totalVenta += $subtotal;
            $totalDescuentos += $descuento;
            $totalImpuesto += $impuesto;
            if ($iva > 0) $totalGravado += $subtotal; else $totalExento += $subtotal;

            $lineaNodo = self::nodo($doc, $detalleServicio, 'LineaDetalle');
            self::nodo($doc, $lineaNodo, 'NumeroLinea', (string) ($indice + 1));
            self::nodo($doc, $lineaNodo, 'CodigoCABYS', $cabysLinea !== '' ? $cabysLinea : '0000000000000');
            $codigoComercial = self::nodo($doc, $lineaNodo, 'CodigoComercial');
            self::nodo($doc, $codigoComercial, 'Tipo', '04');
            self::nodo($doc, $codigoComercial, 'Codigo', self::texto((string) ($linea['codigo'] ?? 'SIN-CODIGO'), 20, 1));
            self::nodo($doc, $lineaNodo, 'Cantidad', number_format($cantidad, 3, '.', ''));
            self::nodo($doc, $lineaNodo, 'UnidadMedida', $unidadLinea);
            self::nodo($doc, $lineaNodo, 'Detalle', self::texto($detalleLinea, 200, 3));
            self::nodo($doc, $lineaNodo, 'PrecioUnitario', number_format($precio, 2, '.', ''));
            self::nodo($doc, $lineaNodo, 'MontoTotal', number_format($monto, 2, '.', ''));
            if ($descuento > 0) {
                $descuentoNodo = self::nodo($doc, $lineaNodo, 'Descuento');
                self::nodo($doc, $descuentoNodo, 'MontoDescuento', number_format($descuento, 2, '.', ''));
                self::nodo($doc, $descuentoNodo, 'CodigoDescuento', '01');
            }
            self::nodo($doc, $lineaNodo, 'SubTotal', number_format($subtotal, 2, '.', ''));
            self::nodo($doc, $lineaNodo, 'BaseImponible', number_format($subtotal, 2, '.', ''));
            if ($iva > 0) {
                $impuestoNodo = self::nodo($doc, $lineaNodo, 'Impuesto');
                self::nodo($doc, $impuestoNodo, 'Codigo', '01');
                self::nodo($doc, $impuestoNodo, 'Tarifa', number_format($iva, 2, '.', ''));
                self::nodo($doc, $impuestoNodo, 'Monto', number_format($impuesto, 2, '.', ''));
            }
            self::nodo($doc, $lineaNodo, 'ImpuestoAsumidoEmisorFabrica', '0.00');
            self::nodo($doc, $lineaNodo, 'ImpuestoNeto', number_format($impuesto, 2, '.', ''));
            self::nodo($doc, $lineaNodo, 'MontoTotalLinea', number_format($totalLinea, 2, '.', ''));
        }

        $resumen = self::nodo($doc, $root, 'ResumenFactura');
        $moneda = self::nodo($doc, $resumen, 'CodigoTipoMoneda');
        self::nodo($doc, $moneda, 'CodigoMoneda', $fv('factura', 'moneda', 'CRC'));
        self::nodo($doc, $moneda, 'TipoCambio', $fv('factura', 'tipo_cambio', '1'));
        self::nodo($doc, $resumen, 'TotalServGravados', '0.00');
        self::nodo($doc, $resumen, 'TotalServExentos', '0.00');
        self::nodo($doc, $resumen, 'TotalMercanciasGravadas', number_format($totalGravado, 2, '.', ''));
        self::nodo($doc, $resumen, 'TotalMercanciasExentas', number_format($totalExento, 2, '.', ''));
        self::nodo($doc, $resumen, 'TotalGravado', number_format($totalGravado, 2, '.', ''));
        self::nodo($doc, $resumen, 'TotalExento', number_format($totalExento, 2, '.', ''));
        self::nodo($doc, $resumen, 'TotalVenta', number_format($totalVenta, 2, '.', ''));
        self::nodo($doc, $resumen, 'TotalDescuentos', number_format($totalDescuentos, 2, '.', ''));
        self::nodo($doc, $resumen, 'TotalVentaNeta', number_format($totalVenta - $totalDescuentos, 2, '.', ''));
        if ($totalImpuesto > 0) {
            $desglose = self::nodo($doc, $resumen, 'TotalDesgloseImpuesto');
            self::nodo($doc, $desglose, 'Codigo', '01');
            self::nodo($doc, $desglose, 'TotalMontoImpuesto', number_format($totalImpuesto, 2, '.', ''));
        }
        self::nodo($doc, $resumen, 'TotalImpuesto', number_format($totalImpuesto, 2, '.', ''));
        self::mediosPago($doc, $resumen, $f);
        self::nodo($doc, $resumen, 'TotalComprobante', number_format((float) ($fv('factura', 'total', $f['total'] ?? 0)), 2, '.', ''));

        $firma = $doc->createElementNS(self::NS_DS, 'ds:Signature');
        $root->appendChild($firma);

        return $doc->saveXML();
    }

    public static function xmlDefaults()
    {
        try {
            $con = new conexion();
            $row = $con->SQR_ONEROW("SELECT xml_defaults_json FROM fe_config WHERE idfeconfig = 1");
            $raw = (string) ($row['data']['xml_defaults_json'] ?? '');
            $data = $raw !== '' ? json_decode($raw, true) : array();
            if (!is_array($data)) $data = array();
            return array(
                'emisor' => is_array($data['emisor'] ?? null) ? $data['emisor'] : array(),
                'receptor' => is_array($data['receptor'] ?? null) ? $data['receptor'] : array(),
                'factura' => is_array($data['factura'] ?? null) ? $data['factura'] : array(),
            );
        } catch (\Throwable $e) {
            return array('emisor' => array(), 'receptor' => array(), 'factura' => array());
        }
    }

    public static function datosFormulario($fac)
    {
        $fac = (int) $fac;
        if ($fac <= 0) return null;
        $con = new conexion();
        $factura = $con->SQR_ONEROW_PARAMS(
            "SELECT f.*, c.nombre AS cliente, c.cedula AS cliente_cedula, c.email AS cliente_email,
                    c.telefono AS cliente_telefono, c.direccion AS cliente_direccion,
                    g.nombre_local, g.razon_social, g.cedula_juridica, g.telefono AS emisor_telefono,
                    g.direccion AS emisor_direccion, g.correo_info, g.correo_venta
             FROM facturas f INNER JOIN cliente c ON c.idcliente=f.idcliente CROSS JOIN generalinfo g
             WHERE f.consecutivo=:fac LIMIT 1", array(':fac'=>$fac));
        if (empty($factura['data'])) return null;
        $f = $factura['data'];
        $detalles = $con->SQND_PARAMS(
            "SELECT d.*, p.codigo, p.cabys, p.descripcion, p.descripcion_short, p.marca, p.estilo
             FROM detalle_factura d INNER JOIN producto p ON p.idproducto=d.idproducto
             WHERE d.idfactura=:fac ORDER BY d.iddetalle_factura ASC", array(':fac'=>$fac));
        $lineas = array();
        foreach (($detalles['data'] ?? array()) as $d) {
            $lineas[] = array(
                'cabys' => (string) ($d['cabys'] ?? ''),
                'codigo' => (string) ($d['codigo'] ?? ''),
                'detalle' => (string) ($d['descripcion'] ?? $d['descripcion_short'] ?? ''),
                'cantidad' => (string) ($d['cantidad'] ?? ''),
                'unidad' => 'Unid',
                'precio' => (string) ($d['precio'] ?? ''),
                'descuento' => (string) ($d['descuento'] ?? '0'),
                'iva' => (string) ($d['iva'] ?? '0'),
            );
        }
        $cedulaEmisor = preg_replace('/\D+/', '', (string) ($f['cedula_juridica'] ?? ''));
        $cedulaEmisor = str_pad(substr($cedulaEmisor !== '' ? $cedulaEmisor : '000000000000', 0, 12), 12, '0', STR_PAD_LEFT);
        $cedulaReceptor = preg_replace('/\D+/', '', (string) ($f['cliente_cedula'] ?? ''));
        $resultado = array(
            'factura' => array(
                'clave' => self::clave($f['fecha'] ?? date('Y-m-d H:i:s'), $cedulaEmisor, self::numeroConsecutivo($fac)),
                'consecutivo' => self::numeroConsecutivo($fac),
                'fecha' => (string) ($f['fecha'] ?? ''),
                'fecha_emision' => self::fechaXml($f['fecha'] ?? date('Y-m-d H:i:s')),
                'condicion_venta' => (int) ($f['tipo'] ?? 1) === 3 ? '04' : '01',
                'moneda' => 'CRC',
                'tipo_cambio' => '1',
                'proveedor_sistemas' => '000000000',
                'codigo_actividad' => '000000',
                'total' => (string) ($f['total'] ?? ''),
            ),
            'emisor' => array(
                'nombre' => (string) ($f['razon_social'] ?: $f['nombre_local'] ?: ''),
                'tipo_id' => '02',
                'numero_id' => $cedulaEmisor,
                'nombre_comercial' => (string) ($f['nombre_local'] ?? ''),
                'correo' => (string) ($f['correo_info'] ?: $f['correo_venta'] ?: ''),
                'telefono' => (string) ($f['emisor_telefono'] ?? ''),
                'provincia' => '',
                'canton' => '',
                'distrito' => '',
                'barrio' => '',
                'otras_senas' => (string) ($f['emisor_direccion'] ?? ''),
            ),
            'receptor' => array(
                'nombre' => (string) ($f['cliente'] ?? ''),
                'tipo_id' => $cedulaReceptor === '' ? '06' : (strlen($cedulaReceptor) === 9 ? '01' : '02'),
                'numero_id' => $cedulaReceptor,
                'correo' => (string) ($f['cliente_email'] ?? ''),
                'telefono' => (string) ($f['cliente_telefono'] ?? ''),
                'provincia' => '',
                'canton' => '',
                'distrito' => '',
                'barrio' => '',
                'otras_senas' => (string) ($f['cliente_direccion'] ?? ''),
            ),
            'lineas' => $lineas,
        );
        $defaults = self::xmlDefaults();
        foreach (array('emisor', 'receptor', 'factura') as $grupo) {
            if (empty($defaults[$grupo]) || !is_array($defaults[$grupo])) continue;
            foreach ($defaults[$grupo] as $campo => $valor) {
                if (trim((string) ($resultado[$grupo][$campo] ?? '')) === '' && trim((string) $valor) !== '') {
                    $resultado[$grupo][$campo] = (string) $valor;
                }
            }
        }
        return $resultado;
    }

    private static function nodo($doc, $padre, $nombre, $valor = null)
    {
        $nodo = $doc->createElement($nombre);
        if ($valor !== null) $nodo->appendChild($doc->createTextNode((string) $valor));
        $padre->appendChild($nodo);
        return $nodo;
    }

    private static function telefono($doc, $padre, $telefono)
    {
        $digitos = self::soloDigitos($telefono);
        if ($digitos === '') return;
        $nodo = self::nodo($doc, $padre, 'Telefono');
        self::nodo($doc, $nodo, 'CodigoPais', '506');
        self::nodo($doc, $nodo, 'NumTelefono', substr($digitos, 0, 20));
    }

    private static function mediosPago($doc, $resumen, $f)
    {
        $medios = array(
            '01' => (float) ($f['monto_efectivo'] ?? 0),
            '02' => (float) (($f['monto_tarjeta'] ?? 0) + ($f['multipago_total'] ?? 0)),
            '04' => (float) ($f['monto_transferencia'] ?? 0),
            '06' => (float) ($f['monto_sinpe'] ?? 0),
        );
        $agregado = false;
        foreach ($medios as $codigo => $monto) {
            if ($monto <= 0) continue;
            $nodo = self::nodo($doc, $resumen, 'MedioPago');
            self::nodo($doc, $nodo, 'TipoMedioPago', $codigo);
            self::nodo($doc, $nodo, 'TotalMedioPago', number_format($monto, 2, '.', ''));
            $agregado = true;
        }
        if (!$agregado) {
            $nodo = self::nodo($doc, $resumen, 'MedioPago');
            self::nodo($doc, $nodo, 'TipoMedioPago', '99');
            self::nodo($doc, $nodo, 'MedioPagoOtros', 'Sin medio de pago registrado');
        }
    }

    private static function numeroConsecutivo($fac)
    {
        return '001' . '00001' . '01' . str_pad(substr((string) $fac, -10), 10, '0', STR_PAD_LEFT);
    }

    private static function clave($fecha, $cedula, $numero)
    {
        $timestamp = strtotime($fecha) ?: time();
        return '506' . date('dmy', $timestamp) . $cedula . $numero . '1' . '00000000';
    }

    private static function fechaXml($fecha)
    {
        $timestamp = strtotime($fecha) ?: time();
        return date('Y-m-d\TH:i:sP', $timestamp);
    }

    private static function soloDigitos($valor)
    {
        return preg_replace('/\D+/', '', (string) $valor);
    }

    private static function texto($valor, $max, $min = 1)
    {
        $valor = trim((string) $valor);
        if (mb_strlen($valor) > $max) $valor = mb_substr($valor, 0, $max);
        if (mb_strlen($valor) < $min) $valor = str_pad($valor, $min, 'X');
        return $valor;
    }

    private static function email($valor)
    {
        $valor = trim((string) $valor);
        return filter_var($valor, FILTER_VALIDATE_EMAIL) ? $valor : 'sin-correo@lumiere.local';
    }
}
