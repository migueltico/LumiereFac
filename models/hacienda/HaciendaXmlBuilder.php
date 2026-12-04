<?php

namespace models\hacienda;

/**
 * Constructor de XML de comprobantes electrónicos CR v4.4.
 * Porta la estructura que el servicio Xynap ya aceptó en staging.
 */
class HaciendaXmlBuilder
{
    private const ROOTS = array(
        'FE' => array('FacturaElectronica', 'facturaElectronica'),
        'TE' => array('TiqueteElectronico', 'tiqueteElectronico'),
        'NC' => array('NotaCreditoElectronica', 'notaCreditoElectronica'),
        'ND' => array('NotaDebitoElectronica', 'notaDebitoElectronica'),
    );

    public function build($tipo, array $dto)
    {
        if (!isset(self::ROOTS[$tipo])) throw new \InvalidArgumentException('Tipo de comprobante no soportado.');
        list($root, $nsPart) = self::ROOTS[$tipo];
        $ns = 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/' . $nsPart;

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<' . $root . ' xmlns="' . $ns . '" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"'
            . ' xsi:schemaLocation="' . $ns . ' ' . $ns . '.xsd">'
            . $this->tag('Clave', $dto['clave'])
            . $this->tag('ProveedorSistemas', $dto['proveedorSistemas'] ?? 'Lumiere')
            . $this->tag('CodigoActividadEmisor', $dto['codigoActividadEmisor'])
            . $this->tag('NumeroConsecutivo', $dto['numeroConsecutivo'])
            . $this->tag('FechaEmision', $dto['fechaEmision'])
            . $this->buildEmisor($dto['emisor']);
        if (!empty($dto['receptor'])) $xml .= $this->buildReceptor($dto['receptor']);
        $xml .= $this->tag('CondicionVenta', $dto['condicionVenta']);
        if (!empty($dto['condicionVentaOtros'])) $xml .= $this->tag('CondicionVentaOtros', $dto['condicionVentaOtros']);
        if (!empty($dto['plazoCredito'])) $xml .= $this->tag('PlazoCredito', $dto['plazoCredito']);
        $xml .= '<DetalleServicio>';
        foreach ($dto['detalleServicio'] as $linea) $xml .= $this->buildLinea($linea);
        $xml .= '</DetalleServicio>';
        $xml .= $this->buildResumen($dto);
        if (!empty($dto['informacionReferencia'])) {
            foreach ($dto['informacionReferencia'] as $ref) $xml .= $this->buildReferencia($ref);
        }
        $xml .= '</' . $root . '>';
        return $xml;
    }

    private function buildEmisor(array $e)
    {
        return '<Emisor>'
            . $this->tag('Nombre', $e['nombre'])
            . '<Identificacion>'
            . $this->tag('Tipo', $e['identificacion']['tipo'])
            . $this->tag('Numero', $e['identificacion']['numero'])
            . '</Identificacion>'
            . (!empty($e['nombreComercial']) ? $this->tag('NombreComercial', $e['nombreComercial']) : '')
            . $this->buildUbicacion($e['ubicacion'] ?? null)
            . $this->buildTelefono($e['telefono'] ?? '')
            . (!empty($e['correoElectronico']) ? $this->tag('CorreoElectronico', $e['correoElectronico']) : '')
            . '</Emisor>';
    }

    private function buildReceptor(array $r)
    {
        return '<Receptor>'
            . $this->tag('Nombre', $r['nombre'])
            . '<Identificacion>'
            . $this->tag('Tipo', $r['identificacion']['tipo'])
            . $this->tag('Numero', $r['identificacion']['numero'])
            . '</Identificacion>'
            . (!empty($r['nombreComercial']) ? $this->tag('NombreComercial', $r['nombreComercial']) : '')
            . $this->buildUbicacion($r['ubicacion'] ?? null)
            . $this->buildTelefono($r['telefono'] ?? '')
            . (!empty($r['correoElectronico']) ? $this->tag('CorreoElectronico', $r['correoElectronico']) : '')
            . '</Receptor>';
    }

