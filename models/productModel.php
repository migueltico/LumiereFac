<?php

namespace models;

use config\helper as h;
use config\conexion;
use config\helper;
use models\adminModel as admin;

class productModel
{
    /**
     * obtiene todas las categorias
     *
     * @return void
     */
    public static function Addproduct(array $datos, array $dbs,  array $combos)
    {
        $otherDbResults = [];
        $insertadas = array();
        $combosData = array();

        // El front envia "tienda,categoria,listaPrecio,talla". Se guardan con
        // nombre para no depender de la posicion: antes se leian 1,2,3 sobre
        // un arreglo ya reindexado, asi que la talla se guardaba en 0 y el
        // producto quedaba fuera de la lista (el listado une con tallas).
        foreach ($combos as $combo) {
            $comboArray = explode(",", $combo);
            $dbName = (string) ($comboArray[0] ?? '');
            if ($dbName === '' || count($comboArray) < 4) {
                return array("data" => null, "error" => 1, "otherdb" => array(), "errorData" => array("errorMsg" => array(0, null, "Combinación de categoría/talla incompleta.")), "msg" => "Combinación de categoría/talla incompleta.");
            }
            $combosData[$dbName] = array(
                "categoria" => (int) ($comboArray[1] ?? 0),
                "listaPrecio" => (int) ($comboArray[2] ?? 0),
                "talla" => (int) ($comboArray[3] ?? 0),
            );
        }

        $dbs = array_values(array_unique(array_filter($dbs, function ($db) {
            return is_string($db) && $db !== '';
        })));
        if (empty($dbs)) {
            return array("data" => null, "error" => 1, "otherdb" => array(), "errorData" => array("errorMsg" => array(0, null, "No se seleccionó ninguna tienda.")), "msg" => "No se seleccionó ninguna tienda.");
        }
        $mismaBase = count($dbs) === 1;
        $txStarted = false;
        if ($mismaBase) {
            $conTx = new conexion($dbs[0]);
            $txStarted = $conTx->beginTransaction();
        }

        try {
            foreach ($dbs as $db) {
                if (!isset($combosData[$db])) {
                    throw new \RuntimeException('Falta la categoría/talla para la tienda ' . $db . '.');
                }
                // Sin categoria o sin talla el producto se guarda pero no
                // aparece en el listado: mejor rechazarlo antes de insertar.
                if ($combosData[$db]["categoria"] <= 0 || $combosData[$db]["talla"] <= 0) {
                    throw new \RuntimeException('Seleccioná la categoría y la talla del producto antes de guardarlo.');
                }
                $datos[":categoria"] = $combosData[$db]["categoria"];
                $datos[":categoriaPrecio"] = $combosData[$db]["listaPrecio"];
                $datos[":talla"] = $combosData[$db]["talla"];
                $con = new conexion($db);
                $mainProductOtherDbs = $con->SQ(
                    'INSERT INTO producto (descripcion,descripcion_short,marca,estilo,idcategoria,idtalla,codigo,cabys,iva,activado_iva,creado_por,modificado_por,image_url,estado,categoriaPrecio,isNew)
        VALUES (:descripcion,:descripcion_short,:marca,:estilo,:categoria,:talla,:codigoBarras,:cabys,:iva_valor,:iva,:idusuario,:idusuario,:urls,:estado,:categoriaPrecio, 1)',
                    $datos
                );
                if (!is_array($mainProductOtherDbs) || ($mainProductOtherDbs['error'] ?? '') !== '00000') {
                    throw new \RuntimeException('No se pudo insertar el producto en ' . $db . '.');
                }
                $insertadas[] = $db;
                array_push($otherDbResults, $mainProductOtherDbs);
            }
            if ($txStarted) {
                $conTx->commit();
            }
            return array("data" => null, "error" => 0, "otherdb" => $otherDbResults, "msg" => "Registros ingresados correctamente", $otherDbResults);
        } catch (\Throwable $e) {
            if ($txStarted) {
                $conTx->rollBack();
            } else {
                // En varias bases no hay transacción distribuida: deshacer
                // las filas nuevas de las bases donde sí se insertó.
                $codigo = (string) ($datos[':codigoBarras'] ?? '');
                foreach ($insertadas as $dbInsertada) {
                    try {
                        $conLimpieza = new conexion($dbInsertada);
                        $conLimpieza->SQ(
                            "DELETE FROM producto WHERE codigo = :codigo AND isNew = 1",
                            array(':codigo' => $codigo)
                        );
                    } catch (\Throwable $th) {
                        // Se informa el error original; la revisión manual
                        // queda identificada por la base en otherdb.
                    }
                }
            }
            return array("data" => null, "error" => 1, "otherdb" => $otherDbResults, "errorData" => array("errorMsg" => array(0, null, $e->getMessage())), "msg" => "Error al registrar los datos: " . $e->getMessage());
        }
    }

    private static function claveCatalogosProducto($dbName)
    {
        return 'catalogos:producto:' . md5((string) $dbName);
    }

