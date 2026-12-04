<?php
if (!function_exists('notasEsc')) {
    function notasEsc($valor)
    {
        return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
    }

    function notasTipoTexto($tipo)
    {
        return $tipo === 'credito' ? 'Crédito' : ($tipo === 'debito' ? 'Débito' : (string) $tipo);
    }

    function notasTipoClase($tipo)
    {
        return $tipo === 'credito' ? 'nota-tipo-credito' : 'nota-tipo-debito';
    }

    function notasEstadoTexto($estado)
    {
        return (int) $estado === 2 ? 'Anulada' : 'Emitida';
    }

    function notasNumero($serie, $consecutivo)
    {
        return trim((string) $serie) . '-' . str_pad((string) $consecutivo, 6, '0', STR_PAD_LEFT);
    }
}