    private function buildTelefono($telefono)
    {
        $digitos = preg_replace('/\D+/', '', (string) $telefono);
        if ($digitos === '') return '';
        $pais = strlen($digitos) > 8 ? '506' : '506';
        return '<Telefono>' . $this->tag('CodigoPais', $pais) . $this->tag('NumTelefono', substr($digitos, -20)) . '</Telefono>';
    }

    private function buildUbicacion($ubicacion)
    {
        if (!$ubicacion) return '';
        return '<Ubicacion>'
            . $this->tag('Provincia', $ubicacion['provincia'])
            . $this->tag('Canton', $ubicacion['canton'])
            . $this->tag('Distrito', $ubicacion['distrito'])
            . (!empty($ubicacion['barrio']) ? $this->tag('Barrio', $ubicacion['barrio']) : '')
            . $this->tag('OtrasSenas', $ubicacion['otrasSenas'])
            . '</Ubicacion>';
    }

    private function buildLinea(array $l)
    {
        $impuestos = $l['impuestos'] ?? array();
        $totalImpuesto = 0.0;
        foreach ($impuestos as $imp) $totalImpuesto += (float) ($imp['montoImpuesto'] ?? 0);
        $base = (float) ($l['baseImponible'] ?? $l['subTotal']);
        $asumido = (float) ($l['impuestoAsumidoEmisorFabrica'] ?? 0);
        $neto = (float) ($l['impuestoNeto'] ?? ($totalImpuesto - $asumido));

        $xml = '<LineaDetalle>'
            . $this->tag('NumeroLinea', $l['numeroLinea'])
            . $this->tag('CodigoCABYS', $l['codigoCabys'])
            . (!empty($l['codigoComercialTipo'])
                ? '<CodigoComercial>' . $this->tag('Tipo', $l['codigoComercialTipo']) . $this->tag('Codigo', $l['codigoComercialCodigo'] ?? '') . '</CodigoComercial>'
                : '')
            . $this->tag('Cantidad', $this->fmt($l['cantidad']))
            . $this->tag('UnidadMedida', $l['unidadMedida'])
            . $this->tag('Detalle', $l['detalle'])
            . $this->tag('PrecioUnitario', $this->fmt($l['precioUnitario']))
            . $this->tag('MontoTotal', $this->fmt($l['montoTotal']));
        foreach (($l['descuentos'] ?? array()) as $descuento) {
            $xml .= '<Descuento>'
                . $this->tag('MontoDescuento', $this->fmt($descuento['montoDescuento']))
                . $this->tag('CodigoDescuento', $descuento['codigoDescuento'] ?? '99')
                . (!empty($descuento['naturalezaDescuento']) ? $this->tag('NaturalezaDescuento', $descuento['naturalezaDescuento']) : '')
                . '</Descuento>';
        }
        $xml .= $this->tag('SubTotal', $this->fmt($l['subTotal']))
            . $this->tag('BaseImponible', $this->fmt($base));
        foreach ($impuestos as $imp) {
            $xml .= '<Impuesto>'
                . $this->tag('Codigo', $imp['codigo'])
                . (!empty($imp['codigoTarifa']) ? $this->tag('CodigoTarifaIVA', $imp['codigoTarifa']) : '')
                . (isset($imp['tarifa']) ? $this->tag('Tarifa', $this->fmt($imp['tarifa'], 2)) : '')
                . $this->tag('Monto', $this->fmt($imp['montoImpuesto']))
                . '</Impuesto>';
        }
        $xml .= $this->tag('ImpuestoAsumidoEmisorFabrica', $this->fmt($asumido))
            . $this->tag('ImpuestoNeto', $this->fmt($neto))
            . $this->tag('MontoTotalLinea', $this->fmt($l['montoTotalLinea']))
            . '</LineaDetalle>';
        return $xml;
    }

