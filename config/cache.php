<?php

namespace config;

/**
 * Cache local por archivo, sin dependencias externas.
 * Pensado para datos caros que cambian poco (dashboard, estadísticas).
 */
class cache
{
    /** TTL del dashboard: 8 horas = máximo ~3 cargas completas al día. */
    public const DASHBOARD_TTL = 28800;

    /** Resumen operativo del dashboard: 5 minutos. */
    public const DASHBOARD_RESUMEN_TTL = 300;

    /** Reportes del dashboard: 30 minutos. */
    public const REPORTES_TTL = 1800;

    /** Cachés operativos de facturación. */
    public const CAJAS_TTL = 7200;       // 2 horas
    public const PENDIENTES_TTL = 21600; // 6 horas
    public const APARTADOS_TTL = 86400;  // 1 día
    public const MODAL_TTL = 300;        // 5 minutos para buscadores de modales

    /** Catálogo geográfico: cambia como máximo una vez al año. */
    public const GEO_TTL = 31536000;

    private static function dir(): string
    {
        $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'lumiere-cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        return $dir;
    }

    private static function path(string $key): string
    {
        return self::dir() . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }

    /**
     * Devuelve el valor si sigue vigente; si no, ejecuta el callback.
     */
    public static function remember(string $key, int $ttl, callable $callback)
    {
        $path = self::path($key);
        if (is_file($path) && (time() - filemtime($path)) < $ttl) {
            $raw = @file_get_contents($path);
            if ($raw !== false) {
                $data = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $data;
                }
            }
        }

        $data = $callback();
        self::set($key, $data);
        return $data;
    }

    public static function set(string $key, $data): void
    {
        $path = self::path($key);
        $tmp = $path . '.' . getmypid() . '.tmp';
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }
        if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
            @rename($tmp, $path);
        } else {
            @unlink($tmp);
        }
    }

    /**
     * Estado de una entrada: existe, edad y tiempo restante.
     */
    public static function meta(string $key, int $ttl): array
    {
        $path = self::path($key);
        if (!is_file($path)) {
            return array('existe' => false, 'edad' => 0, 'restante' => 0, 'ttl' => $ttl);
        }
        $edad = max(0, time() - filemtime($path));
        return array(
            'existe' => true,
            'edad' => $edad,
            'restante' => max(0, $ttl - $edad),
            'ttl' => $ttl,
            'actualizado' => date('c', filemtime($path)),
        );
    }

    public static function forget(string $key): void
    {
        @unlink(self::path($key));
    }

    public static function clear(): void
    {
        foreach (glob(self::dir() . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            @unlink($file);
        }
    }
}
