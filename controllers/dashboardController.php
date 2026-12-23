<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\conexion;
//Funciones de ayuda
use config\helper as help;
use config\cache;
use models\dashboardReportesModel as dashboardReportes;
// la clase debe llamarse igual que el controlador respetando mayusculas
class dashboardController extends view

{

    private function puedeDashboard()
    {
        return \config\Permissions::can('dashboard_modulo');
    }

    private function denegarDashboard()
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => false, 'error' => true, 'msg' => 'No tenés permiso para ver el dashboard ni las estadísticas.'));
    }

    private function renderBienvenida()
    {
        return view::renderElement('dashboard/bienvenida');
    }

    public function index($var)
    {
        $icons = help::icon();
        $var["Variable"] = "NewArr";
        // Sin el permiso de dashboard el usuario solo ve una bienvenida.
        if (!$this->puedeDashboard()) {
            $block = array("dashboard/bienvenida");
            view::renderT("main", $block, $icons);
            return;
        }
        $block = array("dashboard/body");
        //view::renderT("main",  $block, help::icon());
        view::renderT("main",  $block, $icons);
    }

    private function rangoReporte($inicioRaw, $finRaw)
    {
        $tz = new \DateTimeZone('America/Costa_Rica');
        $hoy = new \DateTime('now', $tz);
        $inicio = trim((string) $inicioRaw);
        $fin = trim((string) $finRaw);
        if ($inicio === '') $inicio = $hoy->format('Y-m-01');
        if ($fin === '') $fin = $hoy->format('Y-m-t');

        $valida = function ($fecha) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $fecha)) return false;
            $d = \DateTime::createFromFormat('Y-m-d', (string) $fecha);
            return $d && $d->format('Y-m-d') === $fecha;
        };
        if (!$valida($inicio) || !$valida($fin) || $inicio > $fin) {
            return array('ok' => false, 'msg' => 'El rango de fechas no es válido.');
        }
        if ((strtotime($fin) - strtotime($inicio)) > 731 * 86400) {
            return array('ok' => false, 'msg' => 'El rango máximo permitido es de 2 años.');
        }
        return array('ok' => true, 'start' => $inicio, 'end' => $fin);
    }

    private function claveReporte($tipo, $partes)
    {
        return 'dashboard:reporte:' . $tipo . ':' . md5(
            ($_SESSION['db'] ?? 'default') . '|' . implode('|', array_map('strval', $partes))
        );
    }

    private function responderReporte($tipo, $clave, $ttl, callable $calcular, $extra = array())
    {
        if (($_POST['refresh'] ?? '') === '1') {
            cache::forget($clave);
        }
        $datos = cache::remember($clave, $ttl, $calcular);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge(
            array('ok' => true, 'data' => $datos, 'cache' => cache::meta($clave, $ttl)),
            $extra
        ), JSON_UNESCAPED_UNICODE);
    }

    public function productos()
    {
        if (!$this->puedeDashboard()) { echo $this->renderBienvenida(); return; }
        $rango = $this->rangoReporte('', '');
        echo view::renderElement('dashboard/reportes/productos', array(
            'rangoInicio' => $rango['start'],
            'rangoFin' => $rango['end'],
        ));
    }

    public function vendedores()
    {
        if (!$this->puedeDashboard()) { echo $this->renderBienvenida(); return; }
        $rango = $this->rangoReporte('', '');
        echo view::renderElement('dashboard/reportes/vendedores', array(
            'rangoInicio' => $rango['start'],
            'rangoFin' => $rango['end'],
        ));
    }

    public function mensuales()
    {
        if (!$this->puedeDashboard()) { echo $this->renderBienvenida(); return; }
        $anio = (int) (new \DateTime('now', new \DateTimeZone('America/Costa_Rica')))->format('Y');
        echo view::renderElement('dashboard/reportes/mensuales', array('anio' => $anio));
    }

    public function productosData()
    {
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        $rango = $this->rangoReporte($_POST['start'] ?? '', $_POST['end'] ?? '');
        if (!$rango['ok']) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('ok' => false, 'msg' => $rango['msg']));
            return;
        }
        $clave = $this->claveReporte('productos', array($rango['start'], $rango['end']));
        $this->responderReporte('productos', $clave, cache::REPORTES_TTL, function () use ($rango) {
            return dashboardReportes::getProductos($rango['start'], $rango['end']);
        }, array('start' => $rango['start'], 'end' => $rango['end']));
    }

    public function vendedoresData()
    {
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        $rango = $this->rangoReporte($_POST['start'] ?? '', $_POST['end'] ?? '');
        if (!$rango['ok']) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('ok' => false, 'msg' => $rango['msg']));
            return;
        }
        $clave = $this->claveReporte('vendedores', array($rango['start'], $rango['end']));
        $this->responderReporte('vendedores', $clave, cache::REPORTES_TTL, function () use ($rango) {
            return dashboardReportes::getVendedores($rango['start'], $rango['end']);
        }, array('start' => $rango['start'], 'end' => $rango['end']));
    }

    public function mensualesData()
    {
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        $anio = (int) ($_POST['anio'] ?? 0);
        $anioActual = (int) (new \DateTime('now', new \DateTimeZone('America/Costa_Rica')))->format('Y');
        if ($anio < 2015 || $anio > $anioActual + 1) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('ok' => false, 'msg' => 'El año seleccionado no es válido.'));
            return;
        }
        $clave = $this->claveReporte('mensuales', array($anio));
        $this->responderReporte('mensuales', $clave, cache::REPORTES_TTL, function () use ($anio) {
            return dashboardReportes::getMensuales($anio);
        }, array('anio' => $anio));
    }

    public function general($var)
    {
        if (!$this->puedeDashboard()) { echo $this->renderBienvenida(); return; }
        $icon = help::icon();
        // El dashboard general se carga como sección hash; debe devolver
        // los gráficos y no la tarjeta vacía del shell antiguo.
        echo view::renderElement('dashboard/body');
    }
}
