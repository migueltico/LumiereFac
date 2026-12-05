<?php
require_once __DIR__ . '/logsHelpers.php';
$log = $log ?? array();

if (!function_exists('historialDetalleEtiqueta')) {
    function historialDetalleEtiqueta($clave)
    {
        $clave = ltrim((string) $clave, ':');
        $mapa = array(
            'db' => 'Base de datos',
            'id' => 'ID',
            'idusuario' => 'ID de usuario',
            'idgeneral' => 'ID general',
            'usuario' => 'Usuario',
            'nombre' => 'Nombre',
            'rolname' => 'Rol',
            'info' => 'Información',
            'fac' => 'Factura',
            'idfactura' => 'Factura',
            'abono' => 'Abono',
            'monto' => 'Monto',
            'monto_efectivo' => 'Monto efectivo',
            'monto_tarjeta' => 'Monto tarjeta',
            'monto_transferencia' => 'Monto transferencia',
            'monto_sinpe' => 'Monto SINPE',
            'efectivo' => 'Efectivo',
            'tarjeta' => 'Tarjeta',
            'tarjetas' => 'Tarjetas',
            'transferencia' => 'Transferencia',
            'sinpe' => 'SINPE',
            'sinpes' => 'SINPE',
            'diferencia' => 'Diferencia',
            'comentario' => 'Comentario',
            'motivo' => 'Motivo',
            'total_facturado' => 'Total facturado',
            'fecha_init' => 'Fecha inicial',
            'referencia' => 'Referencia',
            'referencia_sinpe' => 'Referencia SINPE',
            'referencia_transferencia' => 'Referencia de transferencia',
            'banco_transferencia' => 'Banco de la transferencia',
            'multipago_total' => 'Total multipago',
            'idcaja' => 'Caja',
            'userId' => 'ID de usuario',
        );
        if (isset($mapa[$clave])) return $mapa[$clave];
        return ucfirst(str_replace('_', ' ', $clave));
    }

    function historialDetalleEsSensible($clave)
    {
        $clave = strtolower(ltrim((string) $clave, ':'));
        foreach (array('password', 'pass', 'token', 'csrf', 'phpsessid') as $prohibida) {
            if (strpos($clave, $prohibida) !== false) return true;
        }
        return false;
    }

    function historialDetalleAplanar($valor, $prefijo, &$filas, $nivel = 0)
    {
        if (count($filas) >= 120) return;
        if (is_array($valor)) {
            $esLista = array_keys($valor) === range(0, count($valor) - 1);
            if ($esLista) {
                if (empty($valor)) {
                    $filas[] = array('clave' => $prefijo, 'valor' => '—');
                } elseif ($nivel < 2) {
                    foreach ($valor as $indice => $item) {
                        historialDetalleAplanar($item, $prefijo . ' #' . ($indice + 1), $filas, $nivel + 1);
                    }
                } else {
                    $filas[] = array('clave' => $prefijo, 'valor' => json_encode($valor, JSON_UNESCAPED_UNICODE));
                }
                return;
            }
            foreach ($valor as $clave => $item) {
                if (historialDetalleEsSensible($clave)) continue;
                $etiqueta = historialDetalleEtiqueta($clave);
                $nueva = $prefijo === '' ? $etiqueta : $prefijo . ' · ' . $etiqueta;
                if (is_array($item) && $nivel < 2) {
                    historialDetalleAplanar($item, $nueva, $filas, $nivel + 1);
                } else {
                    $filas[] = array('clave' => $nueva, 'valor' => $item);
                }
                if (count($filas) >= 120) break;
            }
            return;
        }
        $filas[] = array('clave' => $prefijo, 'valor' => $valor);
    }

    function historialDetalleValor($clave, $valor)
    {
        if ($valor === null || $valor === '') return '—';
        if (is_bool($valor)) return $valor ? 'Sí' : 'No';
        if (is_array($valor)) {
            $texto = json_encode($valor, JSON_UNESCAPED_UNICODE);
            return mb_strlen($texto) > 240 ? mb_substr($texto, 0, 240) . '…' : $texto;
        }
        $claveMin = strtolower((string) $clave);
        $esMoneda = preg_match('/(monto|efectivo|tarjeta|transferencia|sinpe|total|facturado|base|abono|diferencia|multipago)/', $claveMin);
        if ($esMoneda && is_numeric($valor)) {
            return '₡' . number_format((float) $valor, 2, '.', ',');
        }
        if ((strpos($claveMin, 'fecha') !== false || strpos($claveMin, 'creado') !== false || strpos($claveMin, 'cierre') !== false) && is_string($valor)) {
            $timestamp = strtotime($valor);
            if ($timestamp) return date('d/m/Y h:i A', $timestamp);
        }
        $texto = (string) $valor;
        return mb_strlen($texto) > 260 ? mb_substr($texto, 0, 260) . '…' : $texto;
    }
}

$datosDecodificados = json_decode((string) ($log['datos'] ?? ''), true);
$filas = array();
$jsonValido = is_array($datosDecodificados);
if ($jsonValido) {
    historialDetalleAplanar($datosDecodificados, '', $filas);
}
?>
<div class="historial-detalle">
    <div class="historial-detalle-head">
        <span class="historial-item-icon <?= historialAccionClase($log['accion'] ?? '') ?>">
            <i class="bi bi-<?= historialAccionIcono($log['accion'] ?? '') ?>"></i>
        </span>
        <div>
            <h5><?= historialEscapar($log['detalle'] ?: 'Actividad registrada') ?></h5>
            <div class="historial-detalle-meta">
                <span class="historial-chip <?= historialAccionClase($log['accion'] ?? '') ?>"><?= historialEscapar($log['accion'] ?: 'Actividad') ?></span>
                <?php if (historialNivelVisible($log['nivel'] ?? 'info')) : ?><span class="historial-chip <?= historialNivelClase($log['nivel'] ?? 'info') ?>"><?= historialNivelTexto($log['nivel'] ?? 'info') ?></span><?php endif; ?>
                <span class="historial-chip historial-chip-modulo"><i class="bi bi-<?= historialModuloIcono($log['modulo'] ?? '') ?>"></i> <?= historialEscapar($log['modulo'] ?: 'General') ?></span>
                <?php if (!empty($log['archivado'])) : ?><span class="historial-chip historial-chip-archivo"><i class="bi bi-archive"></i> Archivado</span><?php endif; ?>
                <span><i class="bi bi-person"></i> <?= historialEscapar($log['nombre'] ?? 'Sistema') ?></span>
                <span><i class="bi bi-clock"></i> <?= historialFecha($log['creado_el'] ?? '') ?></span>
            </div>
        </div>
    </div>

    <div class="historial-detalle-seccion">
        <h6>Datos del evento</h6>
        <?php if (empty($filas)) : ?>
            <div class="historial-sin-datos">Este evento no tiene datos adicionales.</div>
        <?php else : ?>
            <div class="historial-datos-grid">
                <?php foreach ($filas as $fila) : ?>
                    <div class="historial-dato">
                        <span><?= historialEscapar($fila['clave']) ?></span>
                        <strong><?= historialEscapar(historialDetalleValor($fila['clave'], $fila['valor'])) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($filas) >= 120) : ?>
                <div class="historial-datos-nota">Se muestran los primeros 120 datos del evento.</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($log['datos'])) : ?>
        <details class="historial-json">
            <summary>Ver JSON original</summary>
            <pre><?= historialEscapar($log['datos']) ?></pre>
        </details>
    <?php endif; ?>
</div>
