<?php
$configuraciones = $configuraciones ?? array();
$grupos = array();
foreach ($configuraciones as $configuracion) {
    $grupo = (string) ($configuracion['grupo'] ?? 'general');
    $grupos[$grupo][] = $configuracion;
}
$nombreGrupo = array(
    'facturacion' => 'Facturación y apartados',
    'pagos' => 'Pagos y redondeo',
    'inventario' => 'Inventario y productos',
    'general' => 'General',
);
$iconoGrupo = array(
    'facturacion' => 'receipt-cutoff',
    'pagos' => 'cash',
    'inventario' => 'box-seam',
    'general' => 'sliders',
);
$esc = function ($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
?>
<div class="config-system-hub">
    <div class="config-system-head">
        <div>
            <span class="config-system-eyebrow"><i class="bi bi-sliders"></i> Administración</span>
            <h3>Configuración del sistema</h3>
            <p>Parámetros generales que usan los procesos automáticos de facturación, apartados e inventario.</p>
        </div>
        <span class="config-system-access"><i class="bi bi-shield-lock"></i> Solo administradores</span>
    </div>

    <form id="configuracionForm" autocomplete="off">
        <?php foreach ($grupos as $grupo => $items) : ?>
            <section class="config-system-group">
                <div class="config-system-group-head">
                    <span class="config-system-group-icon"><i class="bi bi-<?= $esc($iconoGrupo[$grupo] ?? 'sliders') ?>"></i></span>
                    <div>
                        <h5><?= $esc($nombreGrupo[$grupo] ?? ucfirst($grupo)) ?></h5>
                        <small> Estos valores se aplican a los procesos nuevos; no modifican registros históricos. </small>
                    </div>
                </div>
                <div class="config-system-grid">
                    <?php foreach ($items as $item) :
                        $clave = (string) ($item['clave'] ?? '');
                        $tipo = (string) ($item['tipo'] ?? 'texto');
                        $valor = (string) ($item['valor'] ?? '');
                        $editable = (int) ($item['editable'] ?? 1) === 1;
                        $min = $item['minimo'] ?? null;
                        $max = $item['maximo'] ?? null;
                        ?>
                        <label class="config-system-field" for="config_<?= $esc($clave) ?>">
                            <span class="config-system-label"><?= $esc($item['etiqueta'] ?? $clave) ?></span>
                            <?php if ($tipo === 'booleano') : ?>
                                <select class="form-control form-control-sm" id="config_<?= $esc($clave) ?>" name="config[<?= $esc($clave) ?>]" <?= $editable ? '' : 'disabled' ?>>
                                    <option value="1" <?= $valor === '1' ? 'selected' : '' ?>>Sí</option>
                                    <option value="0" <?= $valor !== '1' ? 'selected' : '' ?>>No</option>
                                </select>
                            <?php else : ?>
                                <div class="config-system-input-wrap">
                                    <input
                                        type="<?= $tipo === 'entero' || $tipo === 'decimal' ? 'number' : 'text' ?>"
                                        class="form-control form-control-sm"
                                        id="config_<?= $esc($clave) ?>"
                                        name="config[<?= $esc($clave) ?>]"
                                        value="<?= $esc($valor) ?>"
                                        <?= $tipo === 'entero' || $tipo === 'decimal' ? 'step="' . ($tipo === 'entero' ? '1' : '0.01') . '"' : '' ?>
                                        <?= $min !== null && $min !== '' ? 'min="' . $esc($min) . '"' : '' ?>
                                        <?= $max !== null && $max !== '' ? 'max="' . $esc($max) . '"' : '' ?>
                                        <?= $editable ? '' : 'disabled' ?>
                                    >
                                    <?php if ($tipo === 'entero' && $clave === 'productos_inactivar_meses') : ?>
                                        <span class="config-system-suffix">meses</span>
                                    <?php elseif ($tipo === 'entero' && $clave === 'redondeo_pagos_multiplo') : ?>
                                        <span class="config-system-suffix">₡</span>
                                    <?php elseif ($tipo === 'entero') : ?>
                                        <span class="config-system-suffix">días</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($item['descripcion'])) : ?>
                                <small class="config-system-help"><?= $esc($item['descripcion']) ?></small>
                            <?php endif; ?>
                            <?php if ($min !== null || $max !== null) : ?>
                                <small class="config-system-range">Rango permitido: <?= $min !== null ? $esc($min) : '—' ?> a <?= $max !== null ? $esc($max) : '—' ?></small>
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <div class="config-system-actions">
            <span><i class="bi bi-info-circle"></i> Los cambios se guardan en la base de datos y los procesos los leen en su siguiente ejecución.</span>
            <button type="submit" class="btn btn-primary" id="configuracionGuardar"><i class="bi bi-check2"></i> Guardar configuración</button>
        </div>
    </form>
</div>
