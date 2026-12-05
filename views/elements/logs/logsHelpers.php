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

    function historialNivelTexto($nivel)
    {
        $mapa = array('info' => 'Informativo', 'validacion' => 'Validación', 'error' => 'Error', 'critico' => 'Crítico');
        return $mapa[strtolower(trim((string) $nivel))] ?? 'Informativo';
    }

    function historialNivelClase($nivel)
    {
        $clase = array('info' => 'historial-nivel-info', 'validacion' => 'historial-nivel-validacion', 'error' => 'historial-nivel-error', 'critico' => 'historial-nivel-critico');
        return $clase[strtolower(trim((string) $nivel))] ?? 'historial-nivel-info';
    }

    function historialNivelVisible($nivel)
    {
        return in_array(strtolower(trim((string) $nivel)), array('validacion', 'error', 'critico'), true);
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
