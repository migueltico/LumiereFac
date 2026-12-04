<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
use config\Permissions;
// manda a llamar al controlador de conexiones a bases de datos
use models\rolesModel as rols;
use Dompdf\Dompdf;
use Dompdf\Options;
use models\adminModel as admin;
//Funciones de ayuda
use config\helper as help;
// la clase debe llamarse igual que el controlador respetando mayusculas
class rolesController extends view

{

    private function tienePermisoRol($permiso)
    {
        return Permissions::can($permiso);
    }

    private function denegarRol()
    {
        http_response_code(403);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(array("error" => true, "msg" => "No tenés permiso para administrar roles."));
    }

    public function index()
    {
        $icon = help::icon();
        $rols = rols::getRols();
        $data["icons"] =  $icon['icons'];
        $data["roles"] =  $rols['data'];
        echo view::renderElement('roles/roles', $data);
    }
    public function getRoles()
    {
        $data['id'] = $_POST['id'];
        echo view::renderElement('roles/rolesTable', $data);
    }
    public function getRolesPermisos()
    {
        $id[':idrol'] = $_POST['id'];
        $data = rols::getRolesPermisos($id);
        $data = $data['data']['permisos'];
        $data = json_decode($data, true);
        $permisos =  $data;
        header('Content-Type: application/json');
        echo json_encode($permisos);
    }

    public function newRol()
    {
        if (!$this->tienePermisoRol("usuarios_editar_rol")) { $this->denegarRol(); return; }
        $data = array(
            "rol" => $_POST['rol'],
            "descripcion" => $_POST['descripcion'],
            "creado_por" => (int)$_SESSION["id"],
            "modificado_por" => (int) $_SESSION["id"],

        );

        $rol = rols::setRol($data);

        //admin log

        if ($rol['error'] == '00000') {
            admin::saveLog('Nuevo', 'Permisos', 'Se creo el rol ' . $_POST['rol'], json_encode($datos), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Permisos', 'Error al crear el rol ' . $_POST['rol'], json_encode($datos), $_SESSION["id"]);
        }

        header('Content-Type: application/json');
        echo json_encode($rol);
    }
    public function saveRoles()
    {
        if (!$this->tienePermisoRol("usuarios_editar_rol")) { $this->denegarRol(); return; }
        $id = (int) ($_POST['id'] ?? 0);
        $rolData = rols::getRolById(array(":idrol" => $id));
        if ((int) $id === 1 || strcasecmp((string) ($rolData['data']['rol'] ?? ''), 'Administrador') === 0) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'admin', 'msg' => 'El rol Administrador siempre tiene todos los permisos y no se puede modificar.'));
            return;
        }
        $permisos = $_POST;
        unset($permisos['id']);
        $jsonString = json_encode($permisos);
        $data = array(
            ":permisos" => $jsonString,
            ":modificado_por" => (int) $_SESSION["id"],
            ":idrol" => (int)$id,
        );
        $rols = rols::setRolpermisos($data);
        $rols['rols'] = $_POST;

        if ($rols['error'] == '00000') {
            admin::saveLog('Editar', 'Permisos', 'Se edito el rol ' . $rolData['data']['rol'], json_encode($data), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Permisos', 'Error al editar el rol ' . $rolData['data']['rol'], json_encode($data), $_SESSION["id"]);
        }

        header('Content-Type: application/json');
        echo json_encode($rols);
    }
}

