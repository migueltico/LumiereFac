<?php

namespace config;

class view
{
    /**
     * Prepara las variables que verá la vista. No permite que el GET/POST
     * sobrescriba variables internas del render (por ejemplo template_url)
     * y no extrae claves reservadas.
     */
    private static function variablesDeVista(?array $parameters = null): array
    {
        $parameters = is_array($parameters) ? $parameters : array();
        $reservadas = array('template_url', 'get', 'post', 'parameters', 'variables', 'this', 'view_name');
        $variables = array();

        foreach ($parameters as $property => $value) {
            if (in_array($property, $reservadas, true)) {
                continue;
            }
            $variables[$property] = $value;
        }

        foreach (array('get', 'post') as $fuente) {
            if (empty($parameters[$fuente]) || !is_array($parameters[$fuente])) {
                continue;
            }
            foreach ($parameters[$fuente] as $property => $value) {
                if (in_array($property, $reservadas, true)) {
                    continue;
                }
                $variables[$property] = $value;
            }
        }

        // Algunas vistas legacy usan directamente $get y $post.
        $variables['get'] = is_array($parameters['get'] ?? null) ? $parameters['get'] : array();
        $variables['post'] = is_array($parameters['post'] ?? null) ? $parameters['post'] : array();
        return $variables;
    }

    /**
     * Resuelve una vista y bloquea cualquier intento de salir de views/.
     */
    private static function resolveView(string $base, string $template, string $extension = '.php'): string
    {
        $template = trim(str_replace('\\', '/', $template));
        if ($template === '' || strpos($template, '..') !== false || !preg_match('/^[A-Za-z0-9_\/-]+$/', $template)) {
            throw new \RuntimeException('Vista inválida.');
        }

        $viewsRoot = realpath(__DIR__ . '/../views');
        if ($viewsRoot === false) {
            throw new \RuntimeException('No se encontró el directorio de vistas.');
        }
        $baseDir = $base === '' ? $viewsRoot : realpath($viewsRoot . '/' . $base);
        if ($baseDir === false) {
            throw new \RuntimeException('No se encontró el directorio de vistas.');
        }

        $file = realpath($baseDir . '/' . $template . $extension);
        if ($file === false || strpos($file, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
            throw new \RuntimeException('Vista no encontrada.');
        }
        return $file;
    }

    /**
     * Renderiza el HTML Final, se le puede pasar como segundo parametro un
     * Array Asociativo y convertira el Key del primer nivel como nombre de la variable a utilizar en el HTML
     * @param String $template_url
     * @param mixed array $parameters
     * @return void
     */
    public static function render(String $template_url, ?array $parameters = null)
    {
        extract(self::variablesDeVista($parameters), EXTR_SKIP);
        require_once self::resolveView('', $template_url);
    }

    public static function renderError(String $template_url, ?array $parameters = null)
    {
        extract(self::variablesDeVista($parameters), EXTR_SKIP);
        require_once self::resolveView('errors', $template_url);
    }

    public static function renderElement(String $template_url, ?array $parameters = null)
    {
        extract(self::variablesDeVista($parameters), EXTR_SKIP);
        require_once self::resolveView('elements', $template_url);
    }

    public static function renderElementReturn(String $template_url, ?array $parameters = null)
    {
        extract(self::variablesDeVista($parameters), EXTR_SKIP);
        ob_start();
        require self::resolveView('elements', $template_url);
        return ob_get_clean();
    }

    public static function renderT(String $template_url, array $block, array $parameters)
    {
        extract(self::variablesDeVista($parameters), EXTR_SKIP);
        $block = $block;
        include(self::resolveView('template', $template_url, '.tpl.php'));
    }

    public static function block($name)
    {
        return BLOCKS . $name . ".php";
    }

    public static function modal($name)
    {
        return MODALS . $name . ".php";
    }

    public static function contents($name)
    {
        return CONTENTS . $name . ".php";
    }

    public static function element($name)
    {
        return ELEMENTS . $name . ".php";
    }
}
