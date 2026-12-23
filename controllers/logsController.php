<?php

namespace controllers;

use config\view;
use config\helper as help;
use models\logsModel as logs;

class logsController extends view
{
    private function puedeHistorial()
    {
        return \config\Permissions::can('historial_modulo');
    }

    private function denegarHistorial()
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => false, 'error' => true, 'msg' => 'No tenés permiso para ver el historial de cambios.'));
        return;
    }

    private function leerFiltros()
    {
        $tz = new \DateTimeZone('America/Costa_Rica');
        $hoy = new \DateTime('now', $tz);
        $inicio = trim((string) ($_POST['startDate'] ?? ''));
        $fin = trim((string) ($_POST['endDate'] ?? ''));
        if ($inicio === '') $inicio = (clone $hoy)->modify('-7 days')->format('Y-m-d');
        if ($fin === '') $fin = $hoy->format('Y-m-d');

        $valida = function ($fecha) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) return false;
            $d = \DateTime::createFromFormat('Y-m-d', $fecha);
            return $d && $d->format('Y-m-d') === $fecha;
        };
        if (!$valida($inicio) || !$valida($fin) || $inicio > $fin || strtotime($fin) - strtotime($inicio) > 5 * 365 * 86400) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'El rango de fechas no es válido.'));
            return null;
        }

        $pagina = max(1, (int) ($_POST['currentPage'] ?? 1));
        $porPagina = max(10, min(200, (int) ($_POST['perPage'] ?? 20)));
        return array(
            'inicio' => $inicio,
            'fin' => $fin,
            'modulo' => trim((string) ($_POST['modulo'] ?? '')),
            'accion' => trim((string) ($_POST['accion'] ?? '')),
            'usuario' => max(0, (int) ($_POST['usuario'] ?? 0)),
            'buscar' => trim((string) ($_POST['buscar'] ?? '')),
            'nivel' => trim((string) ($_POST['nivel'] ?? '')),
            'ocultarRutina' => (string) ($_POST['ocultarRutina'] ?? '1') === '1',
            'incluirArchivo' => (string) ($_POST['incluirArchivo'] ?? '0') === '1',
            'pagina' => $pagina,
            'porPagina' => $porPagina,
        );
    }

    private function cargarDatos($filtros)
    {
        $datos = logs::getLogs(
            $filtros['inicio'],
            $filtros['fin'],
            $filtros['modulo'],
            $filtros['accion'],
            $filtros['usuario'],
            $filtros['buscar'],
            $filtros['pagina'],
            $filtros['porPagina'],
            $filtros['ocultarRutina'],
            $filtros['incluirArchivo'],
            $filtros['nivel']
        );
        return array(
            'logs' => $datos['data'],
            'total' => $datos['total'],
            'page' => $datos['page'],
            'perPage' => $datos['perPage'],
            'stats' => logs::getEstadisticas(
                $filtros['inicio'],
                $filtros['fin'],
                $filtros['modulo'],
                $filtros['accion'],
                $filtros['usuario'],
                $filtros['buscar'],
                $filtros['ocultarRutina'],
                $filtros['incluirArchivo'],
                $filtros['nivel']
            ),
            'filtros' => $filtros,
        );
    }

    public function index()
    {
        if (!$this->puedeHistorial()) { $this->denegarHistorial(); return; }
        $hoy = new \DateTime('now', new \DateTimeZone('America/Costa_Rica'));
        $filtros = array(
            'inicio' => (clone $hoy)->modify('-7 days')->format('Y-m-d'),
            'fin' => $hoy->format('Y-m-d'),
            'modulo' => '',
            'accion' => '',
            'usuario' => 0,
            'buscar' => '',
            'nivel' => '',
            'ocultarRutina' => true,
            'incluirArchivo' => false,
            'pagina' => 1,
            'porPagina' => 20,
        );
        $data = $this->cargarDatos($filtros);
        $data['acciones'] = logs::getAcciones();
        $data['modulos'] = logs::getModulos();
        $data['usuarios'] = logs::getUsuariosFiltro();
        $data['storage'] = logs::getStorageStats();
        echo view::renderElement('logs/logs', $data);
    }

    public function getLogs()
    {
        if (!$this->puedeHistorial()) { $this->denegarHistorial(); return; }
        $filtros = $this->leerFiltros();
        if (!$filtros) return;
        $data = $this->cargarDatos($filtros);
        echo view::renderElement('logs/logsTable', $data);
    }

    public function getLogsRows()
    {
        if (!$this->puedeHistorial()) { $this->denegarHistorial(); return; }
        $filtros = $this->leerFiltros();
        if (!$filtros) return;
        $data = $this->cargarDatos($filtros);
        echo view::renderElement('logs/logsRow', $data);
    }

    public function getLogDetalle()
    {
        if (!$this->puedeHistorial()) { $this->denegarHistorial(); return; }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'El registro no es válido.'));
            return;
        }
        $detalle = logs::getDetalle($id);
        if (!$detalle || empty($detalle['data'])) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'El registro no existe.'));
            return;
        }
        $data['log'] = $detalle['data'];
        echo view::renderElement('logs/logsDetalle', $data);
    }
}
