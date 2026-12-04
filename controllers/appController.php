<?php

namespace controllers;

use config\view;
use config\helper as help;

/**
 * App SPA · shell y API de arranque
 * ------------------------------------------------------------------
 * El PHP deja de renderizar secciones: sirve un HTML mínimo y datos JSON.
 * Las secciones viven en componentes .lumi y navegan con el router de Lumi.
 */
class appController
{
    /** HTML del shell (SPA). */
    public function shell()
    {
        if (!isset($_SESSION['id'])) {
            help::redirect('/');
            return;
        }

        $data = array(
            'usuario' => $_SESSION['usuario'] ?? '',
            'nombre' => $_SESSION['nombre'] ?? '',
            'db' => $_SESSION['db'] ?? '',
            'rolname' => $_SESSION['rolname'] ?? '',
        );

        view::render('app/index', $data);
    }

    /** GET /api/sesion */
    public function sesion()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        if (!isset($_SESSION['id'])) {
            http_response_code(401);
            echo json_encode(array('autenticado' => false));
            return;
        }

        echo json_encode(array(
            'autenticado' => true,
            'id' => $_SESSION['id'],
            'usuario' => $_SESSION['usuario'] ?? '',
            'nombre' => $_SESSION['nombre'] ?? '',
            'db' => $_SESSION['db'] ?? '',
            'rolname' => $_SESSION['rolname'] ?? '',
            'idrol' => $_SESSION['idrol'] ?? 0,
            'permisos' => array_keys($_SESSION['permisos'] ?? array()),
        ), JSON_UNESCAPED_UNICODE);
    }

    /** GET /api/menu */
    public function menu()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        if (!isset($_SESSION['id'])) {
            http_response_code(401);
            echo json_encode(array('error' => 'no-autenticado'));
            return;
        }

        echo json_encode(self::construirMenu(), JSON_UNESCAPED_UNICODE);
    }

    /**
     * Menú del shell. `disponible` indica si la sección ya vive en un
     * componente .lumi; las demás muestran "en migración" y no navegan.
     */
    private static function construirMenu()
    {
        $permisos = $_SESSION['permisos'] ?? array();
        $icons = help::icon();
        $icons = $icons['icons'];
        $rol = (int) ($_SESSION['idrol'] ?? 0);
        $rolname = strtoupper((string) ($_SESSION['rolname'] ?? ''));
        // El administrador conserva acceso al grupo Admin aunque la sesión
        // tenga una lista de permisos incompleta o desactualizada.
        $esAdmin = $rol === 1 || strpos($rolname, 'ADMIN') !== false;

        $tiene = function ($clave) use ($permisos, $esAdmin) {
            return $esAdmin || array_key_exists($clave, $permisos);
        };

        $grupos = array(
            array(
                'id' => 'dashboard',
                'titulo' => 'Dashboard',
                'icono' => $icons['dashboard'],
                'items' => array(
                    array('titulo' => 'General', 'ruta' => '/app/dashboard', 'disponible' => true),
                ),
            ),
            array(
                'id' => 'clientes',
                'titulo' => 'Clientes',
                'icono' => $icons['clients'],
                'items' => $tiene('clientes_modulo') ? array(
                    array('titulo' => 'Lista de Clientes', 'ruta' => '/app/clientes', 'disponible' => true),
                ) : array(),
            ),
            array(
                'id' => 'inventario',
                'titulo' => 'Inventario',
                'icono' => $icons['box'],
                'items' => array_filter(array(
                    $tiene('inv_modulo') ? array('titulo' => 'Lista de Productos', 'ruta' => '/app/productos', 'disponible' => true) : null,
                    $tiene('stock_modulo') ? array('titulo' => 'Stock y Precios', 'ruta' => '/app/inventario/stock', 'disponible' => true) : null,
                    $tiene('impr_modulo') ? array('titulo' => 'Impresión de etiquetas', 'ruta' => '/app/inventario/etiquetas', 'disponible' => true) : null,
                )),
            ),
            array(
                'id' => 'facturacion',
                'titulo' => 'Facturación',
                'icono' => $icons['calc'],
                'items' => array_filter(array(
                    $tiene('fac_modulo') ? array('titulo' => 'Facturar', 'ruta' => '/app/facturacion/facturar', 'disponible' => true) : null,
                    $tiene('caja_modulo') ? array('titulo' => 'Cajas', 'ruta' => '/app/facturacion/cajas', 'disponible' => true) : null,
                    $tiene('fac_pend_modulo') ? array('titulo' => 'Facturas Pendientes', 'ruta' => '/app/facturacion/pendientes', 'disponible' => true) : null,
                    $tiene('historial_diario_modulo') ? array('titulo' => 'Historial de Facturas', 'ruta' => '/app/facturacion/historial', 'disponible' => true) : null,
                    $tiene('Apartados_modulo') ? array('titulo' => 'Apartados', 'ruta' => '/app/facturacion/apartados', 'disponible' => true) : null,
                    $tiene('reprint_modulo') ? array('titulo' => 'Reimpresión de facturas', 'ruta' => '/app/facturacion/reprint', 'disponible' => true) : null,
                    $tiene('reportes_modulo') ? array('titulo' => 'Reportes', 'ruta' => '/app/reportes', 'disponible' => true) : null,
                )),
            ),
            array(
                'id' => 'admin',
                'titulo' => 'Admin',
                'icono' => $icons['gear'],
                'items' => array_filter(array(
                    $tiene('general_modulo') ? array('titulo' => 'General', 'ruta' => '/app/admin/general', 'disponible' => true) : null,
                    $tiene('gastos_modulo') ? array('titulo' => 'Gastos', 'ruta' => '/app/admin/gastos', 'disponible' => true) : null,
                    $tiene('catpre_modulo') ? array('titulo' => 'Categorías de precios', 'ruta' => '/app/admin/categorias-precios', 'disponible' => true) : null,
                    $tiene('cattalla_modulo') ? array('titulo' => 'Categorías y Tallas', 'ruta' => '/app/admin/categorias-tallas', 'disponible' => true) : null,
                    $tiene('descuento_modulo') ? array('titulo' => 'Descuentos', 'ruta' => '/app/admin/descuentos', 'disponible' => true) : null,
                    $tiene('descuento_lote_modulo') ? array('titulo' => 'Descuentos por Lote', 'ruta' => '/app/admin/descuentos-lote', 'disponible' => true) : null,
                    $tiene('ofertas_modulo') ? array('titulo' => 'Ofertas', 'ruta' => '/app/admin/ofertas', 'disponible' => true) : null,
                )),
            ),
            array(
                'id' => 'usuarios',
                'titulo' => 'Usuarios',
                'icono' => $icons['users'],
                'items' => $tiene('usuarios_modulo') ? array(
                    array('titulo' => 'Lista de Usuarios', 'ruta' => '/app/usuarios', 'disponible' => true),
                ) : array(),
            ),
            array(
                'id' => 'permisos',
                'titulo' => 'Permisos',
                'icono' => $icons['lock'],
                'items' => ($tiene('rol_modulo') || $rol === 1) ? array(
                    array('titulo' => 'Permisos por Rol', 'ruta' => '/app/roles', 'disponible' => true),
                ) : array(),
            ),
            array(
                'id' => 'historial',
                'titulo' => 'Historial',
                'icono' => $icons['history'],
                'items' => $tiene('historial_modulo') ? array(
                    array('titulo' => 'Historial', 'ruta' => '/app/historial', 'disponible' => true),
                ) : array(),
            ),
        );

        return array_values(array_filter($grupos, function ($grupo) {
            return count($grupo['items']) > 0;
        }));
    }
}















