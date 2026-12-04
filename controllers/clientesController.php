<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\productModel as product;
use models\sucursalModel as sucursal;
use models\adminModel as admin;
use models\clientesModel as cliente;
use controllers\uploadsController as upload;
//Funciones de ayuda
use config\helper as help;
use config\cache;
use Dompdf\Dompdf;
use Dompdf\Options;

class clientesController extends view

{

    private function puedeClientes($permiso)
    {
        if (!empty($_SESSION['permisos'][$permiso])) {
            return true;
        }
        return stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') !== false;
    }

    private function denegarClientes()
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => 'CL_PERMISO', 'msg' => 'No tenés permiso para realizar esta acción.'));
    }

    private function paginaActual()
    {
        return max(1, (int) ($_POST['page'] ?? 1));
    }

    private function porPagina()
    {
        $valor = (int) ($_POST['porPagina'] ?? 20);
        return in_array($valor, array(20, 50, 100), true) ? $valor : 20;
    }

    private function datosPaginacion($total, $pagina, $porPagina)
    {
        return array(
            'total' => max(0, (int) $total),
            'pagina' => max(1, (int) $pagina),
            'porPagina' => max(1, (int) $porPagina),
        );
    }

    public function index()
    {
        $icon = help::icon();
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina();
        $busqueda = trim((string) ($_POST['busqueda'] ?? ''));
        $clientes = cliente::getClientesPaginados($pagina, $porPagina, $busqueda);
        $data["icons"] =  $icon['icons'];
        $data["clientes"] =  $clientes['data'];
        $data["porPagina"] = $porPagina;
        $data["busquedaClientes"] = $busqueda;
        $data["paginacion"] = $this->datosPaginacion($clientes['total'], $pagina, $porPagina);
        echo view::renderElement('clientes/clientes', $data);
    }
    public function getClienteById()
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'CLIENTE_ID', 'msg' => 'Cliente inválido.'));
            return;
        }
        $data[":id"] = $id;
        $clientes = cliente::getClienteById($data);
        header('Content-Type: application/json');
        echo json_encode($clientes);
    }
    public function addNewClient()
    {
        if (!$this->puedeClientes('clientes_crear')) {
            $this->denegarClientes();
            return;
        }
        $datos[':nombre'] = trim((string) ($_POST['nombre'] ?? ''));
        $datos[':cedula'] = trim((string) ($_POST['cedula'] ?? ''));
        $datos[':telefono'] = trim((string) ($_POST['tel'] ?? ''));
        $datos[':email'] = trim((string) ($_POST['email'] ?? ''));
        $direccion = trim((string) ($_POST['direccion'] ?? ''));
        $direccion2 = trim((string) ($_POST['direccion2'] ?? ''));
        $datos[':direccion'] = $direccion2 === '' ? $direccion : $direccion . ';' . $direccion2;
        $datos[':id'] = $_SESSION['id'];
        if($datos[":nombre"] !==""){
            $clientes = cliente::addNewClient($datos);
            if($clientes['error'] == '00000'){
                admin::saveLog('Nuevo', 'Clientes', 'Se creo el cliente ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
            }else{
                admin::saveLog('Error', 'Clientes', 'Error al crear el cliente ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
            }
            header('Content-Type: application/json');
            echo json_encode($clientes);
        }else{
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(help::errorMsg("CLIENTE00002","El cliente debe llevar almenos un nombre"));
        }
    }
    public function updateClienteById()
    {
        if (!$this->puedeClientes('clientes_editar')) {
            $this->denegarClientes();
            return;
        }
        $idcliente = (int) ($_POST['idcliente'] ?? 0);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        if ($idcliente <= 0 || $nombre === '') {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'CLIENTE00002', 'msg' => 'El cliente y su nombre son obligatorios.'));
            return;
        }
        $datos[':nombre'] = $nombre;
        $datos[':cedula'] = trim((string) ($_POST['cedula'] ?? ''));
        $datos[':telefono'] = trim((string) ($_POST['tel'] ?? ''));
        $datos[':email'] = trim((string) ($_POST['email'] ?? ''));
        $direccion = trim((string) ($_POST['direccion'] ?? ''));
        $direccion2 = trim((string) ($_POST['direccion2'] ?? ''));
        $datos[':direccion'] = $direccion2 === '' ? $direccion : $direccion . ';' . $direccion2;
        $datos[':id'] = $_SESSION['id'];
        $datos[':idcliente'] = $idcliente;
        $clientes = cliente::updateClienteById($datos);
        if($clientes['error'] == '00000'){
            admin::saveLog('Actualizar', 'Clientes', 'Se actualizo el cliente ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        }else{
            admin::saveLog('Error', 'Clientes', 'Error al actualizar el cliente ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($clientes);
    }
    public function refreshClients()
    {
        $icon = help::icon();
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina();
        $busqueda = trim((string) ($_POST['busqueda'] ?? ''));
        $clientes = cliente::getClientesPaginados($pagina, $porPagina, $busqueda);
        $data["icons"] =  $icon['icons'];
        $data["clientes"] =  $clientes['data'];
        $data["porPagina"] = $porPagina;
        $data["busquedaClientes"] = $busqueda;
        $data["paginacion"] = $this->datosPaginacion($clientes['total'], $pagina, $porPagina);
        echo view::renderElement('clientes/clientesTable', $data);
    }
    public function searchClient()
    {
        $busqueda = trim((string) ($_POST['toSearch'] ?? ''));
        $pagina = max(1, (int) ($_POST['initLimit'] ?? 1));
        $clave = 'modal:clientes:v12:' . md5(($_SESSION['db'] ?? 'default') . '|' . $busqueda . '|' . $pagina);
        $clientes = cache::remember($clave, cache::MODAL_TTL, function () use ($busqueda, $pagina) {
            return cliente::searchClient($busqueda, $pagina);
        });
        header('Content-Type: application/json');
        echo json_encode($clientes);
    }
}

