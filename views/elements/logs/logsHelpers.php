<?php
if (!function_exists('historialEscapar')) {
    function historialEscapar($valor)
    {
        return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
    }

    function historialAccionClase($accion)
    {
        $accion = strtolower(trim((string) $accion));
        if ($accion === 'error') return 'historial-accion-error';
        if ($accion === 'login') return 'historial-accion-login';
        if (in_array($accion, array('abrir', 'abono', 'agregar', 'nuevo', 'insertar'), true)) return 'historial-accion-ok';
        if (in_array($accion, array('actualizar', 'editar'), true)) return 'historial-accion-edit';
        if (in_array($accion, array('cerrar', 'cancelar'), true)) return 'historial-accion-neutral';
        return 'historial-accion-info';
    }

    function historialAccionIcono($accion)
    {
        $accion = strtolower(trim((string) $accion));
        $iconos = array(
            'error' => 'exclamation-triangle',
            'login' => 'box-arrow-in-right',
            'abrir' => 'unlock',
            'cerrar' => 'lock',
            'abono' => 'cash-coin',
            'actualizar' => 'pencil-square',
            'editar' => 'pencil',
            'agregar' => 'plus-circle',
            'nuevo' => 'plus-circle',
            'insertar' => 'plus-circle',
            'cancelar' => 'x-circle',
            'traslado' => 'arrow-left-right',
        );
        return $iconos[$accion] ?? 'activity';
    }

    function historialModuloIcono($modulo)
    {
        $modulo = strtolower(trim((string) $modulo));
        $iconos = array(
            'inventario' => 'box-seam',
            'caja' => 'safe2',
            'clientes' => 'people',
            'login' => 'person-badge',
            'apartados' => 'receipt',
            'facturacion' => 'receipt-cutoff',
            'descuentos' => 'tag',
            'permisos' => 'shield-lock',
        );
        return $iconos[$modulo] ?? 'grid';
    }

    function historialFecha($fecha)
    {
        if (empty($fecha)) return '—';
        $timestamp = strtotime($fecha);
        return $timestamp ? date('d/m/Y h:i A', $timestamp) : (string) $fecha;
    }
}
