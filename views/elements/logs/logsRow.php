<?php
require_once __DIR__ . '/logsHelpers.php';
$logs = $logs ?? array();
?>
<?php foreach ($logs as $log) : ?>
    <div class="historial-item" data-idlog="<?= (int) $log['idlog'] ?>">
        <span class="historial-item-icon <?= historialAccionClase($log['accion'] ?? '') ?>">
            <i class="bi bi-<?= historialAccionIcono($log['accion'] ?? '') ?>"></i>
        </span>
        <div class="historial-item-info">
            <div class="historial-item-top">
                <strong><?= historialEscapar($log['detalle'] ?: 'Actividad registrada') ?></strong>
                <span class="historial-fecha"><?= historialFecha($log['creado_el'] ?? '') ?></span>
            </div>
            <div class="historial-item-meta">
                <span class="historial-chip <?= historialAccionClase($log['accion'] ?? '') ?>"><?= historialEscapar($log['accion'] ?: 'Actividad') ?></span>
                            <?php if (historialNivelVisible($log['nivel'] ?? 'info')) : ?><span class="historial-chip <?= historialNivelClase($log['nivel'] ?? 'info') ?>"><?= historialNivelTexto($log['nivel'] ?? 'info') ?></span><?php endif; ?>
                <span class="historial-chip historial-chip-modulo"><i class="bi bi-<?= historialModuloIcono($log['modulo'] ?? '') ?>"></i> <?= historialEscapar($log['modulo'] ?: 'General') ?></span>
                <?php if (!empty($log['archivado'])) : ?><span class="historial-chip historial-chip-archivo"><i class="bi bi-archive"></i> Archivado</span><?php endif; ?>
                <span class="historial-usuario"><i class="bi bi-person"></i> <?= historialEscapar($log['nombre'] ?? 'Sistema') ?></span>
            </div>
        </div>
        <button type="button" class="historial-detalle-btn" data-idlog="<?= (int) $log['idlog'] ?>">
            Detalle <i class="bi bi-chevron-right"></i>
        </button>
    </div>
<?php endforeach; ?>
