<?php

namespace controllers;

use config\view;
use config\Permissions;
use models\notasModel as notas;

class notasController extends view
{
    private function puedeNotas()
    {
        return !empty($_SESSION['permisos']['notas_modulo'])
            || !empty($_SESSION['permisos']['fac_modulo'])
            || !empty($_SESSION['permisos']['reportes_modulo'])
            || Permissions::isAdmin();
    }

    private function puedeCrearNotas()
    {
        return !empty($_SESSION['permisos']['notas_crear'])
            || !empty($_SESSION['permisos']['Apartados_cancelar'])
            || Permissions::isAdmin();
    }

    private function denegar()
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => true, 'msg' => 'No tenés permiso para administrar notas.'));
    }

    private function rango()
    {
        $tz = new \DateTimeZone('America/Costa_Rica');
        $hoy = new \DateTime('now', $tz);
        $inicio = trim((string) ($_POST['fechaInicio'] ?? ''));
        $fin = trim((string) ($_POST['fechaFin'] ?? ''));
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
        return array('inicio' => $inicio, 'fin' => $fin);
    }

    private function filtros($rango)
    {
        return array(
            'inicio' => $rango['inicio'],
            'fin' => $rango['fin'],
            'tipo' => trim((string) ($_POST['tipo'] ?? '')),
            'estado' => trim((string) ($_POST['estado'] ?? '')),
            'buscar' => trim((string) ($_POST['buscar'] ?? '')),
            'pagina' => max(1, (int) ($_POST['pagina'] ?? 1)),
            'porPagina' => max(10, min(100, (int) ($_POST['porPagina'] ?? 25))),
        );
    }

    public function index()
    {
        if (!$this->puedeNotas()) { $this->denegar(); return; }
        $tz = new \DateTimeZone('America/Costa_Rica');
        $hoy = new \DateTime('now', $tz);
        $rango = array('inicio' => $hoy->format('Y-m-01'), 'fin' => $hoy->format('Y-m-t'));
        $filtros = $this->filtros($rango);
        $datos = notas::getNotas(
            $filtros['inicio'],
            $filtros['fin'],
            $filtros['tipo'],
            $filtros['estado'],
            $filtros['buscar'],
            $filtros['pagina'],
            $filtros['porPagina']
        );
        $data = $datos;
        $data['filtros'] = $filtros;
        $data['puedeCrear'] = $this->puedeCrearNotas();
        $data['resumenGeneral'] = notas::getResumen()['data'] ?? array('creditos' => 0, 'debitos' => 0, 'cantidad' => 0);
        echo view::renderElement('notas/notas', $data);
    }

    public function getNotas()
    {
        if (!$this->puedeNotas()) { $this->denegar(); return; }
        $rango = $this->rango();
        if (!$rango) return;
        $filtros = $this->filtros($rango);
        $datos = notas::getNotas(
            $filtros['inicio'],
            $filtros['fin'],
            $filtros['tipo'],
            $filtros['estado'],
            $filtros['buscar'],
            $filtros['pagina'],
            $filtros['porPagina']
        );
        $data = $datos;
        $data['filtros'] = $filtros;
        echo view::renderElement('notas/notasTabla', $data);
    }

    public function getFactura()
    {
        if (!$this->puedeNotas()) { $this->denegar(); return; }
        $fac = (int) ($_POST['factura'] ?? 0);
        if ($fac <= 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'Ingresá un número de factura válido.'));
            return;
        }
        $resultado = notas::getFacturaParaNota($fac);
        header('Content-Type: application/json; charset=utf-8');
        if (empty($resultado['data'])) {
            http_response_code(404);
            echo json_encode(array('error' => true, 'msg' => 'No se encontró la factura.'));
            return;
        }
        echo json_encode(array('ok' => true, 'data' => $resultado['data']));
    }

    public function crear()
    {
        if (!$this->puedeCrearNotas()) { $this->denegar('No tenés permiso para emitir notas.'); return; }
        $items = array();
        if (!empty($_POST['items_json'])) {
            $decodificados = json_decode((string) $_POST['items_json'], true);
            if (is_array($decodificados)) $items = $decodificados;
        }
        if (empty($items)) {
            try {
                $repoFe = new \models\hacienda\HaciendaRepository();
                $configFe = $repoFe->config();
                if (\models\hacienda\HaciendaRepository::FE_ENABLED && !empty($configFe['habilitado'])) {
                    http_response_code(422);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(array('estado' => false, 'error' => 'Para facturación electrónica seleccioná las líneas de la factura en la nota.'));
                    return;
                }
            } catch (\Throwable $e) {
                // Si no se puede leer la configuración, la nota interna sigue funcionando.
            }
        }
        $resultado = notas::crearNota($_POST, $items);
        if (!empty($resultado['estado']) && !empty($resultado['data']['idnota'])) {
            try {
                $tipoNota = (($_POST['tipo'] ?? '') === 'debito') ? 'ND' : 'NC';
                (new \models\hacienda\HaciendaRepository())->encolarNota((int) $resultado['data']['idnota'], $tipoNota);
            } catch (\Throwable $e) {
                // La nota interna ya está confirmada; la cola no debe romper el flujo.
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        if (empty($resultado['estado'])) {
            http_response_code(422);
        }
        echo json_encode($resultado);
    }

    public function detalle()
    {
        if (!$this->puedeNotas()) { $this->denegar(); return; }
        $id = (int) ($_POST['id'] ?? 0);
        $resultado = notas::getNota($id);
        if (empty($resultado['data'])) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'La nota no existe.'));
            return;
        }
        $data['nota'] = $resultado['data'];
        echo view::renderElement('notas/notaDetalle', $data);
    }

    public function anular()
    {
        if (!$this->puedeCrearNotas()) { $this->denegar('No tenés permiso para anular notas.'); return; }
        $resultado = notas::anularNota((int) ($_POST['id'] ?? 0));
        header('Content-Type: application/json; charset=utf-8');
        if (empty($resultado['estado'])) http_response_code(422);
        echo json_encode($resultado);
    }

    public function imprimir()
    {
        if (!$this->puedeNotas()) { $this->denegar(); return; }
        $id = (int) ($_GET['id'] ?? 0);
        $resultado = notas::getNota($id);
        if (empty($resultado['data'])) {
            http_response_code(404);
            echo 'La nota no existe.';
            return;
        }
        $data['nota'] = $resultado['data'];
        echo view::renderElement('notas/notaImpresion', $data);
    }
}
