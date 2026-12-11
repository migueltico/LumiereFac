<?php

namespace models;

use config\conexion;

class adminModel
{
    /**
     * Obtiene el usuario que coincida con los datos proporcionados
     *
     * @param string $user
     * @param string $pass
     * @return void
     */
    /**
     * Lee la hoja de gastos administrativos.
     *
     * La seccion de Gastos quedo oculta y sin ruta: estaba abandonada desde
     * 2020 y sin datos utiles. Se conserva solo porque el calculo del precio
     * sugerido usa el total de gastos para el porcentaje administrativo. Con
     * el total en cero ese porcentaje es 0, igual que hoy.
     */
    public static function getGastos()
    {
        $con = new conexion();
        return $con->SQR_ONEROW('
        SELECT g.gastos, g.total, g.efectivo, g.tarjeta, g.transferencia, g.modificado_por, DATE_FORMAT(g.fecha_ingresos,"%m-%Y") AS mes, u.nombre, u.usuario, g.modificado_el AS fecha
        FROM gastos AS g
        INNER JOIN usuario AS u ON u.idusuario = g.modificado_por
        WHERE g.idgastos=1');
    }
    public static function  infoSucursal()
    {
        $con = new conexion();
        $res = $con->SQR_ONEROW('SELECT * FROM generalinfo WHERE idgeneral = 1');
        // Los mensajes de los tickets admiten tags como [[dias_devolucion]]:
        // se reemplazan por el valor configurado antes de llegar a la vista.
        if (!empty($res['data']) && is_array($res['data'])) {
            $res['data']['mensaje_footer_fac'] = \config\helper::reemplazarTagsTicket($res['data']['mensaje_footer_fac'] ?? '');
            $res['data']['mensaje_restricciones'] = \config\helper::reemplazarTagsTicket($res['data']['mensaje_restricciones'] ?? '');
        }
        return $res;
    }

    /**
     * Guarda la hoja de gastos administrativos.
     *
     * Sin seccion visible ni ruta que la invoque: se conservan la tabla y el
     * procedimiento para poder reactivar el modulo si vuelve a hacer falta.
     */
    public static function setGastos($datos)
    {
        $con = new conexion();
        // SP sp_addGastos migrado a codigo PHP
        return $con->SQ(
            "INSERT INTO gastos (idgastos, gastos, total, modificado_por) VALUES (1, :gastos, :total, :iduser)
             ON DUPLICATE KEY UPDATE gastos = :gastos, total = :total, modificado_por = :iduser",
            $datos
        );
    }

    /**
     * Arma los parametros de la informacion general.
     *
     * El SP sp_addGeneralInfo recibia once valores por posicion (Param1..Param11)
     * en el orden en que el formulario los envia. Aqui cada valor viaja con el
     * nombre de su columna y, si falta la clave del formulario, se toma de la
     * posicion equivalente para no perder ningun dato.
     *
     * @param array $datos
     * @return array
     */
    private static function parametrosGeneralInfo($datos)
    {
        $columnas = array(
            ':sucursal'          => 'nombre_local',
            ':razon'             => 'razon_social',
            ':juridica'          => 'cedula_juridica',
            ':telefono'          => 'telefono',
            ':direccion'         => 'direccion',
            ':mail_info'         => 'correo_info',
            ':mail_ventas'       => 'correo_venta',
            ':msj_footer'        => 'mensaje_footer_fac',
            ':msj_info'          => 'mensaje_restricciones',
            ':logo'              => 'url_logo',
            ':idclienteGenerico' => 'idclienteGenerico',
        );
        $posicion = array_keys($datos);
        $params = array();
        $indice = 0;
        foreach ($columnas as $clave => $columna) {
            if (array_key_exists($clave, $datos)) {
                $params[':' . $columna] = $datos[$clave];
            } elseif (array_key_exists($indice, $posicion)) {
                $params[':' . $columna] = $datos[$posicion[$indice]];
            } else {
                $params[':' . $columna] = null;
            }
            $indice++;
        }
        return $params;
    }

    public static function addGeneralInfo($datos)
    {
        $con = new conexion();
        // SP sp_addGeneralInfo migrado a codigo PHP
        return $con->SQ(
            "INSERT INTO generalinfo (idgeneral, nombre_local, razon_social, cedula_juridica, telefono, direccion, correo_info, correo_venta, mensaje_footer_fac, mensaje_restricciones, url_logo, idclienteGenerico)
             VALUES (1, :nombre_local, :razon_social, :cedula_juridica, :telefono, :direccion, :correo_info, :correo_venta, :mensaje_footer_fac, :mensaje_restricciones, :url_logo, :idclienteGenerico)
             ON DUPLICATE KEY UPDATE
                nombre_local = :nombre_local, razon_social = :razon_social, cedula_juridica = :cedula_juridica, telefono = :telefono,
                direccion = :direccion, correo_info = :correo_info, correo_venta = :correo_venta, mensaje_footer_fac = :mensaje_footer_fac,
                mensaje_restricciones = :mensaje_restricciones, url_logo = :url_logo, idclienteGenerico = :idclienteGenerico",
            self::parametrosGeneralInfo($datos)
        );
    }
    public static function addnewDescuento($datos)
    {
        $con = new conexion();
        return $con->SQ("INSERT INTO descuentos (descripcion, descuento, showFac, creado_por, modificado_por, activo) VALUE (:descripcion, :descuento, :show, :creado_por, :modificado_por, :activo)", $datos);
    }
    public static function updateDescuento($datos)
    {
        $con = new conexion();
        return $con->SQ("UPDATE descuentos SET descripcion = :descripcion, descuento = :descuento, showFac = :show, modificado_por =:modificado_por, activo = :activo WHERE iddescuento = :id", $datos);
    }
    public static function aplicarDescuentoEnLote($datos)
    {
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            $codigos = explode(",", $datos[':codigos']);
            $iddescuento = $datos[':iddescuento'];
            foreach ($codigos as $codigo) {
                $result = $con->SQ(
                    "UPDATE producto SET iddescuento = :iddescuento WHERE codigo = :codigo",
                    array(':iddescuento' => (int) $iddescuento, ':codigo' => (int) $codigo)
                );
                if (!is_array($result) || ($result['error'] ?? '') !== '00000') {
                    throw new \RuntimeException('No se pudo actualizar uno de los productos.');
                }
            }
            if ($txStarted) {
                $con->commit();
            }
            return ["error" => '00000'];
        } catch (\Throwable $e) {
            if ($txStarted) {
                $con->rollBack();
            }
            return ["error" => 'fatal', "msg" => $e->getMessage()];
        }
    }
    public static function getGeneralInfo()
    {
        $con = new conexion();
        // SP getGeneralInfo migrado a codigo PHP
        return $con->SQR_ONEROW('SELECT * FROM generalinfo WHERE generalinfo.idgeneral = 1');
    }
    public static function descuentos()
    {
        $con = new conexion();
        return $con->SPCALL("SELECT * FROM descuentos");
    }
    public static function getproduct($codigo)
    {
        $con = new conexion();
        // SP sp_searchCodeProduct migrado a codigo PHP
        // SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria, p.estilo, t.talla AS talla,
        //        d.iddescuento, d.descripcion AS descuento_descripcion, d.descuento
        // FROM producto AS p
        // LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
        // LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
        // INNER JOIN tallas AS t ON p.idtalla = t.idtallas
        // LEFT OUTER JOIN descuentos AS d ON p.iddescuento = d.iddescuento
        // WHERE p.codigo = param1 AND p.estado = 1 ORDER BY p.idproducto ASC;
        $result = $con->SQR_ONEROW_PARAMS(
            "SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria, p.estilo, t.talla AS talla,
                    d.iddescuento, d.descripcion AS descuento_descripcion, d.descuento
             FROM producto AS p
             LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
             LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
             INNER JOIN tallas AS t ON p.idtalla = t.idtallas
             LEFT OUTER JOIN descuentos AS d ON p.iddescuento = d.iddescuento
             WHERE p.codigo = :codigo AND p.estado = 1
             ORDER BY p.idproducto ASC",
            array(':codigo' => trim((string) $codigo))
        );

        if ($result['error'] == '00000'  &&  $result['rows'] > 0) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 0, "msg" => "Se encontro resultado");
        } else if ($result['error'] !== '00000' || $result['data'] == false) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 1,   "errorData" => $result, "msg" => "No se encontro el Producto disponible o no existe");
        }
    }
    public static function addoferta($datos)
    {
        $con = new conexion();
        return $con->SQI('INSERT INTO ofertas (nombreOferta, cantidad, productoOrlista, descuento, unica, productos) VALUES	(:nombreOferta, :cantidad, :productoOrlista, :descuento, :unica, :productos)', $datos);
    }
    public static function updateOfertaID($id, $listaDeProductos)
    {
        $con = new conexion();
        $codigos = array_values(array_filter(array_map(function ($codigo) {
            return trim((string) $codigo);
        }, $listaDeProductos), function ($codigo) {
            return $codigo !== '';
        }));
        if (count($codigos) === 0) {
            return array('error' => '00000', 'estado' => true);
        }
        $marcadores = array();
        $parametros = array(':id' => (int) $id);
        foreach ($codigos as $indice => $codigo) {
            $clave = ':codigo' . $indice;
            $marcadores[] = $clave;
            $parametros[$clave] = $codigo;
        }
        $sql = "UPDATE producto SET idOferta = :id WHERE codigo IN (" . implode(',', $marcadores) . ")";
        return $con->SQ($sql, $parametros);
    }


    public static function updateOferta($datos)
    {
        $con = new conexion();
        return $con->SQ('UPDATE ofertas SET nombreOferta=:nombreOferta, cantidad=:cantidad, productoOrlista=:productoOrlista, descuento=:descuento, unica=:unica, productos=:productos WHERE idOferta = :id', $datos);
    }
    public static function deleteOferta($id)
    {
        $con = new conexion();
        return $con->SQ("DELETE FROM ofertas WHERE idOferta = :id", array(':id' => (int) $id));
    }
    public static function getOfertasById($id)
    {
        $con = new conexion();
        return $con->SQR_ONEROW_PARAMS("SELECT * FROM ofertas WHERE idOferta = :id", array(':id' => (int) $id));
    }
    public static function getAllOfertas()
    {
        $con = new conexion();
        return $con->SPCALL("SELECT * FROM ofertas");
    }
    public static function getAllTiendas()
    {
        $data = [];
        foreach ($GLOBALS["DB_NAME"] as $key => $db) {
            $con = new conexion($db);
            $dataSp = $con->SQR_ONEROW("SELECT nombre_local FROM generalinfo");
            $data[$db] = $dataSp['data']['nombre_local'];
        }
        return $data;
    }
    public static function descuentosOnlyFac()
    {
        $con = new conexion();
        return $con->SPCALL("SELECT * FROM descuentos WHERE showFac=1");
    }
    public static function getCategoriaPrecios(array $dbs = null): array
    {

        $result = [];
        if ($dbs == null) {
            $con = new conexion();
            // SP sp_getCategoriaPrecios migrado a codigo PHP
            $result = $con->SPCALL('SELECT * FROM categoria_precios');
        } else {
            $cat = [];
            foreach ($dbs as $db) {
                $con = new conexion($db);
                // SP sp_getCategoriaPrecios migrado a codigo PHP
                $codigoResult = $con->SPCALL('SELECT * FROM categoria_precios');
                $cat["$db"] = $codigoResult;
            }
            $result = $cat;
        }
        return $result;
    }
    public static function AddCategoriaPrecios($datos)
    {
        $con = new conexion();
        // SP sp_addCategoriasPrecios migrado a codigo PHP
        return $con->SQ('INSERT INTO categoria_precios (descripcion, factor, creado_por, modificado_por) VALUES (:descripcion, :factor, :iduser, :iduser)', $datos);
    }
    public static function AddCategoria($datos)
    {
        $con = new conexion();
        // SP sp_addCategorias migrado a codigo PHP
        return $con->SQ('INSERT INTO categoria (descripcion) VALUE (:categoria)', $datos);
    }
    public static function AddTalla($datos)
    {
        $con = new conexion();
        // SP sp_addTallas migrado a codigo PHP
        return $con->SQ('INSERT INTO tallas (descripcion, talla) VALUES (:descripcion, :talla)', $datos);
    }
    public static function getCategorias()
    {
        $con = new conexion();
        // SP sp_getCategorias migrado a codigo PHP
        return $con->SPCALL('SELECT * FROM categoria');
    }
    public static function getTallas()
    {
        $con = new conexion();
        // SP sp_getTallas migrado a codigo PHP
        return $con->SPCALL('SELECT * FROM tallas');
    }

    public static function editTallas($datos)
    {
        $con = new conexion();
        // SP sp_updateTalla migrado a codigo PHP
        return $con->SQ('UPDATE tallas SET descripcion = :descripcion, talla = :talla WHERE idtallas = :id', $datos);
    }
    public static function editCategorias($datos)
    {
        $con = new conexion();
        // SP sp_updateCategoria migrado a codigo PHP
        return $con->SQ('UPDATE categoria SET categoria.descripcion = :categoria WHERE categoria.idcategoria = :id', $datos);
    }
    public static function EditCategoriaPrecios($datos)
    {
        $con = new conexion();
        // SP sp_EditCategoriasPrecios migrado a codigo PHP
        return $con->SQ('UPDATE categoria_precios AS cp SET cp.descripcion = :descripcion, cp.factor = :factor, cp.modificado_por = :iduser WHERE cp.idCategoriaPrecio = :id', $datos);
    }
    public static function DeleteCategoriaPrecios($datos)
    {
        $con = new conexion();
        return $con->SQ('DELETE FROM categoria_precios WHERE idCategoriaPrecio = :id', $datos);
    }
    /**
     * Guarda la accion generada por el usuario
     *
     * @param string $accion Generada
     * @param string $modulo Modulo donde se genero la accion
     * @param string $detalle Detalle de la accion
     * @param string $datos Datos en formato json
     * @param string $idusuario Usuario
     * @return void
     */
    private static function depurarDatosLog($modulo, $accion, $datos)
    {
        if (!is_string($datos)) {
            $datos = json_encode($datos, JSON_UNESCAPED_UNICODE);
        }
        $decodificado = json_decode((string) $datos, true);
        if (!is_array($decodificado)) {
            return mb_substr((string) $datos, 0, 12000);
        }

        // El login guardaba toda la sesión y el catálogo local; para auditoría
        // alcanza con identificar al usuario y la base.
        if (strcasecmp((string) $modulo, 'Login') === 0 && strcasecmp((string) $accion, 'Login') === 0) {
            $permitidas = array('db', 'id', 'usuario', 'nombre', 'rolname');
            $limpio = array();
            foreach ($permitidas as $clave) {
                if (array_key_exists($clave, $decodificado)) $limpio[$clave] = $decodificado[$clave];
            }
            return json_encode($limpio, JSON_UNESCAPED_UNICODE);
        }

        $limpiar = function ($valor, $nivel = 0) use (&$limpiar) {
            if ($nivel > 4) return '[dato omitido]';
            if (is_string($valor)) return mb_substr($valor, 0, 1200);
            if (!is_array($valor)) return $valor;
            $resultado = array();
            $contador = 0;
            foreach ($valor as $clave => $item) {
                $claveTexto = strtolower((string) $clave);
                $sensible = false;
                foreach (array('password', 'pass', 'token', 'csrf', 'phpsessid') as $prohibida) {
                    if (strpos($claveTexto, $prohibida) !== false) { $sensible = true; break; }
                }
                if ($sensible) continue;
                if ($contador++ >= 80) break;
                $resultado[$clave] = $limpiar($item, $nivel + 1);
            }
            return $resultado;
        };
        $json = json_encode($limpiar($decodificado), JSON_UNESCAPED_UNICODE);
        if ($json === false) return '{"resumen":"No se pudo serializar el detalle"}';
        if (strlen($json) > 16000) {
            return json_encode(array(
                'resumen' => 'Detalle extenso omitido',
                'campos' => array_slice(array_keys($decodificado), 0, 30),
            ), JSON_UNESCAPED_UNICODE);
        }
        return $json;
    }

    public static function saveLog($accion, $modulo, $detalle, $datos, $idusuario, $nivel = null)
    {
        if ($nivel === null) $nivel = self::clasificarNivelLog($accion, $detalle);
        $con = new conexion();
        $datos = self::depurarDatosLog($modulo, $accion, $datos);
        $datos = array(
            ':accion' => $accion,
            ':modulo' => $modulo,
            ':nivel' => $nivel,
            ':detalle' => $detalle,
            ':datos' => $datos,
            ':idusuario' => $idusuario
        );
        return $con->SQ('INSERT INTO log (accion, modulo, nivel, detalle, datos, idusuario) VALUES (:accion,:modulo,:nivel,:detalle,:datos,:idusuario)', $datos);
    }

    private static function clasificarNivelLog($accion, $detalle)
    {
        if (strcasecmp((string) $accion, 'Error') !== 0) return 'info';
        $texto = mb_strtolower((string) $detalle, 'UTF-8');
        // Rechazos esperados del negocio: no son fallos del sistema.
        $validacion = array(
            'stock insuficiente', 'no tiene stock', 'sin stock', 'stock disponible', 'el precio', 'el iva', 'descuento', 'abono revertido',
            'monto abonado', 'saldo', 'mayor a cero', 'excede', 'error al logear',
            'no existe', 'no coincide', 'no está permitido', 'no esta permitido',
            'inválid', 'invalid', 'vencid', 'permiso', 'sin caja', 'no podés facturar', 'no puedes facturar',
            'devolución rechazada', 'no se puede devolver', 'plazo', 'supera lo facturado', 'no es un apartado', 'ya no tiene saldo'
        );
        foreach ($validacion as $patron) {
            if (strpos($texto, $patron) !== false) return 'validacion';
        }
        // Fallos técnicos: base de datos, bloqueos, errores de código.
        $critico = array(
            'no se pudo insertar', 'deadlock', 'sqlstate', 'pdoexception', 'error de base',
            'conexión', 'conexion', 'timeout', 'lock wait', 'duplicate entry', 'no se pudo conectar'
        );
        foreach ($critico as $patron) {
            if (strpos($texto, $patron) !== false) return 'critico';
        }
        return 'error';
    }

    public static function makeBackupDB()
    {
        try {
            //create a bakcup of the database and save it to the backup folder
            $backupPath = $_SERVER['DOCUMENT_ROOT'] . '/backups/';
            $exce = 'mysqldump -h localhost -P 3306 -u mysqlbackup -p!@#migue!@#  maindb > ' . $backupPath . 'maindb_' . date('Y-m-d_H-i-s') . '.sql';
            $response = exec($exce, $output, $return);

            //delete files older than 30 days
            $files = glob($backupPath . '*');
            $now = time();
            foreach ($files as $file) {
                if (is_file($file)) {
                    if ($now - filemtime($file) >= 30 * 24 * 60 * 60) {
                        unlink($file);
                    }
                }
            }

            //get name all files in the backup folder
            $files = glob($backupPath . '*');
            $files = array_map('basename', $files);

            return ['status' => true, 'pathFolder' => $exce, 'message' => 'Backup realizado con exito', 'data' => $files, 'response' => [$response, $output, $return]];
        } catch (\Throwable $th) {
            return [
                'status' => false,
                'message' => $th->getMessage()
            ];
        }
    }
}