    /**
     * Catálogo de marcas y estilos derivado de los productos existentes.
     * No duplica filas por mayúsculas/espacios y se mantiene en caché de archivo.
     */
    public static function catalogosProducto()
    {
        $dbName = (string) ($_SESSION['db'] ?? 'default');
        return \config\cache::remember(self::claveCatalogosProducto($dbName), 21600, function () {
            $con = new conexion();
            $marcas = $con->SQND("SELECT valor FROM (
                    SELECT TRIM(marca) AS valor, COUNT(*) AS n
                    FROM producto
                    WHERE marca IS NOT NULL AND TRIM(marca) <> ''
                    GROUP BY LOWER(TRIM(marca))
                ) t ORDER BY n DESC, valor ASC");
            $estilos = $con->SQND("SELECT valor FROM (
                    SELECT TRIM(estilo) AS valor, COUNT(*) AS n
                    FROM producto
                    WHERE estilo IS NOT NULL AND TRIM(estilo) <> ''
                    GROUP BY LOWER(TRIM(estilo))
                ) t ORDER BY n DESC, valor ASC");
            return array(
                'marcas' => array_column($marcas['data'] ?? array(), 'valor'),
                'estilos' => array_column($estilos['data'] ?? array(), 'valor'),
            );
        });
    }

    public static function invalidarCatalogosProducto()
    {
        foreach (array_keys($GLOBALS['DB_NAME'] ?? array()) as $dbName) {
            \config\cache::forget(self::claveCatalogosProducto($dbName));
        }
    }

    /**
     * obtiene todas las categorias
     *
     * @return void
     */
    public static function getDescuentos()
    {
        $con = new conexion();

        return $con->SQND('SELECT * FROM descuentos');
    }
    /**
     * obtiene todos los productos
     *
     * @return void
     */
    public static function getProducts()
    {
        $con = new conexion();
        // SP sp_getAllProduct migrado a codigo PHP
        return $con->SQND_PARAMS(
            "SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria,p.estilo, t.talla AS talla
             FROM producto AS p
             LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
             LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
             LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
             ORDER BY p.idproducto ASC",
            array()
        );
    }
    /**
     * Guarda los productos a trasladar
     *
     * @return void
     */
    public static function insertTraslado($dbOrigen, $tiendaTraslado, $productos, $comentarios, $dbTraslado)
    {
        /**
         *  Estados
         * 1: Pendiente
         * 2: Cancelado
         * 3: devolucion
         * 4: entregado
         */

        /**
         *  aceptado
         * 0: sin aceptar
         * 1: aceptadoTraslado
         * 2: AceptadoDevolucion
         */
        $tiendaOrigen = $_SESSION['info']['nombre_local'];
        $idUserOrigen = $_SESSION['id'];
        $data = array(
            ":uniqId" => uniqid(rand(100, 1000)),
            ":tiendaOrigen" => $tiendaOrigen,
            ":tiendaTraslado" => $tiendaTraslado,
            ":dbOrigen" => $dbOrigen,
            ":dbTraslado" => $dbTraslado,
            ":productos" => json_encode($productos),
            ":comentarios" => $comentarios,
            ":idUserOrigen" => $idUserOrigen,
            ":aceptado" => 0,
            ":estado" => 1
        );
        $sql = "INSERT INTO traslados 
        (uniqId, tiendaOrigen, tiendaTraslado, dbOrigen, dbTraslado, productos, comentario, idUserOrigen, aceptado, estado) 
        VALUES(:uniqId, :tiendaOrigen, :tiendaTraslado, :dbOrigen, :dbTraslado, :productos, :comentarios, :idUserOrigen, :aceptado, :estado )";
        try {
            $con = new conexion();
            $uniqId = (string) $data[':uniqId'];
            $productoModificado = array();

            // Validar todo antes de tocar stock. Un traslado no puede dejar
            // cantidades inválidas ni stock negativo en la tienda origen.
            if (!is_array($productos) || empty($productos)) {
                return array('error' => true, 'dbTraslate' => 'FAIL', 'msg' => 'El traslado no tiene productos.', 'data' => array('id' => $uniqId));
            }
            foreach ($productos as $producto) {
                $codigo = (string) ($producto['codigo'] ?? '');
                $cantidad = (int) ($producto['cantidad'] ?? 0);
                if ($codigo === '' || $cantidad <= 0) {
                    return array('error' => true, 'dbTraslate' => 'FAIL', 'msg' => 'Hay un producto inválido en el traslado.', 'data' => array('id' => $uniqId));
                }
                $stock = $con->SQR_ONEROW_PARAMS(
                    "SELECT stock FROM producto WHERE codigo = :codigo LIMIT 1",
                    array(':codigo' => $codigo)
                );
                if ((int) ($stock['rows'] ?? 0) !== 1 || (int) $stock['data']['stock'] < $cantidad) {
                    return array('error' => true, 'dbTraslate' => 'FAIL', 'msg' => 'Stock insuficiente para el producto ' . $codigo . '.', 'data' => array('id' => $uniqId));
                }
            }

            $result = $con->SPCALLNR($sql, $data);
            if (($result['error'] ?? '') != '00000') {
                return array('error' => true, 'dbTraslate' => 'FAIL', 'msg' => 'No se pudo crear el traslado en origen.', 'data' => array('id' => $uniqId));
            }

            foreach ($productos as $producto) {
                $codigo = (string) $producto['codigo'];
                $cantidad = (int) $producto['cantidad'];
                $resultP = $con->SQ(
                    "UPDATE producto SET stock = stock - :cantidad WHERE codigo = :codigo AND stock >= :cantidad",
                    array(':cantidad' => $cantidad, ':codigo' => $codigo)
                );
                if (($resultP['error'] ?? '') != '00000') {
                    // Compensar lo ya descontado y borrar el encabezado.
                    foreach ($productoModificado as $modificado) {
                        $con->SQ(
                            "UPDATE producto SET stock = stock + :cantidad WHERE codigo = :codigo",
                            array(':cantidad' => (int) $modificado['cantidad'], ':codigo' => (string) $modificado['codigo'])
                        );
                    }
                    $con->SQ("DELETE FROM traslados WHERE uniqId = :id", array(':id' => $uniqId));
                    return array('error' => true, 'dbTraslate' => 'FAIL', 'msg' => 'No se pudo descontar el stock en origen.', 'data' => array('id' => $uniqId));
                }
                $productoModificado[] = array('codigo' => $codigo, 'cantidad' => $cantidad, 'descripcion' => (string) ($producto['descripcion'] ?? ''));
            }

            try {
                $con2 = new conexion($dbTraslado);
                $result2 = $con2->SPCALLNR($sql, $data);
            } catch (\Throwable $th) {
                $result2 = array('error' => 'DB_DESTINO', 'msg' => $th->getMessage());
            }

            if (($result2['error'] ?? '') != '00000') {
                // La base destino falló: devolver todo el stock en origen y
                // eliminar el encabezado que había quedado creado.
                foreach ($productoModificado as $modificado) {
                    $con->SQ(
                        "UPDATE producto SET stock = stock + :cantidad WHERE codigo = :codigo",
                        array(':cantidad' => (int) $modificado['cantidad'], ':codigo' => (string) $modificado['codigo'])
                    );
                }
                $con->SQ("DELETE FROM traslados WHERE uniqId = :id", array(':id' => $uniqId));
                return array('error' => true, 'dbTraslate' => 'FAIL', 'msg' => 'La tienda destino no respondió. No se descontó stock.', 'data' => array('id' => $uniqId));
            }

            admin::saveLog(
                "Traslado",
                "Inventario",
                "Se actualizó la cantidad del producto(s) por razones de Traslado",
                json_encode(array("productos" => $productoModificado, "Tienda" => $tiendaTraslado)),
                $_SESSION['id']
            );
            return array('error' => false, 'dbTraslate' => 'SUCCESS', 'data' => array('id' => $uniqId));
        } catch (\Throwable $th) {
            return array('error' => true, 'dbTraslate' => 'FAIL', 'msg' => $th->getMessage(), 'data' => array('id' => (string) ($data[':uniqId'] ?? '')));
        }
    }

