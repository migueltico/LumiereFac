<?php

namespace config;

/**
 * Regla central de permisos.
 *
 * El rol Administrador siempre tiene todos los permisos, incluidos los que se
 * agreguen en el futuro. Los controladores deben usar Permissions::can($key)
 * en lugar de revisar cada permiso por su cuenta.
 */
class Permissions
{
    public static function isAdmin()
    {
        if (!empty($_SESSION['permisos']['ADMIN'])) return true;
        if ((int) ($_SESSION['idrol'] ?? 0) === 1) return true;
        return strcasecmp(trim((string) ($_SESSION['rolname'] ?? '')), 'Administrador') === 0;
    }

    public static function can($permiso)
    {
        if (self::isAdmin()) return true;
        return !empty($_SESSION['permisos'][$permiso]);
    }

    public static function any(array $permisos)
    {
        if (self::isAdmin()) return true;
        foreach ($permisos as $permiso) {
            if (!empty($_SESSION['permisos'][$permiso])) return true;
        }
        return false;
    }
}
