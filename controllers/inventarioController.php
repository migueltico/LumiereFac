<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\productModel as product;
use models\userModel as user;
use models\sucursalModel as sucursal;
use models\adminModel as admin;
use controllers\uploadsController as upload;
//Funciones de ayuda
use config\helper as help;
use Dompdf\Dompdf;
use Dompdf\Options;

// new Picqer\Barcode\BarcodeGeneratorPNG();
// la clase debe llamarse igual que el controlador respetando mayusculas
class inventarioController extends view

{

  private function tienePermisoInventario($permiso)
  {
    return !empty($_SESSION['permisos'][$permiso]);
  }

  private function denegarPermisoInventario()
  {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('error' => 'ER_PERMISO', 'msg' => 'No tenés permiso para realizar esta acción.'));
  }

  private function paginaInventario()
  {
    return max(1, (int) ($_POST['page'] ?? $_POST['pagination'] ?? 1));
  }

  private function porPaginaInventario()
  {
    $valor = (int) ($_POST['porPagina'] ?? 20);
    return in_array($valor, array(20, 50, 100), true) ? $valor : 20;
  }

  private function stockFilter()
  {
    $valor = (string) ($_POST['stockFilter'] ?? 'all');
    return in_array($valor, array('all', 'con', 'sin', 'bajo'), true) ? $valor : 'all';
  }

  private function datosPaginacionInventario($result, $pagina, $porPagina)
  {
    return array(
      'total' => (int) ($result['cantidad'] ?? 0),
      'pagina' => max(1, (int) $pagina),
      'porPagina' => max(1, (int) $porPagina),
    );
  }

  public function index($var)
  {
    $dbs = $GLOBALS['DB_NAME'];
    $icon = help::icon();
    $categorias = product::getCategory($dbs);
    $cat_precios = admin::getCategoriaPrecios($dbs);
    $ofertas = admin::getAllOfertas();
    $listaTiendas = admin::getAllTiendas();
    // 
    //$categorias = product::getCategory();
    $tallas = product::getTallas($dbs);
    // $products = product::getProducts();
    $paginaInv = $this->paginaInventario(); $porPaginaInv = $this->porPaginaInventario(); $products = product::searchProduct("", $paginaInv, 1, $porPaginaInv);
    $descuentos = product::getDescuentos();
    $data["products"] = $products['data'];
    $data["ofertas"] = $ofertas['data'];
    $paginationInfo =  $products;
    unset($paginationInfo['data']);
    $data["paginationInfo"] = $paginationInfo;
    $data["paginacion"] = $this->datosPaginacionInventario($products, $paginaInv ?? 1, $porPaginaInv ?? 20);
    $data["porPagina"] = $porPaginaInv ?? 20;
    $data["descuentos"] = $descuentos['data'];
    if (!isset($categorias['data'])) {
      $data["categorias"] = $categorias;
      $data["cat_precios"] = $cat_precios;
      $data["tallas"] = $tallas;
      $data["hasMoreDb"] = true;
    } else {
      $data["categorias"] = $categorias['data'];
      $data["cat_precios"] = $cat_precios['data'];
      $data["tallas"] = $tallas['data'];
      $data["hasMoreDb"] = false;
    }
    $data["icons"] =  $icon['icons'];
    $data["tiendas"] =  $listaTiendas;
    echo view::renderElement('inventario/ListaProductos', $data);
  }
  public function getproductTraslado($var)
  {
    $codigo = $_POST['codigo'];

    $productos = admin::getproduct($codigo);
    $icon = help::icon();
    $data['data'] = $productos['data']; // se pone de primero para que las variables se creen en el primer nivel
    $data["icons"] =  $icon['icons']; //las segundas se agregan despues para evitar ser borradas
    if ($productos['rows'] == 1) {
      view::renderElement('inventario/tableTrasladoSearch', $data);
    } else {
      echo '0';
    }
  }
  public function getTraslado($var)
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
    $traslados = product::getTraslados();
    $icon = help::icon();
    $data['traslados'] = $traslados['data'];
    $data["icons"] =  $icon['icons'];
    echo view::renderElement('inventario/tablaTraslados', $data);
  }
  public function getTrasladobyId($var)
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
    $id = $_POST['id'];
    $traslados = product::getTrasladobyId($id);
    $data['data'] = $traslados['data'];
    view::renderElement('inventario/trasladoDetail', $data);
  }
  public function insertTraslado($var)
  {
    if (!$this->tienePermisoInventario('inv_editar')) {
      $this->denegarPermisoInventario();
      return;
    }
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
    $comentario = $_POST['comentario'];
    $tiendaData = explode(";", $_POST['tienda_traslado']);
    $dbOrigen = $GLOBALS["DB_NAME"][$_SESSION['db']];
    $dbTienda = $tiendaData[0];
    $tienda_traslado =  $tiendaData[1];
    $productos = json_decode($_POST['productos'], true);
    $traslado = product::insertTraslado($dbOrigen, $tienda_traslado, $productos, $comentario, $dbTienda);

    if ($traslado['error'] == '00000') {
      admin::saveLog("Agregar", "Inventario",  "Se creo el traslado: " . $traslado['data']['id'], json_encode($_POST), $_SESSION['id']);
    } else {
      admin::saveLog("Error", "Inventario",  "Error al crear el traslado: " . $traslado['data']['id'], json_encode($_POST), $_SESSION['id']);
    }
    header('Content-Type: application/json');
    echo json_encode($traslado);
  }
  public function acceptTraslado($var)
  {
    if (!$this->tienePermisoInventario('inv_editar')) {
      $this->denegarPermisoInventario();
      return;
    }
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
    $id = $_POST['id'];
    $dbOrigen = $_POST['dbOrigen'];
    $dbTraslado = $_POST['dbTraslado'];
    $codigos = $this->getCodesFromStringTraslado($_POST['codigos']);

    $traslado = product::acceptTraslado($id, $dbOrigen, $dbTraslado, $codigos);
    header('Content-Type: application/json');
    echo json_encode($traslado);
  }
  public function getCodesFromStringTraslado(string $codigos): array
  {
    $arrayCodes = explode(";", $codigos);
    return $arrayCodes;
  }
  public function devolucionTrasladoBtn($var)
  {
    if (!$this->tienePermisoInventario('inv_editar')) {
      $this->denegarPermisoInventario();
      return;
    }
    /**
     *  Estados
     * 1: Pendiente
     * 2: Cancelado
     * 3: devolucion
     * 4: entregado
     */

    /**
     *  Aceptado
     * 0: sin aceptar
     * 1: aceptadoTraslado
     * 2: AceptadoDevolucion
     */
    $id = $_POST['id'];
    $dbOrigen = $_POST['dbOrigen'];
    $dbTraslado = $_POST['dbTraslado'];
    $codigos = $this->getCodesFromStringTraslado($_POST['codigos']);

    $traslado = product::devolucionTrasladoBtn($id, $dbOrigen, $dbTraslado, $codigos);
    header('Content-Type: application/json');
    echo json_encode($traslado);
  }
  public function cancelarTraslado($var)
  {
    if (!$this->tienePermisoInventario('inv_editar')) {
      $this->denegarPermisoInventario();
      return;
    }
    $id = $_POST['id'];
    $dbOrigen = $_POST['dbOrigen'];
    $dbTraslado = $_POST['dbTraslado'];
    $codigos = $this->getCodesFromStringTraslado($_POST['codigos']);

    $traslado = product::cancelarTraslado($id, $dbOrigen, $dbTraslado, $codigos);

    if ($traslado['error'] == '00000') {
      admin::saveLog("Cancelar", "Inventario",  "Se cancelo el traslado: " . $traslado['data']['id'], json_encode($_POST), $_SESSION['id']);
    } else {
      admin::saveLog("Error", "Inventario",  "Error al cancelar el traslado: " . $traslado['data']['id'], json_encode($_POST), $_SESSION['id']);
    }
    header('Content-Type: application/json');
    echo json_encode($traslado);
  }
  public function addstock($var)
  {
    $icon = help::icon();
    $paginaInv = $this->paginaInventario(); $porPaginaInv = $this->porPaginaInventario(); $products = product::searchProduct('', $paginaInv, 1, $porPaginaInv);
    $data["products"] = $products['data'];
    $paginationInfo =  $products;
    unset($paginationInfo['data']);
    $data["paginationInfo"] = $paginationInfo;
    $data["paginacion"] = $this->datosPaginacionInventario($products, $paginaInv ?? 1, $porPaginaInv ?? 20);
    $data["porPagina"] = $porPaginaInv ?? 20;
    $data["icons"] =  $icon['icons'];
    //echo view::renderElement('inventario/productosTableStock', $data);
    echo view::renderElement('inventario/addstock', $data);
  }
  /**
   * Normaliza un monto escrito por el usuario.
   * Acepta "20900", "20,900.00" y "20.900,00" sin que el separador de miles
   * se interprete como decimal al convertir a DECIMAL en el procedimiento.
   */
  private function montoPrecio($valor)
  {
    $texto = trim((string) $valor);
    $texto = str_replace(array(' ', "\xc2\xa0"), '', $texto);
    $texto = preg_replace('/[^0-9.,-]/', '', $texto);
    if ($texto === '' || $texto === '-') {
      return 0.0;
    }
    $ultimaComa = strrpos($texto, ',');
    $ultimoPunto = strrpos($texto, '.');
    if ($ultimaComa !== false && $ultimoPunto !== false) {
      if ($ultimaComa > $ultimoPunto) {
        $texto = str_replace('.', '', $texto);
        $texto = str_replace(',', '.', $texto);
      } else {
        $texto = str_replace(',', '', $texto);
      }
    } elseif ($ultimaComa !== false) {
      $partes = explode(',', $texto);
      $texto = (count($partes) === 2 && strlen($partes[1]) === 2)
        ? $partes[0] . '.' . $partes[1]
        : str_replace(',', '', $texto);
    }
    return (float) $texto;
  }

  public function saveProductPrice($var)
  {
    try {
      $idProducto = (int) ($_POST['id'] ?? 0);
      if ($idProducto <= 0) {
        header('Content-Type: application/json');
        echo json_encode(array("error" => "ER002", "msg" => "Producto inválido"));
        return;
      }

      $data = array(
        ':id' => $idProducto,
        ':costo' => $this->montoPrecio($_POST['costo'] ?? 0),
        ':venta' => $this->montoPrecio($_POST['venta'] ?? 0),
        ':unitario' => $this->montoPrecio($_POST['unitario'] ?? 0),
        ':sugerido' => $this->montoPrecio($_POST['sugerido'] ?? 0)
      );

      $precioVentaNew = (float) $data[':venta'];

      $userPermisos = user::getRolUserAndPermisos($_SESSION['id']);
      $permisos = json_decode($userPermisos['data']['permisos'], true);
      $hasPermiso = is_array($permisos) && array_key_exists("modificar_precio", $permisos);

      $productoIsNew =  product::getProductColumnDataByID($idProducto, 'isNew, precio_venta')['data'];
      $esNuevo = (string) ($productoIsNew['isNew'] ?? '0') === '1';
      $precioActual = (float) ($productoIsNew['precio_venta'] ?? 0);
      $cambioPrecio = abs($precioVentaNew - $precioActual) > 0.005;

      // Un producto recién creado siempre admite ajuste de precio. Cambiar el
      // precio de uno ya existente requiere el permiso modificar_precio. Si el
      // precio no cambia, se permite guardar los demás datos de precio.
      $canSavePrices = $esNuevo || !$cambioPrecio || $hasPermiso;

      if ($canSavePrices) {
        $stock = product::saveProductPrice($data);
        $datos = json_encode($data);

        if ($stock['error'] == '00000') {
          admin::saveLog("Actualizar", "Inventario",  "Se actualizo los datos de precios del producto ID: " . $idProducto, $datos, $_SESSION['id']);
        } else {
          admin::saveLog("Error", "Inventario",  "Error al actualizar los datos de precios del producto ID: " . $idProducto, $datos, $_SESSION['id']);
        }

        header('Content-Type: application/json');
        echo json_encode($stock);
      } else {

        admin::saveLog("Error", "Inventario",  "Error al actualizar los datos de precios del producto ID: " . $idProducto, json_encode(array("error" => "ER001", "msg" => "No tiene permisos")), $_SESSION['id']);

        header('Content-Type: application/json');
        echo json_encode(array("error" => "ER001", "msg" => "No tiene permisos"));
      }
    } catch (\Throwable $th) {
      header('Content-Type: application/json');
      echo json_encode(array("error" => $th));
    }
  }

  public function updateStock($var)
  {
    if (!$this->tienePermisoInventario('stock_agregar')) {
      $this->denegarPermisoInventario();
      return;
    }
    $data = array(
      ':id' => (int) ($_POST['id'] ?? 0),
      ':stock' => (int) ($_POST['stock'] ?? 0),
    );
    $stock = product::updateStock($data);
    $datos = json_encode($data);
    if ($stock['error'] == '00000') {
      admin::saveLog("Actualizar", "Inventario",  "Se actualizo el Stock del producto ID: " . $_POST['id'], $datos, $_SESSION['id']);
    } else {
      admin::saveLog("Error", "Inventario",  "Error al actualizar el Stock del producto ID: " . $_POST['id'], $datos, $_SESSION['id']);
    }
    header('Content-Type: application/json');
    echo json_encode($stock);
  }
  public function updateMinStock($var)
  {
    if (!$this->tienePermisoInventario('stock_agregar')) {
      $this->denegarPermisoInventario();
      return;
    }
    $data = array(
      ':id' => (int) ($_POST['id'] ?? 0),
      ':MinStock' => (int) ($_POST['MinStock'] ?? 0),
    );
    $stock = product::updateMinStock($data);
    $datos = json_encode($data);
    if ($stock['error'] == '00000') {
      admin::saveLog("Actualizar", "Inventario",  "Se actualizo el Stock Minimo del producto ID: " . $_POST['id'], $datos, $_SESSION['id']);
    } else {
      admin::saveLog("Error", "Inventario",  "Error al actualizar el Stock Minimo del producto ID: " . $_POST['id'], $datos, $_SESSION['id']);
    }
    header('Content-Type: application/json');
    echo json_encode($stock);
  }
  public function refreshProductstock($var)
  {
    $toSearch = $_POST['toSearch'];
    $estado = $_POST['estado'];
    $icon = help::icon();
    $paginaInv = $this->paginaInventario(); $porPaginaInv = $this->porPaginaInventario(); $products = product::searchProduct($toSearch, $paginaInv, $estado, $porPaginaInv, $this->stockFilter());
    $data["products"] = $products['data'];
    $paginationInfo =  $products;
    unset($paginationInfo['data']);
    $data["paginationInfo"] = $paginationInfo;
    $data["paginacion"] = $this->datosPaginacionInventario($products, $paginaInv ?? 1, $porPaginaInv ?? 20);
    $data["porPagina"] = $porPaginaInv ?? 20;
    $data["icons"] =  $icon['icons'];
    echo view::renderElement('inventario/productosTableStock', $data);
  }
  public function generarCodigo($var)
  {
    try {
      $codigo = help::generarCodigo(7);
      header('Content-type: application/json');
      echo json_encode(array("codigo" => $codigo));
    } catch (\Throwable $th) {
      echo json_encode(array("error" => $th));
    }
  }
  public function producttable($var)
  {
    $estado = $_POST['estado'];
    $icon = help::icon();
    $categorias = product::getCategory();
    $tallas = product::getTallas();
    $paginaInv = $this->paginaInventario(); $porPaginaInv = $this->porPaginaInventario(); $products = product::searchProduct('', $paginaInv, $estado, $porPaginaInv, $this->stockFilter());
    $cat_precios = admin::getCategoriaPrecios();
    $descuentos = product::getDescuentos();
    $data["products"] = $products['data'];
    $paginationInfo =  $products;
    unset($paginationInfo['data']);
    $data["paginationInfo"] = $paginationInfo;
    $data["paginacion"] = $this->datosPaginacionInventario($products, $paginaInv ?? 1, $porPaginaInv ?? 20);
    $data["porPagina"] = $porPaginaInv ?? 20;
    $data["descuentos"] = $descuentos['data'];
    $data["cat_precios"] = $cat_precios['data'];
    $data["categorias"] = $categorias['data'];
    $data["tallas"] = $tallas['data'];
    $data["icons"] =  $icon['icons'];
    echo view::renderElement('inventario/productosTable', $data);
  }
  public function getProductById($var)
  {

    $products = product::getProductById($_POST['idproducto']);
    header('Content-Type: application/json');
    echo json_encode($products);
  }

  public function catalogoProducto()
  {
    if (!$this->tienePermisoInventario('inv_crear') && !$this->tienePermisoInventario('inv_editar')) {
      $this->denegarPermisoInventario();
      return;
    }
    $catalogo = product::catalogosProducto();
    $campo = (string) ($_POST['campo'] ?? 'marca');
    $campo = $campo === 'estilo' ? 'estilo' : 'marca';
    $q = mb_strtolower(trim((string) ($_POST['q'] ?? '')));
    $items = $catalogo[$campo === 'estilo' ? 'estilos' : 'marcas'] ?? array();
    if ($q !== '') {
      $items = array_values(array_filter($items, function ($valor) use ($q) {
        return mb_stripos($valor, $q) !== false;
      }));
      usort($items, function ($a, $b) use ($q) {
        $pa = mb_stripos($a, $q) === 0 ? 0 : 1;
        $pb = mb_stripos($b, $q) === 0 ? 0 : 1;
        return $pa === $pb ? strcasecmp($a, $b) : $pa - $pb;
      });
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('items' => array_slice($items, 0, 12)));
  }

  public function searchProduct($var)
  {
    $toSearch = $_POST['toSearch'];
    $estado = $_POST['estado'];
    $icon = help::icon();
    $paginaInv = $this->paginaInventario(); $porPaginaInv = $this->porPaginaInventario(); $products = product::searchProduct($toSearch, $paginaInv, (isset($estado) ? $estado : 1), $porPaginaInv, $this->stockFilter());
    $categorias = product::getCategory();
    $tallas = product::getTallas();
    $cat_precios = admin::getCategoriaPrecios();
    $descuentos = product::getDescuentos();
    $data["products"] = $products['data'];
    $paginationInfo =  $products;
    unset($paginationInfo['data']);
    $data["paginationInfo"] = $paginationInfo;
    $data["paginacion"] = $this->datosPaginacionInventario($products, $paginaInv ?? 1, $porPaginaInv ?? 20);
    $data["porPagina"] = $porPaginaInv ?? 20;
    $data["descuentos"] = $descuentos['data'];
    $data["cat_precios"] = $cat_precios['data'];
    $data["categorias"] = $categorias['data'];
    $data["tallas"] = $tallas['data'];
    $data["icons"] =  $icon['icons'];
    echo view::renderElement('inventario/productosTable', $data);
  }

  public function searchProductstock($var)
  {
    $toSearch = $_POST['toSearch'];
    $estado = $_POST['estado'];
    $icon = help::icon();
    $paginaInv = $this->paginaInventario(); $porPaginaInv = $this->porPaginaInventario(); $products = product::searchProduct($toSearch, $paginaInv, $estado, $porPaginaInv, $this->stockFilter());
    $paginationInfo =  $products;
    unset($paginationInfo['data']);
    $data["paginationInfo"] = $paginationInfo;
    $data["paginacion"] = $this->datosPaginacionInventario($products, $paginaInv ?? 1, $porPaginaInv ?? 20);
    $data["porPagina"] = $porPaginaInv ?? 20;
    $data["products"] = $products['data'];
    $data["icons"] =  $icon['icons'];
    echo view::renderElement('inventario/productosTableStock', $data);
  }

  public function addproduct()
  {
    if (!$this->tienePermisoInventario('inv_crear')) {
      $this->denegarPermisoInventario();
      return;
    }
    $dbs = explode(";", $_POST['dbs']);
    $combos = explode(";", $_POST['combos']);
    $sameCode = help::validarCodeAllDBs($_POST["codigoBarras"], $dbs);
    if (!$sameCode) {
      $datos = array(
        ":descripcion" => $_POST["descripcion"],
        ":descripcion_short" => $_POST["descripcion_short"],
        ":cabys" => trim((string) ($_POST["cabys"] ?? '')),
        ":marca" => $_POST["marca"],
        ":estilo" => $_POST["estilo"],
        ":categoria" => null,
        ":codigoBarras" =>  $_POST["codigoBarras"],
        ":talla" => null,
        ":iva_valor" => ((int) $_POST["iva_valor"] > 0 ? (int)$_POST["iva_valor"] : 0),
        ":iva" => (isset($_POST["iva"]) ? 1 : 0),
        ":idusuario" => (int) $_SESSION["id"],
        ":modificado_por" => (int) $_SESSION["id"],
        ":estado" => (isset($_POST["estado"]) ? 1 : 0),
        ":categoriaPrecio" => null,
        ":urls" => $_POST["urls"]
      );
      $urls = upload::uploads();
      $datos[":urls"] = implode(",", $urls['urls']);
      if ($datos[":cabys"] !== '') {
        $validCabys = (new \models\hacienda\HaciendaRepository())->consultarCabysHacienda($datos[":cabys"]);
        if (empty($validCabys['estado'])) {
          header('Content-Type: application/json');
          echo json_encode(array("error" => 1, "msg" => "CABYS inválido: " . ($validCabys['error'] ?? 'no existe'), "errorData" => array("errorMsg" => array(0, null, $validCabys['error'] ?? 'CABYS inválido'))));
          return;
        }
      }
      $addProduct = product::Addproduct($datos, $dbs, $combos);

      if ($addProduct['error'] == '00000') {
        product::invalidarCatalogosProducto();
        admin::saveLog("Agregar", "Inventario",  "Se agrego el producto: " . $_POST['descripcion'], json_encode($datos), $_SESSION['id']);
      } else {
        $productoError = 'error de base de datos';
        if (is_array($addProduct)) {
          $productoError = (string) (($addProduct['errorMsg'][2] ?? null) ?: ($addProduct['msg'] ?? null) ?: ($addProduct['error'] ?? $productoError));
        }
        admin::saveLog("Error", "Inventario",  "Error al agregar el producto: " . $_POST['descripcion'] . ': ' . $productoError, json_encode($datos), $_SESSION['id']);
      }

      header('Content-Type: application/json');
      echo json_encode($addProduct);
    } else {
      header('Content-Type: application/json');
      echo json_encode(array("error" => 2, "msg" => "Ya existe el codigo en una de las Tiendas seleccionadas, Genere uno nuevo por favor"));
    }
  }

  public function updateProduct($var)
  {
    if (!$this->tienePermisoInventario('inv_editar')) {
      $this->denegarPermisoInventario();
      return;
    }
    if (isset($_FILES['file']['name'][0]) && $_FILES['file']['name'][0] !== '') {
      $urlImg = upload::uploads();
      $urls = implode(",", $urlImg['urls']);
    } else {
      $urls = '';
    }
    $datos = array(
      ":descripcion" => $_POST["descripcion"],
      ":descripcion_short" => $_POST["descripcion_short"],
      ":cabys" => trim((string) ($_POST["cabys"] ?? '')),
      ":marca" => $_POST["marca"],
      ":estilo" => $_POST["estilo"],
      ":categoria" => (int) $_POST["categoria"],
      ":talla" => (int)$_POST["talla"],
      ":codigoBarras" => $_POST["codigoBarras"],
      ":iva_valor" => ((int) $_POST["iva_valor"] > 0 ? (int)$_POST["iva_valor"] : 0),
      ":iva" => (isset($_POST["iva"]) ? 1 : 0),
      ":modificado_por" => (int) $_SESSION["id"],
      ":urls" => $urls,
      ":idproducto" => (int) $_POST["idproducto"],
      ":categoriaPrecio" => $_POST["categoriaPrecio"],
      ":descuento" => $_POST["descuento"],
      ":idOferta" => $_POST["idOferta"],
      ":estado" => (isset($_POST["estado"]) ? 1 : 0),
    );

    if ($datos[":cabys"] !== '') {
      $validCabys = (new \models\hacienda\HaciendaRepository())->consultarCabysHacienda($datos[":cabys"]);
      if (empty($validCabys['estado'])) {
        header('Content-Type: application/json');
        echo json_encode(array("error" => 1, "msg" => "CABYS inválido: " . ($validCabys['error'] ?? 'no existe'), "errorData" => array("errorMsg" => array(0, null, $validCabys['error'] ?? 'CABYS inválido'))));
        return;
      }
    }
    $updateProduct = product::updateProduct($datos);
    $unlinkState = upload::removeImgAdd($_POST["urlsToDelete"]);
    $updateProduct['unlinkState'] = $unlinkState['data'];

    if ($updateProduct['error'] == '00000') {
      product::invalidarCatalogosProducto();
      admin::saveLog("Actualizar", "Inventario",  "Se actualizo el producto: " . $_POST['descripcion'], json_encode($datos), $_SESSION['id']);
    } else {
      admin::saveLog("Error", "Inventario",  "Error al actualizar el producto: " . $_POST['descripcion'], json_encode($datos), $_SESSION['id']);
    }

    header('Content-Type: application/json');
    echo json_encode($updateProduct);
  }
  /**
   * Herramienta heredada de cálculo de precio sugerido.
   * No se usa automáticamente al crear ni al guardar un producto; se
   * conserva para uso manual desde la herramienta avanzada de precios.
   */
  public function calcular_sugerido($var)
  {
    $id = $_POST['id'];
    $datos[':id'] = $id;
    $resultFactor = product::getFactorProductById($datos);
    $resultGastos = admin::getGastos();
    $gastos = $resultGastos['data'];
    $factor = $resultFactor['data']['factor'];
    $tipo_cambio = 600;
    $sugerido = 0;
    $costo_en_dolar = (float) $_POST['costo'];
    $unitario = (float) $_POST['unitario'];
    $total_gasto_admin = (float) $gastos['total'];
    // Se suman todos los ingresos
    $total_ingresos = (float)($gastos['efectivo'] + $gastos['tarjeta'] + $gastos['transferencia']);

    //Se calcula el porcentaje de gastos
    $result_porcent_gastos = (float)($total_gasto_admin / $total_ingresos);

    $costo_administrativo_unitario = (float)round(($unitario * $result_porcent_gastos), 2);

    //Calculamos el precio del flete x Kilo respecto al factor
    $p_fleteXkilo = ($factor * 7.0);
    $costo_en_dolar_mas_flete = ($costo_en_dolar + $p_fleteXkilo);
    $costo_en_colones = $costo_en_dolar_mas_flete * $tipo_cambio;
    $precio_sin_utilidad = $costo_en_colones + $costo_administrativo_unitario;
    $utilidad = round(($precio_sin_utilidad * 0.40), 2);
    $precio_sugerido = (float) ($precio_sin_utilidad + $utilidad);
    header('Content-Type: application/json');
    echo json_encode(array(
      "precio_sugerido" => $precio_sugerido,
    ));
  }
  public function indexEtiquetas()
  {
    $icon = help::icon();
    $data["icons"] =  $icon['icons'];
    echo view::renderElement('inventario/etiquetas', $data);
  }
  public function disableProduct()
  {
    if (!$this->tienePermisoInventario('inv_eliminar')) {
      $this->denegarPermisoInventario();
      return;
    }
    $result = product::disableProduct($_POST['id'], $_POST['estado']);

    if ($result['error'] == '00000') {
      admin::saveLog("Actualizar", "Inventario",  "Se actualizo el estado del producto ID: " . $_POST['id'], json_encode($_POST), $_SESSION['id']);
    } else {
      admin::saveLog("Error", "Inventario",  "Error al actualizar el estado del producto ID: " . $_POST['id'], json_encode($_POST), $_SESSION['id']);
    }

    header('Content-Type: application/json');
    echo json_encode($result);
  }
}


