<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\adminModel as admin;
use models\configuracionModel as config;
use config\conexion;
//Funciones de ayuda
use config\helper as help;
// la clase debe llamarse igual que el controlador respetando mayusculas
class adminController extends view

{

    private function tienePermisoAdmin($permiso)
    {
        return !empty($_SESSION["permisos"][$permiso])
            || stripos((string) ($_SESSION["rolname"] ?? ""), "ADMIN") !== false;
    }

    private function denyAdmin()
    {
        http_response_code(403);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(array("error" => true, "msg" => "No tenés permiso para realizar esta acción."));
    }

    public function indexGastos($var)
    {
        if (!$this->tienePermisoAdmin('gastos_modulo')) { $this->denyAdmin(); return; }
        $gastos = admin::getGastos();
        $data = $gastos['data'];
        view::renderElement('gastos/gastos', $data);
    }
    public function indexCategoriaPrecios($var)
    {
        if (!$this->tienePermisoAdmin('catpre_modulo')) { $this->denyAdmin(); return; }
        $cat_precios = admin::getCategoriaPrecios();
        $icon = help::icon();
        $data["icons"] =  $icon['icons'];
        $data['categorias_precios'] = $cat_precios['data'];
        view::renderElement('categoriaPrecios/categoriaPrecios', $data);
    }
    public function general($var)
    {
        if (!$this->tienePermisoAdmin('general_modulo')) { $this->denyAdmin(); return; }
        $general = admin::getGeneralInfo();
        $icon = help::icon();
        $data = $general['data']; // se pone de primero para que las variables se creen en el primer nivel
        $data["icons"] =  $icon['icons']; //las segundas se agregan despues para evitar ser borradas
        view::renderElement('general/general', $data);
    }
    private function esAdministrador()
    {
        return stripos((string) ($_SESSION["rolname"] ?? ""), "ADMIN") !== false;
    }

    public function configuracionSistema($var)
    {
        if (!$this->esAdministrador()) { $this->denyAdmin(); return; }
        $data = array(
            "configuraciones" => config::todos(),
        );
        view::renderElement("general/configuracion", $data);
    }

    public function guardarConfiguracionSistema($var)
    {
        if (!$this->esAdministrador()) { $this->denyAdmin(); return; }
        $entrada = $_POST["config"] ?? array();
        if (!is_array($entrada)) {
            http_response_code(422);
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(array("error" => true, "msg" => "Los datos de configuración no son válidos."));
            return;
        }
        $actuales = array();
        foreach (config::todos() as $fila) {
            $actuales[(string) $fila["clave"]] = $fila;
        }
        $guardados = array();
        foreach ($entrada as $clave => $valor) {
            $clave = (string) $clave;
            if (!isset($actuales[$clave]) || (int) ($actuales[$clave]["editable"] ?? 1) !== 1) continue;
            $def = $actuales[$clave];
            $tipo = (string) ($def["tipo"] ?? "texto");
            $valor = trim((string) $valor);
            if ($tipo === "entero" || $tipo === "decimal") {
                if (!is_numeric($valor)) {
                    http_response_code(422);
                    header("Content-Type: application/json; charset=utf-8");
                    echo json_encode(array("error" => true, "msg" => "El valor de “" . $def["etiqueta"] . "” debe ser numérico."));
                    return;
                }
                $numero = (float) $valor;
                if (($def["minimo"] !== null && $def["minimo"] !== "" && $numero < (float) $def["minimo"])
                    || ($def["maximo"] !== null && $def["maximo"] !== "" && $numero > (float) $def["maximo"])) {
                    http_response_code(422);
                    header("Content-Type: application/json; charset=utf-8");
                    echo json_encode(array("error" => true, "msg" => "El valor de “" . $def["etiqueta"] . "” está fuera del rango permitido."));
                    return;
                }
                $valor = $tipo === "entero" ? (string) (int) $numero : (string) $numero;
            }
            if ($tipo === "booleano") {
                $valor = in_array(strtolower($valor), array("1", "true", "si", "sí", "on"), true) ? "1" : "0";
            }
            $resultado = config::guardar($clave, $valor, (int) ($_SESSION["id"] ?? 0));
            if (!is_array($resultado) || ($resultado["error"] ?? "") !== "00000") {
                http_response_code(500);
                header("Content-Type: application/json; charset=utf-8");
                echo json_encode(array("error" => true, "msg" => "No se pudo guardar “" . $def["etiqueta"] . "”."));
                return;
            }
            $guardados[] = $clave;
        }
        admin::saveLog("Actualizar", "Configuracion", "Se actualizó la configuración del sistema", json_encode(array("claves" => $guardados)), (int) ($_SESSION["id"] ?? 0));
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(array("error" => false, "msg" => "Configuración guardada correctamente."));
    }

