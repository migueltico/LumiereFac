<?php

namespace models;

use config\helper as help;
use config\conexion;

class usuariosModel
{
    /**
     * Obtiene La lista de usuarios
     */
    public static function getUsers()
    {
        $con = new conexion();
        return $con->SQND("SELECT *, r.rol as roles FROM usuario as u INNER JOIN rol as r ON u.rol = r.idrol;");
    }

    public static function getUsersPaginados($pagina = 1, $porPagina = 20, $busqueda = '')
    {
        $con = new conexion();
        $porPagina = in_array((int) $porPagina, array(20, 50, 100), true) ? (int) $porPagina : 20;
        $pagina = max(1, (int) $pagina);
        $offset = ($pagina - 1) * $porPagina;
        $busqueda = trim((string) $busqueda);
        $where = " WHERE u.estado <> 3";
        $params = array();
        if ($busqueda !== '') {
            $where .= " AND (u.nombre LIKE :busqueda OR u.usuario LIKE :busqueda OR u.email LIKE :busqueda OR u.telefono LIKE :busqueda)";
            $params[':busqueda'] = '%' . $busqueda . '%';
        }
        $cuenta = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(*) total FROM usuario u INNER JOIN rol r ON u.rol = r.idrol" . $where,
            $params
        );
        $total = (int) ($cuenta['data']['total'] ?? 0);
        $sql = "SELECT u.*, r.rol as roles FROM usuario u INNER JOIN rol r ON u.rol = r.idrol"
            . $where . " ORDER BY u.idusuario DESC LIMIT " . (int) $porPagina . " OFFSET " . (int) $offset;
        $data = $con->SQND_PARAMS($sql, $params);
        return array('data' => $data['data'], 'total' => $total, 'pagina' => $pagina, 'porPagina' => $porPagina);
    }
    /**
     * UObtiene el usuario para crear contrasena nueva
     *
     * @param [type] $id Identificador
     * @return void
     */
    public static function getGuiaFacturacionVista($id)
    {
        try {
            $con = new conexion();
            $res = $con->SQR_ONEROW_PARAMS(
                "SELECT guia_facturacion_vista FROM usuario WHERE idusuario = :id LIMIT 1",
                array(':id' => (int) $id)
            );
            return (int) ($res['data']['guia_facturacion_vista'] ?? 0);
        } catch (\Throwable $e) {
            // Si la migración todavía no se aplicó, no se rompe Facturar.
            return 0;
        }
    }

    public static function marcarGuiaFacturacionVista($id)
    {
        $con = new conexion();
        return $con->SQ(
            "UPDATE usuario SET guia_facturacion_vista = 1, guia_facturacion_el = NOW() WHERE idusuario = :id",
            array(':id' => (int) $id)
        );
    }

    public static function validatePassRequest($id)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS(
            "SELECT * FROM usuario WHERE identificador = :id AND estado = 2",
            array(':id' => (string) $id)
        );
    }
    public static function GetIdentificador($id)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS(
            "SELECT * FROM usuario WHERE idusuario = :id AND estado = 2",
            array(':id' => (int) $id)
        );
    }
    public static function setPass($data)
    {
        $con = new conexion();
        return $con->SQ("UPDATE usuario SET password = :pass, identificador =NULL, estado = 1 WHERE idusuario = :id", $data);
    }
    /**
     * agrega usuario
     */
    public static function setUsers($datos)
    {
        $con = new conexion();
        // SP sp_insertUser migrado a codigo PHP
        // INSERT INTO usuario (usuario,email,nombre,telefono,direccion,estado,rol,identificador)
        // VALUE(_usuario,_email,_nombre,_telefono,_direccion,_estado,_rol,_identificador);
        $sql = "INSERT INTO usuario (usuario,email,nombre,telefono,direccion,estado,rol,identificador)
                VALUES (:usuario, :email, :nombre, :telefono, :direccion, :estado, :rol, :identificador)";
        return $con->SPCALLNR($sql, $datos);
    }
    public static function editUser($datos)
    {
        $con = new conexion();
        return $con->SPCALLNR("UPDATE usuario SET  email = :email, nombre = :nombre, telefono = :telefono, direccion = :direccion, rol = :rol WHERE idusuario = :id", $datos);
    }
    public static function editUserPerfil($datos)
    {
        $con = new conexion();
        return $con->SPCALLNR("UPDATE usuario SET usuario = :usuario, email = :email, nombre = :nombre, telefono = :telefono, direccion = :direccion WHERE idusuario = :id", $datos);
    }
    public static function updatePass($datos)
    {
        $con = new conexion();
        return $con->SPCALLNR("UPDATE usuario SET password = :newpassword WHERE idusuario = :id", $datos);
    }
    /**
     * obtener usuario por ID
     */
    public static function getUserById($id)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS("SELECT * FROM usuario WHERE idusuario = :id", array(':id' => (int) $id));
    }
    public static function confirmPassNow($id)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS("SELECT password FROM usuario WHERE idusuario = :id", array(':id' => (int) $id));
    }
    public static function confirmUser($user)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS("SELECT * FROM usuario WHERE usuario = :usuario", array(':usuario' => (string) $user));
    }
    public static function getRols()
    {
        $con = new conexion();
        return $con->SQND("SELECT * FROM rol");
    }

    public static function disableUser($data)
    {
        $con = new conexion();
        return $con->SQ('UPDATE usuario SET estado = :estado WHERE idusuario = :id', $data);
    }
}
