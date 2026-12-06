<?php

namespace middleware;

use config\Permissions;

/**
 * Protección de URLs por módulo/rol.
 *
 * Las rutas de página y los endpoints AJAX pasan por esta capa. Además de
 * ocultar el menú, esto impide que un usuario llegue a una sección escribiendo
 * la URL o llamando directamente al endpoint.
 */
class permissionMiddleware
{
    public function section($request = '')
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = '/' . trim((string) $path, '/');
        if ($path === '//') $path = '/';

        // Rutas que no dependen de un módulo o que manejan su permiso en el
        // controlador (login, recuperación, wiki general, etc.).
        $libres = array(
            '/', '/validateauth', '/logout', '/setPassword', '/verIdentificador',
            '/get/permisos', '/dashboard', '/wiki', '/ubicaciones',
            '/change-password',
        );
        foreach ($libres as $libre) {
            if ($libre === '/') {
                if ($path === '/') return $this->ok();
                continue;
            }
            if ($path === $libre || strpos($path, rtrim($libre, '/') . '/') === 0) {
                return $this->ok();
            }
        }

        $requeridos = $this->permisosParaRuta($path);
        if ($requeridos === null) {
            // Ruta desconocida: el router responderá 404. No se bloquea aquí.
            return $this->ok();
        }

        $permitido = $requeridos === 'admin'
            ? Permissions::isAdmin()
            : Permissions::any((array) $requeridos);

        if ($permitido) return $this->ok();

        $esAjax = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

        http_response_code(403);
        if ($esAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array(
                'error' => 'PERMISO',
                'msg' => 'No tenés permiso para acceder a esta sección.',
            ), JSON_UNESCAPED_UNICODE);
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Sin permiso</title>'
                . '<style>body{font-family:Arial,sans-serif;background:#f4f8fb;color:#17364b;display:grid;place-items:center;height:100vh;margin:0}'
                . '.box{max-width:480px;background:#fff;border:1px solid #dce8ef;border-radius:14px;padding:28px;box-shadow:0 12px 30px rgba(10,45,65,.08)}'
                . 'h1{font-size:1.3rem;margin:0 0 .5rem}p{color:#647d8d;line-height:1.5;margin:0 0 1rem}'
                . 'a{display:inline-block;background:#137aa8;color:#fff;text-decoration:none;padding:.6rem .9rem;border-radius:8px;font-weight:700}</style></head><body>'
                . '<div class="box"><h1>Sin permiso</h1><p>Tu rol no tiene acceso a esta sección.</p><a href="/dashboard">Volver al inicio</a></div></body></html>';
        }
        exit;
    }

    private function ok()
    {
        return array('return' => true, 'send_json_error' => false, 'send_msg' => false, 'msg' => '');
    }

    /**
     * Devuelve 'admin', una lista de permisos alternativos o null si la ruta
     * no pertenece a un módulo restringido.
     */
    private function permisosParaRuta($path)
    {
        // Administración
        if (strpos($path, '/admin/descuentos/lote') === 0) return array('descuento_lote_modulo');
        if (strpos($path, '/admin/descuentos') === 0) return array('descuento_modulo');
        if (strpos($path, '/admin/categoriaprecios') === 0) return array('catpre_modulo');
        if (strpos($path, '/admin/categoriastallas') === 0) return array('cattalla_modulo');
        if (strpos($path, '/admin/ofertas') === 0) return array('ofertas_modulo');
        if (strpos($path, '/admin/gastos') === 0) return array('gastos_modulo');
        if (strpos($path, '/admin/general') === 0) return array('general_modulo');
        if (strpos($path, '/admin/configuracion') === 0) return 'admin';
        if (strpos($path, '/admin') === 0) return 'admin';

        // Facturación
        if (strpos($path, '/facturacion/pendientes') === 0) return array('fac_pend_modulo', 'fac_modulo');
        if (strpos($path, '/facturacion/reprint') === 0 || strpos($path, '/facturacion/reprintFact') === 0 || strpos($path, '/facturacion/lastFactRePrint') === 0) return array('reprint_modulo');
        if (strpos($path, '/facturacion/cajas') === 0) return array('caja_modulo');
        if (strpos($path, '/facturacion/historial/apartados') === 0) return array('Apartados_modulo');
        if (strpos($path, '/facturacion/historial/diario') === 0) return array('historial_diario_modulo');
        if (strpos($path, '/facturacion/apartados') === 0) return array('Apartados_modulo', 'fac_modulo');
        if (strpos($path, '/facturacion') === 0) return array('fac_modulo');

        // Inventario
        if (strpos($path, '/inventario/addstock') === 0 || strpos($path, '/inventario/saveProductPrice') === 0
            || strpos($path, '/inventario/updateStock') === 0 || strpos($path, '/inventario/updateMinStock') === 0
            || strpos($path, '/inventario/calcular') === 0 || strpos($path, '/inventario/refreshProductstock') === 0) {
            return array('stock_modulo', 'inv_modulo');
        }
        if (strpos($path, '/inventario/impresion') === 0) return array('impr_modulo');
        if (strpos($path, '/inventario/compras') === 0) return array('compras_modulo', 'inv_modulo');
        if (strpos($path, '/inventario') === 0) return array('inv_modulo', 'stock_modulo', 'compras_modulo', 'impr_modulo');

        if (strpos($path, '/clientes') === 0) return array('clientes_modulo');
        if (strpos($path, '/usuarios') === 0) return array('usuarios_modulo');
        if (strpos($path, '/roles') === 0) return array('rol_modulo');
        if (strpos($path, '/historial') === 0) return array('historial_modulo');
        if (strpos($path, '/reportes') === 0) return array('reportes_modulo');
        if (strpos($path, '/notas') === 0) return array('notas_modulo', 'fac_modulo', 'reportes_modulo');
        if (strpos($path, '/sucursal') === 0) return 'admin';
        if (strpos($path, '/makeBackupDB') === 0 || strpos($path, '/funcion/') === 0) return 'admin';
        if (strpos($path, '/updateTotalFacturadoCajas') === 0) return array('caja_modulo', 'fac_modulo');

        return null;
    }
}
