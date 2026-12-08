<?php

namespace app;

/**
 * Cache del catalogo en el contenedor del front.
 *
 * El front no consulta al backend en cada pedido: guarda la respuesta del
 * catalogo en disco y la sirve desde ahi. La cache se revalida con una
 * peticion condicional, de modo que solo baja el catalogo cuando el
 * backend cambio de verdad.
 *
 * Reglas:
 *  - El catalogo se considera fresco durante TTL horas (24 por defecto).
 *  - Pasado el TTL se hace un GET condicional con el ETag guardado: si el
 *    backend responde 304, solo se renueva la vigencia y no se baja nada.
 *  - Una invalidacion forzada desde el backend borra la cache al instante.
 */
class TiendaCache
{
    /** Horas que el catalogo se considera fresco. */
    const TTL_HORAS = 24;

    /** @var array|null Datos del catalogo ya leidos. */
    private static $datos = null;

    /**
     * URL del backend que entrega el catalogo.
     *
     * @return string
     */
    public static function urlBackend(): string
    {
        $entorno = getenv('TIENDA_BACKEND_URL');
        if (!empty($entorno)) {
            return rtrim((string) $entorno, '/') . '/api/tienda/catalogo';
        }
        return 'http://lumiere_alajuela/api/tienda/catalogo';
    }

    /**
     * URL que el backend usa para avisar que el catalogo cambio.
     *
     * @return string
     */
    public static function urlInvalidacion(): string
    {
        $entorno = getenv('TIENDA_BACKEND_URL');
        if (!empty($entorno)) {
            return rtrim((string) $entorno, '/') . '/api/tienda/invalido';
        }
        return 'http://lumiere_alajuela/api/tienda/invalido';
    }

    /**
     * Ruta del archivo de cache.
     *
     * @return string
     */
    public static function rutaCache(): string
    {
        $base = dirname(__DIR__);
        $carpeta = $base . '/storage';
        if (!is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }
        return $carpeta . '/catalogo.cache.json';
    }

    /**
     * Lee la cache en disco.
     *
     * @return array|null
     */
    private static function leerCache()
    {
        $ruta = self::rutaCache();
        if (!is_file($ruta)) {
            return null;
        }
        $contenido = file_get_contents($ruta);
        if ($contenido === false || $contenido === '') {
            return null;
        }
        $datos = json_decode($contenido, true);
        return is_array($datos) ? $datos : null;
    }

    /**
     * Guarda la cache en disco.
     *
     * @param array  $datos Catalogo recibido del backend.
     * @param string $etag  Identificador de version.
     */
    private static function guardarCache(array $datos, string $etag): void
    {
        $registro = array(
            'etag' => $etag,
            'guardado' => time(),
            'catalogo' => $datos,
        );
        @file_put_contents(self::rutaCache(), json_encode($registro, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Borra la cache. Lo llama el backend cuando el catalogo cambia.
     */
    public static function invalidar(): void
    {
        $ruta = self::rutaCache();
        if (is_file($ruta)) {
            @unlink($ruta);
        }
        self::$datos = null;
    }

    /**
     * Pide el catalogo al backend con una peticion condicional.
     *
     * @param string|null $etag ETag conocido.
     * @return array|null Catalogo nuevo, o null si no cambio.
     */
    private static function pedirBackend(?string $etag)
    {
        $url = self::urlBackend();
        $cabeceras = array('Accept: application/json');
        if (!empty($etag)) {
            $cabeceras[] = 'If-None-Match: ' . $etag;
        }
        $contexto = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => 5,
                'header' => implode("\r\n", $cabeceras),
                'ignore_errors' => true,
            ),
        ));
        $cuerpo = @file_get_contents($url, false, $contexto);
        if ($cuerpo === false) {
            return null;
        }
        $cabeceras = self::cabecerasRespuesta();
        $estado = 0;
        foreach ($cabeceras as $linea) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linea, $coincidencia)) {
                $estado = (int) $coincidencia[1];
            }
        }
        if ($estado === 304) {
            return array('cambio' => false);
        }
        if ($estado !== 200) {
            return null;
        }
        $datos = json_decode($cuerpo, true);
        if (!is_array($datos)) {
            return null;
        }
        $nuevoEtag = '';
        foreach ($cabeceras as $linea) {
            if (stripos($linea, 'ETag:') === 0) {
                $nuevoEtag = trim(substr($linea, 5));
            }
        }
        return array('cambio' => true, 'datos' => $datos, 'etag' => $nuevoEtag);
    }

    /**
     * Cabeceras de la ultima respuesta HTTP.
     *
     * PHP 8.5 depreco la variable $http_response_header y ofrece
     * http_get_last_response_headers() en su lugar.
     *
     * @return array
     */
    private static function cabecerasRespuesta(): array
    {
        if (function_exists('http_get_last_response_headers')) {
            $cabeceras = http_get_last_response_headers();
            return is_array($cabeceras) ? $cabeceras : array();
        }
        return isset($http_response_header) ? (array) $http_response_header : array();
    }

    /**
     * Devuelve el catalogo, usando la cache cuando esta vigente.
     *
     * @return array
     */
    public static function catalogo(): array
    {
        if (self::$datos !== null) {
            return self::$datos;
        }

        $cache = self::leerCache();
        $vigente = false;
        if ($cache !== null && isset($cache['guardado'])) {
            $antiguedad = time() - (int) $cache['guardado'];
            $vigente = $antiguedad < (self::TTL_HORAS * 3600);
        }

        if ($vigente && isset($cache['catalogo'])) {
            self::$datos = (array) $cache['catalogo'];
            return self::$datos;
        }

        // La cache no sirve o ya vencio: se revalida con el backend.
        $respuesta = self::pedirBackend($cache['etag'] ?? null);
        if ($respuesta !== null && !empty($respuesta['cambio'])) {
            self::guardarCache((array) $respuesta['datos'], (string) ($respuesta['etag'] ?? ''));
            self::$datos = (array) $respuesta['datos'];
            return self::$datos;
        }

        if ($respuesta !== null && empty($respuesta['cambio']) && $cache !== null && isset($cache['catalogo'])) {
            // El backend respondio que no cambio: solo se renueva la vigencia.
            $cache['guardado'] = time();
            @file_put_contents(self::rutaCache(), json_encode($cache, JSON_UNESCAPED_UNICODE));
            self::$datos = (array) $cache['catalogo'];
            return self::$datos;
        }

        // El backend no respondio: se sigue con la ultima cache conocida.
        if ($cache !== null && isset($cache['catalogo'])) {
            self::$datos = (array) $cache['catalogo'];
            return self::$datos;
        }

        // Sin cache y sin backend: se usa el catalogo que trae la imagen.
        $respaldo = dirname(__DIR__) . '/data/catalogo.json';
        $datos = is_file($respaldo) ? json_decode((string) file_get_contents($respaldo), true) : array();
        self::$datos = is_array($datos) ? $datos : array();
        return self::$datos;
    }
}
