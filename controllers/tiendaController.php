<?php

namespace controllers;

use config\view;
use models\tiendaModel;

/**
 * API del catalogo para el contenedor del front.
 *
 * El front (la tienda) no lee la base de datos: pide el catalogo por API y
 * lo guarda en su cache. El backend avisa cuando el catalogo cambia para
 * que el front invalide la cache al instante.
 */
class tiendaController extends view
{
    /**
     * Devuelve el catalogo en JSON.
     *
     * La respuesta lleva un ETag con la version del catalogo: el front lo
     * reenvia en If-None-Match y recibe un 304 si no cambio nada.
     */
    public function catalogoApi()
    {
        $catalogo = array(
            'productos' => tiendaModel::productos(),
            'configuracion' => tiendaModel::configuracion(),
        );
        $cuerpo = json_encode($catalogo, JSON_UNESCAPED_UNICODE);
        $etag = '"' . md5((string) $cuerpo) . '"';

        // La cabecera If-None-Match llega en el servidor con el prefijo
        // HTTP_. Es la forma estandar de leerla y no depende de como el
        // modulo mod_headers decida entregarla.
        $pedido = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache');
        header('ETag: ' . $etag);
        if ($pedido !== '' && hash_equals($etag, $pedido)) {
            http_response_code(304);
            return;
        }
        echo $cuerpo;
    }

    /**
     * Guarda el catalogo de la tienda y avisa al front para que invalide
     * su cache. Es el punto de entrada para actualizar productos o mensajes.
     */
    public function guardarCatalogo()
    {
        $admin = stripos((string) ($_SESSION['rolname'] ?? ''), 'ADMIN') !== false
            || !empty($_SESSION['permisos']['inventario_editar']);
        if (!$admin) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'No tenés permiso para modificar el catalogo.'));
            return;
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($entrada) || !isset($entrada['productos']) || !is_array($entrada['productos'])) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'El catalogo enviado no es valido.'));
            return;
        }

        $catalogo = array(
            'productos' => $entrada['productos'],
            'configuracion' => isset($entrada['configuracion']) && is_array($entrada['configuracion'])
                ? $entrada['configuracion']
                : array(),
            'articulos' => isset($entrada['articulos']) && is_array($entrada['articulos'])
                ? $entrada['articulos']
                : array(),
        );

        if (!tiendaModel::guardarCatalogo($catalogo)) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'No se pudo guardar el catalogo.'));
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'msg' => 'Catalogo guardado.'));
    }

    /**
     * Invalida la cache del front cuando el catalogo cambio.
     *
     * La llamada la hace el propio backend, asi que se authenticate con el
     * token compartido entre los dos contenedores.
     */
    public function invalidarCache()
    {
        $esperado = (string) (getenv('TIENDA_CACHE_TOKEN') ?: '');
        $recibido = (string) ($_SERVER['HTTP_X_TIENDA_TOKEN'] ?? $_POST['token'] ?? '');
        if ($esperado === '' || !hash_equals($esperado, $recibido)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'Token de invalidacion invalido.'));
            return;
        }

        $destino = (string) (getenv('TIENDA_FRONT_URL') ?: 'http://127.0.0.1:83');
        $url = rtrim($destino, '/') . '/cache/invalidar';
        $contexto = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'timeout' => 5,
                'header' => 'X-Tienda-Token: ' . $esperado,
                'content' => '',
                'ignore_errors' => true,
            ),
        ));
        @file_get_contents($url, false, $contexto);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'msg' => 'Cache del front invalidada.'));
    }
}
