<?php

namespace models;

/**
 * Catalogo de la tienda.
 *
 * El catalogo vive en un archivo JSON dentro del backend y se expone por
 * API para que el contenedor del front (la tienda) lo sirva con su cache.
 *
 * A diferencia del catalogo del inventario, este es de solo lectura para
 * el navegador: nadie lo modifica desde la tienda.
 */
class tiendaModel
{
    /**
     * Archivo con el catalogo de la tienda.
     *
     * @return string
     */
    public static function rutaArchivo()
    {
        $base = dirname(__DIR__);
        $carpeta = $base . '/storage/tienda';
        if (!is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }
        return $carpeta . '/catalogo.json';
    }

    /**
     * Lee el catalogo completo.
     *
     * @return array
     */
    public static function leerCatalogo(): array
    {
        $ruta = self::rutaArchivo();
        if (!is_file($ruta)) {
            $respaldo = dirname(__DIR__) . '/data/tienda/catalogo.json';
            if (is_file($respaldo)) {
                @copy($respaldo, $ruta);
            }
        }
        $contenido = is_file($ruta) ? (string) file_get_contents($ruta) : '';
        $datos = $contenido !== '' ? json_decode($contenido, true) : null;
        if (!is_array($datos)) {
            $datos = array('productos' => array(), 'configuracion' => array());
        }
        return $datos;
    }

    /**
     * Guarda el catalogo y avisa al front para que invalide su cache.
     *
     * @param array $catalogo Catalogo completo.
     * @return bool
     */
    public static function guardarCatalogo(array $catalogo): bool
    {
        $ruta = self::rutaArchivo();
        if (!is_dir(dirname($ruta))) {
            @mkdir(dirname($ruta), 0775, true);
        }
        $ok = @file_put_contents($ruta, json_encode($catalogo, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        if ($ok !== false) {
            self::avisarInvalidacion();
        }
        return $ok !== false;
    }

    /**
     * Le dice al front que su cache ya no sirve.
     */
    private static function avisarInvalidacion(): void
    {
        $token = (string) (getenv('TIENDA_CACHE_TOKEN') ?: '');
        if ($token === '') {
            return;
        }
        $destino = (string) (getenv('TIENDA_FRONT_URL') ?: 'http://127.0.0.1:83');
        $url = rtrim($destino, '/') . '/cache/invalidar';
        $contexto = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'timeout' => 5,
                'header' => 'X-Tienda-Token: ' . $token,
                'content' => '',
                'ignore_errors' => true,
            ),
        ));
        @file_get_contents($url, false, $contexto);
    }

    /**
     * Devuelve los productos del catalogo.
     *
     * @return array
     */
    public static function productos()
    {
        $datos = self::leerCatalogo();
        $salida = array();
        foreach ((array) ($datos['productos'] ?? array()) as $producto) {
            if (!isset($producto['id'])) {
                continue;
            }
            $salida[] = array(
                'id' => (string) $producto['id'],
                'name' => (string) ($producto['name'] ?? ''),
                'category' => (string) ($producto['category'] ?? ''),
                'price' => (float) ($producto['price'] ?? 0),
                'image' => '/img/' . ltrim((string) ($producto['image'] ?? ''), '/'),
                'width' => (int) ($producto['width'] ?? 900),
                'height' => (int) ($producto['height'] ?? 1350),
                'sizes' => array_values((array) ($producto['sizes'] ?? array())),
                'description' => (string) ($producto['description'] ?? ''),
            );
            if (!empty($producto['promotion']['enabled'])) {
                $salida[count($salida) - 1]['promotion'] = array(
                    'enabled' => true,
                    'percent' => (int) $producto['promotion']['percent'],
                );
            }
        }
        return $salida;
    }

    /**
     * Devuelve las categorias disponibles en el catalogo.
     *
     * @return array
     */
    public static function categorias()
    {
        $datos = self::leerCatalogo();
        $categorias = array();
        foreach ((array) ($datos['productos'] ?? array()) as $producto) {
            $categoria = (string) ($producto['category'] ?? '');
            if ($categoria !== '' && !in_array($categoria, $categorias, true)) {
                $categorias[] = $categoria;
            }
        }
        sort($categorias);
        return $categorias;
    }

    /**
     * Devuelve los bloques opcionales con su configuracion.
     *
     * @return array
     */
    public static function configuracion()
    {
        $datos = self::leerCatalogo();
        $configuracion = (array) ($datos['configuracion'] ?? array());
        return array(
            'globalDiscount' => array(
                'enabled' => !empty($configuracion['globalDiscount']['enabled']),
                'percent' => (int) ($configuracion['globalDiscount']['percent'] ?? 0),
            ),
            'brandCollection' => array(
                'enabled' => !empty($configuracion['brandCollection']['enabled']),
                'productIds' => array_values((array) ($configuracion['brandCollection']['productIds'] ?? array())),
            ),
            'campaignBanner' => array(
                'enabled' => !empty($configuracion['campaignBanner']['enabled']),
            ),
        );
    }

    /**
     * Articulos del blog.
     *
     * @return array
     */
    public static function articulos()
    {
        $datos = self::leerCatalogo();
        $salida = array();
        foreach ((array) ($datos['articulos'] ?? array()) as $articulo) {
            $salida[] = array(
                'slug' => (string) ($articulo['slug'] ?? ''),
                'title' => (string) ($articulo['title'] ?? ''),
                'extracto' => (string) ($articulo['extracto'] ?? ''),
                'imagen' => (string) ($articulo['imagen'] ?? ''),
                'categoria' => (string) ($articulo['categoria'] ?? ''),
                'fecha' => (string) ($articulo['fecha'] ?? ''),
            );
        }
        return $salida;
    }
}
