<?php

namespace controllers;

use config\view;
use models\comprasModel as compras;

class comprasController extends view
{
    private function puedeVer()
    {
        return !empty($_SESSION['permisos']['compras_modulo'])
            || !empty($_SESSION['permisos']['inv_modulo'])
            || stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') !== false;
    }

    private function puedeCrear()
    {
        return !empty($_SESSION['permisos']['compras_crear'])
            || !empty($_SESSION['permisos']['inv_crear'])
            || stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') !== false;
    }

    private function denegar($mensaje = 'No tenés permiso para administrar compras.')
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => true, 'msg' => $mensaje));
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
            'buscar' => trim((string) ($_POST['buscar'] ?? '')),
            'pagina' => max(1, (int) ($_POST['pagina'] ?? 1)),
            'porPagina' => max(10, min(100, (int) ($_POST['porPagina'] ?? 25))),
        );
    }

    public function index()
    {
        if (!$this->puedeVer()) { $this->denegar(); return; }
        $tz = new \DateTimeZone('America/Costa_Rica');
        $hoy = new \DateTime('now', $tz);
        $rango = array('inicio' => $hoy->format('Y-m-01'), 'fin' => $hoy->format('Y-m-t'));
        $filtros = $this->filtros($rango);
        $datos = compras::getCompras($filtros['inicio'], $filtros['fin'], $filtros['buscar'], $filtros['pagina'], $filtros['porPagina']);
        $data = $datos;
        $data['filtros'] = $filtros;
        $data['puedeCrear'] = $this->puedeCrear();
        $data['proveedores'] = compras::getProveedores();
        echo view::renderElement('compras/compras', $data);
    }

    public function getCompras()
    {
        if (!$this->puedeVer()) { $this->denegar(); return; }
        $rango = $this->rango();
        if (!$rango) return;
        $filtros = $this->filtros($rango);
        $datos = compras::getCompras($filtros['inicio'], $filtros['fin'], $filtros['buscar'], $filtros['pagina'], $filtros['porPagina']);
        $data = $datos;
        $data['filtros'] = $filtros;
        $data['puedeCrear'] = $this->puedeCrear();
        echo view::renderElement('compras/comprasTabla', $data);
    }

    public function buscarProducto()
    {
        if (!$this->puedeVer()) { $this->denegar(); return; }
        $texto = trim((string) ($_POST['texto'] ?? ''));
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'data' => compras::buscarProducto($texto)));
    }

    public function getProveedores()
    {
        if (!$this->puedeVer()) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'data' => compras::getProveedores()));
    }

    public function crearProveedor()
    {
        if (!$this->puedeCrear()) { $this->denegar('No tenés permiso para registrar proveedores.'); return; }
        $resultado = compras::crearProveedor($_POST);
        header('Content-Type: application/json; charset=utf-8');
        if (empty($resultado['estado'])) http_response_code(422);
        echo json_encode($resultado);
    }

    public function crear()
    {
        if (!$this->puedeCrear()) { $this->denegar('No tenés permiso para registrar compras.'); return; }
        $items = json_decode((string) ($_POST['items_json'] ?? '[]'), true);
        $resultado = compras::crearCompra($_POST, is_array($items) ? $items : array());
        header('Content-Type: application/json; charset=utf-8');
        if (empty($resultado['estado'])) http_response_code(422);
        echo json_encode($resultado);
    }

    public function detalle()
    {
        if (!$this->puedeVer()) { $this->denegar(); return; }
        $resultado = compras::getCompra((int) ($_POST['id'] ?? 0));
        if (empty($resultado['data'])) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'La compra no existe.'));
            return;
        }
        $data['compra'] = $resultado['data'];
        echo view::renderElement('compras/compraDetalle', $data);
    }
}
