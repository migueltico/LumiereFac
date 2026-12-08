<?php

namespace middleware;

use models\userModel as user;
use models\adminModel as admin;
//Funciones de ayuda
use config\helper as h;

class loginMiddleware
{
    public function auth($request = '', $next = '')
    {
        $url = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $url = $url === '' ? '/' : rtrim($url, '/');
        if ($url === '') $url = '/';

        if (!isset($_SESSION['id'])) {
            // Sin sesion solo se muestra la pantalla de login. La raiz es la
            // tienda, que es publica y no necesita sesion.
            if ($url !== "/login") {
                h::redirect("/login");
            }
            return ["return" => true, "send_json_error" => false, "send_msg" => false, "msg" => ""];
        } else {
            // Con sesion, el login ya no se muestra: se va al sistema.
            if ($url == "/login") {
                h::redirect("/dashboard");
            }
            return ["return" => true, "send_json_error" => false, "send_msg" => false, "msg" => ""];
        }
    }
    public function updateSession()
    {
        $ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $ruta = '/' . trim((string) $ruta, '/');
        if ($ruta === '//') $ruta = '/';

        $rutasPublicas = array('/', '/login', '/tienda', '/tienda/blog', '/validateauth', '/logout', '/setPassword', '/verIdentificador');
        $esPublica = in_array($ruta, $rutasPublicas, true)
            || strpos($ruta, '/getPassword/') === 0
            || strpos($ruta, '/validateauth/') === 0;

        $esAjax = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        // Login y recuperación de contraseña deben funcionar incluso si la
        // sesión anterior quedó inválida.
        if ($esPublica) {
            return ["return" => true, "send_json_error" => false, "send_msg" => false, "msg" => ""];
        }

        if (!isset($_SESSION['id']) || (int) $_SESSION['id'] <= 0) {
            if ($esPublica) {
                return ["return" => true, "send_json_error" => false, "send_msg" => false, "msg" => ""];
            }
            if ($esAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'Sesión expirada. Iniciá sesión nuevamente.'));
                exit;
            }
            h::redirect('/login');
            exit;
        }

        if (!isset($GLOBALS['DB_NAME'][$_SESSION['db'] ?? ''])) {
            session_unset();
            session_destroy();
            if ($esAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'Base de datos de sesión inválida.'));
                exit;
            }
            h::redirect('/login');
            exit;
        }

        // La identidad se reconstruye siempre desde la base con el id de la
        // sesión. La cookie lsd_r ya no se usa como fuente de autorización.
        $data = user::getUserById((int) $_SESSION['id']);
        if ((int) ($data['rows'] ?? 0) !== 1 || (int) ($data['data']['estado'] ?? 0) !== 1) {
            session_unset();
            session_destroy();
            if ($esAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'La sesión ya no es válida. Iniciá sesión nuevamente.'));
                exit;
            }
            h::redirect('/login');
            exit;
        }

        $permisos = user::getPermisos($data['data']["idrol"]);
        $permisosJson = json_decode($permisos['data']['permisos'] ?? '[]', true);
        $info = admin::infoSucursal();
        $info = $info['data'] ?? array();
        $usuario = $data['data'];
        $_SESSION["id"] = $usuario["idusuario"];
        $_SESSION["usuario"] = $usuario["usuario"];
        $_SESSION["nombre"] = $usuario["nombre"];
        $_SESSION["rolname"] = $usuario["rolname"];
        $_SESSION["idrol"] = $usuario["idrol"];
        $_SESSION["info"] = $info;
        $_SESSION["permisos"] = is_array($permisosJson) ? $permisosJson : array();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        // CSRF para cualquier escritura autenticada. El JS global envía el
        // token en la cabecera; los formularios nativos lo agregan como campo.
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $tokenEnviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
            if (!is_string($tokenEnviado) || !hash_equals((string) $_SESSION['csrf_token'], $tokenEnviado)) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'El token de seguridad venció. Recargá la página e intentá de nuevo.'));
                exit;
            }
        }

        return ["return" => true, "send_json_error" => false, "send_msg" => false, "msg" => ""];
    }
}
