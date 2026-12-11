<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\productModel as product;
use models\usuariosModel as user;
use models\adminModel as admin;
use models\clientesModel as cliente;
use models\configuracionModel as configSystem;
use models\facturacionModel as fac;
use models\facturaXmlModel as xmlFac;
use models\notasModel as notas;
use config\conexion;
//Funciones de ayuda
use config\helper as help;
use config\cache;
use PhpOffice\PhpSpreadsheet\Calculation\TextData\Replace;

// la clase debe llamarse igual que el controlador respetando mayusculas
class facturacionController extends view

{

    private function paginaActual()
    {
        return max(1, (int) ($_POST['page'] ?? 1));
    }

    private function porPagina($default = 20)
    {
        $valor = (int) ($_POST['porPagina'] ?? $default);
        return in_array($valor, array(20, 50, 100), true) ? $valor : $default;
    }

    private function datosPaginacion($total, $pagina, $porPagina)
    {
        return array(
            'total' => max(0, (int) $total),
            'pagina' => max(1, (int) $pagina),
            'porPagina' => max(1, (int) $porPagina),
        );
    }

    private function puedeFacturacion($permiso)
    {
        return !empty($_SESSION['permisos'][$permiso])
            || stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') !== false;
    }

    private function denegarFacturacion($mensaje = 'No tenés permiso para realizar esta acción.')
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => 'FAC_PERMISO', 'msg' => $mensaje));
    }

    private function cacheKey($seccion, $partes)
    {
        return 'facturacion:' . $seccion . ':' . md5(
            ($_SESSION['db'] ?? 'default') . '|' . implode('|', array_map('strval', $partes))
        );
    }

    private function obtenerCajasHistorial($rango, $usuarioId, $pagina, $porPagina)
    {
        $clave = $this->cacheKey('cajas', array($rango['start'], $rango['end'], $usuarioId, $pagina, $porPagina));
        return cache::remember($clave, cache::CAJAS_TTL, function () use ($rango, $usuarioId, $pagina, $porPagina) {
            return fac::getCajasByRange(
                $rango['start'],
                $rango['end'],
                $usuarioId,
                $porPagina,
                ($pagina - 1) * $porPagina
            );
        });
    }

    private function obtenerPendientesPaginados($busqueda, $tipo, $pagina, $porPagina, $estado = 'todos', $vista = 'activos')
    {
        $clave = $this->cacheKey('pendientes', array($busqueda, $tipo, $pagina, $porPagina, $estado, $vista));
        return cache::remember($clave, cache::PENDIENTES_TTL, function () use ($busqueda, $tipo, $pagina, $porPagina, $estado, $vista) {
            return fac::getPendingFacPaginado($busqueda, $tipo, $porPagina, ($pagina - 1) * $porPagina, $estado, $vista);
        });
    }

    private function obtenerApartadosPaginados($busqueda, $estado, $usuarioAlcance, $pagina, $porPagina)
    {
        $clave = $this->cacheKey('apartados', array($busqueda, $estado, $usuarioAlcance, $pagina, $porPagina));
        return cache::remember($clave, cache::APARTADOS_TTL, function () use ($busqueda, $estado, $usuarioAlcance, $pagina, $porPagina) {
            return fac::apartadosSinCancelarPaginado(
                $busqueda,
                $estado,
                $porPagina,
                ($pagina - 1) * $porPagina,
                $usuarioAlcance
            );
        });
    }

    private function rangoFechas($start, $end, $diasDefault = 30)
    {
        $inicio = \DateTime::createFromFormat('Y-m-d', (string) $start);
        $fin = \DateTime::createFromFormat('Y-m-d', (string) $end);
        if (!$inicio || !$fin || $inicio > $fin) {
            $fin = new \DateTime('today');
            $inicio = (clone $fin)->modify('-' . max(1, (int) $diasDefault) . ' days');
        }
        return array('start' => $inicio->format('Y-m-d'), 'end' => $fin->format('Y-m-d'));
    }

    public function guiaEstado()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id = (int) ($_SESSION['id'] ?? 0);
        $vista = $id > 0 ? user::getGuiaFacturacionVista($id) : 0;
        echo json_encode(array('ok' => true, 'vista' => (bool) $vista));
    }

    public function marcarGuiaVista()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id = (int) ($_SESSION['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(401);
            echo json_encode(array('ok' => false, 'msg' => 'Sesión no válida.'));
            return;
        }
        try {
            user::marcarGuiaFacturacionVista($id);
            echo json_encode(array('ok' => true));
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(array('ok' => false, 'msg' => 'No se pudo guardar el estado de la guía.'));
        }
    }

    public function index()
    {
        if (!$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }

        $info = admin::infoSucursal();
        $info = $info['data'];
        $cliente = cliente::getClienteById(array(":id" => $info['idclienteGenerico']));
        $descuentos = admin::descuentosOnlyFac();
        $icon = help::icon();
        $data["icons"] =  $icon['icons'];
        $data["cliente"] =  $cliente['data'];
        $data["descuentos"] =  $descuentos['data'];
        $data["ultimaFactura"] = fac::getUltimaFacturaUsuario((int) ($_SESSION['id'] ?? 0));
        $data["guiaFacturacionVista"] = user::getGuiaFacturacionVista((int) ($_SESSION['id'] ?? 0));
        $data["redondeoPagosActivo"] = configSystem::entero('redondeo_pagos_activo', 0);
        $data["redondeoPagosMultiplo"] = configSystem::entero('redondeo_pagos_multiplo', 100);
        echo view::renderElement('facturacion/facturacion', $data);
    }
    /**
     * Valida el rango de fechas del historial de cajas.
     * Por defecto abre el mes actual de Costa Rica. Máximo 2 años por consulta.
     */
    private function filtrosSaldosFavor()
    {
        $hoyObj = new \DateTime('now', new \DateTimeZone('America/Costa_Rica'));
        $estado = (string) ($_POST['estado'] ?? 'todos');
        if (!in_array($estado, array('vigentes', 'vencidos', 'todos'), true)) $estado = 'todos';
        $pagina = max(1, (int) ($_POST['page'] ?? 1));
        $porPagina = (int) ($_POST['porPagina'] ?? 20);
        if (!in_array($porPagina, array(20, 50, 100), true)) $porPagina = 20;
        return array(
            'hoy' => $hoyObj->format('Y-m-d'),
            'busqueda' => trim((string) ($_POST['busqueda'] ?? '')),
            'estado' => $estado,
            'pagina' => $pagina,
            'porPagina' => $porPagina,
        );
    }

    private function datosSaldosFavor($filtros)
    {
        $resultado = fac::getSaldosFavorPaginado(
            $filtros['hoy'],
            $filtros['busqueda'],
            $filtros['estado'],
            $filtros['porPagina'],
            ($filtros['pagina'] - 1) * $filtros['porPagina']
        );
        return array(
            'saldos' => $resultado['data'],
            'stats' => fac::getSaldosFavorStats($filtros['hoy']),
            'paginacion' => array(
                'total' => (int) $resultado['total'],
                'pagina' => (int) $filtros['pagina'],
                'porPagina' => (int) $filtros['porPagina'],
            ),
            'filtrosSaldos' => $filtros,
        );
    }

    public function saldosFavor()
    {
        if (!$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $data = $this->datosSaldosFavor($this->filtrosSaldosFavor());
        echo view::renderElement('facturacion/saldosFavor', $data);
    }

    public function saldosFavorBuscar()
    {
        if (!$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $filtros = $this->filtrosSaldosFavor();
        $data = $this->datosSaldosFavor($filtros);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Saldos-Total: ' . (int) $data['paginacion']['total']);
        header('X-Saldos-Vigentes: ' . (int) $data['stats']['vigentes']);
        echo view::renderElement('facturacion/saldosFavorResultado', $data);
    }

    private function rangoCajas($inicioRaw, $finRaw)
    {
        // El corte de cajas se maneja en la zona horaria de Costa Rica,
        // sin depender de la zona configurada en el servidor.
        $hoyObj = new \DateTime('now', new \DateTimeZone('America/Costa_Rica'));
        $hoy = $hoyObj->format('Y-m-d');
        $inicioMes = $hoyObj->format('Y-m-01');
        $finMes = $hoyObj->format('Y-m-t');
        $inicio = trim((string) $inicioRaw);
        $fin = trim((string) $finRaw);
        $error = '';

        $validaFecha = function ($fecha) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) return false;
            $d = \DateTime::createFromFormat('Y-m-d', $fecha);
            return $d && $d->format('Y-m-d') === $fecha;
        };

        if ($inicio === '') $inicio = $inicioMes;
        if ($fin === '') $fin = $finMes;

        if (!$validaFecha($inicio) || !$validaFecha($fin)) {
            return array('start' => $inicioMes, 'end' => $finMes, 'error' => 'Las fechas no son válidas.');
        }
        if ($inicio > $fin) {
            return array('start' => $inicio, 'end' => $fin, 'error' => 'La fecha inicial no puede ser mayor que la final.');
        }
        $dias = (int) floor((strtotime($fin) - strtotime($inicio)) / 86400);
        if ($dias > 731) {
            return array('start' => $inicio, 'end' => $fin, 'error' => 'El rango máximo permitido es de 2 años.');
        }

        return array('start' => $inicio, 'end' => $fin, 'error' => '');
    }

    /**
     * Texto legible para el corte de cajas. Evita que el usuario tenga que
     * deducir el período mirando solo las fechas.
     */
    private function textoRangoCajas($start, $end)
    {
        $meses = array(
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Setiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        );
        $inicio = new \DateTime($start);
        $fin = new \DateTime($end);
        $dias = (int) $inicio->diff($fin)->days + 1;

        $esPrimerDia = $inicio->format('d') === '01';
        $esUltimoDia = $fin->format('d') === $fin->format('t');
        $mismoMes = $inicio->format('Y-m') === $fin->format('Y-m');

        if ($mismoMes) {
            return array(
                'titulo' => $meses[(int) $inicio->format('n')] . ' ' . $inicio->format('Y'),
                'detalle' => ($esPrimerDia && $esUltimoDia ? 'Mes completo' : 'Del ' . $inicio->format('d/m/Y') . ' al ' . $fin->format('d/m/Y'))
                    . ' · ' . $dias . ' día(s)'
            );
        }

        if ($esPrimerDia && $esUltimoDia) {
            return array(
                'titulo' => $meses[(int) $inicio->format('n')] . ' ' . $inicio->format('Y')
                    . ' – ' . $meses[(int) $fin->format('n')] . ' ' . $fin->format('Y'),
                'detalle' => 'Meses completos · ' . $dias . ' día(s)'
            );
        }

        return array(
            'titulo' => $meses[(int) $inicio->format('n')] . ' ' . $inicio->format('Y')
                . ' – ' . $meses[(int) $fin->format('n')] . ' ' . $fin->format('Y'),
            'detalle' => 'Del ' . $inicio->format('d/m/Y') . ' al ' . $fin->format('d/m/Y') . ' · ' . $dias . ' día(s)'
        );
    }

    public function cajas()
    {
        if (!$this->puedeFacturacion('caja_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $icon = help::icon();
        $users = user::getUsers();
        $result = fac::getCajas();
        $rango = $this->rangoCajas($_POST['start'] ?? '', $_POST['end'] ?? '');
        $usuarioId = (int) ($_POST['usuario'] ?? 0);
        $usuariosHabilitados = array_values(array_filter($users['data'] ?? array(), function ($u) {
            return (int) ($u['estado'] ?? 0) === 1;
        }));
        usort($usuariosHabilitados, function ($a, $b) {
            return strcasecmp((string) ($a['nombre'] ?? ''), (string) ($b['nombre'] ?? ''));
        });
        $usuarioSeleccionado = null;
        foreach ($usuariosHabilitados as $usuario) {
            if ((int) $usuario['idusuario'] === $usuarioId) {
                $usuarioSeleccionado = $usuario;
                break;
            }
        }
        if ($usuarioId > 0 && !$usuarioSeleccionado) {
            $usuarioId = 0;
        }
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $cajasHistorial = $this->obtenerCajasHistorial($rango, $usuarioId, $pagina, $porPagina);
        $data["users"] = $users['data'];
        $data["icons"] =  $icon['icons'];
        $data["cajas"] =  $result['data'];
        $data["cajaslast"] =  $cajasHistorial['data'];
        $data["cajasRangoInicio"] = $rango['start'];
        $data["cajasRangoFin"] = $rango['end'];
        $data["cajasError"] = $rango['error'];
        $data["cajasCorte"] = $this->textoRangoCajas($rango['start'], $rango['end']);
        $data["cajasUsuarioId"] = $usuarioId;
        $data["cajasUsuarioNombre"] = $usuarioSeleccionado['nombre'] ?? 'Todos los usuarios';
        $data["cajasUsuarios"] = $usuariosHabilitados;
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($cajasHistorial['total'] ?? 0, $pagina, $porPagina);
        echo view::renderElement('cajas/cajas', $data);
    }

    /**
     * Devuelve solo la tabla del historial para el filtro AJAX.
     */
    public function cajasFiltrar()
    {
        if (!$this->puedeFacturacion('caja_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $rango = $this->rangoCajas($_POST['start'] ?? '', $_POST['end'] ?? '');
        if ($rango['error'] !== '') {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode(array('error' => $rango['error']));
            return;
        }

        $usuarioId = max(0, (int) ($_POST['usuario'] ?? 0));
        if ($usuarioId > 0) {
            $usuarioFiltro = user::getUserById($usuarioId);
            if (!$usuarioFiltro || (int) ($usuarioFiltro['data']['estado'] ?? 0) !== 1) {
                $usuarioId = 0;
            }
        }
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $cajasHistorial = $this->obtenerCajasHistorial($rango, $usuarioId, $pagina, $porPagina);
        $data['cajaslast'] = $cajasHistorial['data'];
        $data['cajasRangoInicio'] = $rango['start'];
        $data['cajasRangoFin'] = $rango['end'];
        $data['cajasCorte'] = $this->textoRangoCajas($rango['start'], $rango['end']);
        $data['porPagina'] = $porPagina;
        $data['paginacion'] = $this->datosPaginacion($cajasHistorial['total'] ?? 0, $pagina, $porPagina);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Cajas-Count: ' . ($cajasHistorial['total'] ?? 0));
        header('X-Cajas-Page: ' . $pagina);
        header('X-Cajas-Por-Pagina: ' . $porPagina);
        header('X-Cajas-Titulo: ' . rawurlencode($data['cajasCorte']['titulo']));
        header('X-Cajas-Detalle: ' . rawurlencode($data['cajasCorte']['detalle']));
        echo view::renderElement('cajas/cajasHistorial', $data);
    }
    public function historialDiario()
    {
        if (!$this->puedeFacturacion('historial_diario_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $icon = help::icon();
        $rango = $this->rangoFechas($_POST['start'] ?? '', $_POST['end'] ?? '', 30);
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $result = fac::getHistorialDiarioPaginado(
            $rango['start'],
            $rango['end'],
            trim((string) ($_POST['busqueda'] ?? '')),
            (int) ($_POST['tipo'] ?? 0),
            $porPagina,
            ($pagina - 1) * $porPagina
        );
        $data["icons"] =  $icon['icons'];
        $data["facturas"] =  $result['data'];
        $data["historialRango"] = $rango;
        $data["historialBusqueda"] = trim((string) ($_POST['busqueda'] ?? ''));
        $data["historialTipo"] = (int) ($_POST['tipo'] ?? 0);
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($result['total'], $pagina, $porPagina);
        echo view::renderElement('facturacion/historialDiario', $data);
    }
    public function historialDiarioContent()
    {
        if (!$this->puedeFacturacion('historial_diario_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $icon = help::icon();
        $rango = $this->rangoFechas($_POST['start'] ?? '', $_POST['end'] ?? '', 30);
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $result = fac::getHistorialDiarioPaginado(
            $rango['start'],
            $rango['end'],
            trim((string) ($_POST['busqueda'] ?? '')),
            (int) ($_POST['tipo'] ?? 0),
            $porPagina,
            ($pagina - 1) * $porPagina
        );
        $data["icons"] =  $icon['icons'];
        $data["facturas"] =  $result['data'];
        $data["historialRango"] = $rango;
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($result['total'], $pagina, $porPagina);
        header('X-Historial-Total: ' . (int) $result['total']);
        echo view::renderElement('facturacion/historialDiarioRows', $data);
    }
    public function marcarProcesada()
    {
        if (!$this->puedeFacturacion('historial_diario_modulo')) {
            $this->denegarFacturacion('No tenés permiso para marcar facturas como procesadas.');
            return;
        }
        $fac = (int) ($_POST['fac'] ?? 0);
        $accion = isset($_POST['accion']) ? (string) $_POST['accion'] : null;
        $result = fac::marcarFacturaProcesada($fac, (int) ($_SESSION['id'] ?? 0), $accion);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
    }

    public function lastFactRePrint()
    {
        if (!$this->puedeFacturacion('reprint_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $icon = help::icon();
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $result = fac::lastFactRePrintPaginado(
            trim((string) ($_POST['busqueda'] ?? '')),
            $porPagina,
            ($pagina - 1) * $porPagina
        );
        $data["icons"] =  $icon['icons'];
        $data["facturas"] =  $result['data'];
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($result['total'], $pagina, $porPagina);
        header('X-Reprint-Total: ' . (int) $result['total']);
        echo view::renderElement('facturacion/lastFactRePrint', $data);
    }
    public function reprintFact()
    {
        if (!$this->puedeFacturacion('reprint_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $fac = (int) ($_POST['fac'] ?? 0);
        $result = fac::getFacToRePrint($fac);
        if ($fac <= 0 || empty($result['header']['data'][0])) {
            http_response_code(404);
            header('Content-Type: text/html; charset=utf-8');
            echo '<div class="sec-empty">La factura no existe o no se puede reimprimir.</div>';
            return;
        }
        $header = $result['header']['data'][0];
        $rows = $result['rows']['data'] ?? array();
        $cantidadArticulos = 0;
        $cantidadArticulos = 0;
        foreach ($rows as $row) {
            $cantidadArticulos += $row['cantidad'];
        }

        $data["items"] =  $rows;
        $data["facturas"] =  $result;
        $Sucursal = admin::infoSucursal()['data'];
        $data["Sucursal"] = $Sucursal;
        $data["nameCliente"] =  $header['cliente'];
        $data["nameVendedor"] =  $header['cajero'];
        $data["monto_envio"] =  $header['monto_envio'] ?? 0;
        $data["tipoVenta"] =  $header['tipo'];
        $data["descuento"] =  $header['descuento'];
        $data["fecha"] =  $header['fecha'];
        $data["subtotal_descuento"] = $header['total'] - $header['monto_envio'] - $header['impuesto'];
        $data["iva"] =  $header['impuesto'];
        $data["total"] =  $header['total'];
        $otherCards = null;
        if ($header['otherCards'] != "") {
            $otherCards = explode(";", $header['otherCards']);
        }
        $methodPay = array("methodPay" => array());
        if ($header['monto_efectivo'] != 0 && $header['monto_efectivo'] != null) {
            $efectivo = array("methods" => array(
                "monto" => $header['monto_efectivo'],
                "montoWithFormat" => number_format($header['monto_efectivo'], '2', '.', ','),
                "tipo" => 'efectivo'
            ));
            array_push($methodPay["methodPay"], $efectivo);
        }
        if ($header['monto_tarjeta'] != 0 && $header['monto_tarjeta'] != null) {
            $efectivo = array("methods" => array(
                "monto" => $header['monto_tarjeta'],
                "montoWithFormat" => number_format($header['monto_tarjeta'], '2', '.', ','),
                "tipo" => 'tarjeta',
                "tarjeta" => $header['numero_tarjeta'],
                "hasMore" => true,
                'extraCards' => array()
            ));
            array_push($methodPay["methodPay"], $efectivo);
        }
        if ($otherCards !== null) {
            foreach ($otherCards as $tarjeta) {
                $card = explode(",", $tarjeta);
                $monto = $card[1];
                $idcard = $card[0];
                $tipo = $card[2];
                $arrayData = array(
                    "monto" => $monto,
                    "montoWithFormat" => number_format($monto, '2', '.', ','),
                    "tipo" => $tipo,
                    "tarjeta" => $idcard,

                );
                array_push($methodPay["methodPay"][1]['methods']['extraCards'], $arrayData);
            }
        }
        if ($header['monto_transferencia'] != 0 && $header['monto_transferencia'] != null) {
            $transferencia = array("methods" => array(
                "monto" => $header['monto_transferencia'],
                "montoWithFormat" => number_format($header['monto_transferencia'], '2', '.', ','),
                "tipo" => 'transferencia',
                "referencia" => $header['referencia_transferencia'],
                "banco" => $header['banco_transferencia']

            ));
            array_push($methodPay["methodPay"], $transferencia);
        }
        if ($header['monto_sinpe'] != 0 && $header['monto_sinpe'] != null) {
            $sinpe = array("methods" => array(
                "monto" => $header['monto_sinpe'],
                "montoWithFormat" => number_format($header['monto_sinpe'], '2', '.', ','),
                "tipo" => 'sinpe',
                "referencia" => $header['referencia_sinpe']
            ));
            array_push($methodPay["methodPay"], $sinpe);
        }





        $data["cantidadArticulos"] =  $cantidadArticulos;
        $data["methodPay"] =  $methodPay["methodPay"];
        $data["modalidadPago"] = (string) ($header['modalidad_pago'] ?? 'contado');
        $data["saldoPendienteEnvio"] = max(0, (float) $header['total'] - (float) $header['monto_efectivo'] - (float) $header['monto_tarjeta'] - (float) $header['monto_transferencia'] - (float) $header['monto_sinpe'] - (float) ($header['multipago_total'] ?? 0));
        $data["factura"] =  array(
            "fac" => $header['fac'],
            "tipo" => $header['tipo'],
            "envio_persona" => $header['envio_persona'] ?? '',
            "envio_telefono" => $header['envio_telefono'] ?? '',
            "envio_direccion" => $header['envio_direccion'] ?? '',
            "envio_referencia" => $header['envio_referencia'] ?? '',
            "envio_notas" => $header['envio_notas'] ?? '',
        );
        echo view::renderElement('facturas/facturaVentaReprint', $data);
    }
    public function searchFacByNumber()
    {
        $icon = help::icon();
        $fac = (int) $_POST['fac'];

        if ($fac == '' || $fac == null) {
            $this->lastFactRePrint();
            return;
        }
        $result = fac::searchFacByNumber($fac);
        $data["icons"] =  $icon['icons'];
        $data["facturas"] =  $result;
        echo view::renderElement('facturacion/lastFactRePrint', $data);
    }
    public function searchFacByNumberGeneral()
    {
        $icon = help::icon();
        $fac = (int) $_POST['fac'];

        if ($fac == '' || $fac == null) {
            $this->lastFactRePrint();
            return;
        }
        $result = fac::searchFacByNumber($fac);
        $data["icons"] =  $icon['icons'];
        $data["facturas"] =  $result;
        echo view::renderElement('facturacion/facturaReporte', $data);
    }
    public function cambiosSaldos()
    {
        if (!$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $busqueda = trim((string) ($_POST['busqueda'] ?? ''));
        $clientes = array();
        if ($busqueda !== '') {
            $clientes = fac::buscarClientesConsulta($busqueda, 8);
            if (!$clientes && ctype_digit($busqueda)) {
                $factura = fac::buscarFacturaConsulta((int) $busqueda);
                if ($factura) {
                    $clientes[] = array(
                        'idcliente' => (int) $factura['idcliente'],
                        'nombre' => (string) $factura['cliente'],
                        'cedula' => (string) ($factura['cedula'] ?? ''),
                        'telefono' => (string) ($factura['telefono'] ?? ''),
                    );
                }
            }
        }
        $bloques = array();
        foreach ($clientes as $cliente) {
            $cuenta = fac::getFacturasSaldoCliente((int) $cliente['idcliente'], 12);
            $saldoCliente = 0.0;
            foreach ($cuenta['facturas'] as $facturaSaldo) {
                $saldoCliente += (float) ($facturaSaldo['saldo_favor'] ?? 0);
            }
            $bloques[] = array(
                'cliente' => $cliente,
                'facturas' => $cuenta['facturas'],
                'saldo_total' => $saldoCliente,
            );
        }
        // Primero los clientes que sí tienen saldo disponible, para que una
        // búsqueda amplia no esconda el caso útil entre homónimos.
        usort($bloques, function ($a, $b) {
            if (($a['saldo_total'] ?? 0) == ($b['saldo_total'] ?? 0)) {
                return strcmp((string) ($a['cliente']['nombre'] ?? ''), (string) ($b['cliente']['nombre'] ?? ''));
            }
            return (($b['saldo_total'] ?? 0) <=> ($a['saldo_total'] ?? 0));
        });
        $data = array(
            'busqueda' => $busqueda,
            'clientes' => $clientes,
            'bloques' => $bloques,
            'hoy' => (new \DateTime('now', new \DateTimeZone('America/Costa_Rica')))->format('Y-m-d'),
        );
        header('Content-Type: text/html; charset=utf-8');
        echo view::renderElement('facturacion/cambiosSaldosResultado', $data);
    }

    public function consultaCuenta()
    {
        if (!$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $tipo = (string) ($_POST['tipo'] ?? 'cliente');
        $busqueda = trim((string) ($_POST['busqueda'] ?? ''));
        $idcliente = (int) ($_POST['idcliente'] ?? 0);
        $fac = (int) ($_POST['fac'] ?? 0);
        $data = array('cuenta' => null, 'clientes' => array(), 'error' => '', 'busqueda' => $busqueda, 'tipo' => $tipo);

        if ($tipo === 'factura') {
            if ($busqueda !== '' && $fac <= 0) $fac = (int) preg_replace('/\D+/', '', $busqueda);
            $factura = $fac > 0 ? fac::buscarFacturaConsulta($fac) : null;
            if (!$factura) {
                $data['error'] = $fac > 0 ? 'No se encontró la factura #' . $fac . '.' : 'Ingresá un número de factura.';
            } else {
                $data['cuenta'] = fac::getCuentaClienteConsulta((int) $factura['idcliente'], (int) $factura['consecutivo']);
            }
        } else {
            if ($idcliente > 0) {
                $data['cuenta'] = fac::getCuentaClienteConsulta($idcliente);
                if (!$data['cuenta']) $data['error'] = 'El cliente no existe o está inactivo.';
            } elseif ($busqueda !== '') {
                $clientes = fac::buscarClientesConsulta($busqueda);
                if (count($clientes) === 1) {
                    $data['cuenta'] = fac::getCuentaClienteConsulta((int) $clientes[0]['idcliente']);
                } elseif (count($clientes) > 1) {
                    $data['clientes'] = $clientes;
                } else {
                    $data['error'] = 'No se encontraron clientes con ese nombre, cédula, teléfono o correo.';
                }
            }
        }
        header('Content-Type: text/html; charset=utf-8');
        echo view::renderElement('facturacion/consultaCuentaResultado', $data);
    }

    private function usuarioAlcanceApartados()
    {
        return strpos(strtoupper((string) ($_SESSION['rolname'] ?? '')), 'ADMIN') !== false
            ? 0
            : (int) $_SESSION['id'];
    }

    public function apartadosSinCancelar()
    {
        if (!$this->puedeFacturacion('Apartados_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $icon = help::icon();
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $usuarioAlcance = $this->usuarioAlcanceApartados();
        $result = $this->obtenerApartadosPaginados(
            trim((string) ($_POST['busqueda'] ?? '')),
            (string) ($_POST['estadoApartado'] ?? 'abiertos'),
            $usuarioAlcance,
            $pagina,
            $porPagina
        );
        $data["icons"] =  $icon['icons'];
        $data["facturas"] =  $result['data'];
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($result['total'], $pagina, $porPagina);
        $data["apartadosEstado"] = (string) ($_POST['estadoApartado'] ?? 'abiertos');
        $data["apartadosBusqueda"] = trim((string) ($_POST['busqueda'] ?? ''));
        $data["apartadosTodosUsuarios"] = $usuarioAlcance === 0;
        echo view::renderElement('facturacion/apartadosSinCancelar', $data);
    }

    public function apartadosTabla()
    {
        if (!$this->puedeFacturacion('Apartados_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $usuarioAlcance = $this->usuarioAlcanceApartados();
        $result = $this->obtenerApartadosPaginados(
            trim((string) ($_POST['busqueda'] ?? '')),
            (string) ($_POST['estadoApartado'] ?? 'abiertos'),
            $usuarioAlcance,
            $pagina,
            $porPagina
        );
        $data["facturas"] =  $result['data'];
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($result['total'], $pagina, $porPagina);
        header('X-Apartados-Total: ' . (int) $result['total']);
        echo view::renderElement('facturacion/apartadosRows', $data);
    }

    public function pendientes()
    {
        if (!$this->puedeFacturacion('fac_pend_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $icon = help::icon();
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $fac = $this->obtenerPendientesPaginados(
            trim((string) ($_POST['busqueda'] ?? '')),
            (int) ($_POST['tipoPendiente'] ?? 0),
            $pagina,
            $porPagina,
            (string) ($_POST['estadoPendiente'] ?? 'todos'),
            (string) ($_POST['vistaPendiente'] ?? 'activos')
        );
        $data["facturas"] = $fac['data'];
        $data["icons"] =  $icon['icons'];
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($fac['total'], $pagina, $porPagina);
        $data["pendientesBusqueda"] = trim((string) ($_POST['busqueda'] ?? ''));
        $data["pendientesTipo"] = (int) ($_POST['tipoPendiente'] ?? 0);
        $data["pendientesEstado"] = (string) ($_POST['estadoPendiente'] ?? 'todos');
        $data["pendientesVista"] = (string) ($_POST['vistaPendiente'] ?? 'activos');
        $data["pendientesStats"] = fac::getPendientesEstadisticas();
        echo view::renderElement('facturacion/facturas_pendientes', $data);
    }

    public function pendientesTabla()
    {
        if (!$this->puedeFacturacion('fac_pend_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $fac = $this->obtenerPendientesPaginados(
            trim((string) ($_POST['busqueda'] ?? '')),
            (int) ($_POST['tipoPendiente'] ?? 0),
            $pagina,
            $porPagina,
            (string) ($_POST['estadoPendiente'] ?? 'todos'),
            (string) ($_POST['vistaPendiente'] ?? 'activos')
        );
        $data["facturas"] = $fac['data'];
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($fac['total'], $pagina, $porPagina);
        header('X-Pendientes-Total: ' . (int) $fac['total']);
        echo view::renderElement('facturacion/facturasTable', $data);
    }

    public function reprint()
    {
        if (!$this->puedeFacturacion('reprint_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $icon = help::icon();
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina(20);
        $fac = fac::lastFactRePrintPaginado(
            trim((string) ($_POST['busqueda'] ?? '')),
            $porPagina,
            ($pagina - 1) * $porPagina
        );
        $data["facturas"] = $fac['data'];
        $data["icons"] =  $icon['icons'];
        $data["porPagina"] = $porPagina;
        $data["paginacion"] = $this->datosPaginacion($fac['total'], $pagina, $porPagina);
        $data["reprintBusqueda"] = trim((string) ($_POST['busqueda'] ?? ''));
        echo view::renderElement('facturacion/reprint', $data);
    }

    private function puedeEntregaPendiente()
    {
        return $this->puedeFacturacion('fac_pend_modulo') || $this->puedeFacturacion('fac_modulo');
    }

    public function pendientesPanel()
    {
        if (!$this->puedeEntregaPendiente()) {
            $this->denegarFacturacion();
            return;
        }
        $busqueda = trim((string) ($_POST['busqueda'] ?? ''));
        $pagina = max(1, (int) ($_POST['page'] ?? 1));
        $porPagina = 8;
        $resultado = fac::getPendientesPanel($busqueda, $porPagina, ($pagina - 1) * $porPagina);
        $data = array(
            'entregas' => $resultado['data'],
            'busqueda' => $busqueda,
            'total' => $resultado['total'],
            'pagina' => $pagina,
            'porPagina' => $porPagina,
            'paginas' => max(1, (int) ceil($resultado['total'] / $porPagina)),
        );
        header('Content-Type: text/html; charset=utf-8');
        echo view::renderElement('facturacion/entregaPendientePanel', $data);
    }

    public function marcarEntregaPendiente()
    {
        if (!$this->puedeEntregaPendiente()) {
            $this->denegarFacturacion();
            return;
        }
        $fac = (int) ($_POST['fac'] ?? 0);
        if ($fac <= 0) {
            http_response_code(422);
            echo json_encode(array('error' => true, 'msg' => 'Factura inválida.'));
            return;
        }
        $result = fac::marcarEntregaPendiente($fac);
        if (!is_array($result) || ($result['error'] ?? '') !== '00000') {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'No se pudo marcar la entrega. La factura debe estar pagada y pendiente.'));
            return;
        }
        if ((int) ($result['rows'] ?? 0) < 1) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'La factura ya fue procesada o no está completamente pagada.'));
            return;
        }
        admin::saveLog('Actualizar', 'Facturacion', 'Entrega marcada para la factura #' . $fac, json_encode(array('fac' => $fac)), (int) $_SESSION['id']);
        cache::clear();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => false, 'msg' => 'Entrega registrada correctamente.'));
    }

    public function marcarEnvioRealizado()
    {
        if (!$this->puedeEntregaPendiente()) {
            $this->denegarFacturacion();
            return;
        }
        $fac = (int) ($_POST['fac'] ?? 0);
        if ($fac <= 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'Factura inválida.'));
            return;
        }
        $result = fac::marcarEnvioRealizado($fac);
        if (!is_array($result) || ($result['error'] ?? '') !== '00000' || (int) ($result['rows'] ?? 0) < 1) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'El envío ya fue registrado o la factura no es un envío pendiente.'));
            return;
        }
        admin::saveLog('Actualizar', 'Facturacion', 'Envío realizado para la factura #' . $fac, json_encode(array('fac' => $fac)), (int) $_SESSION['id']);
        cache::clear();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => false, 'msg' => 'Envío registrado correctamente.'));
    }

    public function reactivarPendienteInconcluso()
    {
        if (!$this->puedeFacturacion('fac_pend_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $fac = (int) ($_POST['fac'] ?? 0);
        if ($fac <= 0) {
            http_response_code(422);
            echo json_encode(array('error' => true, 'msg' => 'Factura inválida.'));
            return;
        }
        $result = fac::reactivarPendienteInconcluso($fac);
        if (!is_array($result) || ($result['error'] ?? '') !== '00000' || (int) ($result['rows'] ?? 0) < 1) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'No se pudo reactivar el pendiente.'));
            return;
        }
        admin::saveLog('Actualizar', 'Facturacion', 'Pendiente reactivado para la factura #' . $fac, json_encode(array('fac' => $fac)), (int) $_SESSION['id']);
        cache::clear();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => false, 'msg' => 'Pendiente reactivado.'));
    }

    public function pendientesProductos()
    {
        if (!$this->puedeFacturacion('fac_pend_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $id = (int) $_POST['id'];
        $result = fac::pendientesProductos($id);
        $data['productos'] = $result['data'];
        echo view::renderElement('facturacion/tablaProductosPendientes', $data);
    }
    public function cancelarFacturaPendiente()
    {
        if (empty($_SESSION['permisos']['fac_pend_cancelar']) && stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') === false) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_PERMISO', 'msg' => 'No tenés permiso para cancelar facturas pendientes.'));
            return;
        }
        $id = (int) ($_POST['id'] ?? 0);
        $result = fac::cancelarFacturaPendiente($id);
        if (($result['error'] ?? '') === '00000') {
            cache::clear();
            admin::saveLog('Cancelar', 'Facturacion', 'Se canceló la factura pendiente #' . $id, json_encode(array('id' => $id)), (int) $_SESSION['id']);
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function actualizarReferenciaSinpe()
    {
        if (!$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $fac = (int) ($_POST['id'] ?? 0);
        $referencia = trim((string) ($_POST['referencia'] ?? ''));
        $result = fac::actualizarReferenciaSinpe($fac, $referencia);
        if (($result['error'] ?? '') === '00000') {
            cache::clear();
            admin::saveLog(
                'Actualizar',
                'Facturacion',
                'Se completó la referencia SINPE de la factura #' . $fac,
                json_encode(array('fac' => $fac, 'referencia' => $referencia)),
                (int) $_SESSION['id']
            );
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function changeStateFac()
    {
        if (empty($_SESSION['permisos']['fac_pend_cancelar']) && stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') === false) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_PERMISO', 'msg' => 'No tenés permiso para habilitar facturas pendientes.'));
            return;
        }
        $id = array(':consecutivo' => (int) ($_POST['id'] ?? 0));
        $factura = fac::getPendingFacById($id[':consecutivo']);
        if ((int) ($factura['rows'] ?? 0) !== 1) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_NO_EXISTE', 'msg' => 'La factura pendiente no existe.'));
            return;
        }
        if ((int) $factura['data']['tipo'] !== 2 || (int) $factura['data']['estado'] !== 0 || (float) $factura['data']['pagado'] <= 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_ESTADO_INVALIDO', 'msg' => 'Solo se pueden habilitar facturas de envío pendientes que ya tengan pago.'));
            return;
        }
        $result = fac::changeStateFac($id);
        if (($result['error'] ?? '') === '00000') {
            cache::clear();
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function xmlFactura()
    {
        if (!$this->puedeFacturacion('historial_diario_modulo')) {
            $this->denegarFacturacion('No tenés permiso para descargar XML de facturas.');
            return;
        }
        $fac = (int) ($_GET['fac'] ?? 0);
        $xml = xmlFac::generar($fac);
        if ($xml === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'La factura no existe.';
            return;
        }
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="factura-' . $fac . '-borrador-v4.4.xml"');
        header('Cache-Control: no-store');
        echo $xml;
    }

    public function xmlFacturaDatos()
    {
        if (!$this->puedeFacturacion('historial_diario_modulo')) {
            $this->denegarFacturacion('No tenés permiso para ver XML de facturas.');
            return;
        }
        $fac = (int) ($_GET['fac'] ?? 0);
        $datos = xmlFac::datosFormulario($fac);
        $xml = xmlFac::generar($fac);
        if ($datos === null || $xml === null) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'La factura no existe.'));
            return;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'datos' => $datos, 'xml' => $xml));
    }

    public function xmlFacturaPreview()
    {
        if (!$this->puedeFacturacion('historial_diario_modulo')) {
            $this->denegarFacturacion('No tenés permiso para generar XML de facturas.');
            return;
        }
        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'Datos XML inválidos.'));
            return;
        }
        $fac = (int) ($payload['fac'] ?? 0);
        $form = isset($payload['datos']) && is_array($payload['datos']) ? $payload['datos'] : array();
        $xml = xmlFac::generar($fac, $form);
        if ($xml === null) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'La factura no existe.'));
            return;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'xml' => $xml));
    }

    public function devolucion()
    {
        if (!$this->puedeFacturacion('Apartados_cancelar')) {
            $this->denegarFacturacion('No tenés permiso para registrar devoluciones.');
            return;
        }
        $data = json_decode(file_get_contents("php://input"), true);
        $result = fac::setDevolucion($data);
        if (empty($result['estado'])) {
            admin::saveLog(
                'Error',
                'Facturacion',
                'Devolución rechazada para la factura #' . (int) ($data['fac'] ?? 0) . ': ' . (string) ($result['error'] ?? 'No se pudo aplicar la devolución.'),
                json_encode($data),
                (int) ($_SESSION['id'] ?? 0)
            );
        }
        if (!empty($result['estado'])) {
            cache::clear();
            // La devolución sigue siendo la operación principal. La nota es un
            // documento de respaldo y no debe hacer fallar el flujo existente.
            try {
                $nota = notas::crearNotaDevolucion(
                    (int) ($data['fac'] ?? 0),
                    (int) ($result['idDevolucion'] ?? 0),
                    (float) ($result['total'] ?? 0)
                );
                if (!empty($nota['estado'])) {
                    $result['nota'] = $nota['data'];
                    try {
                        (new \models\hacienda\HaciendaRepository())->encolarNota((int) ($nota['data']['idnota'] ?? 0), 'NC');
                    } catch (\Throwable $e) {
                        // La devolución y la nota interna ya están confirmadas.
                    }
                } else {
                    $result['nota_error'] = $nota['error'] ?? 'No se pudo generar la nota de crédito.';
                }
            } catch (\Throwable $e) {
                $result['nota_error'] = 'No se pudo generar la nota de crédito.';
            }
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function saldoDevoluciones()
    {
        if (!$this->puedeFacturacion('Apartados_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $fac = (int) $_POST['fac'];
        $result = fac::saldoDevoluciones($fac);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function abrirCaja()
    {
        if (empty($_SESSION['permisos']['caja_crear_caja']) && stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') === false) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_CAJA_PERMISO', 'msg' => 'No tenés permiso para abrir cajas.'));
            return;
        }
        $userId = (int) ($_POST['userId'] ?? 0);
        $monto = (float) ($_POST['monto'] ?? 0);
        $fecha = trim((string) ($_POST['fecha'] ?? ''));
        $fechaValida = \DateTime::createFromFormat('Y-m-d', $fecha);
        if ($userId <= 0 || $monto < 0 || !$fechaValida || $fechaValida->format('Y-m-d') !== $fecha) {
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'FAC_CAJA_DATOS', 'msg' => 'Los datos de la caja no son válidos.'));
            return;
        }

        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            // Serializa la apertura por usuario para evitar dos cajas
            // abiertas/pendientes el mismo día por una doble petición.
            $usuarioLock = $con->SQR_ONEROW_PARAMS(
                "SELECT idusuario FROM usuario WHERE idusuario = :id FOR UPDATE",
                array(':id' => $userId)
            );
            if ((int) ($usuarioLock['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('El usuario seleccionado no existe.');
            }
            $existe = fac::cajaAbiertaUsuarioFecha($userId, $fecha);
            if ((int) ($existe['rows'] ?? 0) > 0) {
                throw new \RuntimeException('Ese usuario ya tiene una caja abierta o pendiente para esa fecha.');
            }

            $data[':userId'] = $userId;
            $data[':monto'] = $monto;
            $data[':id'] = (int) $_SESSION['id'];
            $data[':fecha_init'] = $fecha;
            $result = fac::setAbrirCaja($data);
            if (!is_array($result) || ($result['error'] ?? '') !== '00000') {
                throw new \RuntimeException('No se pudo abrir la caja.');
            }
            if ($txStarted) {
                $con->commit();
            }
            cache::clear();
            admin::saveLog('Abrir', 'Caja', 'Se abrio la caja ' . $result['lastID'], json_encode($data), $_SESSION["id"]);
            header('Content-Type: application/json');
            echo json_encode($result);
        } catch (\Throwable $e) {
            if ($txStarted) {
                $con->rollBack();
            }
            admin::saveLog('Error', 'Caja', 'Error al abrir la caja: ' . $e->getMessage(), json_encode($_POST), $_SESSION["id"]);
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'FAC_CAJA', 'msg' => $e->getMessage()));
        }
    }
    public function cancelarCajaPendiente()
    {
        if (!$this->puedeFacturacion('caja_crear_caja')) {
            $this->denegarFacturacion('No tenés permiso para cancelar cajas.');
            return;
        }
        header('Content-Type: application/json');
        $id = (int) ($_POST['idcaja'] ?? 0);
        if ($id <= 0) {
            echo json_encode(array('error' => true, 'msg' => 'Caja inválida.'));
            return;
        }
        $caja = fac::getCajaPendiente($id);
        if (empty($caja['data'])) {
            echo json_encode(array('error' => true, 'msg' => 'La caja ya no está pendiente.'));
            return;
        }
        $esAdmin = strpos(strtoupper((string) ($_SESSION['rolname'] ?? '')), 'ADMIN') !== false;
        $esPropia = (int) $caja['data']['idvendedor'] === (int) $_SESSION['id']
            || (int) $caja['data']['idusuario_openbox'] === (int) $_SESSION['id'];
        if (!$esAdmin && !$esPropia) {
            http_response_code(403);
            echo json_encode(array('error' => true, 'msg' => 'No tenés permiso para cancelar esta caja.'));
            return;
        }
        $result = fac::cancelarCajaPendiente($id);
        if (($result['error'] ?? '') === '00000') {
            cache::clear();
            echo json_encode(array('error' => '00000', 'msg' => 'Caja pendiente cancelada.'));
        } else {
            echo json_encode(array('error' => true, 'msg' => 'No se pudo cancelar la caja.'));
        }
    }

    public function abrirCajaEstado()
    {
        if (empty($_SESSION['permisos']['caja_crear_caja']) && stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') === false) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_CAJA_PERMISO', 'msg' => 'No tenés permiso para abrir cajas.'));
            return;
        }
        $data[':idcaja'] = (int) ($_POST['idcaja'] ?? 0);
        $cajaPendiente = fac::getCajaPendiente($data[':idcaja']);
        if ((int) ($cajaPendiente['rows'] ?? 0) !== 1) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_CAJA_ESTADO', 'msg' => 'La caja ya no está pendiente de apertura.'));
            return;
        }
        $result = fac::abrirCajaEstado($data);
        if (($result['error'] ?? '') === "00000") {
            $_SESSION['hasCaja'] = true;
            $_SESSION['idcaja'] = (int) $data[':idcaja'];
            cache::clear();
            admin::saveLog('Abrir', 'Caja', 'Se habilito la caja ' . $data[':idcaja'], json_encode($data), $_SESSION["id"]);
        }else{
            admin::saveLog('Error', 'Caja', 'Error al abrir la caja ' . $data[':idcaja'], json_encode($data), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function obtenerEstadoCajaEstado()
    {
        if (!$this->puedeFacturacion('caja_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $data[':idcaja'] = (int) $_POST['idcaja'];
        $result = fac::obtenerEstadoCajaEstadoPagos($data);
        //$result = fac::obtenerEstadoCajaEstadoEnvios($data);
        //$result = fac::obtenerEstadoCajaEstadoMonto($data);
        if ($result['error'] == "00000") {
            //$_SESSION['hasCaja'] = false;
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function detalleCaja()
    {
        if (!$this->puedeFacturacion('caja_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $idcaja = (int) ($_POST['idcaja'] ?? 0);
        $caja = fac::getCajaById($idcaja);
        if ((int) ($caja['rows'] ?? 0) !== 1) {
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'CAJA_NO_ENCONTRADA', 'msg' => 'La caja no existe.'));
            return;
        }
        $movimientos = fac::getMovimientosCaja($idcaja);
        $estado = fac::obtenerEstadoCajaEstadoPagos(array(':idcaja' => $idcaja));
        $sistema = array(
            'efectivo' => (float) ($estado['efectivo'] ?? 0),
            'tarjeta' => (float) ($estado['tarjeta'] ?? 0),
            'transferencia' => (float) ($estado['transferencia'] ?? 0),
            'sinpe' => (float) ($estado['sinpe'] ?? 0),
        );
        $ventasActuales = array_sum($sistema);
        $ventasCierre = (float) ($caja['data']['total_facturado'] ?? 0);
        $diferenciaActual = round($ventasActuales - $ventasCierre, 2);
        $facturasFueraCierre = array();
        if ($diferenciaActual > 0.05) {
            // No existe un snapshot por factura del cierre antiguo. Se listan
            // las facturas más recientes cuya suma cubre el faltante detectado.
            $restante = $diferenciaActual;
            $facturasCaja = fac::getFacturasParaConciliacionCaja($idcaja);
            foreach (($facturasCaja['data'] ?? array()) as $facturaCaja) {
                $pagoFactura = (float) ($facturaCaja['pago'] ?? 0);
                if ($pagoFactura <= 0) {
                    continue;
                }
                $facturasFueraCierre[] = array(
                    'consecutivo' => (int) $facturaCaja['consecutivo'],
                    'fecha_format' => (string) $facturaCaja['fecha_format'],
                    'usuario' => (string) ($facturaCaja['usuario'] ?? ''),
                    'cliente' => (string) ($facturaCaja['cliente'] ?? ''),
                    'total' => (float) ($facturaCaja['total'] ?? 0),
                    'pago' => $pagoFactura,
                );
                $restante = round($restante - $pagoFactura, 2);
                if ($restante <= 0.05) {
                    break;
                }
            }
        }
        header('Content-Type: application/json');
        echo json_encode(array(
            'error' => '00000',
            'caja' => $caja['data'],
            'movimientos' => $movimientos['data'] ?? array(),
            'movimientos_neto' => fac::totalMovimientosCaja($idcaja),
            'sistema' => $sistema,
            'ventas_actuales' => $ventasActuales,
            'diferencia_actual' => $diferenciaActual,
            'facturas_fuera_cierre' => $facturasFueraCierre,
        ), JSON_UNESCAPED_UNICODE);
    }

    public function movimientosCajaListar()
    {
        if (!$this->puedeFacturacion('caja_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $idcaja = (int) ($_POST['idcaja'] ?? 0);
        $movimientos = fac::getMovimientosCaja($idcaja);
        $movimientos['neto'] = fac::totalMovimientosCaja($idcaja);
        header('Content-Type: application/json');
        echo json_encode($movimientos);
    }

    public function movimientosCajaAgregar()
    {
        if (!$this->puedeFacturacion('caja_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $data = array(
            ':idcaja' => (int) ($_POST['idcaja'] ?? 0),
            ':tipo' => (string) ($_POST['tipo'] ?? 'egreso'),
            ':categoria' => (string) ($_POST['categoria'] ?? ''),
            ':monto' => (float) ($_POST['monto'] ?? 0),
            ':referencia' => (string) ($_POST['referencia'] ?? ''),
            ':comentario' => (string) ($_POST['comentario'] ?? ''),
            ':idusuario' => (int) ($_SESSION['id'] ?? 0),
        );
        $result = fac::agregarMovimientoCaja($data);
        if (($result['error'] ?? '') === '00000') {
            cache::clear();
            admin::saveLog('Nuevo', 'Caja', 'Movimiento de caja ' . $data[':categoria'] . ' por ₡' . $data[':monto'], json_encode($data), (int) $_SESSION['id']);
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function movimientosCajaEliminar()
    {
        if (!$this->puedeFacturacion('caja_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $result = fac::eliminarMovimientoCaja(
            (int) ($_POST['id'] ?? 0),
            (int) ($_POST['idcaja'] ?? 0)
        );
        if (($result['error'] ?? '') === '00000') {
            cache::clear();
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function updateTotalFacturadoCajas()
    {
        if (empty($_SESSION['permisos']['caja_ver_total_facturado']) && stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') === false) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'No tenés permiso para recalcular los totales de caja.'));
            return;
        }
        $cajasIdArray = fac::getCajasIDUpdate();
        $cajasId = $cajasIdArray['data'];
        //$cajasId = ['idcaja' => 136];
        $totalCaja = '';
        $result = '';
        $errores = array();
        foreach ($cajasIdArray['data'] as  $id) {
            $data[':idcaja'] =  $id['idcaja'];
            $json = fac::obtenerEstadoCajaEstadoPagos($data);
            $totalCaja = $json['total_general'];
            $result = fac::updateCajasTotal($id['idcaja'], $totalCaja);
            if ($result['error'] != '00000') {
                array_push($errores, $result);
            }
        }
        header('Content-Type: application/json');
        echo json_encode($errores);
    }
    public function cerrarcajafinal()
    {
        $idCaja = (int) ($_POST['id'] ?? 0);
        $efectivo = (float) ($_POST['efectivo'] ?? 0);
        $tarjeta = (float) ($_POST['tarjeta'] ?? 0);
        $transferencia = (float) ($_POST['transferencia'] ?? 0);
        $sinpe = (float) ($_POST['sinpe'] ?? 0);
        if ($idCaja <= 0 || $efectivo < 0 || $tarjeta < 0 || $transferencia < 0 || $sinpe < 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_CAJA_DATOS', 'msg' => 'Los montos de cierre no son válidos.'));
            return;
        }

        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            $cajaLock = $con->SQR_ONEROW_PARAMS(
                "SELECT idcaja, idvendedor, caja_base FROM cajas WHERE idcaja = :id AND estado IN (0, 1) FOR UPDATE",
                array(':id' => $idCaja)
            );
            if ((int) ($cajaLock['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('La caja no existe o ya está cerrada.');
            }
            $esAdmin = stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') !== false;
            $puedeCerrar = !empty($_SESSION['permisos']['caja_cerrar_caja']);
            if (!$esAdmin && !$puedeCerrar && (int) $cajaLock['data']['idvendedor'] !== (int) $_SESSION['id']) {
                throw new \RuntimeException('No tenés permiso para cerrar esta caja.');
            }

            // El sistema calcula el total esperado y la diferencia; no se
            // confía en los valores ocultos que envía el formulario.
            $estadoCaja = fac::obtenerEstadoCajaEstadoPagos(array(':idcaja' => $idCaja));
            if (!isset($estadoCaja['efectivo'], $estadoCaja['tarjeta'], $estadoCaja['transferencia'], $estadoCaja['sinpe'])) {
                throw new \RuntimeException('No se pudieron calcular los totales de la caja.');
            }
            // Los movimientos son un borrador del modal: solo se guardan si
            // el cierre se confirma. Si se cierra el modal, se descartan.
            $movimientosRecibidos = json_decode((string) ($_POST['movimientos'] ?? '[]'), true);
            if (!is_array($movimientosRecibidos) || count($movimientosRecibidos) > 50) {
                throw new \RuntimeException('Los movimientos de caja no son válidos.');
            }
            $categoriasPermitidas = array('Correos', 'Gasolina', 'Compras', 'Devolución', 'Otro');
            $movimientosNeto = 0.0;
            $movimientosValidos = array();
            foreach ($movimientosRecibidos as $mov) {
                $tipo = (string) ($mov['tipo'] ?? '');
                $categoria = trim((string) ($mov['categoria'] ?? ''));
                $monto = (float) ($mov['monto'] ?? 0);
                if (!in_array($tipo, array('ingreso', 'egreso'), true)
                    || !in_array($categoria, $categoriasPermitidas, true) || $monto <= 0) {
                    throw new \RuntimeException('Hay un movimiento de caja inválido.');
                }
                $movimientosValidos[] = array(
                    'tipo' => $tipo,
                    'categoria' => $categoria,
                    'monto' => round($monto, 2),
                    'referencia' => trim((string) ($mov['referencia'] ?? '')),
                    'comentario' => trim((string) ($mov['comentario'] ?? '')),
                );
                $movimientosNeto += $tipo === 'ingreso' ? $monto : -$monto;
            }
            fac::reemplazarMovimientosCierre($con, $idCaja, $movimientosValidos);

            $totalFacturado = (float) $estadoCaja['efectivo'] + (float) $estadoCaja['tarjeta'] + (float) $estadoCaja['transferencia'] + (float) $estadoCaja['sinpe'];
            // El conteo incluye la base de caja; los movimientos ajustan el efectivo esperado.
            $totalSistema = (float) ($cajaLock['data']['caja_base'] ?? 0) + $totalFacturado + $movimientosNeto;
            $totalContado = $efectivo + $tarjeta + $transferencia + $sinpe;

            $data[':efectivo'] = $efectivo;
            $data[':tarjeta'] = $tarjeta;
            $data[':transferencia'] = $transferencia;
            $data[':sinpe'] = $sinpe;
            $data[':diferencia'] = $totalContado - $totalSistema;
            $data[':comentario'] = (string) ($_POST['comentario'] ?? '');
            $motivosPermitidos = array('', 'Correos', 'Factura duplicada', 'Devolución', 'Método de pago', 'Gasto operativo', 'Vuelto', 'Otro');
            $motivo = trim((string) ($_POST['motivo'] ?? ''));
            $data[':motivo'] = in_array($motivo, $motivosPermitidos, true) ? $motivo : '';
            $data[':total_facturado'] = $totalFacturado;
            $data[':id'] = $idCaja;

            $result = fac::cerrarCajafinal($data, $con);
            if (!is_array($result) || ($result['error'] ?? '') !== '00000') {
                throw new \RuntimeException('No se pudo cerrar la caja.');
            }
            if ($txStarted) {
                $con->commit();
            }
            cache::clear();
            if ((int) ($_SESSION['idcaja'] ?? 0) === $idCaja) {
                $_SESSION['hasCaja'] = false;
                $_SESSION['idcaja'] = null;
            }
            admin::saveLog('Cerrar', 'Caja', 'Se cerro la caja ' . $idCaja, json_encode($data), $_SESSION["id"]);
            header('Content-Type: application/json');
            echo json_encode($result);
        } catch (\Throwable $e) {
            if ($txStarted) {
                $con->rollBack();
            }
            admin::saveLog('Error', 'Caja', 'Error al cerrar la caja ' . $idCaja . ': ' . $e->getMessage(), json_encode($_POST), $_SESSION["id"]);
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'FAC_CAJA_CIERRE', 'msg' => $e->getMessage()));
        }
    }

    public function searchProduct()
    {

        $product = product::searchCodeProduct($_POST['toSearch']);
        header('Content-Type: application/json');
        echo json_encode($product);
    }

    public function searchProductCtrlQ()
    {
        $busqueda = trim((string) ($_POST['toSearch'] ?? ''));
        $pagina = max(1, (int) ($_POST['initLimit'] ?? 1));
        $stockFilter = (string) ($_POST['stockFilter'] ?? 'all');
        if (!in_array($stockFilter, array('all', 'con', 'sin'), true)) $stockFilter = 'all';
        $clave = 'modal:productos:v3:' . md5(($_SESSION['db'] ?? 'default') . '|' . $busqueda . '|' . $pagina . '|' . $stockFilter);
        $product = cache::remember($clave, cache::MODAL_TTL, function () use ($busqueda, $pagina, $stockFilter) {
            return product::searchCodeProductCtrlQ($busqueda, $pagina, $stockFilter);
        });
        header('Content-Type: application/json');
        echo json_encode($product);
    }
    public function consultarFactura()
    {
        $data = fac::getFacturaForDevolution(trim($_POST['fac']));
        header('Content-Type: application/json');
        echo json_encode($data);
    }
    public function getFact()
    {
        if (!$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'Datos de factura inválidos.'));
            return;
        }

        $tipoVenta = (int) ($data['tipoVenta'] ?? 0);
        if (!in_array($tipoVenta, array(1, 2, 3), true)) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'El tipo de venta no es válido.'));
            return;
        }
        // La forma de pago es independiente del tipo de venta. Para local y
        // apartado conservamos sus reglas actuales; en envío permitimos
        // contado, contra entrega o abono inicial.
        $modalidadPago = (string) ($data['modalidadPago'] ?? 'contado');
        if (!in_array($modalidadPago, array('contado', 'contra_entrega', 'abono'), true)) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'La forma de pago no es válida.'));
            return;
        }
        if ($tipoVenta === 1) $modalidadPago = 'contado';
        if ($tipoVenta === 3) $modalidadPago = 'abono';
        $data['modalidadPago'] = $modalidadPago;
        // El estado no lo decide el navegador: local se completa; envío y
        // apartado quedan pendientes hasta que corresponda.
        $data['estado'] = $tipoVenta === 1 ? 1 : 0;

        // Una venta pagada no puede declarar menos dinero del que cuesta.
        // El contra entrega y el primer abono de apartado son parciales y se
        // validan en su propio flujo.
        $totalDeclarado = (float) str_replace(",", "", (string) ($data['total'] ?? 0));
        $esContraEntrega = $tipoVenta === 2 && $modalidadPago === 'contra_entrega';
        $esAbonoEnvio = $tipoVenta === 2 && $modalidadPago === 'abono';
        $pagoDeclarado = 0.0;
        foreach ((array) ($data['methodPay'] ?? array()) as $metodo) {
            $montoMetodo = (float) str_replace(",", "", (string) ($metodo['methods']['monto'] ?? 0));
            if (!empty($metodo['methods']['hasMore'])) {
                $montoMetodo += (float) ($metodo['methods']['totalExtraCards'] ?? 0);
            }
            $pagoDeclarado += $montoMetodo;
        }
        if (!empty($data['hasSaldo'])) {
            $pagoDeclarado += (float) ($data['saldo'] ?? 0);
        }
        if ($esContraEntrega) {
            // Contra entrega no registra pago inicial ni métodos de pago.
            $data['methodPay'] = array();
            $data['hasSaldo'] = false;
            $data['saldo'] = false;
            $pagoDeclarado = 0.0;
        } elseif ($esAbonoEnvio) {
            if ($pagoDeclarado <= 0.009) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'El abono inicial debe ser mayor a cero.'));
                return;
            }
            if ($pagoDeclarado >= $totalDeclarado - 0.005) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'Para pagar el total elegí Contado; el abono debe dejar saldo pendiente.'));
                return;
            }
        } elseif ($tipoVenta !== 3 && !$esContraEntrega) {
            if ($pagoDeclarado + 0.10 < $totalDeclarado) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'El pago declarado es menor al total de la factura.'));
                return;
            }
        }

        $idcaja = (int) ($_SESSION['idcaja'] ?? 0);
        $idusuario = (int) ($_SESSION['id'] ?? 0);
        $cajaValida = $idcaja > 0
            ? fac::cajaAbiertaUsuario($idcaja, $idusuario)
            : array('rows' => 0);
        if ((int) ($cajaValida['rows'] ?? 0) !== 1) {
            $_SESSION['hasCaja'] = false;
            $_SESSION['idcaja'] = null;
            http_response_code(409);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array(
                'error' => true,
                'msg' => 'La caja ya no está abierta o no está asignada a tu usuario.'
            ));
            return;
        }

        $con = new conexion();
        $txStarted = $con->beginTransaction();
        $commitido = false;
        try {
            // Segunda validación, con lock en la MISMA conexión/transacción
            // que coordina con el cierre. Si otra pestaña cierra la caja,
            // esta factura espera y luego se rechaza, o el cierre espera y
            // termina incluyendo la factura.
            $cajaBloqueada = $con->SQR_ONEROW_PARAMS(
                "SELECT idcaja
                 FROM cajas
                 WHERE idcaja = :idcaja
                   AND idvendedor = :idusuario
                   AND estado = 1
                   AND DATE(fecha_init) = :fecha
                 FOR UPDATE",
                array(
                    ':idcaja' => $idcaja,
                    ':idusuario' => $idusuario,
                    ':fecha' => date('Y-m-d'),
                )
            );
            if ((int) ($cajaBloqueada['rows'] ?? 0) !== 1) {
                if ($txStarted) {
                    $con->rollBack();
                }
                $_SESSION['hasCaja'] = false;
                $_SESSION['idcaja'] = null;
                http_response_code(409);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array(
                    'error' => true,
                    'msg' => 'La caja se cerró en otra pestaña. No se generó la factura; abrí la caja nuevamente para cobrar.',
                ));
                return;
            }
            $result = $this->setFacHeader($data);
            if (!is_array($result) || isset($result['error'])) {
                throw new \RuntimeException($result['msg'] ?? ($result['errorMsg'][2] ?? 'No se pudo generar la factura.'));
            }

            if ((int) $result[0] === 0) {
                $factura = $result[1] ?? null;
                if (!is_array($factura) || ($factura['error'] ?? '') !== '00000') {
                    throw new \RuntimeException($factura['msg'] ?? 'No se pudo guardar la factura.');
                }
            } elseif ((int) $result[0] === 1) {
                $factura = $result[1] ?? null;
                $abono = $result[2] ?? null;
                if (!is_array($factura) || ($factura['error'] ?? '') !== '00000') {
                    throw new \RuntimeException($factura['msg'] ?? 'No se pudo guardar el apartado.');
                }
                if (!is_array($abono) || (isset($abono['error']) && $abono['error'] !== '00000')) {
                    throw new \RuntimeException($abono['msg'] ?? 'No se pudo guardar el primer abono del apartado.');
                }
            } else {
                throw new \RuntimeException('Respuesta de facturación inválida.');
            }

            // La factura, sus detalles, el stock, el saldo y el recibo de
            // apartado se confirman como una sola operación.
            if ($txStarted) {
                $con->commit();
            }
            $commitido = true;
            // Envío automático opcional: solo encola; nunca bloquea la factura.
            try {
                $facParaHacienda = (int) ($result[1]['data']['fac'] ?? 0);
                if ($facParaHacienda > 0 && (int) $result[0] === 0) {
                    (new \models\hacienda\HaciendaRepository())->encolarFactura($facParaHacienda, 'FE');
                }
            } catch (\Throwable $e) {
                // La factura ya está confirmada. La cola no debe romper la venta.
            }
            // La factura nueva altera dashboard, cajas y apartados. No dejar
            // esos listados cacheados con datos anteriores.
            cache::clear();

            $data["data"] = admin::infoSucursal();
            $facturaImpresion = (($result[1]['data']['fac'] ?? 0) > 0 ? $result[1]['data'] : "error");
            if (is_array($facturaImpresion)) {
                $facturaImpresion['tipo'] = (int) ($datos['tipoVenta'] ?? 0);
                $facturaImpresion['envio_persona'] = (string) ($datos['envio_persona'] ?? '');
                $facturaImpresion['envio_telefono'] = (string) ($datos['envio_telefono'] ?? '');
                $facturaImpresion['envio_direccion'] = (string) ($datos['envio_direccion'] ?? '');
                $facturaImpresion['envio_referencia'] = (string) ($datos['envio_referencia'] ?? '');
                $facturaImpresion['envio_notas'] = (string) ($datos['envio_notas'] ?? '');
            }
            // La impresión normal debe usar lo que quedó realmente guardado,
            // no depender únicamente del JSON que mandó el navegador.
            $facGuardada = (int) ($result[1]['data']['fac'] ?? 0);
            $envioGuardado = $facGuardada > 0 ? fac::getDatosEnvioFactura($facGuardada) : null;
            if (is_array($facturaImpresion) && is_array($envioGuardado)) {
                $facturaImpresion['envio_persona'] = (string) ($envioGuardado['envio_persona'] ?? '');
                $facturaImpresion['envio_telefono'] = (string) ($envioGuardado['envio_telefono'] ?? '');
                $facturaImpresion['envio_direccion'] = (string) ($envioGuardado['envio_direccion'] ?? '');
                $facturaImpresion['envio_referencia'] = (string) ($envioGuardado['envio_referencia'] ?? '');
                $facturaImpresion['envio_notas'] = (string) ($envioGuardado['envio_notas'] ?? '');
            }
            $data["factura"] = $facturaImpresion;
            $data["modalidadPago"] = $modalidadPago;
            $data["saldoPendienteEnvio"] = max(0, $totalDeclarado - $pagoDeclarado);
            if ((int) $result[0] === 0) {
                if (!empty($data['sendFac'])) {
                    echo view::renderElement('facturas/facturaVenta', $data);
                }
            } else {
                $data['idrecibo'] = $result[2]['idrecibo'];
                echo view::renderElement('facturas/reciboApartado', $data);
            }
        } catch (\Throwable $e) {
            if ($txStarted && !$commitido) {
                $con->rollBack();
            }
            admin::saveLog(
                'Error',
                'Facturacion',
                ($commitido ? 'Factura guardada con error posterior: ' : 'Factura revertida: ') . $e->getMessage(),
                json_encode($data),
                (int) ($_SESSION['id'] ?? 0)
            );
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array(
                'error' => true,
                'msg' => $commitido
                    ? 'La factura quedó guardada, pero no se pudo preparar la respuesta. Reintentá con el mismo intento.'
                    : 'No se pudo generar la factura. La operación fue revertida.',
                'detalle' => $e->getMessage()
            ));
        }
    }
    public function setFacHeader($datos)
    {
        if (isset($_SESSION['hasCaja']) &&  $_SESSION['hasCaja'] == true) {

            // Token de idempotencia enviado por el POS. Evita que un reintento
            // (doble click, timeout o respuesta perdida) genere otra factura.
            $requestId = isset($datos['requestId']) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string) $datos['requestId']) : '';
            $requestId = substr($requestId, 0, 64);

            //efectivo
            $data[':efectivo'] = 0;
            $data[':monto_efectivo'] = (float) 0.00;
            //tarjeta
            $data[':tarjeta'] = 0;
            $data[':numero_tarjeta'] = null;
            $data[':monto_tarjeta'] = (float) 0.00;
            $data[':multipago_string'] = ''; //string de tarjetas
            $data[':multipago'] = 0;
            $data[':multipago_total'] = (float) 0.00;
            //transferencia
            $data[':transferencia'] = 0;
            $data[':banco_transferencia'] = "";
            $data[':referencia_transferencia'] = "";
            $data[':monto_transferencia'] = (float)  0.00;
            //sinpe
            $data[':sinpe'] = 0;
            $data[':referencia_sinpe'] = "";
            $data[':monto_sinpe'] = (float) 0.00;
            //demas datos
            $data[':monto_envio'] = (float)  ($datos['monto_envio'] > 0 ? $datos['monto_envio'] : 0);
            $data[':modalidad_pago'] = in_array((string) ($datos['modalidadPago'] ?? 'contado'), array('contado', 'contra_entrega', 'abono'), true) ? (string) $datos['modalidadPago'] : 'contado';
            // La dirección es el dato mínimo del envío. Si no existe, no se
            // guarda ningún dato de entrega aunque el navegador haya enviado
            // teléfono, persona o referencias sueltas.
            $envioDireccion = trim((string) ($datos['envio_direccion'] ?? ''));
            if ($envioDireccion === '') {
                $data[':envio_persona'] = null;
                $data[':envio_telefono'] = null;
                $data[':envio_direccion'] = null;
                $data[':envio_referencia'] = null;
                $data[':envio_notas'] = null;
            } else {
                $data[':envio_persona'] = trim((string) ($datos['envio_persona'] ?? '')) ?: null;
                $data[':envio_telefono'] = trim((string) ($datos['envio_telefono'] ?? '')) ?: null;
                $data[':envio_direccion'] = $envioDireccion;
                $data[':envio_referencia'] = trim((string) ($datos['envio_referencia'] ?? '')) ?: null;
                $data[':envio_notas'] = trim((string) ($datos['envio_notas'] ?? '')) ?: null;
            }
            $data[':idusuario'] = (int) $_SESSION['id'];
            $data[':idcliente'] = (int) $datos['idCliente'];
            $data[':impuesto'] = (float) str_replace(",", "", $datos['iva']);
            $data[':descuento'] = (float) str_replace(",", "", $datos['descuento']);
            $data[':total'] = (float) str_replace(",", "", $datos['total']);
            $data[':tipo'] = (int) $datos['tipoVenta'];
            $data[':estado'] = (int) $datos['estado'];
            $data[':comentario'] = 'Sin comentarios';
            $data[':saldo'] = $datos['hasSaldo'] == true ? (float) $datos['saldo'] : 0;
            $data[':saldo_ref'] = $datos['hasSaldo'] == true ? (float) $datos['saldo_ref'] : 0;
            $data[':new_saldo'] = $datos['hasSaldo'] == true ? (float) $datos['new_saldo'] : '';
            $data[':hasSaldo'] = $datos['hasSaldo'];
            $data[':idcaja'] = $_SESSION['idcaja'];
            // NULL (no cadena vacía) para que el índice único permita varias
            // facturas sin token de idempotencia.
            $data[':request_id'] = $requestId !== '' ? $requestId : null;

            //verificamos si la factura lleva un pago
            if ($datos['hasPay']) {
                foreach ($datos['methodPay'] as $metodo) {
                    if ($metodo['methods']['tipo'] == "efectivo") {
                        $data[':efectivo'] = 1;
                        $data[':monto_efectivo'] = (float) $metodo['methods']['monto'];
                    } else if ($metodo['methods']['tipo'] == "tarjeta") {
                        $data[':tarjeta'] = 1;
                        $data[':numero_tarjeta'] = (int) $metodo['methods']['tarjeta'];
                        $data[':monto_tarjeta'] = (float) $metodo['methods']['monto'];
                        if ($metodo['methods']['hasMore']) {
                            $data[':multipago_total'] =  $metodo['methods']['totalExtraCards'];
                            $data[':multipago'] = 1;

                            foreach ($metodo['methods']['extraCards'] as $cards) { //extraCards
                                $data[':multipago_string'] .= $cards['tarjeta'] . ',' . $cards['monto'] . ',' . $cards['tipo'] . ';';
                            }
                            $data[':multipago_string'] = rtrim($data[':multipago_string'], ';');
                        }
                    } else if ($metodo['methods']['tipo'] == "transferencia") {
                        $data[':transferencia'] = 1;
                        $data[':banco_transferencia'] = $metodo['methods']['banco'];
                        $data[':referencia_transferencia'] = $metodo['methods']['referencia'];
                        $data[':monto_transferencia'] = (float)  $metodo['methods']['monto'];
                    } else if ($metodo['methods']['tipo'] == "sinpe") {
                        $data[':sinpe'] = 1;
                        $data[':referencia_sinpe'] = $metodo['methods']['referencia'];
                        $data[':monto_sinpe'] = (float)  $metodo['methods']['monto'];
                    }
                }
            }

            if ($datos['tipoVenta'] == 3 && $datos['firstAbono'] == 1) {
                //efectivo
                $data[':efectivo'] = 0;
                $data[':monto_efectivo'] = (float) 0.00;
                //tarjeta
                $data[':tarjeta'] = 0;
                $data[':numero_tarjeta'] = null;
                $data[':monto_tarjeta'] = (float) 0.00;
                $data[':multipago_string'] = ''; //string de tarjetas
                $data[':multipago'] = 0;
                $data[':multipago_total'] = (float) 0.00;
                //transferencia
                $data[':transferencia'] = 0;
                $data[':banco_transferencia'] = "";
                $data[':referencia_transferencia'] = "";
                $data[':monto_transferencia'] = (float)  0.00;
                $fac = fac::setFacHeader($data, $datos);
                if (!empty($fac['duplicada'])) {
                    // Reintento del mismo apartado: devolver el recibo ya
                    // existente sin crear otro abono.
                    $reciboExistente = fac::getReciboByFactura((int) $fac['data']['fac']);
                    if ($reciboExistente && !empty($reciboExistente['idrecibo'])) {
                        return array(1, $fac, $reciboExistente);
                    }
                }
                unset($data[':request_id']);
                foreach ($datos['methodPay'] as $metodo) {
                    if ($metodo['methods']['tipo'] == "efectivo") {
                        $data[':efectivo'] = 1;
                        $data[':monto_efectivo'] = (float) $metodo['methods']['monto'];
                    } else if ($metodo['methods']['tipo'] == "tarjeta") {
                        $data[':tarjeta'] = 1;
                        $data[':numero_tarjeta'] = (int) $metodo['methods']['tarjeta'];
                        $data[':monto_tarjeta'] = (float) $metodo['methods']['monto'];
                        if ($metodo['methods']['hasMore']) {
                            $data[':multipago_total'] =  $metodo['methods']['totalExtraCards'];
                            $data[':multipago'] = 1;

                            foreach ($metodo['methods']['extraCards'] as $cards) { //extraCards
                                $data[':multipago_string'] .= $cards['tarjeta'] . ',' . $cards['monto'] . ',' . $cards['tipo'] . ';';
                            }
                            $data[':multipago_string'] = rtrim($data[':multipago_string'], ';');
                        }
                    } else if ($metodo['methods']['tipo'] == "transferencia") {
                        $data[':transferencia'] = 1;
                        $data[':banco_transferencia'] = $metodo['methods']['banco'];
                        $data[':referencia_transferencia'] = $metodo['methods']['referencia'];
                        $data[':monto_transferencia'] = (float)  $metodo['methods']['monto'];
                    } else if ($metodo['methods']['tipo'] == "sinpe") {
                        $data[':sinpe'] = 1;
                        $data[':referencia_sinpe'] = $metodo['methods']['referencia'];
                        $data[':monto_sinpe'] = (float)  $metodo['methods']['monto'];
                    }
                }
                $data[':abono'] = (float) ($data[':monto_efectivo'] + $data[':monto_transferencia'] + $data[':monto_sinpe'] + $data[':monto_tarjeta'] + $data[':multipago_total']);
                if ($data[':abono'] <= 0 || $data[':abono'] > ((float) $data[':total'] + 0.005)) {
                    throw new \RuntimeException('El primer abono del apartado no es válido.');
                }
                $data[':idfactura'] = (int) $fac['data']['fac'];
                $abono = fac::setAbonoRecibo($data, false); //False para que elimine los campos extras y true porque ya no los lleva el array
                $abono['fac'] = (int) $fac['data']['fac'];
                return array(1, $fac, $abono);
            } else {
                $fac = fac::setFacHeader($data, $datos);
                return array(0, $fac);
            }
        }
        return array(["error" => "FAC0001", "errorMsg" => "No existe una caja abierta para el usuario"]);
    }
    /**
     * Marca que el cliente retiro el apartado.
     *
     * La fecha de retiro es el punto de partida del plazo de devolucion.
     */
    public function marcarRetiro()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->puedeFacturacion('Apartados_modulo') && !$this->puedeFacturacion('fac_modulo')) {
            http_response_code(403);
            echo json_encode(array('ok' => false, 'msg' => 'No tenés permiso para registrar el retiro.'));
            return;
        }
        $fac = (int) ($_POST['idfactura'] ?? 0);
        $resultado = fac::marcarRetiroApartado($fac, (int) ($_SESSION['id'] ?? 0));
        if (empty($resultado['ok'])) {
            http_response_code(422);
            echo json_encode($resultado);
            return;
        }
        cache::clear();
        admin::saveLog(
            'Retiro',
            'Apartados',
            'Se registró el retiro del apartado ' . $fac,
            json_encode(array('idfactura' => $fac)),
            (int) ($_SESSION['id'] ?? 0)
        );
        echo json_encode($resultado);
    }

    public function getApartadosHasClient()
    {
        if (!$this->puedeFacturacion('Apartados_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $apartados =  fac::getApartadosHasClient($_POST['cliente']);
        header('Content-Type: application/json');
        echo json_encode($apartados);
    }
    public function getProductsFromApartado()
    {
        if (!$this->puedeFacturacion('Apartados_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $apartados =  fac::getProductsFromApartado($_POST['fac']);
        header('Content-Type: application/json');
        echo json_encode($apartados);
    }
    public function setAbono()
    {
        if (!$this->puedeFacturacion('Apartados_modulo') && !$this->puedeFacturacion('fac_modulo')) {
            $this->denegarFacturacion();
            return;
        }
        $cards = rtrim($_POST['cards'], ';');
        $totalCards = (float) $_POST['totalCards'];
        $cards = explode(";", $cards);


        $montoEfectivo = str_replace(",", "", ($_POST['efectivoMontoAbono']));
        $montoTarjeta = str_replace(",", "", $_POST['tarjetaMontoAbono']);
        $montoTransferencia = str_replace(",", "", $_POST['bancoMontoAbono']);
        $montoSinpe = str_replace(",", "", ($_POST['sinpeMontoAbono'] ?? '0'));
        $montoEfectivo = (float) $montoEfectivo;
        $montoTarjeta = (float) $montoTarjeta;
        $montoTransferencia = (float) $montoTransferencia;
        $montoSinpe = (float) $montoSinpe;

        $montoEfectivo = (float)($montoEfectivo > 0 ? $montoEfectivo : 0.00);
        $montoTarjeta = (float)($montoTarjeta > 0 ? $montoTarjeta : 0.00);
        $montoTransferencia = (float)($montoTransferencia > 0 ? $montoTransferencia : 0.00);
        $montoSinpe = (float)($montoSinpe > 0 ? $montoSinpe : 0.00);

        $data[':idfactura'] = (int)$_POST['idfactura'];
        $data[':abono'] = (float)($montoEfectivo + $montoTarjeta + $montoTransferencia + $montoSinpe);
        //efectivo
        $data[':efectivo'] = (int)($montoEfectivo > 0 ? 1 : 0);
        $data[':monto_efectivo'] = (float)($montoEfectivo > 0 ? $montoEfectivo : 0.00);
        //tarjeta
        $data[':tarjeta'] = (int)($montoTarjeta > 0 ? 1 : 0);
        $data[':numero_tarjeta'] = (int)($montoTarjeta > 0 ? $_POST['tarjetaAbono'] : null);
        $data[':monto_tarjeta'] = (float)($montoTarjeta > 0 ? $montoTarjeta : 0.00);
        if ($totalCards > 0) {
            $data[':multipago_total'] = (float) $totalCards;
            $data[':multipago_string'] = rtrim($_POST['cards'], ';');
            $data[':multipago'] = 1;
            $data[':abono'] = (float)($data[':abono'] + $totalCards);
        } else {
            $data[':multipago'] = 0;
            $data[':multipago_total'] = (float) 0.00;
            $data[':multipago_string'] = null;
        }
        //transferencia
        $data[':transferencia'] = (int)($montoTransferencia > 0 ? 1 : 0);
        $data[':banco_transferencia'] = ($_POST['banco'] !== "" ? $_POST['banco'] : "");
        $data[':referencia_transferencia'] = ($_POST['referenciaAbono'] !== "" ? $_POST['referenciaAbono'] : "");
        $data[':monto_transferencia'] = (float)($montoTransferencia > 0 ? $montoTransferencia : 0.00);
        //sinpe
        $data[':sinpe'] = (int)($montoSinpe > 0 ? 1 : 0);
        $data[':referencia_sinpe'] = (($_POST['referenciaSinpeAbono'] ?? '') !== "" ? $_POST['referenciaSinpeAbono'] : "");
        $data[':monto_sinpe'] = (float)($montoSinpe > 0 ? $montoSinpe : 0.00);
        //demas datos
        $data[':idusuario'] = (int)$_SESSION['id'];
        $NewData['methods'] = [];


        $abonoSolicitado = (float) $data[':abono'];
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        $commitido = false;
        try {
            if ((int) $data[':idfactura'] <= 0 || $abonoSolicitado <= 0) {
                throw new \RuntimeException('El abono debe ser mayor a cero.');
            }

            // Un abono es un cobro: la caja también debe seguir abierta.
            // El lock en la misma transacción evita que un cierre concurrente
            // deje el recibo asociado a una caja ya cerrada.
            $idcajaSesion = (int) ($_SESSION['idcaja'] ?? 0);
            $cajaAbono = $idcajaSesion > 0
                ? $con->SQR_ONEROW_PARAMS(
                    "SELECT idcaja
                     FROM cajas
                     WHERE idcaja = :idcaja
                       AND idvendedor = :idusuario
                       AND estado = 1
                       AND DATE(fecha_init) = :fecha
                     FOR UPDATE",
                    array(
                        ':idcaja' => $idcajaSesion,
                        ':idusuario' => (int) $_SESSION['id'],
                        ':fecha' => date('Y-m-d'),
                    )
                )
                : array('rows' => 0);
            if ((int) ($cajaAbono['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('La caja se cerró en otra pestaña. Abrila nuevamente antes de registrar el abono.');
            }

            // El lock serializa dos abonos simultáneos sobre el mismo apartado:
            // el segundo vuelve a calcular el saldo después del primero.
            $lock = $con->SQR_ONEROW_PARAMS(
                "SELECT consecutivo FROM facturas WHERE consecutivo = :fac FOR UPDATE",
                array(':fac' => (int) $data[':idfactura'])
            );
            if ((int) ($lock['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('La factura no existe.');
            }

            $saldo = fac::getSaldoPendienteFactura((int) $data[':idfactura']);
            if ((int) ($saldo['rows'] ?? 0) !== 1) {
                throw new \RuntimeException('La factura no es un envío o apartado abierto con saldo pendiente.');
            }
            $saldoTotal = (float) ($saldo['data']['saldo'] ?? 0);
            if ($saldoTotal <= 0) {
                throw new \RuntimeException('El apartado ya no tiene saldo pendiente.');
            }
            if ($abonoSolicitado > $saldoTotal) {
                throw new \RuntimeException("El monto abonado excede el monto en saldo (Abono: $abonoSolicitado ,Saldo: $saldoTotal)");
            }

            $apartados = fac::setAbonoRecibo($data, true);
            if (!is_array($apartados) || ($apartados['error'] ?? '') !== '00000') {
                throw new \RuntimeException($apartados['msg'] ?? 'No se pudo registrar el abono.');
            }
            if ($txStarted) {
                $con->commit();
            }
            $commitido = true;
            cache::clear();
            admin::saveLog('Abono', 'Apartados', 'Se abono a la factura ' . $_POST['idfactura'], json_encode($data), $_SESSION["id"]);
        } catch (\Throwable $e) {
            if ($txStarted && !$commitido) {
                $con->rollBack();
            }
            admin::saveLog(
                'Error',
                'Apartados',
                ($commitido ? 'Abono guardado con error posterior: ' : 'Abono revertido ') . $_POST['idfactura'] . ': ' . $e->getMessage(),
                json_encode($data),
                $_SESSION["id"]
            );
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array(
                'error' => true,
                'msg' => $commitido
                    ? 'El abono quedó guardado, pero no se pudo preparar la respuesta.'
                    : $e->getMessage()
            ));
            return;
        }


        $NewData["data"] = admin::infoSucursal();
        if ($montoEfectivo > 0) {
            $efectivoArray = ["tipo" => "efectivo", "monto" => $montoEfectivo];
            array_push($NewData['methods'], $efectivoArray);
        }
        if ($montoTarjeta > 0) {
            $tarjetaArray = ["tipo" => "tarjeta", "tarjeta" => $_POST['tarjetaAbono'], "monto" => $montoTarjeta];
            array_push($NewData['methods'], $tarjetaArray);
        }
        if ($montoTransferencia > 0) {
            $transferencia = ["tipo" => "transferencia", "monto" =>  $montoTransferencia];
            array_push($NewData['methods'], $transferencia);
        }
        if ($montoSinpe > 0) {
            $sinpe = ["tipo" => "sinpe", "monto" => $montoSinpe, "referencia" => ($_POST['referenciaSinpeAbono'] ?? '')];
            array_push($NewData['methods'], $sinpe);
        }



        $NewData["factura"] =  $data[':idfactura'];
        $NewData["nameCliente"] =  $_POST['cliente'];
        $NewData["nameVendedor"] =  $_POST['vendedor'];
        $NewData["abono"] =  $data[':abono'];
        $NewData["idrecibo"] = $apartados['idrecibo'];
        $NewData["AbonoTotal"] = $apartados['AbonoTotal'];
        $NewData["fecha_final"] = $apartados['fecha_final'];
        $NewData["total"] = $apartados['total'];
        $NewData['idrecibo'] = $apartados['idrecibo'];
        $NewData['cards'] = $cards;
        echo view::renderElement('facturas/reciboSinproducto', $NewData);
    }
}
