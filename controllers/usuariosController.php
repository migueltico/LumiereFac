<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\productModel as product;
use models\sucursalModel as sucursal;
use models\adminModel as admin;
use models\usuariosModel as users;
use models\rolesModel as rols;
use models\facturacionModel as fac;
use Dompdf\Dompdf;
use Dompdf\Options;
//Funciones de ayuda
use config\helper as help;
// la clase debe llamarse igual que el controlador respetando mayusculas
class usuariosController extends view

{

    private function tienePermisoUsuario($permiso)
    {
        return !empty($_SESSION["permisos"][$permiso])
            || stripos((string) ($_SESSION["rolname"] ?? ""), "ADMIN") !== false;
    }

    private function denegarUsuario()
    {
        http_response_code(403);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(array("error" => true, "msg" => "No tenés permiso para administrar usuarios."));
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

    private function listadoUsuarios()
    {
        $pagina = $this->paginaActual();
        $porPagina = $this->porPagina();
        $busqueda = trim((string) ($_POST['busqueda'] ?? ''));
        $users = users::getUsersPaginados($pagina, $porPagina, $busqueda);
        return array($users, $pagina, $porPagina, $busqueda);
    }

    public function index($var)
    {
        if (!$this->tienePermisoUsuario('usuarios_modulo')) {
            $this->denegarUsuario();
            return;
        }
        $icon = help::icon();
        list($users, $pagina, $porPagina, $busqueda) = $this->listadoUsuarios();
        $rols = rols::getRols();
        $data["icons"] =  $icon['icons'];
        $data["users"] =  $users['data'];
        $data["rols"] =  $rols['data'];
        $data["porPagina"] = $porPagina;
        $data["busquedaUsuarios"] = $busqueda;
        $data["paginacion"] = $this->datosPaginacion($users['total'], $pagina, $porPagina);
        echo view::renderElement('usuarios/usuarios', $data);
    }

    public function tabla($var)
    {
        if (!$this->tienePermisoUsuario('usuarios_modulo')) {
            $this->denegarUsuario();
            return;
        }
        $icon = help::icon();
        list($users, $pagina, $porPagina, $busqueda) = $this->listadoUsuarios();
        $data["icons"] =  $icon['icons'];
        $data["users"] =  $users['data'];
        $data["porPagina"] = $porPagina;
        $data["busquedaUsuarios"] = $busqueda;
        $data["paginacion"] = $this->datosPaginacion($users['total'], $pagina, $porPagina);
        echo view::renderElement('usuarios/usuariosTable', $data);
    }
    public function setUser($var)
    {
        if (!$this->tienePermisoUsuario("usuarios_crear")) { $this->denegarUsuario(); return; }
        $nombre = explode(" ", $_POST['nombre']);
        $firstChart = substr($nombre[0], 0, 1);
        $apellido = strtolower((isset($nombre[1]) ? $nombre[1] : $nombre[0]));
        $usuario = $firstChart . $apellido . help::randLetterNumber(2);
        $datos[':usuario'] = $usuario;
        $datos[':nombre'] = $_POST['nombre'];
        $datos[':email'] = $_POST['correo'];
        $datos[':telefono'] = $_POST['telefono'];
        $datos[':direccion'] = $_POST['direccion'];
        $datos[':estado'] = 2;
        $datos[':rol'] = (isset($_POST['rol']) ? $_POST['rol'] : 0);
        $datos[':identificador'] = help::randLetterNumber(8);
        $users = users::setUsers($datos);
        if ($users['error'] == '00000') {
            admin::saveLog('Nuevo', 'Usuarios', 'Se creo el usuario ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Usuarios', 'Error al crear el usuario ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($users);
    }
    public function editUser($var)
    {
        if (!$this->tienePermisoUsuario("usuarios_editar")) { $this->denegarUsuario(); return; }
        $hasPermission = array_key_exists("usuarios_editar_rol", $_SESSION['permisos']);
        $datos[':id'] = $_POST['id'];
        $datos[':nombre'] = $_POST['nombre'];
        $datos[':email'] = $_POST['correo'];
        $datos[':telefono'] = $_POST['telefono'];
        $datos[':direccion'] = $_POST['direccion'];
        $refreshusers = '';
        if (!isset($_POST['rol'])) {

            $refreshusers = users::getUserById($_POST['id']);
            $refreshusers = $refreshusers['data']['rol'];
            $datos[':rol'] = $refreshusers;
        } elseif (!$hasPermission) {
            $refreshusers = users::getUserById($_POST['id']);
            $refreshusers = $refreshusers['data']['rol'];
            $datos[':rol'] = $refreshusers;
        } else {
            $datos[':rol'] = $_POST['rol'];
        }
        $users = users::editUser($datos);

        if ($users['error'] == '00000') {
            admin::saveLog('Actualizar', 'Usuarios', 'Se actualizo el usuario ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Usuarios', 'Error al actualizar el usuario ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($users);
    }
    public function editUserPerfil($var)
    {
        // El perfil solo puede modificar al usuario autenticado, aunque el
        // formulario envíe otro id.
        $idSesion = (int) ($_SESSION['id'] ?? 0);
        $user = trim((string) ($_POST['usuario'] ?? ''));
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        if ($idSesion <= 0 || $nombre === '' || $user === '') {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'USUARIO_DATOS', 'msg' => 'El nombre y el usuario son obligatorios.'));
            return;
        }
        $newUser = false;
        $same = true;
        $olduser = $_SESSION['usuario'];
        if ($user != $olduser) {
            $confirmUser = users::confirmUser($user);
            $same = false;
            $newUser = $confirmUser['rows'] == 0 ? true : false;
        }
        $datos[':id'] = $idSesion;
        $datos[':nombre'] = $nombre;
        $datos[':email'] = trim((string) ($_POST['correo'] ?? ''));
        $datos[':telefono'] = trim((string) ($_POST['telefono'] ?? ''));
        $datos[':direccion'] = trim((string) ($_POST['direccion'] ?? ''));
        $user = $newUser ? $user : $olduser;
        $datos[':usuario'] = $user;
        $users = users::editUserPerfil($datos);
        if ($users["error"] == "00000" && $newUser) {
            $_SESSION['usuario'] = trim($_POST['usuario']);
        }
        $users["newuser"] = $newUser ? true : false;
        $users["olduser"] = $olduser;
        $users["same"] =  $same;
        if ($users['error'] == '00000') {
            admin::saveLog('Actualizar', 'Usuarios', 'Se actualizo el usuario ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Usuarios', 'Error al actualizar el usuario ' . $_POST['nombre'], json_encode($datos), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($users);
    }
    public function updatePass($var)
    {
        $id = (int) ($_POST['id'] ?? 0);
        $idSesion = (int) ($_SESSION['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'USUARIO_ID', 'msg' => 'Usuario inválido.'));
            return;
        }
        if ($id !== $idSesion && !$this->tienePermisoUsuario('usuarios_editar')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'No podés cambiar la contraseña de otro usuario.'));
            return;
        }
        $newpass = trim((string) ($_POST['newpass'] ?? ''));
        if (strlen($newpass) < 6) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'USUARIO_PASS', 'msg' => 'La contraseña debe tener al menos 6 caracteres.'));
            return;
        }
        $hash = hash('sha256', $newpass);
        $datos[':id'] = $id;
        $datos[':newpassword'] = $hash;
        $users = users::updatePass($datos);
        unset($datos[':newpassword']);
        if ($users['error'] == '00000') {

            admin::saveLog('Actualizar', 'Usuarios', 'Se actualizo la contraseña del usuario ' . $_POST['id'], json_encode($datos), $_SESSION["id"]);
        } else {

            admin::saveLog('Error', 'Usuarios', 'Error al actualizar la contraseña del usuario ' . $_POST['id'], json_encode($datos), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($users);
    }
    public function confirmPassNow($var)
    {
        // Solo se confirma la contraseña actual del usuario de la sesión.
        $id = (int) ($_SESSION['id'] ?? 0);
        $hash = hash('sha256', trim((string) ($_POST['passnow'] ?? '')));
        if ($id <= 0) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'Sesión inválida.'));
            return;
        }
        $users = users::confirmPassNow($id);
        $pass = (string) ($users['data']['password'] ?? '');
        $users['data']['ok'] = hash_equals($pass, $hash);
        unset($users['data']['password']);
        header('Content-Type: application/json');
        echo json_encode($users);
    }
    public function getUserById($var)
    {
        if (!$this->tienePermisoUsuario('usuarios_modulo')) {
            $this->denegarUsuario();
            return;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'USUARIO_ID', 'msg' => 'Usuario inválido.'));
            return;
        }
        $users = users::getUserById($id);
        if (isset($users['data']['password'])) {
            unset($users['data']['password']);
        }
        header('Content-Type: application/json');
        echo json_encode($users);
    }
    public function getNewPassword($var)
    {
        $icon = help::icon();
        $params = $var['params'];
        $db = urldecode((string) ($params['db'] ?? ''));
        if (!isset($GLOBALS['DB_NAME'][$db])) {
            echo view::renderError('error404Link');
            return;
        }
        $_SESSION["db"] = $db;
        $validate = users::validatePassRequest((string) ($params['identificador'] ?? ''));
        if ((int) ($validate['rows'] ?? 0) > 0) {
            // Token de un solo uso para que /setPassword solo pueda cambiar
            // la contraseña del enlace que generó esta sesión.
            $_SESSION['password_reset_user_id'] = (int) $validate['data']['idusuario'];
            $_SESSION['password_reset_token'] = bin2hex(random_bytes(24));
            $_SESSION['password_reset_expires'] = time() + 900;
            $data['data'] = $validate['data'];
            $data['params'] = $params;
            $data['resetToken'] = $_SESSION['password_reset_token'];
            echo view::renderElement('usuarios/getPassword', $data);
        } else {
            echo view::renderError('error404Link');
        }
    }
    public function verIdentificador($var)
    {
        if (empty($_SESSION['id']) || empty($_SESSION['permisos']['usuarios_editar'])) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'No tenés permiso para generar enlaces de contraseña.'));
            return;
        }
        $identificador = users::GetIdentificador((int) ($_POST['id'] ?? 0));
        $identificador['data']['server'] = $_SERVER['SERVER_NAME'];
        $identificador['data']['db'] = $_SESSION["db"];
        header('Content-Type: application/json');
        echo json_encode($identificador);
    }
    public function setNewPassword($var)
    {
        $cpass = (string) ($_POST['cPass'] ?? '');
        $npass = (string) ($_POST['nPass'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        $tokenRecibido = (string) ($_POST['resetToken'] ?? '');
        $idSesion = (int) ($_SESSION['password_reset_user_id'] ?? 0);
        $tokenSesion = (string) ($_SESSION['password_reset_token'] ?? '');
        $expira = (int) ($_SESSION['password_reset_expires'] ?? 0);

        if ($idSesion <= 0 || $expira < time() || $id !== $idSesion || $tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => '001203', 'msg' => 'El enlace de contraseña venció o no es válido.'));
            return;
        }
        if ($npass === '' || $cpass !== $npass) {
            echo json_encode(array('error' => "001200", 'msg' => 'Las contraseñas no coinciden.'));
            return;
        }
        if (strlen($npass) < 6) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => "001201", 'msg' => 'La contraseña debe tener al menos 6 caracteres.'));
            return;
        }

        $data[':id'] = $id;
        $data[':pass'] = hash('sha256', $npass);
        $result = users::setPass($data);
        if (($result['error'] ?? '') === '00000') {
            unset($_SESSION['password_reset_user_id'], $_SESSION['password_reset_token'], $_SESSION['password_reset_expires']);
        }
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function disableUser($var)
    {
        if (!$this->tienePermisoUsuario("usuarios_eliminar")) { $this->denegarUsuario(); return; }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0 || $id === (int) ($_SESSION['id'] ?? 0)) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'USUARIO_ID', 'msg' => 'No podés deshabilitar tu propio usuario o uno inválido.'));
            return;
        }
        $data[':id'] = $id;
        $data[':estado'] = 3;
        $result = users::disableUser($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
}

