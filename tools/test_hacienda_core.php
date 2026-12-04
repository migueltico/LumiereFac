<?php
/**
 * Pruebas rápidas del núcleo fiscal, sin enviar a Hacienda ni usar certificados.
 * Uso: php tools/test_hacienda_core.php
 */
chdir(dirname(__DIR__));
require 'config/config.php';
require 'vendor/autoload.php';

$errores = array();
function ok(&$errores, $nombre, $condicion, $detalle = '')
{
    if ($condicion) {
        echo "OK   " . $nombre . "\n";
    } else {
        $errores[] = $nombre . ($detalle ? ': ' . $detalle : '');
        echo "FAIL " . $nombre . ($detalle ? ': ' . $detalle : '') . "\n";
    }
}

foreach (array('FE', 'TE', 'NC', 'ND') as $tipo) {
    $key = \models\hacienda\HaciendaKey::generar('2026-12-04 12:00:00', '3102809405', $tipo, '001', '00001', 1);
    ok($errores, 'Clave ' . $tipo . ' 50 dígitos', strlen($key['clave']) === 50 && ctype_digit($key['clave']), $key['clave']);
    ok($errores, 'Consecutivo ' . $tipo . ' 20 dígitos', strlen($key['consecutivo']) === 20 && ctype_digit($key['consecutivo']), $key['consecutivo']);
}

$base = array(
    'clave' => '50604122600310280940500100001010000000001123456789',
    'proveedorSistemas' => 'Lumiere',
    'codigoActividadEmisor' => '7020.0',
    'numeroConsecutivo' => '00100001010000000001',
    'fechaEmision' => '2026-12-04T12:00:00-06:00',
    'emisor' => array(
        'nombre' => 'LUMIERECOMPAGNIE SRL',
        'identificacion' => array('tipo' => '02', 'numero' => '3102809405'),
        'ubicacion' => array('provincia' => '2', 'canton' => '01', 'distrito' => '01', 'otrasSenas' => 'Alajuela'),
        'telefono' => '50663512727',
        'correoElectronico' => 'admin@lumiere.local',
    ),
    'receptor' => array('nombre' => 'Cliente', 'identificacion' => array('tipo' => '06', 'numero' => '000000000')),
    'condicionVenta' => '01',
    'detalleServicio' => array(array(
        'numeroLinea' => 1, 'codigoCabys' => '8314300000000', 'cantidad' => 1, 'unidadMedida' => 'Unid',
        'detalle' => 'Producto', 'precioUnitario' => 1000, 'montoTotal' => 1000, 'subTotal' => 1000,
        'baseImponible' => 1000,
        'impuestos' => array(array('codigo' => '01', 'codigoTarifa' => '08', 'tarifa' => 13, 'montoImpuesto' => 130)),
        'impuestoNeto' => 130, 'montoTotalLinea' => 1130,
    )),
    'mediosPago' => array(array('tipo' => '01', 'total' => 1130)),
    'resumen' => array(
        'totalVenta' => 1000, 'totalDescuentos' => 0, 'totalVentaNeta' => 1000,
        'totalMercanciasGravadas' => 1000, 'totalMercanciasExentas' => 0,
        'totalGravado' => 1000, 'totalExento' => 0, 'totalImpuesto' => 130, 'totalComprobante' => 1130,
    ),
);
$builder = new \models\hacienda\HaciendaXmlBuilder();
$esperados = array('FE' => 'FacturaElectronica', 'TE' => 'TiqueteElectronico', 'NC' => 'NotaCreditoElectronica', 'ND' => 'NotaDebitoElectronica');
foreach ($esperados as $tipo => $root) {
    $dto = $base;
    if ($tipo === 'NC' || $tipo === 'ND') {
        $dto['informacionReferencia'] = array(array(
            'tipoDoc' => '01', 'numero' => $base['clave'], 'fechaEmision' => '2026-12-04T12:00:00-06:00',
            'codigo' => $tipo === 'NC' ? '01' : '04', 'razon' => 'Ajuste',
        ));
    }
    if ($tipo === 'TE') unset($dto['receptor']);
    $xml = $builder->build($tipo, $dto);
    $dom = new DOMDocument();
    $carga = $dom->loadXML($xml);
    ok($errores, 'XML ' . $tipo . ' parseable', $carga === true);
    ok($errores, 'XML ' . $tipo . ' raíz', $dom->documentElement && $dom->documentElement->localName === $root);
    ok($errores, 'XML ' . $tipo . ' línea', $dom->getElementsByTagName('LineaDetalle')->length === 1);
    if ($tipo === 'NC' || $tipo === 'ND') {
        ok($errores, 'XML ' . $tipo . ' referencia', $dom->getElementsByTagName('InformacionReferencia')->length === 1);
    }
}

$texto = 'secreto de prueba';
$cifrado = \models\hacienda\HaciendaCrypto::encrypt($texto);
ok($errores, 'Cifrado/descifrado', \models\hacienda\HaciendaCrypto::decrypt($cifrado) === $texto);

echo "\n" . (empty($errores) ? 'TODO OK' : 'ERRORES: ' . count($errores)) . "\n";
exit(empty($errores) ? 0 : 1);
