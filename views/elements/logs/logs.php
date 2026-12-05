<?php
require_once __DIR__ . '/logsHelpers.php';
$filtros = $filtros ?? array();
$stats = $stats ?? array('eventos' => 0, 'usuarios' => 0, 'modulos' => 0, 'errores' => 0, 'criticos' => 0, 'validaciones' => 0);
$storage = $storage ?? array('total' => 0, 'mb' => 0);
$valorSeleccionado = function ($valor, $actual) {
    return (string) $valor === (string) $actual ? 'selected' : '';
};
?>
<div class="historial-hub">
    <div class="historial-head">
        <div>
            <h4>Historial</h4>
            <p>Actividad del sistema para revisar quién hizo qué y cuándo.</p>
        </div>
        <span class="historial-storage" title="Retención: <?= (int) ($storage['retencionDias'] ?? 365) ?> días en línea. El historial anterior se conserva comprimido en el archivo.">
            <i class="bi bi-database"></i>
            <?= number_format((int) $storage['total'], 0, '.', ',') ?> en línea
            <?php if (!empty($storage['archivados'])) : ?>
                <span>·</span> <?= number_format((int) $storage['archivados'], 0, '.', ',') ?> archivados
            <?php endif; ?>
            <span>·</span> <?= number_format((float) $storage['mb'], 2, '.', ',') ?> MB
        </span>
    </div>

    <div class="historial-stats">
        <div class="historial-stat">
            <span>Eventos</span>
            <strong id="historialStatEventos"><?= number_format((int) $stats['eventos'], 0, '.', ',') ?></strong>
            <small>en el período</small>
        </div>
        <div class="historial-stat">
            <span>Usuarios</span>
            <strong id="historialStatUsuarios"><?= number_format((int) $stats['usuarios'], 0, '.', ',') ?></strong>
            <small>con actividad</small>
        </div>
        <div class="historial-stat">
            <span>Módulos</span>
            <strong id="historialStatModulos"><?= number_format((int) $stats['modulos'], 0, '.', ',') ?></strong>
            <small>involucrados</small>
        </div>
        <div class="historial-stat historial-stat-error">
            <span>Errores</span>
            <strong id="historialStatErrores"><?= number_format((int) $stats['errores'], 0, '.', ',') ?></strong>
            <small><span id="historialStatCriticos"><?= number_format((int) $stats['criticos'], 0, '.', ',') ?></span> críticos · <span id="historialStatValidaciones"><?= number_format((int) $stats['validaciones'], 0, '.', ',') ?></span> rechazos</small>
        </div>
    </div>

    <div class="historial-filtros">
        <div class="historial-fechas">
            <label class="historial-campo">
                <span>Desde</span>
                <input type="date" class="form-control form-control-sm" id="historialInicio" value="<?= historialEscapar($filtros['inicio'] ?? '') ?>">
            </label>
            <span class="historial-hasta">hasta</span>
            <label class="historial-campo">
                <span>Hasta</span>
                <input type="date" class="form-control form-control-sm" id="historialFin" value="<?= historialEscapar($filtros['fin'] ?? '') ?>">
            </label>
            <div class="historial-presets">
                <button type="button" class="historial-preset" data-dias="0">Hoy</button>
                <button type="button" class="historial-preset" data-dias="7">7 días</button>
                <button type="button" class="historial-preset" data-dias="30">30 días</button>
                <button type="button" class="historial-preset" data-mes="1">Este mes</button>
            </div>
        </div>

        <div class="historial-filtros-grid">
            <label class="historial-campo">
                <span>Módulo</span>
                <select class="form-control form-control-sm" id="historialModulo">
                    <option value="">Todos</option>
                    <?php foreach (($modulos ?? array()) as $modulo) : ?>
                        <option value="<?= historialEscapar($modulo['modulo']) ?>" <?= $valorSeleccionado($modulo['modulo'], $filtros['modulo'] ?? '') ?>><?= historialEscapar($modulo['modulo']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="historial-campo">
                <span>Acción</span>
                <select class="form-control form-control-sm" id="historialAccion">
                    <option value="">Todas</option>
                    <?php foreach (($acciones ?? array()) as $accion) : ?>
                        <option value="<?= historialEscapar($accion['accion']) ?>" <?= $valorSeleccionado($accion['accion'], $filtros['accion'] ?? '') ?>><?= historialEscapar($accion['accion']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="historial-campo">
                <span>Nivel</span>
                <select class="form-control form-control-sm" id="historialNivel">
                    <option value="">Todos</option>
                    <option value="critico" <?= $valorSeleccionado('critico', $filtros['nivel'] ?? '') ?>>Crítico</option>
                    <option value="validacion" <?= $valorSeleccionado('validacion', $filtros['nivel'] ?? '') ?>>Validación / rechazo</option>
                    <option value="error" <?= $valorSeleccionado('error', $filtros['nivel'] ?? '') ?>>Error sin clasificar</option>
                    <option value="info" <?= $valorSeleccionado('info', $filtros['nivel'] ?? '') ?>>Informativo</option>
                </select>
            </label>
            <label class="historial-campo">
                <span>Usuario</span>
                <select class="form-control form-control-sm" id="historialUsuario">
                    <option value="">Todos</option>
                    <?php foreach (($usuarios ?? array()) as $usuario) : ?>
                        <option value="<?= (int) $usuario['idusuario'] ?>" <?= $valorSeleccionado((int) $usuario['idusuario'], $filtros['usuario'] ?? 0) ?>><?= historialEscapar($usuario['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="historial-campo historial-campo-buscar">
                <span>Buscar</span>
                <input type="search" class="form-control form-control-sm" id="historialBuscar" maxlength="100" placeholder="Detalle, acción o módulo" value="<?= historialEscapar($filtros['buscar'] ?? '') ?>">
            </label>
            <label class="historial-toggle">
                <input type="checkbox" id="historialOcultarRutina" <?= !empty($filtros['ocultarRutina']) ? 'checked' : '' ?>>
                <span>Ocultar actividad rutinaria</span>
            </label>
            <label class="historial-toggle historial-toggle-archivo">
                <input type="checkbox" id="historialIncluirArchivo" <?= !empty($filtros['incluirArchivo']) ? 'checked' : '' ?>>
                <span>Incluir archivados</span>
            </label>
            <label class="historial-campo historial-campo-cantidad">
                <span>Por página</span>
                <select class="form-control form-control-sm" id="historialPorPagina">
                    <?php foreach (array(20, 50, 100) as $cantidad) : ?>
                        <option value="<?= $cantidad ?>" <?= (int) ($filtros['porPagina'] ?? 20) === $cantidad ? 'selected' : '' ?>><?= $cantidad ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="historial-acciones">
                <button type="button" class="btn btn-primary btn-sm" id="historialBuscarBtn"><i class="bi bi-search"></i> Buscar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="historialLimpiar">Limpiar</button>
            </div>
        </div>
    </div>

    <div class="historial-resultado-card">
        <?php include __DIR__ . '/logsTable.php'; ?>
    </div>
</div>

<div class="modal fade" id="historialDetalleModal" tabindex="-1" role="dialog" aria-labelledby="historialDetalleTitulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="historialDetalleTitulo">Detalle del evento</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="historialDetalleContenido">
                <div class="historial-detalle-cargando"><span class="spinner-border spinner-border-sm"></span> Cargando detalle…</div>
            </div>
        </div>
    </div>
</div>