    private function buildResumen(array $dto)
    {
        $r = $dto['resumen'];
        $xml = '<ResumenFactura><CodigoTipoMoneda>'
            . $this->tag('CodigoMoneda', $r['codigoTipoMoneda'] ?? 'CRC')
            . $this->tag('TipoCambio', $this->fmt($r['tipoCambio'] ?? 1))
            . '</CodigoTipoMoneda>';
        foreach (array(
            'TotalServGravados' => 'totalServGravados',
            'TotalServExentos' => 'totalServExentos',
            'TotalServNoSujeto' => 'totalServNoSuj',
            'TotalMercanciasGravadas' => 'totalMercanciasGravadas',
            'TotalMercanciasExentas' => 'totalMercanciasExentas',
            'TotalMercNoSujeta' => 'totalMercanciasNoSuj',
            'TotalGravado' => 'totalGravado',
            'TotalExento' => 'totalExento',
            'TotalNoSujeto' => 'totalNoSuj',
        ) as $tag => $key) {
            if (array_key_exists($key, $r)) $xml .= $this->tag($tag, $this->fmt($r[$key]));
        }
        $xml .= $this->tag('TotalVenta', $this->fmt($r['totalVenta']))
            . (array_key_exists('totalDescuentos', $r) ? $this->tag('TotalDescuentos', $this->fmt($r['totalDescuentos'])) : '')
            . $this->tag('TotalVentaNeta', $this->fmt($r['totalVentaNeta']));

        $desglose = array();
        foreach (($dto['detalleServicio'] ?? array()) as $linea) {
            foreach (($linea['impuestos'] ?? array()) as $imp) {
                $key = $imp['codigo'] . '|' . ($imp['codigoTarifa'] ?? '');
                if (!isset($desglose[$key])) $desglose[$key] = array('codigo' => $imp['codigo'], 'tarifa' => $imp['codigoTarifa'] ?? '', 'total' => 0.0);
                $desglose[$key]['total'] += (float) $imp['montoImpuesto'];
            }
        }
        foreach ($desglose as $d) {
            $xml .= '<TotalDesgloseImpuesto>' . $this->tag('Codigo', $d['codigo'])
                . (!empty($d['tarifa']) ? $this->tag('CodigoTarifaIVA', $d['tarifa']) : '')
                . $this->tag('TotalMontoImpuesto', $this->fmt($d['total'])) . '</TotalDesgloseImpuesto>';
        }
        if (array_key_exists('totalImpuesto', $r)) $xml .= $this->tag('TotalImpuesto', $this->fmt($r['totalImpuesto']));
        if (array_key_exists('totalIvaDevuelto', $r)) $xml .= $this->tag('TotalIVADevuelto', $this->fmt($r['totalIvaDevuelto']));
        if (array_key_exists('totalOtrosCargos', $r)) $xml .= $this->tag('TotalOtrosCargos', $this->fmt($r['totalOtrosCargos']));
        foreach (($dto['mediosPago'] ?? array()) as $medio) {
            $xml .= '<MedioPago>' . $this->tag('TipoMedioPago', $medio['tipo'])
                . (!empty($medio['tipoOtro']) ? $this->tag('MedioPagoOtros', $medio['tipoOtro']) : '')
                . $this->tag('TotalMedioPago', $this->fmt($medio['total'])) . '</MedioPago>';
        }
        $xml .= $this->tag('TotalComprobante', $this->fmt($r['totalComprobante'])) . '</ResumenFactura>';
        return $xml;
    }

    private function buildReferencia(array $r)
    {
        return '<InformacionReferencia>'
            . $this->tag('TipoDocIR', $r['tipoDoc'])
            . (!empty($r['tipoDocOtro']) ? $this->tag('TipoDocRefOTRO', $r['tipoDocOtro']) : '')
            . $this->tag('Numero', $r['numero'])
            . $this->tag('FechaEmisionIR', $r['fechaEmision'])
            . (!empty($r['codigo']) ? $this->tag('Codigo', $r['codigo']) : '')
            . (!empty($r['codigoOtro']) ? $this->tag('CodigoReferenciaOTRO', $r['codigoOtro']) : '')
            . (!empty($r['razon']) ? $this->tag('Razon', $r['razon']) : '')
            . '</InformacionReferencia>';
    }

    private function tag($name, $value)
    {
        if ($value === null || $value === '') return '';
        return '<' . $name . '>' . htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</' . $name . '>';
    }

    private function fmt($value, $decimals = 5)
    {
        return number_format((float) $value, $decimals, '.', '');
    }
}
