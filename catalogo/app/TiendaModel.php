<?php

namespace app;

/**
 * Catalogo de la tienda.
 *
 * Los datos viven en un archivo JSON. Para un catalogo de esta escala es
 * suficiente y evita depender de SQLite, que en PHP 7.4 obliga a compilar
 * la extension contra un Debian que ya no publica el paquete.
 *
 * Si se monta un volumen con storage/catalogo.json, ese archivo manda:
 * allows editar el catalogo sin reconstruir la imagen.
 */
class TiendaModel
{
    /**
     * Lee el catalogo. La fuente es el cache del front, que a su vez lo
     * revalida contra el backend.
     *
     * @return array
     */
    private static function datos()
    {
        $datos = \app\TiendaCache::catalogo();
        if (!is_array($datos)) {
            $datos = array('productos' => array(), 'configuracion' => array());
        }
        return $datos;
    }

    /**
     * Devuelve los productos del catalogo listos para el JSON del cliente.
     *
     * @return array
     */
    public static function productos()
    {
        $datos = self::datos();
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
                // El backend entrega /img/x.jpg: se antepone el prefijo
                // /tienda para que lo sirva el contenedor de la tienda.
                'image' => '/tienda' . (string) ($producto['image'] ?? ''),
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
        $datos = self::datos();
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
        $datos = self::datos();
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
        $datos = self::datos();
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
