<?php
$reportes = $reportesCatalogo ?? array();
$grupos = array();
foreach ($reportes as $reporte) {
    $grupos[$reporte['grupo']][] = $reporte;
}
$primerDia = date('Y-m-01');
$ultimoDia = date('Y-m-t');
?>
<div class="reports-hub" data-config="<?= htmlspecialchars(json_encode($reportes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>">
    <div class="reports-head">
        <div>
            <h4>Reportes</h4>
            <p>Elegí un reporte, ajustá el período y generá la vista o descargala.</p>
        </div>
        <span class="reports-head-note"><i class="bi bi-clock-history"></i> Datos de facturación</span>
    </div>

    <div class="reports-catalog">
        <?php foreach ($grupos as $grupo => $items) : ?>
            <div class="reports-group">
                <div class="reports-group-title"><?= htmlspecialchars((string) $grupo, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="reports-card-grid">
                    <?php foreach ($items as $reporte) : ?>
                        <button type="button" class="reports-card" data-report="<?= htmlspecialchars((string) $reporte['id'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="reports-card-icon"><i class="bi bi-<?= htmlspecialchars((string) $reporte['icono'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
                            <span class="reports-card-body">
                                <strong><?= htmlspecialchars((string) $reporte['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <small><?= htmlspecialchars((string) $reporte['descripcion'], ENT_QUOTES, 'UTF-8') ?></small>
                            </span>
                            <?php if (!empty($reporte['nuevo'])) : ?>
                                <span class="reports-badge">Nuevo</span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="reports-workspace d-none" id="reportsWorkspace">
        <div class="reports-workspace-head">
            <div>
                <span class="reports-selected-group" id="reportsSelectedGroup"></span>
                <h5 id="reportsSelectedTitle">Reporte</h5>
                <p id="reportsSelectedDescription"></p>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="reportsChange">
                <i class="bi bi-grid"></i> Cambiar reporte
            </button>
        </div>

        <div class="reports-toolbar">
            <div class="reports-date-fields">
                <label class="reports-field">
                    <span>Desde</span>
                    <input type="date" class="form-control form-control-sm" id="reportsDateInit" value="<?= htmlspecialchars($primerDia, ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <span class="reports-date-separator">hasta</span>
                <label class="reports-field">
                    <span>Hasta</span>
                    <input type="date" class="form-control form-control-sm" id="reportsDateEnd" value="<?= htmlspecialchars($ultimoDia, ENT_QUOTES, 'UTF-8') ?>">
                </label>
            </div>
            <div class="reports-presets">
                <button type="button" class="reports-preset" data-preset="hoy">Hoy</button>
                <button type="button" class="reports-preset" data-preset="mes">Este mes</button>
                <button type="button" class="reports-preset" data-preset="mes-anterior">Mes anterior</button>
            </div>
            <div id="reportsExtraFilter" class="reports-extra-filter"></div>
            <div class="reports-actions">
                <button type="button" class="btn btn-primary btn-sm reports-action" data-action="html">
                    <i class="bi bi-play-fill"></i> Ver reporte
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm reports-action" data-action="pdf" id="reportsPdfButton">
                    <i class="bi bi-printer"></i> PDF
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm reports-action d-none" data-action="excel" id="reportsExcelButton">
                    <i class="bi bi-file-earmark-excel"></i> Excel
                </button>
            </div>
        </div>

        <div class="reports-preview" id="reportsPreview">
            <div class="reports-preview-empty">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <strong>Elegí el período y generá el reporte</strong>
                <span>La vista previa va a aparecer acá.</span>
            </div>
        </div>
    </div>
</div>