    public static function getTraslados()
    {
        $con = new conexion();
        $result = $con->SQND("SELECT * FROM traslados ORDER BY createAt DESC LIMIT 50");
        return $result;
    }

    public static function acceptTraslado($id, $dbOrigen, $dbTraslado, $codigos)
    {
        /**
         *  Estados
         * 1: Pendiente
         * 2: Cancelado
         * 3: devolucion
         * 4: entregado
         */

        /**
         *  aceptado
         * 0: sin aceptar
         * 1: aceptadoTraslado
         * 2: AceptadoDevolucion
         */

        //Si pone 1 es por que es la DB a la cual se traslado el producto por ende se esta aceptando la trasferencia 
        //Si pone 2 es por que somos la DB origen y el check es para aceptar una DEVOLUCION
        $db = $GLOBALS["DB_NAME"][$_SESSION['db']];
        $aceptado = $db  == $dbTraslado ? 1 : 2;
        $estado = $aceptado == 2 ? 3 : 4;
        $con = new conexion();
        $actual = $con->SQR_ONEROW_PARAMS(
            "SELECT * FROM traslados WHERE uniqId = :id LIMIT 1",
            array(':id' => (string) $id)
        );
        $estadoActualTraslado = (int) ($actual['data']['estado'] ?? 0);
        if ((int) ($actual['rows'] ?? 0) !== 1
            || !in_array($estadoActualTraslado, array(1, 3), true)
            || (int) $actual['data']['aceptado'] !== 0) {
            return array('error' => 'TRASLADO_ESTADO', 'msg' => 'El traslado ya fue procesado o no está pendiente.', 'dbNow' => null);
        }
        // Verificar la otra base antes de mover el estado local. Si no está
        // disponible, no se deja el traslado a medias.
        $dbContraria = $aceptado === 2 ? $dbTraslado : $dbOrigen;
        try {
            new conexion((string) $dbContraria);
        } catch (\Throwable $e) {
            return array('error' => 'TRASLADO_DB', 'msg' => 'La tienda contraria no está disponible.', 'dbNow' => null);
        }
        // Los códigos y cantidades salen del traslado guardado, no del POST.
        $productosGuardados = json_decode((string) $actual['data']['productos'], true);
        if (!is_array($productosGuardados) || empty($productosGuardados)) {
            return array('error' => 'TRASLADO_PRODUCTOS', 'msg' => 'El traslado no tiene productos válidos.', 'dbNow' => null);
        }
        $codigos = array();
        foreach ($productosGuardados as $producto) {
            $codigos[] = (int) ($producto['codigo'] ?? 0)
                . '@@' . (int) ($producto['cantidad'] ?? 0)
                . '@@' . (string) ($producto['descripcion'] ?? '');
        }
        $result = $con->SQ("UPDATE traslados SET aceptado = :aceptado, estado = :estado WHERE uniqId = :id", array(':aceptado' => $aceptado, ':estado' => $estado, ':id' => (string) $id));
        $data = [];
        $arrayArticulos = [];
        $data['dbNow'] = $result;
        if ($result['error'] == "00000") {
            if ($aceptado == 2) { // Esta en la DB de traslado
                $con1 = new conexion($dbTraslado); // actualizamos en Origen
                $result1 = $con1->SQ("UPDATE traslados SET aceptado = :aceptado, estado = :estado WHERE uniqId = :id", array(':aceptado' => $aceptado, ':estado' => $estado, ':id' => (string) $id));
                $data['dbOrigen'] =  $result1;
                $data['dbTraslado'] =  null;
                $err = self::returnArticulos($dbOrigen, $codigos);
                $data['error'] =  $err;
                if (!$err) {
                    $tiendaOrigen = $_SESSION['info']['nombre_local'];
                    $idUserOrigen = $_SESSION['id'];
                    admin::saveLog(
                        "Traslado",
                        "Inventario",
                        "Se Acepto devolucion desde la tienda de Origen",
                        json_encode(["productos" => $codigos, "Tienda" => $tiendaOrigen]),
                        $idUserOrigen
                    );
                }
            } else {
                $con1 = new conexion($dbOrigen); // actualizamos en traslado
                $result1 = $con1->SQ("UPDATE traslados SET aceptado = :aceptado, estado = :estado WHERE uniqId = :id", array(':aceptado' => $aceptado, ':estado' => $estado, ':id' => (string) $id));
                $data['dbTraslado'] =  $result1;
                $data['dbOrigen'] =  null;
                $err = self::updateStockTraslado($dbTraslado, $codigos);
                $data['error'] =  $err;
                if (!$err) {
                    $tiendaOrigen = $_SESSION['info']['nombre_local'];
                    $idUserOrigen = $_SESSION['id'];
                    admin::saveLog(
                        "Traslado",
                        "Inventario",
                        "Se Acepto el traslado",
                        json_encode(["productos" => $codigos, "Tienda" => $tiendaOrigen]),
                        $idUserOrigen
                    );
                }
            }
        }
        return $data;
    }
    public static function updateStockTraslado($db, $arrayArticulos): bool
    {
        $con = new conexion($db);
        $error = false;
        foreach ($arrayArticulos as $articulo) {
            $articuloArr = explode("@@", $articulo);
            $codigo = (int) $articuloArr[0];
            $cantidad = (int) $articuloArr[1];
            $descripcion = $articuloArr[2];
            $result = $con->SQ("UPDATE producto SET stock = stock + :cantidad WHERE codigo = :codigo AND descripcion_short = :descripcion", array(':cantidad' => $cantidad, ':codigo' => $codigo, ':descripcion' => $descripcion));
            if ($result['error'] != "00000") {
                $error = true;
            }
        }
        return $error;
    }
    public static function returnArticulos($db, $arrayArticulos): bool
    {
        $con = new conexion($db);
        $error = false;
        foreach ($arrayArticulos as $articulo) {
            $articuloArr = explode("@@", $articulo);
            $codigo = (int) $articuloArr[0];
            $cantidad = (int) $articuloArr[1];
            $result = $con->SQ("UPDATE producto SET stock = stock + :cantidad WHERE codigo = :codigo", array(':cantidad' => $cantidad, ':codigo' => $codigo));
            if ($result['error'] != "00000") {
                $error = true;
            }
        }
        return $error;
    }
    public static function devolucionTrasladoBtn($id, $dbOrigen, $dbTraslado, $codigos)
    {
        /**
         *  Estados
         * 1: Pendiente
         * 2: Cancelado
         * 3: devolucion
         * 4: entregado
         */

        /**
         *  aceptado
         * 0: sin aceptar
         * 1: aceptadoTraslado
         * 2: AceptadoDevolucion
         */

        //Si pone 1 es por que es la DB a la cual se traslado el producto por ende se esta generando la devolucion 
        $db = $GLOBALS["DB_NAME"][$_SESSION['db']];
        $aceptado = $db  == $dbTraslado ? 1 : 2;
        $estado = 3;
        $con = new conexion();
        $actual = $con->SQR_ONEROW_PARAMS(
            "SELECT estado, aceptado FROM traslados WHERE uniqId = :id LIMIT 1",
            array(':id' => (string) $id)
        );
        if ((int) ($actual['rows'] ?? 0) !== 1 || (int) $actual['data']['estado'] !== 1 || (int) $actual['data']['aceptado'] !== 0) {
            return array('error' => 'TRASLADO_ESTADO', 'msg' => 'Solo se puede devolver un traslado pendiente.', 'dbNow' => null);
        }
        try {
            new conexion((string) $dbOrigen);
        } catch (\Throwable $e) {
            return array('error' => 'TRASLADO_DB', 'msg' => 'La tienda de origen no está disponible.', 'dbNow' => null);
        }
        $result = $con->SQ("UPDATE traslados SET aceptado = 0, estado = :estado WHERE uniqId = :id", array(':estado' => $estado, ':id' => (string) $id));
        $data = [];
        $data['dbNow'] = $result;
        if ($result['error'] == "00000") {
            $con1 = new conexion($dbOrigen); // actualizamos en traslado
            $result1 = $con1->SQ("UPDATE traslados SET aceptado = 0, estado = :estado WHERE uniqId = :id", array(':estado' => $estado, ':id' => (string) $id));
            $data['dbOrigen'] =  $result1;
            $data['dbTraslado'] =  null;

            $tiendaOrigen = $_SESSION['info']['nombre_local'];
            $idUserOrigen = $_SESSION['id'];
            admin::saveLog(
                "Traslado",
                "Inventario",
                "Se Genero devolucion desde la tienda para Traslado",
                json_encode(["productos" => $codigos, "Tienda" => $tiendaOrigen]),
                $idUserOrigen
            );
        }
        return $data;
    }
    public static function cancelarTraslado($id, $dbOrigen, $dbTraslado, $codigos)
    {
        //Si pone 1 es por que es la DB a la cual se traslado el producto por ende se esta aceptando la trasferencia 
        //Si pone 2 es por que somos la DB origen y el check es para aceptar una DEVOLUCION
        $db = $GLOBALS["DB_NAME"][$_SESSION['db']];
        $con = new conexion();
        $actual = $con->SQR_ONEROW_PARAMS(
            "SELECT * FROM traslados WHERE uniqId = :id LIMIT 1",
            array(':id' => (string) $id)
        );
        if ((int) ($actual['rows'] ?? 0) !== 1 || (int) $actual['data']['estado'] !== 1 || (int) $actual['data']['aceptado'] !== 0) {
            return array('error' => 'TRASLADO_ESTADO', 'msg' => 'Solo se pueden cancelar traslados pendientes.', 'dbNow' => null);
        }
        try {
            new conexion((string) $dbTraslado);
        } catch (\Throwable $e) {
            return array('error' => 'TRASLADO_DB', 'msg' => 'La tienda destino no está disponible.', 'dbNow' => null);
        }
        $productosGuardados = json_decode((string) $actual['data']['productos'], true);
        $codigos = array();
        foreach ((array) $productosGuardados as $producto) {
            $codigos[] = (int) ($producto['codigo'] ?? 0) . '@@' . (int) ($producto['cantidad'] ?? 0);
        }
        $result = $con->SQ("DELETE FROM traslados WHERE uniqId = :id", array(':id' => (string) $id));
        $data = [];
        $data['dbNow'] = $result;
        if ($result['error'] == "00000") {
            $con1 = new conexion($dbTraslado); // actualizamos en traslado
            $result1 = $con1->SQ("DELETE FROM traslados WHERE uniqId = :id", array(':id' => (string) $id));
            $data['dbTraslado'] =  $result1;
            $data['dbOrigen'] =  null;
            $err = self::returnArticulos($dbOrigen, $codigos);
            $data['error'] =  $err;
        }
        $tiendaOrigen = $_SESSION['info']['nombre_local'];
        $idUserOrigen = $_SESSION['id'];
        admin::saveLog(
            "Traslado",
            "Inventario",
            "Se Cancelo Traslado, se regresan los productos al stock",
            json_encode(["productos" => $codigos, "Tienda" => $tiendaOrigen]),
            $idUserOrigen
        );
        return $data;
    }

