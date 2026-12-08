<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
use models\userModel as user;
use models\clientesModel as cliente;
use models\adminModel as admin;
//Funciones de ayuda
use config\helper as help;
// manda a llamar al controlador de conexiones a bases de datos

// la clase debe llamarse igual que el controlador respetando mayusculas
class loginController extends view

{
    public function index($var)
    {
        view::render("login/index", $var);
    }
    public function logout($var)
    {
        $_SESSION = array();
        session_destroy();
        setcookie("lsd_r", "", time() - 3600, "/", "", false, true);
        // Tras cerrar sesion se vuelve al login: la raiz es la tienda.
        help::redirect("/login");
    }
    public function getPermisos($var)
    {
        $permisos = user::getPermisos($_SESSION["idrol"]);
        $permisosJson = json_decode($permisos['data']['permisos'], true);
        header('Content-Type: application/json');
        echo json_encode($permisosJson);
    }
    public function changePasswordUser($var)
    {
        if (empty($_SESSION['id']) || empty($_SESSION['permisos']['usuarios_editar'])) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('estado' => false, 'error' => 'No tenés permiso para cambiar contraseñas.'));
            return;
        }
        try {
            $get =(Object)$var['params'];
            $db = (string) ($get->db ?? '');
            if (!isset($GLOBALS['DB_NAME'][$db])) {
                echo json_encode(array('estado' => false, 'error' => 'Base de datos inválida.'));
                return;
            }
            $response = user::changePasswordUser($get->user,$this->generarEncriptacion("123"), $db);
            //respose= {"rows":1,"data":false,"estado":true,"error":"00000","errorMsg":["00000",null,null]}
            if($response['estado'] && $response['error'] == 00000){
                $this->render("forcedChangePassword",array("user"=>$get->user,"pass"=>"123"));
            }else{
                echo json_encode(array("params"=>$var,"estado" => false, "error" => "Error con la Base de datos, por favor comuniquese con el encargado 0", $response));
            }
        } catch (\Throwable $th) {
            echo json_encode(array("params"=>$var,"estado" => false, "error" => "Error con la Base de datos, por favor comuniquese con el encargado 1", $th->getMessage()));
        }
     

    }
    public function generarEncriptacion($dato)
{
    $hash = hash('sha256', $dato);
    return $hash;
}

    public function validar($var)
    {
        $post =  $var['post'];
        try {
            //code...

            if (!empty($post["db"]) && !empty($post["usuario"]) && !empty($post["pass"])) {
                if (!isset($GLOBALS["DB_NAME"][$post["db"]])) {
                    echo json_encode(array("estado" => false, "error" => "La base de datos seleccionada no es válida."));
                    return;
                }
                $_SESSION["db"] = $post["db"];
                if ($post["db"] == 'TestDB') {
                    $GLOBALS["env_test"] = true;
                }
                $hash = hash('sha256', $post['pass']);
                $data = user::getUser($post['usuario'], $hash);
                $estado = false;
                if ($data['rows'] == 1) {
                    $estado = $data['data']['estado'] == 1 ? true : false;
                }
                if ($data['rows'] == 1 && $estado) {
                    $permisos = user::getPermisos($data['data']["idrol"]);
                    $permisosJson = json_decode($permisos['data']['permisos'] ?? '[]', true);
                    $info = admin::infoSucursal();
                    $info = $info['data'] ?? array();
                    $data = $data['data'];
                    session_regenerate_id(true);
                    $_SESSION["id"] = $data["idusuario"];
                    $_SESSION["usuario"] = $data["usuario"];
                    $_SESSION["nombre"] = $data["nombre"];
                    $_SESSION["rolname"] = $data["rolname"];
                    $_SESSION["idrol"] = $data["idrol"];
                    $_SESSION["info"] = $info;
                    $_SESSION["permisos"] = is_array($permisosJson) ? $permisosJson : array();
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    // La identidad queda únicamente en la sesión del servidor.
                    // La cookie lsd_r contenía usuario/rol en claro y permitía
                    // falsificar sesiones; ya no se emite.
                    setcookie("lsd_r", "", time() - 3600, "/", "", false, true);
                    //return json_encode(array("estado" => 200, "session" => $_SESSION));
                    //help::redirect("/dashboard");

                    admin::saveLog('Login', 'Login', 'Se logeo el usuario ' . $_SESSION["usuario"], json_encode($_SESSION), $_SESSION["id"]);

                    echo json_encode(array("estado" => true, "msg" => "Login Exitoso"));
                } else {
                    admin::saveLog('Error', 'Login', 'Error al logear el usuario ' . $post["usuario"], json_encode($data), 0);
                    echo json_encode(array("estado" => false, "error" => "Usuario o contraseña no coinciden"));
                    //help::redirect("/");
                }
            } else {
                echo json_encode(array("estado" => false, "error" => "Campos incompletos"));
            }
        } catch (\Throwable $th) {
            echo json_encode(array("estado" => false, "error" => "Error con la Base de datos, por favor comuniquese con el encargado"));
        }
    }
}
