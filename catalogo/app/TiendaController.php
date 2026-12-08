<?php

namespace app;

/**
 * Controlador del catalogo.
 *
 * Devuelve el HTML ya renderizado: el servidor entrega la coleccion
 * completa y el navegador solo agrega la interactividad.
 */
class TiendaController
{
    /**
     * Catalogo principal.
     */
    public function catalogo(): string
    {
        return $this->render('index.php', array(
            'productos' => TiendaModel::productos(),
            'categorias' => TiendaModel::categorias(),
            'configuracion' => TiendaModel::configuracion(),
        ));
    }

    /**
     * Blog de la tienda.
     */
    public function blog(): string
    {
        return $this->render('blog.php', array(
            'articulos' => TiendaModel::articulos(),
            'configuracion' => TiendaModel::configuracion(),
        ));
    }

    /**
     * Renderiza una vista del catalogo.
     *
     * @param string $vista      Archivo de la vista.
     * @param array  $variables  Variables para la vista.
     * @return string
     */
    private function render(string $vista, array $variables): string
    {
        extract($variables, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../views/' . $vista;
        return (string) ob_get_clean();
    }
}
