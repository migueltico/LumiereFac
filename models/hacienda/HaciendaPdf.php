<?php

namespace models\hacienda;

use Dompdf\Dompdf;
use Dompdf\Options;

class HaciendaPdf
{
    public function generar($idfe)
    {
        $repo = new HaciendaRepository();
        $doc = $repo->documento($idfe);
        if (!$doc) throw new \RuntimeException('Documento fiscal no encontrado.');
        if (!in_array($doc['tipo'], array('FE', 'TE'), true)) {
            throw new \RuntimeException('El PDF está disponible para facturas y tiquetes.');
        }
        $data = $repo->facturaParaComprobante((int) $doc['idfactura_ref']);
        if (!$data) throw new \RuntimeException('La factura del documento no existe.');
        $factura = $data['factura'];
        $viewData = array(
            'doc' => $doc,
            'factura' => $factura,
            'detalles' => $data['detalles'],
            'emisor' => array(
                'razon_social' => $factura['razon_social'] ?? '',
                'nombre_local' => $factura['nombre_local'] ?? '',
                'cedula_juridica' => $factura['cedula_juridica'] ?? '',
                'direccion' => $factura['emisor_direccion'] ?? '',
                'telefono' => $factura['emisor_telefono'] ?? '',
                'correo_info' => $factura['correo_info'] ?? ($factura['correo_venta'] ?? ''),
            ),
        );
        ob_start();
        extract($viewData);
        include dirname(__DIR__, 2) . '/views/elements/hacienda/documentoPdf.php';
        $html = ob_get_clean();
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return array(
            'pdf' => $dompdf->output(),
            'filename' => 'documento-' . $doc['clave'] . '.pdf',
        );
    }
}
