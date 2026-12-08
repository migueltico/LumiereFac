<?php
/**
 * Punto de entrada del catalogo.
 *
 * El catalogo corre en su propio contenedor: un Apache con PHP y nada mas.
 * No usa el framework del sistema de facturacion, asi que el catalogo se
 * despliega, revierte y falla por separado sin tocar el sistema.
 */

declare(strict_types=1);

// La tienda siempre habla en espanol de Costa Rica, igual que el sistema.
date_default_timezone_set('America/Costa_Rica');

require __DIR__ . '/app/TiendaCache.php';
require __DIR__ . '/app/TiendaModel.php';
require __DIR__ . '/app/TiendaController.php';

/**
 * Resuelve la ruta pedida y devuelve la vista a mostrar.
 *
 * @param string $ruta Ruta de la peticion.
 * @return array
 */
function tiendaResolverRuta(string $ruta): array
{
    $ruta = '/' . trim((string) $ruta, '/');
    if ($ruta === '/') {
        return array('accion' => 'catalogo', 'vista' => 'index.php');
    }
    if ($ruta === '/tienda') {
        return array('accion' => 'catalogo', 'vista' => 'index.php');
    }
    if ($ruta === '/tienda/blog' || $ruta === '/blog') {
        return array('accion' => 'blog', 'vista' => 'blog.php');
    }
    return array('accion' => 'no-encontrado', 'vista' => '');
}

// El backend avisa por aqui cuando el catalogo cambio.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/cache/invalidar') {
    $esperado = (string) (getenv('TIENDA_CACHE_TOKEN') ?: '');
    $recibido = (string) ($_SERVER['HTTP_X_TIENDA_TOKEN'] ?? '');
    if ($esperado !== '' && hash_equals($esperado, $recibido)) {
        \app\TiendaCache::invalidar();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'msg' => 'Cache invalidada.'));
    } else {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => true, 'msg' => 'Token invalido.'));
    }
    exit;
}

$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$ruta = $ruta === null ? '/' : $ruta;
$destino = tiendaResolverRuta($ruta);

if ($destino['accion'] === 'no-encontrado') {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>lumiere — Pagina no encontrada</title>'
        . '<link rel="stylesheet" href="/css/tienda.css"></head><body>'
        . '<main class="empty-state" style="min-height:60vh;display:grid;place-content:center;text-align:center">'
        . '<h1>Pagina no encontrada</h1><p>La pagina que busca no existe.</p>'
        . '<a class="button" href="/">Volver al catalogo</a></main></body></html>';
    exit;
}

$controlador = new \app\TiendaController();
if ($destino['accion'] === 'blog') {
    echo $controlador->blog();
} else {
    echo $controlador->catalogo();
}
