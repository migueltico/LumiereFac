<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\usuariosModel as users;
use Dompdf\Dompdf;
use Dompdf\Options;
//Funciones de ayuda
use config\helper as help;
// la clase debe llamarse igual que el controlador respetando mayusculas
use models\reportesModel as reports;

//excel
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

class reportesController extends view

{
  private function puedeReportes($permiso = 'reportes_modulo')
  {
    return !empty($_SESSION['permisos'][$permiso])
      || stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') !== false;
  }

  private function denegarReportes()
  {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('error' => true, 'msg' => 'No tenés permiso para ver este reporte.'));
  }

  private function catalogoReportes()
  {
    return array(
      array(
        'id' => 'rxfacDia',
        'titulo' => 'Resumen diario',
        'descripcion' => 'Ventas, facturas y cobros por método, agrupados por día.',
        'grupo' => 'Ventas',
        'icono' => 'calendar3',
        'endpoint' => '/reportes/rxfacDia',
        'pdf' => '/reportes/rxfacDiaPDF',
        'excel' => null,
      ),
      array(
        'id' => 'rxfacDiaDetalle',
        'titulo' => 'Facturas detalladas',
        'descripcion' => 'Todas las facturas con sus métodos de pago, caja y totales.',
        'grupo' => 'Ventas',
        'icono' => 'receipt',
        'endpoint' => '/reportes/rxfacDiaDetalle',
        'pdf' => '/reportes/rxfacDiaDetallePDF',
        'excel' => '/reportes/rxfacDiaDetalleExcel',
      ),
      array(
        'id' => 'rxfacDiaDetalleMetodoPago',
        'titulo' => 'Detalle por método de pago',
        'descripcion' => 'Facturas filtradas por efectivo, tarjeta, transferencia o SINPE.',
        'grupo' => 'Ventas',
        'icono' => 'credit-card',
        'endpoint' => '/reportes/rxfacDiaDetalleMetodoPago',
        'pdf' => '/reportes/rxfacDiaDetalleMetodoPagoPDF',
        'excel' => null,
        'filtroMetodo' => true,
      ),
      array(
        'id' => 'rxVentasCliente',
        'titulo' => 'Facturas por cliente',
        'descripcion' => 'Listado cronológico de facturas emitidas a clientes.',
        'grupo' => 'Ventas',
        'icono' => 'person-lines-fill',
        'endpoint' => '/reportes/rxFacturasXCliente',
        'pdf' => '/reportes/rxFacturasXClientePDF',
        'excel' => null,
      ),
      array(
        'id' => 'rxCajas',
        'titulo' => 'Cierres de caja',
        'descripcion' => 'Aperturas, cierres, montos contados y diferencias por caja.',
        'grupo' => 'Operación',
        'icono' => 'safe2',
        'endpoint' => '/reportes/rxCajas',
        'pdf' => '/reportes/rxCajas',
        'excel' => null,
        'nuevo' => true,
      ),
      array(
        'id' => 'rxMetodosPago',
        'titulo' => 'Resumen por método',
        'descripcion' => 'Cuánto se cobró por efectivo, tarjeta, transferencia y SINPE.',
        'grupo' => 'Análisis',
        'icono' => 'wallet2',
        'endpoint' => '/reportes/rxMetodosPago',
        'pdf' => '/reportes/rxMetodosPago',
        'excel' => null,
        'nuevo' => true,
      ),
      array(
        'id' => 'rxProductos',
        'titulo' => 'Productos vendidos',
        'descripcion' => 'Unidades, ventas y facturas por producto, con stock actual.',
        'grupo' => 'Análisis',
        'icono' => 'box-seam',
        'endpoint' => '/reportes/rxProductos',
        'pdf' => '/reportes/rxProductos',
        'excel' => null,
        'nuevo' => true,
      ),
      array(
        'id' => 'rxClientes',
        'titulo' => 'Clientes frecuentes',
        'descripcion' => 'Clientes con más compras, ticket promedio y última compra.',
        'grupo' => 'Análisis',
        'icono' => 'people-fill',
        'endpoint' => '/reportes/rxClientes',
        'pdf' => '/reportes/rxClientes',
        'excel' => null,
        'nuevo' => true,
      ),
    );
  }

  private function agruparDetallePorFecha($rows)
  {
    $agrupado = array();
    foreach ($rows as $row) {
      $fecha = $row['fecha'];
      if (!isset($agrupado[$fecha])) {
        $agrupado[$fecha] = array('fecha' => $fecha, 'caja' => $row['caja'] ?? '', 'rows' => array());
      }
      $agrupado[$fecha]['rows'][] = $row;
    }
    return $agrupado;
  }

  private function rangoReporte($origen = 'POST')
  {
    $entrada = $origen === 'GET' ? $_GET : $_POST;
    $inicio = trim((string) ($entrada['dateInit'] ?? ''));
    $fin = trim((string) ($entrada['dateEnd'] ?? ''));
    $tz = new \DateTimeZone('America/Costa_Rica');
    $hoy = new \DateTime('now', $tz);
    if ($inicio === '') $inicio = $hoy->format('Y-m-01');
    if ($fin === '') $fin = $hoy->format('Y-m-t');
    $valida = function ($fecha) {
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) return false;
      $d = \DateTime::createFromFormat('Y-m-d', $fecha);
      return $d && $d->format('Y-m-d') === $fecha;
    };
    if (!$valida($inicio) || !$valida($fin) || $inicio > $fin) {
      http_response_code(422);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(array('error' => true, 'msg' => 'El rango de fechas no es válido.'));
      return null;
    }
    if (strtotime($fin) - strtotime($inicio) > 731 * 86400) {
      http_response_code(422);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(array('error' => true, 'msg' => 'El rango máximo permitido es de 2 años.'));
      return null;
    }
    return array('start' => $inicio, 'end' => $fin);
  }

  public function index()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $icon = help::icon();
    $data["icons"] =  $icon['icons'];
    $data["reportesCatalogo"] = $this->catalogoReportes();
    echo view::renderElement('facturacion/facturacionReportes', $data);
  }
  public function rxCajas()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $datos = reports::rxCajas($rango['start'], $rango['end']);
    $data['rowsCajas'] = $datos['data'] ?? array();
    $data['dateInit'] = $rango['start'];
    $data['dateEnd'] = $rango['end'];
    echo view::renderElement('reportes/Rxtipo/Cajas/Cajas', $data);
  }
  public function rxfacDia()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $icon = help::icon();
    $data["icons"] =  $icon['icons'];
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $datos = reports::rxfacDia($dateInit, $dateEnd);
    $data["rowsDiarios"] = $datos['data'];
    echo view::renderElement('reportes/Rxtipo/ReporteFacturasPorDia/ReporteFacturasPorDia', $data);
  }
  public function rxfacDiaDetalle()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $icon = help::icon();
    $data["icons"] =  $icon['icons'];
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $datos = reports::rxfacDiaDetalle($dateInit, $dateEnd);
    $data["rowsDetalles"] = $datos['data'];
    $data['data'] = $this->agruparDetallePorFecha($data["rowsDetalles"]);
    echo view::renderElement('reportes/Rxtipo/ReporteFacturasPorDiaDetalle/ReporteFacturasPorDiaDetalle', $data);
  }
  public function rxfacDiaDetalleExcel()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $spreadsheet = new Spreadsheet();

    // Set document properties
    $spreadsheet->getProperties()->setCreator("TEST")
      ->setLastModifiedBy('Maarten Balliauw')
      ->setTitle('Reporte de Facturas Diarias Detallada')
      ->setSubject('Reporte de Facturas Diarias Detallada')
      ->setDescription('Reporte de Facturas Diarias Detallada')
      ->setKeywords('Reporte ,Facturas,Detallada')
      ->setCategory('Reporte');

    // Add some data


    //$dateInit = "2021-06-16";
    //$dateEnd = "2021-06-18";
    $rango = $this->rangoReporte('GET');
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $datos = reports::rxfacDiaDetalle($dateInit, $dateEnd);
    $data["rowsDetalles"] = $datos['data'];
    $fechasArray = [];
    $rowPerDate = [];
    // var_dump($datos);exit;
    foreach ($data["rowsDetalles"] as $row) {

      array_push($fechasArray, $row["fecha"]);
    }
    $fechasArray = array_unique($fechasArray);
    foreach ($fechasArray as $key => $fecha) {
      foreach ($data["rowsDetalles"] as $row) {
        if ($row["fecha"] == $fecha) {
          if (isset($rowPerDate[$fecha])) {
            array_push($rowPerDate[$fecha]['rows'], $row);
          } else {
            $rowPerDate[$fecha]['rows'] = [];
            $rowPerDate[$fecha]['fecha'] = $fecha;
            $rowPerDate[$fecha]['caja'] = $row['caja'];
            array_push($rowPerDate[$fecha]['rows'], $row);
          }
        }
      }
    }



    $row = 1;

    //TITULO
    $spreadsheet->getActiveSheet()->setCellValue('A' . $row, "Caja");
    $spreadsheet->getActiveSheet()->setCellValue('B' . $row, "Fecha");
    $spreadsheet->getActiveSheet()->setCellValue('C' . $row, "#Doc");
    $spreadsheet->getActiveSheet()->setCellValue('D' . $row, "Tipo Doc");
    $spreadsheet->getActiveSheet()->setCellValue('E' . $row, "Tipo Venta");
    $spreadsheet->getActiveSheet()->setCellValue('F' . $row, "#Fac Ref");
    $spreadsheet->getActiveSheet()->setCellValue('G' . $row, "Monto Efectivo");
    $spreadsheet->getActiveSheet()->setCellValue('H' . $row, "Monto Tarjeta");
    $spreadsheet->getActiveSheet()->setCellValue('I' . $row, "#Tarjetas");
    $spreadsheet->getActiveSheet()->setCellValue('J' . $row, "Monto Transferencia");
    $spreadsheet->getActiveSheet()->setCellValue('K' . $row, "Banco");
    $spreadsheet->getActiveSheet()->setCellValue('L' . $row, "#Transf");
    $spreadsheet->getActiveSheet()->setCellValue('M' . $row, "Monto SINPE");
    $spreadsheet->getActiveSheet()->setCellValue('N' . $row, "Descuento");
    $spreadsheet->getActiveSheet()->setCellValue('O' . $row, "Impuesto");
    $spreadsheet->getActiveSheet()->setCellValue('P' . $row, "Total");

    //STYLES
    $spreadsheet->getActiveSheet()->getStyle('A' . $row . ":" . 'P' . $row)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('AAAAAA');
    $spreadsheet->getActiveSheet()->getStyle('A:P')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    foreach (range('A', 'P') as $col) {
      $spreadsheet->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);
    }
    $spreadsheet->getActiveSheet()->getColumnDimension('A')->setWidth(10);
    $spreadsheet->getActiveSheet()->getColumnDimension('C')->setWidth(15);
    $spreadsheet->getActiveSheet()->getColumnDimension('F')->setWidth(15);
    $spreadsheet->getActiveSheet()->getColumnDimension('P')->setWidth(15);

    $row++;
    foreach ($rowPerDate as $fecha => $data) {
      foreach ($data['rows'] as $rows) {
        $extra_tarjetas = $rows['n_tarjeta'];
        if ($rows["n_tarjeta_multi"] != "" || $rows["n_tarjeta_multi"] != null) {
          $tarjetas_varias = explode(";", $rows["n_tarjeta_multi"]);
          foreach ($tarjetas_varias as $tarjeta) {
            $tarjeta = explode(",", $tarjeta);
            $extra_tarjetas .= ", " . $tarjeta[0];
          }
        }

        //CELLS VALUE
        $spreadsheet->getActiveSheet()->setCellValue('A' . $row, $rows['caja']);
        $fechaHora = $rows['fechaTime'] ?? $rows['fecha'];
        $fechaHora = !empty($fechaHora) ? date('d/m/Y h:i A', strtotime($fechaHora)) : '';
        $spreadsheet->getActiveSheet()->setCellValue('B' . $row, $fechaHora);
        $spreadsheet->getActiveSheet()->setCellValue('C' . $row, $rows['docNum']);
        $spreadsheet->getActiveSheet()->setCellValue('D' . $row, $rows['doc']);
        $spreadsheet->getActiveSheet()->setCellValue('E' . $row, $rows['tipoDoc']);
        $spreadsheet->getActiveSheet()->setCellValue('F' . $row, $rows['docRef'] ?? "N/A");
        $spreadsheet->getActiveSheet()->setCellValue('G' . $row, $rows['efectivo']);
        $spreadsheet->getActiveSheet()->setCellValue('H' . $row, $rows['tarjeta']);
        $spreadsheet->getActiveSheet()->setCellValue('I' . $row, trim($extra_tarjetas) ?? "N/A");
        $spreadsheet->getActiveSheet()->setCellValue('J' . $row, $rows['transferencia']);
        $spreadsheet->getActiveSheet()->setCellValue('K' . $row, trim($rows['banco']) ?? "N/A");
        $spreadsheet->getActiveSheet()->setCellValue('L' . $row, trim($rows['referencia_t']) ?? "N/A");
        $spreadsheet->getActiveSheet()->setCellValue('M' . $row, $rows['sinpe'] ?? 0);
        $spreadsheet->getActiveSheet()->setCellValue('N' . $row, $rows['descuento']);
        $spreadsheet->getActiveSheet()->setCellValue('O' . $row, $rows['impuesto']);
        $spreadsheet->getActiveSheet()->setCellValue('P' . $row, $rows['total']);


        //STYLES CELLS
        $spreadsheet->getActiveSheet()->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $spreadsheet->getActiveSheet()->getStyle('B' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        $spreadsheet->getActiveSheet()->getStyle('G' . $row)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $spreadsheet->getActiveSheet()->getStyle('H' . $row)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $spreadsheet->getActiveSheet()->getStyle('J' . $row)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $spreadsheet->getActiveSheet()->getStyle('M' . $row)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $spreadsheet->getActiveSheet()->getStyle('N' . $row)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $spreadsheet->getActiveSheet()->getStyle('O' . $row)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $spreadsheet->getActiveSheet()->getStyle('P' . $row)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

        $spreadsheet->getActiveSheet()->getStyle('G' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('H' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('J' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('K' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('L' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('M' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('N' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('O' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->getActiveSheet()->getStyle('P' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);


        $row++;
      }
    }
    //var_dump( $rowPerDate);exit;
    // Rename worksheet
    $spreadsheet->getActiveSheet()->setTitle('Facturas Diarias Detallada');

    // Set active sheet index to the first sheet, so Excel opens this as the first sheet
    $spreadsheet->setActiveSheetIndex(0);

    // Redirect output to a client’s web browser (Xlsx)
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Facturas_Diarias_Detallada.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit;
  }


  public function rxfacDiaDetalleMetodoPago()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $icon = help::icon();
    $data["icons"] =  $icon['icons'];
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $metodo = (int) ($_POST['metodo'] ?? 0);
    if (!in_array($metodo, array(1, 2, 3, 4), true)) {
      http_response_code(422);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(array('error' => true, 'msg' => 'El método de pago no es válido.'));
      return;
    }
    $datos = reports::rxfacDiaDetalleMetodoPago($dateInit, $dateEnd, $metodo);
    $data["rowsDetalles"] = $datos['data'];
    $fechasArray = [];
    $rowPerDate = [];
    foreach ($data["rowsDetalles"] as $row) {

      array_push($fechasArray, $row["fecha"]);
    }
    $fechasArray = array_unique($fechasArray);
    asort($fechasArray);
    foreach ($fechasArray as $key => $fecha) {
      foreach ($data["rowsDetalles"] as $row) {
        if ($row["fecha"] == $fecha) {
          if (isset($rowPerDate[$fecha])) {
            array_push($rowPerDate[$fecha]['rows'], $row);
          } else {
            $rowPerDate[$fecha]['rows'] = [];
            $rowPerDate[$fecha]['fecha'] = $fecha;
            $rowPerDate[$fecha]['caja'] = $row['caja'];
            array_push($rowPerDate[$fecha]['rows'], $row);
          }
        }
      }
    }
    $data['data'] = $rowPerDate;
    echo view::renderElement('reportes/Rxtipo/ReporteFacturasDetalladasPorMetodoPago/ReporteFacturasDetalladasPorMetodoPago', $data);
  }
  public function rxfacDiaDetallePDF()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $datos = reports::rxfacDiaDetalle($dateInit, $dateEnd);
    $data["rowsDetalles"] = $datos['data'];
    $fechasArray = [];
    $rowPerDate = [];
    foreach ($data["rowsDetalles"] as $row) {

      array_push($fechasArray, $row["fecha"]);
    }
    $fechasArray = array_unique($fechasArray);
    asort($fechasArray);
    foreach ($fechasArray as $key => $fecha) {
      foreach ($data["rowsDetalles"] as $row) {
        if ($row["fecha"] == $fecha) {
          if (isset($rowPerDate[$fecha])) {
            array_push($rowPerDate[$fecha]['rows'], $row);
          } else {
            $rowPerDate[$fecha]['rows'] = [];
            $rowPerDate[$fecha]['fecha'] = $fecha;
            $rowPerDate[$fecha]['caja'] = $row['caja'];
            array_push($rowPerDate[$fecha]['rows'], $row);
          }
        }
      }
    }
    $data['data'] = $rowPerDate;
    return view::renderElement('reportes/Rxtipo/ReporteFacturasPorDiaDetalle/ReporteFacturasPorDiaDetallePDF', $data);
  }
  public function rxfacDiaDetalleMetodoPagoPDF()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $metodo = (int) ($_POST['metodo'] ?? 0);
    if (!in_array($metodo, array(1, 2, 3, 4), true)) {
      http_response_code(422);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(array('error' => true, 'msg' => 'El método de pago no es válido.'));
      return;
    }
    $datos = reports::rxfacDiaDetalleMetodoPago($dateInit, $dateEnd, $metodo);
    $data["rowsDetalles"] = $datos['data'];
    $fechasArray = [];
    $rowPerDate = [];
    foreach ($data["rowsDetalles"] as $row) {

      array_push($fechasArray, $row["fecha"]);
    }
    $fechasArray = array_unique($fechasArray);
    asort($fechasArray);
    foreach ($fechasArray as $key => $fecha) {
      foreach ($data["rowsDetalles"] as $row) {
        if ($row["fecha"] == $fecha) {
          if (isset($rowPerDate[$fecha])) {
            array_push($rowPerDate[$fecha]['rows'], $row);
          } else {
            $rowPerDate[$fecha]['rows'] = [];
            $rowPerDate[$fecha]['fecha'] = $fecha;
            $rowPerDate[$fecha]['caja'] = $row['caja'];
            array_push($rowPerDate[$fecha]['rows'], $row);
          }
        }
      }
    }
    $data['data'] = $rowPerDate;
    return view::renderElement('reportes/Rxtipo/ReporteFacturasDetalladasPorMetodoPago/ReporteFacturasDetalladasPorMetodoPagoPDF', $data);
  }
  public function rxfacDiaPDF()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $datos = reports::rxfacDia($dateInit, $dateEnd);
    $data["rowsDiarios"] = $datos['data'];
    return view::renderElement('reportes/Rxtipo/ReporteFacturasPorDia/ReporteFacturasPorDiaPDF', $data);
  }
  public function rxFacturasXCliente()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $icon = help::icon();
    $data["icons"] =  $icon['icons'];
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $datos = reports::rxFacturasXCliente($dateInit, $dateEnd);
    $data["ventasRows"] = $datos['data'];
    return view::renderElement('reportes/Rxtipo/RxFacturasXCliente/rxFacturasXCliente', $data);
  }
  public function rxFacturasXClientePDF()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $dateInit = $rango['start'];
    $dateEnd = $rango['end'];
    $datos = reports::rxFacturasXCliente($dateInit, $dateEnd);
    $data["ventasRows"] = $datos['data'];
    return view::renderElement('reportes/Rxtipo/RxFacturasXCliente/rxFacturasXClientePDF', $data);
  }





  public function rxMetodosPago()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $datos = reports::rxMetodosPago($rango['start'], $rango['end']);
    $rows = $datos['data'] ?? array();
    $total = 0.0;
    foreach ($rows as $fila) $total += (float) $fila['total'];
    foreach ($rows as &$fila) {
      $fila['participacion'] = $total > 0 ? ((float) $fila['total'] / $total) * 100 : 0;
    }
    unset($fila);
    $data['rowsMetodos'] = $rows;
    $data['totalGeneral'] = $total;
    $data['dateInit'] = $rango['start'];
    $data['dateEnd'] = $rango['end'];
    echo view::renderElement('reportes/Rxtipo/ResumenMetodosPago/ResumenMetodosPago', $data);
  }

  public function rxProductos()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $datos = reports::rxProductos($rango['start'], $rango['end']);
    $data['rowsProductos'] = $datos['data'] ?? array();
    $data['dateInit'] = $rango['start'];
    $data['dateEnd'] = $rango['end'];
    echo view::renderElement('reportes/Rxtipo/ProductosVendidos/ProductosVendidos', $data);
  }

  public function rxClientes()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $rango = $this->rangoReporte();
    if (!$rango) return;
    $datos = reports::rxClientes($rango['start'], $rango['end']);
    $data['rowsClientes'] = $datos['data'] ?? array();
    $data['dateInit'] = $rango['start'];
    $data['dateEnd'] = $rango['end'];
    echo view::renderElement('reportes/Rxtipo/ClientesFrecuentes/ClientesFrecuentes', $data);
  }

  public function ReportesFacturacion()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $reporte = $_POST['tipoReporte'];
    switch ($reporte) {
      case 1:
        return false;
        break;
      case 2:
        return true;
        break;
      case 3:
        return false;
        break;
      case 4:
        return false;
        break;
      case 5:
        return false;
        break;
      case 6:
        return false;
        break;
      default:
        return false;
    }
  }

  //
  //**************ETIQUETAS********************** */
  //
  public function Rxtipo()
  {
    if (!$this->puedeReportes()) { $this->denegarReportes(); return; }
    $data = json_decode(file_get_contents("php://input"), true);
    $datos['items'] = $data;
    //print_r($data);
    echo view::renderElement('reportes/Rxtipo/Etiquetas/etiquetasTallaEstilo', $datos);
  }
  public function etiquetasTallaEstilo()
  {
    if (!$this->puedeReportes('impr_modulo')) { $this->denegarReportes(); return; }
    ob_start();
    $data = json_decode(file_get_contents("php://input"), true);
    $datos['items'] = $data;
    //print_r($data);
    echo view::renderElement('reportes/Rxtipo/Etiquetas/etiquetasTallaEstilo', $datos);
    $dompdf = new Dompdf();
    $dompdf->loadHtml(ob_get_clean());
    // (Optional) Setup the paper size and orientation
    $dompdf->render();
    $pdf = $dompdf->output();
    $filename = "Etiquetas";
    file_put_contents($filename, $pdf);
    // Output the generated PDF to Browser
    $dompdf->stream($filename);
  }
  public function etiquetasTallaEstiloPost()
  {
    if (!$this->puedeReportes('impr_modulo')) { $this->denegarReportes(); return; }
    $data = json_decode(file_get_contents("php://input"), true);
    $datos['items'] = $data;
    //print_r($data);
    echo view::renderElement('reportes/Rxtipo/Etiquetas/etiquetasTallaEstilo', $datos);
  }
}
