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
use Dompdf\Dompdf;
use Dompdf\Options;

class clientesController extends view

{

    public function index()
    {
        $icon = help::icon();
        $page = isset($_POST['pagination']) ? (int) $_POST['pagination'] : 1;
        $limit = help::perPage(isset($_POST['limit']) ? $_POST['limit'] : 20);
        $search = isset($_POST['toSearch']) ? $_POST['toSearch'] : '';
        $clientes = cliente::getClientesPaginados($search, $page, $limit);
        $data["icons"] =  $icon['icons'];
        $data["clientes"] =  $clientes['data'];
        unset($clientes['data']);
        $data["paginationInfo"] = $clientes;
        echo view::renderElement('clientes/clientes', $data);
    }
    public function getClienteById()
    {
        $data[":id"] = $_POST['id'];
        $clientes = cliente::getClienteById($data);
        header('Content-Type: application/json');
        echo json_encode($clientes);
    }
    public function addNewClient()
    {
        $datos[':nombre'] = $_POST['nombre'];
        $datos[':cedula'] = $_POST['cedula'];
        $datos[':telefono'] = $_POST['tel'];
        $datos[':email'] = $_POST['email'];
        $datos[':direccion'] = $_POST['direccion2'] == '' ? $_POST['direccion'] : $_POST['direccion'] . ';' . $_POST['direccion2'];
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
            echo json_encode(help::errorMsg("CLIENTE00002","El cliente debe llevar almenos un nombre"));
        }
    }
    public function updateClienteById()
    {
        $datos[':nombre'] = $_POST['nombre'];
        $datos[':cedula'] = $_POST['cedula'];
        $datos[':telefono'] = $_POST['tel'];
        $datos[':email'] = $_POST['email'];
        $datos[':direccion'] = $_POST['direccion2'] == '' ? $_POST['direccion'] : $_POST['direccion'] . ';' . $_POST['direccion2'];
        $datos[':id'] = $_SESSION['id'];
        $datos[':idcliente'] = $_POST['idcliente'];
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
        $page = isset($_POST['pagination']) ? (int) $_POST['pagination'] : 1;
        $limit = help::perPage(isset($_POST['limit']) ? $_POST['limit'] : 20);
        $search = isset($_POST['toSearch']) ? $_POST['toSearch'] : '';
        $clientes = cliente::getClientesPaginados($search, $page, $limit);
        $data["icons"] =  $icon['icons'];
        $data["clientes"] =  $clientes['data'];
        unset($clientes['data']);
        $data["paginationInfo"] = $clientes;
        echo view::renderElement('clientes/clientesTable', $data);
    }
    public function searchClient()
    {
        $clientes = cliente::searchClient($_POST['toSearch'], $_POST['initLimit'], help::perPage(isset($_POST['limit']) ? $_POST['limit'] : 20));
        header('Content-Type: application/json');
        echo json_encode($clientes);
    }

    /**
     * Deshabilita un cliente (eliminación lógica, reversible).
     */
    public function deleteCliente()
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(array('error' => 'CLIENTE00004', 'msg' => 'El cliente no es válido'));
            return;
        }

        $resultado = cliente::deleteCliente($id, (int) $_SESSION['id']);

        if (($resultado['error'] ?? '') === '00000') {
            admin::saveLog('Eliminar', 'Clientes', 'Se deshabilitó el cliente ' . $id, json_encode(array('id' => $id)), $_SESSION['id']);
            echo json_encode(array('error' => '00000', 'msg' => 'Cliente eliminado'));
        } else {
            echo json_encode(array('error' => $resultado['error'] ?? 'ERROR', 'msg' => 'No se pudo eliminar el cliente'));
        }
    }

    /**
     * Lista de clientes en JSON para la interfaz Lumi (solo lectura).
     * Endpoint aditivo: no reemplaza a /clientes/refreshClients.
     */
    public function listaJson()
    {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $limit  = help::perPage($_GET['limit'] ?? 20);
        $search = (string) ($_GET['search'] ?? '');

        $clientes = cliente::getClientesPaginados($search, $page, $limit);
        $total = (int) ($clientes['cantidad'] ?? 0);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'items' => $clientes['data'] ?: array(),
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'pages' => $limit > 0 ? (int) ceil($total / $limit) : 1,
        ), JSON_UNESCAPED_UNICODE);
    }
}