    public static function getTrasladobyId($id)
    {
        $con = new conexion();
        $result = $con->SQR_ONEROW_PARAMS("SELECT * FROM traslados WHERE uniqId = :id", array(':id' => (string) $id));
        return $result;
    }
    /**
     * obtiene todos los productos
     *
     * @return void
     */
    public static function getProductById($id)
    {
        $con = new conexion();
        $result = $con->SQND_PARAMS(
            "SELECT p.*, t.descripcion AS talla_descripcion,COALESCE(c.descripcion, 'Sin categoria') AS categoria,t.talla AS talla
             FROM producto AS p
             LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
             LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
             LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
             WHERE p.idproducto = :id",
            array(':id' => (int) $id)
        );
        if (($result['error'] ?? '') === '00000') {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 0, "msg" => "Registros cargados correctamente1");
        }
        return array("data" => $result['data'] ?? null, "rows" => $result['rows'] ?? 0, "error" => 1, "errorData" => $result, "msg" => "Error al Cargar los datos");
    }

    /**
     * obtiene todos los productos segun el resultado
     *
     * @return void
     */
    public static function searchCodeProduct($data)
    {
        $con = new conexion();
        $result = $con->SQR_ONEROW_PARAMS(
            "SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria,p.estilo, t.talla AS talla, d.iddescuento,d.descripcion AS descuento_descripcion, d.descuento
             FROM producto AS p
             LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
             LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
             LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
             LEFT OUTER JOIN descuentos AS d ON p.iddescuento = d.iddescuento
             WHERE p.codigo = :codigo AND p.estado = 1
             ORDER BY p.idproducto ASC",
            array(':codigo' => trim((string) $data))
        );

        if ($result['error'] == '00000'  &&  $result['rows'] > 0) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 0, "msg" => "Se encontro resultado");
        } else if ($result['error'] !== '00000' || $result['data'] == false) {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 1,   "errorData" => $result, "msg" => "No se encontro el Producto disponible o no existe");
        }
    }
    /**
     * obtiene todos los productos segun el resultado
     *
     * @return void
     */
    public static function searchCodeProductCtrlQ($data, $nowPage, $stockFilter = 'all')
    {
        try {
            $con = new conexion();
            $cantToshow = 50;
            $busqueda = '%' . trim((string) $data) . '%';
            // El conteo debe usar exactamente los mismos filtros y joins que
            // la consulta paginada. Si no, la última página puede quedar vacía.
            $total = $con->SQR_ONEROW_PARAMS(
                "SELECT COUNT(p.idproducto) AS cantidad
                 FROM producto AS p
                 LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
                 LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
                 WHERE (p.descripcion LIKE :busqueda OR p.marca LIKE :busqueda
                        OR p.estilo LIKE :busqueda OR p.codigo LIKE :busqueda)
                   AND p.estado = 1
                   AND (
                        :stock_filter = 'all'
                        OR (:stock_filter = 'con' AND p.stock > 0)
                        OR (:stock_filter = 'sin' AND p.stock <= 0)
                        OR (:stock_filter = 'bajo' AND p.stock > 0 AND p.stock <= p.min_stock)
                   )",
                array(':busqueda' => $busqueda, ':stock_filter' => $stockFilter)
            );
            $totalRows = (int) ($total['data']['cantidad'] ?? 0);
            $paginas = max(1, (int) ceil($totalRows / $cantToshow));
            $nowPage = min(max(1, (int) $nowPage), $paginas);
            $paginacion = helper::paginacion($totalRows, $cantToshow, $nowPage);
            $init = (int) $paginacion['InitLimit'];
            $stockSql = '';
            if ($stockFilter === 'con') $stockSql = " AND p.stock > 0";
            elseif ($stockFilter === 'sin') $stockSql = " AND p.stock <= 0";
            $result = $con->SQND_PARAMS(
                "SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria, p.estilo, t.talla AS talla, d.iddescuento, d.descripcion AS descuento_descripcion, d.descuento
                 FROM producto AS p
                 LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
                 LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
                 LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
                 LEFT OUTER JOIN descuentos AS d ON p.iddescuento = d.iddescuento
                 WHERE (p.descripcion LIKE :busqueda OR p.marca LIKE :busqueda OR p.estilo LIKE :busqueda OR p.codigo LIKE :busqueda)
                   AND p.estado = 1" . $stockSql . "
                 ORDER BY p.idproducto ASC
                 LIMIT $init, $cantToshow",
                array(':busqueda' => $busqueda)
            );

            if ($result['error'] == '00000'  &&  $result['rows'] > 0) {
                return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "paginacion" => $paginacion, "nextpage" => (int) $nowPage + 1, "previouspage" => (int) $nowPage - 1, "error" => 0, "msg" => "Se encontro resultado");
            } else if ($result['error'] !== '00000' || $result['data'] == false) {
                return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "paginacion" => 0, "error" => 1,   "errorData" => $result, "msg" => "No se encontro el Producto disponible o no existe");
            }
        } catch (\Throwable $th) {
            return array(
                "data" =>  $result['data'],
                "rows" => $result['rows'], "cantidad" => $totalRows,
                "nowPage" => $nowPage, "paginacion" => 0, "error" => 1,
                "errorData" => $th->getMessage(), "msg" => "No se encontro el Producto disponible o no existe"
            );
        }
    }
    public static function searchCodeProductWithState($busqueda, $offset, $limite, $estado, $stockFilter = 'all')
    {
        $con = new conexion();
        $offset = max(0, (int) $offset);
        $limite = max(1, (int) $limite);
        $sql = "
        SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria,p.estilo, t.talla AS talla, d.iddescuento,d.descripcion AS descuento_descripcion, d.descuento
        FROM producto AS p
        LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
        LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
        LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
        LEFT OUTER JOIN descuentos AS d ON p.iddescuento = d.iddescuento
        WHERE (p.descripcion LIKE :busqueda OR p.marca LIKE :busqueda OR p.estilo LIKE :busqueda OR p.codigo LIKE :busqueda)
          AND p.estado = :estado
          AND (
              :stock_filter = 'all'
              OR (:stock_filter = 'con' AND p.stock > 0)
              OR (:stock_filter = 'sin' AND p.stock <= 0)
              OR (:stock_filter = 'bajo' AND p.stock > 0 AND p.stock <= p.min_stock)
          )
        ORDER BY p.idproducto ASC
        LIMIT $offset, $limite";
        return $con->SQND_PARAMS($sql, array(
            ':busqueda' => (string) $busqueda,
            ':estado' => (int) $estado,
            ':stock_filter' => $stockFilter
        ));
    }
    /**
     * obtiene todos los productos segun el resultado
     *
     * @return void
     */
    public static function searchProduct($data, $nowPage, $estado, $porPagina = 100, $stockFilter = 'all')
    {
        try {

            $cantToshow = in_array((int) $porPagina, array(20, 50, 100), true) ? (int) $porPagina : 20;
            $data = trim($data);
            $con = new conexion();
            $busqueda = '%' . $data . '%';
            $total = $con->SQR_ONEROW_PARAMS(
                "SELECT COUNT(p.idproducto) AS cantidad
                 FROM producto AS p
                 LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
                 WHERE (p.descripcion LIKE :busqueda OR p.marca LIKE :busqueda
                        OR p.estilo LIKE :busqueda OR p.codigo LIKE :busqueda)
                   AND p.estado = :estado
                   AND (
                        :stock_filter = 'all'
                        OR (:stock_filter = 'con' AND p.stock > 0)
                        OR (:stock_filter = 'sin' AND p.stock <= 0)
                        OR (:stock_filter = 'bajo' AND p.stock > 0 AND p.stock <= p.min_stock)
                   )",
                array(':busqueda' => $busqueda, ':estado' => (int) $estado, ':stock_filter' => $stockFilter)
            );
            $totalRows = (int) ($total['data']['cantidad'] ?? 0);
            $paginas = max(1, (int) ceil($totalRows / $cantToshow));
            $nowPage = min(max(1, (int) $nowPage), $paginas);
            $paginacion = helper::paginacion($totalRows, $cantToshow, $nowPage);
            $init = (int) $paginacion['InitLimit'];
            $result = self::searchCodeProductWithState($busqueda, $init, $cantToshow, $estado, $stockFilter);
            if ($result['error'] == '00000'  &&  $result['rows'] > 0) {
                return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "total" => $totalRows, "nowPage" => (int) $nowPage, "porPagina" => $cantToshow, "paginacion" => $paginacion, "nextpage" => (int) $nowPage + 1, "previouspage" => (int) $nowPage - 1, "error" => 0, "msg" => "Se encontro resultado");
            } else if ($result['error'] !== '00000' || $result['data'] == false) {
                return array("data" =>  $result['data'], "rows" => $result['rows'], "cantidad" => $totalRows, "total" => $totalRows, "nowPage" => (int) $nowPage, "porPagina" => $cantToshow, "paginacion" => 0, "error" => 1,   "errorData" => $result, "msg" => "No se encontro el Producto disponible o no existe");
            }
        } catch (\Throwable $th) {
            return array(
                "data" =>  $result['data'],
                "rows" => $result['rows'], "cantidad" => $totalRows,
                "nowPage" => $nowPage, "paginacion" => 0, "error" => 1,
                "errorData" => $th->getMessage(), "msg" => "No se encontro el Producto disponible o no existe"
            );
        }
        // SP sp_searchProductById migrado a codigo PHP
        // $con = new conexion();
        // if (strpos($data, 'id-') !== false) {
        //     $data = str_replace('id-', '', $data);
        //     $result = $con->SQND_PARAMS(
        //         "SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria,p.estilo, t.talla AS talla
        //          FROM producto AS p
        //          LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
        //          LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
        //          LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
        //          WHERE p.idproducto = :id
        //          ORDER BY p.idproducto ASC",
        //         array(':id' => (int) $data)
        //     );
        // } else {
        //     // SP sp_searchProductLike migrado a codigo PHP
        //     $result = $con->SQND_PARAMS(
        //         "SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria,p.estilo, t.talla AS talla
        //          FROM producto AS p
        //          LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
        //          LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
        //          LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
        //          WHERE (p.descripcion LIKE :busqueda OR p.codigo LIKE :busqueda OR p.idproducto LIKE :busqueda)
        //          ORDER BY p.idproducto ASC",
        //         array(':busqueda' => '%' . $data . '%')
        //     );
        // }
        // if ($result['error'] == '00000') {
        //     return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 0, "msg" => "Se encontro resultado");
        // } else if ($result['error'] !== '00000') {
        //     return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 1,   "errorData" => $result, "msg" => "Error al Cargar los datos");
        // }
    }





    /**
     * obtiene todos los productos
     *
     * @return void
     */
    public static function getAllProduct()
    {
        $con = new conexion();
        // SP sp_getAllProduct migrado a codigo PHP.
        // Antes este metodo invocaba un procedimiento inexistente (error 1305)
        // y SPCALL devolvia la excepcion PDO, por lo que terminaba en error
        // fatal. Se usa el cuerpo de sp_getAllProduct, que es el unico que
        // lista todos los productos (sin filtro de estado).
        $result = $con->SQND_PARAMS(
            "SELECT p.*, COALESCE(c.descripcion, 'Sin categoria') AS categoria,p.estilo, t.talla AS talla
             FROM producto AS p
             LEFT JOIN categoria AS c ON p.idcategoria = c.idcategoria
             LEFT JOIN usuario AS u ON p.modificado_por = u.idusuario
             LEFT JOIN tallas AS t ON p.idtalla = t.idtallas
             ORDER BY p.idproducto ASC",
            array()
        );
        if ($result['error'] == '00000') {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 0, "msg" => "Registros cargados correctamente");
        } else if ($result['error'] !== '00000') {
            return array("data" =>  $result['data'], "rows" => $result['rows'], "error" => 1,   "errorData" => $result, "msg" => "Error al Cargar los datos");
        }
    }

    /**
     * obtiene todas las categorias
     *
     * @return void
     */
    public static function getCategory(array $dbs = null): array
    {
        $result = [];
        if ($dbs == null) {
            $con = new conexion();
            $result = $con->SQND('SELECT * FROM categoria');
        } else {
            $cat = [];
            foreach ($dbs as $db) {
                $con = new conexion($db);
                $codigoResult = $con->SQND('SELECT * FROM categoria');
                $cat["$db"] = $codigoResult;
            }
            $result = $cat;
        }
        return $result;
    }
    /**
     * Obtiene todas las tallas
     *
     * @return void
     */
    public static function getTallas(array $dbs = null): array
    {
        $result = [];
        if ($dbs == null) {
            $con = new conexion();
            $result = $con->SQND('SELECT * FROM tallas');
        } else {
            $tallas = [];
            foreach ($dbs as $db) {
                $con = new conexion($db);
                $tallasResult = $con->SQND('SELECT * FROM tallas');
                $tallas["$db"] = $tallasResult;
            }
            $result = $tallas;
        }
        return $result;
    }
    /**
     * Actualiza el producto
     *
     * @return void
     */
    public static function updateProduct($datos)
    {
        $con = new conexion();
        // SP sp_updateProduct migrado a codigo PHP

        $sql = "UPDATE producto AS p
                SET p.descripcion = :descripcion, p.marca = :marca, p.estilo = :estilo, p.idcategoria = :categoria, p.idtalla = :talla,
                p.codigo = :codigoBarras, p.cabys = :cabys, p.iva = :iva_valor, p.activado_iva = :iva, p.modificado_por = :modificado_por ,p.image_url = :urls, 
                p.estado = :estado, categoriaPrecio = :categoriaPrecio, iddescuento = :descuento, descripcion_short = :descripcion_short, idOferta =:idOferta 
                WHERE p.idproducto = :idproducto";
        return $result = $con->SPCALLNR($sql, $datos);
    }
    /**
     * Actualiza los precios del producto
     *
     * @return void
     */
    public static function saveProductPrice($datos)
    {
        $con = new conexion();
        // SP sp_updatePriceProduct migrado a codigo PHP
        // El trigger producto_BEFORE_UPDATE sigue aplicando: es un trigger de
        // tabla, no del procedimiento, asi que el permiso "modificar_precio"
        // se sigue validando con SIGNAL SQLSTATE 'ER001'.
        $sql = "UPDATE producto AS p
                SET p.precio_costo = :costo, p.precio_venta = :venta, p.precio_unitario = :unitario, p.precio_sugerido = :sugerido
                WHERE p.idproducto = :id";

        return $con->SPCALLNR($sql, $datos);
    }
    /**
     * Actualiza el stock 
     *
     * @return void
     */
    public static function updateStock($datos)
    {
        $con = new conexion();
        $id = (int) $datos[':id'];
        $stock = (int)$datos[':stock'];
        $setData = ':id,:stock';

        // Incremento atómico: evita perder actualizaciones si dos usuarios
        // modifican el stock del mismo producto a la vez.
        $result = $con->SQ(
            "UPDATE producto SET stock = stock + :stock WHERE idproducto = :id",
            array(':id' => $id, ":stock" => $stock)
        );

        //vuelvo a consultar para comprobar
        $NowNewStock = $con->SQR_ONEROW_PARAMS(
            "SELECT stock FROM producto WHERE idproducto = :id",
            array(':id' => $id)
        );
        $NowNewStock = $NowNewStock['data']['stock'] ?? null;
        $result['newStock'] = $NowNewStock;
        return $result;

        // SET @newStock = (SELECT SUM(p.stock + param2) AS total FROM producto AS p WHERE p.idproducto =param1);
        // UPDATE producto AS p SET p.stock =@newStock WHERE p.idproducto=param1;

    }
    /**
     * Actualiza el stock Minimo
     *
     * @return void
     */
    public static function updateMinStock($datos)
    {
        $con = new conexion();
        // SP sp_updateMinStockProduct migrado a codigo PHP
        $sql = "UPDATE producto AS p SET p.min_stock = :MinStock WHERE p.idproducto = :id";
        return $con->SPCALLNR($sql, $datos);
    }
    /**
     * Obtiene el factor por ID del producti
     *
     * @return void
     */
    public static function getFactorProductById($datos)
    {
        $con = new conexion();
        // SP sp_getFactorProduct migrado a codigo PHP
        $sql = "SELECT cp.factor
                FROM categoria_precios AS cp
                WHERE cp.idCategoriaPrecio = (
                    SELECT categoriaPrecio
                    FROM producto AS p
                    WHERE p.idproducto = :id)";
        return $con->SPCALLR($sql, $datos);
    }
    /**
     * Obtiene el factor por ID del producti
     *
     * @return void
     */
    public static function disableProduct($id, $estado)
    {
        $con = new conexion();
        return $con->SQ(
            "UPDATE producto SET estado = :estado WHERE idproducto = :id",
            array(':estado' => (int) $estado, ':id' => (int) $id)
        );
    }

    public static function getProductColumnDataByID($id, $column)
    {
        $columnasPermitidas = array('precio_venta', 'stock', 'stock_minimo', 'estado', 'codigo', 'descripcion', 'isNew');
        $solicitadas = array_values(array_filter(array_map('trim', explode(',', (string) $column))));
        if (empty($solicitadas)) {
            return array('rows' => 0, 'data' => null, 'estado' => false, 'error' => 'COLUMNA_INVALIDA');
        }
        foreach ($solicitadas as $columna) {
            if (!in_array($columna, $columnasPermitidas, true)) {
                return array('rows' => 0, 'data' => null, 'estado' => false, 'error' => 'COLUMNA_INVALIDA');
            }
        }
        $con = new conexion();
        $sql = "SELECT " . implode(', ', $solicitadas) . " FROM producto WHERE idproducto = :id";
        return $con->SQR_ONEROW_PARAMS($sql, array(':id' => (int) $id));
    }
}