    public function SaveGeneralInfo($var)
    {
        if (!$this->tienePermisoAdmin('general_guardar')) { $this->denyAdmin(); return; }
        $general = admin::addGeneralInfo($_POST);
        //$array = array($_POST,$general);
        header('Content-Type: application/json');
        echo json_encode($general);
    }
    public function addnewDescuento($var)
    {
        if (!$this->tienePermisoAdmin('descuento_crear')) { $this->denyAdmin(); return; }
        $show = (isset($_POST['show']) ? 1 : 0);
        $data[':show'] = (int) $show;
        $data[':descripcion'] = $_POST['descripcion'];
        $data[':descuento'] = (int) $_POST['descuento'];
        $data[':creado_por'] = (int) $_SESSION['id'];
        $data[':modificado_por'] = (int) $_SESSION['id'];
        $data[':activo'] = 1;
        $admin = admin::addnewDescuento($data);

        if ($admin['error'] == '00000') {
            admin::saveLog('Nuevo', 'Descuentos', 'Se creo el descuento ' . $_POST['descripcion'], json_encode($data), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Descuentos', 'Error al crear el descuento ' . $_POST['descripcion'], json_encode($data), $_SESSION["id"]);
        }


        header('Content-Type: application/json');
        echo json_encode($admin);
    }
    public function EditarDescuento($var)
    {
        if (!$this->tienePermisoAdmin('descuento_editar')) { $this->denyAdmin(); return; }
        $check = (isset($_POST['activo']) ? 1 : 0);
        $show = (isset($_POST['show']) ? 1 : 0);
        $data[':show'] = (int) $show;
        $data[':descripcion'] = $_POST['descripcion'];
        $data[':descuento'] = (float) $_POST['descuento'];
        $data[':modificado_por'] = (int) $_SESSION['id'];
        $data[':activo'] = (int)  $check;
        $data[':id'] = (int) $_POST['id'];
        $admin = admin::updateDescuento($data);

        if ($admin['error'] == '00000') {
            admin::saveLog('Editar', 'Descuentos', 'Se edito el descuento ' . $_POST['descripcion'], json_encode($data), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Descuentos', 'Error al editar el descuento ' . $_POST['descripcion'], json_encode($data), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($admin);
    }
    public function aplicarDescuentoEnLote($var)
    {
        if (!$this->tienePermisoAdmin('descuento_lote_modulo')) { $this->denyAdmin(); return; }
        $data[':codigos'] = $_POST['codigos'];
        $data[':iddescuento'] = $_POST['iddescuento'];
        $admin = admin::aplicarDescuentoEnLote($data);

        if ($admin['error'] == '00000') {
            admin::saveLog('Editar', 'Descuentos', 'Se aplico el descuento ' . $_POST['iddescuento'] . ' a los productos seleccionados', json_encode($data), $_SESSION["id"]);
        } else {
            admin::saveLog('Error', 'Descuentos', 'Error al aplicar el descuento ' . $_POST['iddescuento'] . ' a los productos seleccionados', json_encode($data), $_SESSION["id"]);
        }
        header('Content-Type: application/json');
        echo json_encode($admin);
    }

    public function descuentos($var)
    {
        if (!$this->tienePermisoAdmin('descuento_modulo')) { $this->denyAdmin(); return; }
        $descuentos = admin::descuentos();
        $icon = help::icon();
        $data['data'] = $descuentos['data']; // se pone de primero para que las variables se creen en el primer nivel
        $data["icons"] =  $icon['icons']; //las segundas se agregan despues para evitar ser borradas
        view::renderElement('descuentos/descuentos', $data);
    }
    public function ofertas($var)
    {
        if (!$this->tienePermisoAdmin('ofertas_modulo')) { $this->denyAdmin(); return; }
        $ofertas = admin::getAllOfertas();
        $icon = help::icon();
        $data['data'] = $ofertas['data']; // se pone de primero para que las variables se creen en el primer nivel
        $data["icons"] =  $icon['icons']; //las segundas se agregan despues para evitar ser borradas
        view::renderElement('ofertas/ofertas', $data);
    }
    //para el search
    public function getproduct($var)
    {
        $codigo = $_POST['codigo'];
        $trasladoSearch = isset($_POST['traslado']) ?? false;

        if ($this->verificarProductoDuplicadoOferta($codigo)) {
            echo 'duplicado';
            return;
        }

        $productos = admin::getproduct($codigo);
        $icon = help::icon();
        $data['data'] = $productos['data']; // se pone de primero para que las variables se creen en el primer nivel
        $data["icons"] =  $icon['icons']; //las segundas se agregan despues para evitar ser borradas
        if ($productos['rows'] == 1) {
            if ($trasladoSearch) {
                view::renderElement('inventario/tableTrasladoSearch', $data);
            } else {
                view::renderElement('ofertas/articuloModal', $data);
            }
        } else {
            echo '0';
        }
    }

    public function verificarProductoDuplicadoOferta($codigo)
    {
        $ofertas = admin::getAllOfertas();

        foreach ($ofertas['data'] as $oferta) {
            $ids = explode(',', $oferta['productos']);
            foreach ($ids as $id) {
                if ($id == $codigo) {
                    return true;
                }
            }
        }
        return false;
    }

    //para el edit
    public function getproductReturn($id)
    {
        $codigo = $id;
        $productos = admin::getproduct($codigo);
        $icon = help::icon();
        $data['data'] = $productos['data']; // se pone de primero para que las variables se creen en el primer nivel
        $data["icons"] =  $icon['icons']; //las segundas se agregan despues para evitar ser borradas
        if ($productos['rows'] == 1) {

            $html = view::renderElementReturn('ofertas/articuloModal', $data);
            return $html;
        } else {
            return '';
        }
    }
    public function addoferta($var)
    {
        if (!$this->tienePermisoAdmin('ofertas_modulo')) { $this->denyAdmin(); return; }
        $data = array(
            ":nombreOferta" => $_POST['nombreOferta'],
            ":cantidad" => $_POST['cantidad'],
            ":productoOrlista" => $_POST['productoOrlista'],
            ":descuento" => $_POST['descuento'],
            ":unica" => isset($_POST['unica']) ? 1 : 0,
            ":productos" => $_POST['productos']
        );
        $con = new conexion();
        $txStarted = $con->beginTransaction();
        try {
            $productos = admin::addoferta($data);
            if (!is_array($productos) || ($productos['error'] ?? '') !== '00000' || (int) ($productos['id'] ?? 0) <= 0) {
                throw new \RuntimeException('No se pudo crear la oferta.');
            }
            $id = (int) $productos['id'];
            $listProducts = explode(',', $_POST['productos']);
            $productosUpdateOfertaID = admin::updateOfertaID($id, $listProducts);
            if (($productosUpdateOfertaID['error'] ?? '') !== '00000') {
                throw new \RuntimeException('No se pudieron asociar los productos a la oferta.');
            }
            if ($txStarted) {
                $con->commit();
            }
            header('Content-Type: application/json');
            echo json_encode($productosUpdateOfertaID);
        } catch (\Throwable $e) {
            if ($txStarted) {
                $con->rollBack();
            }
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'error al crear la oferta', 'msg' => $e->getMessage()));
        }
    }
    public function updateOferta($var)
    {
        if (!$this->tienePermisoAdmin('ofertas_modulo')) { $this->denyAdmin(); return; }
        $data = array(
            ":id" => $_POST['idOferta'],
            ":nombreOferta" => $_POST['nombreOferta'],
            ":cantidad" => $_POST['cantidad'],
            ":productoOrlista" => $_POST['productoOrlista'],
            ":descuento" => $_POST['descuento'],
            ":unica" => isset($_POST['unica']) ? 1 : 0,
            ":productos" => $_POST['productos']
        );
        $productos = admin::updateOferta($data);
        header('Content-Type: application/json');
        echo json_encode($productos);
    }
    public function deleteOferta($var)
    {
        if (!$this->tienePermisoAdmin('ofertas_modulo')) { $this->denyAdmin(); return; }
        $id = $_POST['idOferta'];
        $ofertas = admin::deleteOferta($id);
        header('Content-Type: application/json');
        echo json_encode($ofertas);
    }
    public function getOfertasById($var)
    {
        $id = $_POST['idOferta'];
        $ofertas = admin::getOfertasById($id);
        $htmlRows = '';
        if ($ofertas['rows'] > 0) {
            $ids = explode(',', $ofertas['data']['productos']);

            foreach ($ids as $id) {
                $htmlRows .= $this->getproductReturn($id);
            }
        }
        $ofertas['htmlRows'] = $htmlRows;
        header('Content-Type: application/json');
        echo json_encode($ofertas);
    }

    public function descuentosPorLote($var)
    {
        if (!$this->tienePermisoAdmin('descuento_lote_modulo')) { $this->denyAdmin(); return; }
        $descuentos = admin::descuentos();
        $icon = help::icon();
        $data['data'] = $descuentos['data']; // se pone de primero para que las variables se creen en el primer nivel
        $data["icons"] =  $icon['icons']; //las segundas se agregan despues para evitar ser borradas
        view::renderElement('descuentos/descuentosPorLote', $data);
    }
    public function indexCategoriasTallas($var)
    {
        if (!$this->tienePermisoAdmin('cattalla_modulo')) { $this->denyAdmin(); return; }
        $getTallas = admin::getTallas();
        $getCategorias = admin::getCategorias();
        $icon = help::icon();
        $data["icons"] =  $icon['icons'];
        $data['categorias'] = $getCategorias['data'];
        $data['tallas'] = $getTallas['data'];
        view::renderElement('categoriasTallas/categoriasTallas', $data);
    }
    public function tableCategoriaPrecios($var)
    {
        $cat_precios = admin::getCategoriaPrecios();
        $icon = help::icon();
        $data["icons"] =  $icon['icons'];
        $data['categorias_precios'] = $cat_precios['data'];
        view::renderElement('categoriaPrecios/categoriaPreciosTable', $data);
    }
    public function tableCategoriaTallas($var)
    {
        $getTallas = admin::getTallas();
        $getCategorias = admin::getCategorias();
        $icon = help::icon();
        $data["icons"] =  $icon['icons'];
        $data['categorias'] = $getCategorias['data'];
        $data['tallas'] = $getTallas['data'];
        view::renderElement('categoriasTallas/categoriasTallas', $data);
    }
    public function saveGastos()
    {
        if (!$this->tienePermisoAdmin('gastos_guardar')) { $this->denyAdmin(); return; }
        $gastosRaw = (string) ($_POST['gastos'] ?? '');
        $total = 0.0;
        foreach (explode(",", $gastosRaw) as $item) {
            $partes = explode(":", $item);
            if (count($partes) < 2) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'Formato de gastos inválido.'));
                return;
            }
            $monto = (float) $partes[1];
            if ($monto < 0 || !is_numeric(trim($partes[1]))) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('error' => true, 'msg' => 'Monto de gasto inválido.'));
                return;
            }
            $total += $monto;
        }
        $data[':gastos'] = $gastosRaw;
        $data[':total'] = $total;
        $data[':iduser'] = $_SESSION['id'];
        $result = admin::setGastos($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function editCategorias()
    {
        if (!$this->tienePermisoAdmin('cattalla_editar')) { $this->denyAdmin(); return; }
        $data[':categoria'] = $_POST['categoria'];
        $data[':id'] = $_POST['id'];
        $result = admin::editCategorias($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function editTallas()
    {
        if (!$this->tienePermisoAdmin('cattalla_editar')) { $this->denyAdmin(); return; }
        $data[':id'] = $_POST['id'];
        $data[':descripcion'] = $_POST['descripcion'];
        $data[':talla'] = $_POST['talla'];
        $result = admin::editTallas($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function AddCategoriaPrecios()
    {
        if (!$this->tienePermisoAdmin('catpre_crear')) { $this->denyAdmin(); return; }
        $data[':descripcion'] = $_POST['descripcion'];
        $data[':factor'] = $_POST['factor'];
        $data[':iduser'] = $_SESSION['id'];
        $result = admin::AddCategoriaPrecios($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function AddCategoria()
    {
        if (!$this->tienePermisoAdmin('cattalla_crear')) { $this->denyAdmin(); return; }
        $data[':categoria'] = $_POST['categoria'];
        $result = admin::AddCategoria($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function AddTalla()
    {
        if (!$this->tienePermisoAdmin('cattalla_crear')) { $this->denyAdmin(); return; }
        $data[':descripcion'] = $_POST['descripcion'];
        $data[':talla'] = $_POST['talla'];
        $result = admin::AddTalla($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function EditCategoriaPrecios()
    {
        if (!$this->tienePermisoAdmin('catpre_editar')) { $this->denyAdmin(); return; }
        $data[':id'] = $_POST['id'];
        $data[':descripcion'] = $_POST['descripcion'];
        $data[':factor'] = $_POST['factor'];
        $data[':iduser'] = $_SESSION['id'];
        $result = admin::EditCategoriaPrecios($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function DeleteCategoriaPrecios()
    {
        if (!$this->tienePermisoAdmin('catpre_eliminar')) { $this->denyAdmin(); return; }
        $data[':id'] = $_POST['id'];
        $result = admin::DeleteCategoriaPrecios($data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    public function makeBackupDB()
    {
        if (stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') === false) { $this->denyAdmin(); return; }
        $result = admin::makeBackupDB();
        header('Content-Type: application/json');
        echo json_encode($result);
    }
}

