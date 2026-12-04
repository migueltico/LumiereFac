<?php
if (!function_exists('comprasEsc')) {
    function comprasEsc($valor)
    {
        return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
    }

    function comprasMoney($valor)
    {
        return '₡' . number_format((float) ($valor ?? 0), 2, '.', ',');
    }
}
