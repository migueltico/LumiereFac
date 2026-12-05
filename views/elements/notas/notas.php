<?php
require_once __DIR__ . '/notasHelpers.php';
$filtros = $filtros ?? array();
$resumen = $resumen ?? array('creditos' => 0, 'debitos' => 0, 'cantidad' => 0);
?>
<div class="notas-hub">
    <div class="notas-head">
        <div>
            <h4>Notas de crédito y débito</h4>
            <p>Ajustes documentales asociados a una factura, con su propia numeración.</p>
        </div>
        <?php if (!empty($puedeCrear)) : ?>
            <button type="button" class="btn btn-primary" id="btnNuevaNota">
                <i class="bi bi-plus-circle"></i> Nueva nota
            </button>
        <?php endif; ?>
    </div>

    <div class="notas-stats">
        <div class="notas-stat">
            <span>Notas del período</span>
            <strong id="notaStatCantidad"><?= number_format((int) ($resumen['cantidad'] ?? 0), 0, '.', ',') ?></strong>
            <small>documentos</small>
        </div>
        <div class="notas-stat notas-stat-credito">
            <span>Créditos</span>
            <strong id="notaStatCreditos">₡<?= number_format((float) ($resumen['creditos'] ?? 0), 2, '.', ',') ?></strong>
            <small>a favor del cliente</small>
        </div>
        <div class="notas-stat notas-stat-debito">
            <span>Débitos</span>
            <strong id="notaStatDebitos">₡<?= number_format((float) ($resumen['debitos'] ?? 0), 2, '.', ',') ?></strong>
            <small>a cargo del cliente</small>
        </div>
    </div>

    <div class="notas-filtros">
        <div class="notas-fechas">
            <label class="notas-campo">
                <span>Desde</span>
                <input type="date" class="form-control form-control-sm" id="notaFechaInicio" value="<?= notasEsc($filtros['inicio'] ?? date('Y-m-01')) ?>">
            </label>
            <span class="notas-hasta">hasta</span>
            <label class="notas-campo">
                <span>Hasta</span>
                <input type="date" class="form-control form-control-sm" id="notaFechaFin" value="<?= notasEsc($filtros['fin'] ?? date('Y-m-t')) ?>">
            </label>
            <div class="notas-presets">
                <button type="button" class="notas-preset" data-mes="1">Este mes</button>
                <button type="button" class="notas-preset" data-mes="-1">Mes anterior</button>
            </div>
        </div>
        <div class="notas-filtros-grid">
            <label class="notas-campo">
                <span>Tipo</span>
                <select class="form-control form-control-sm" id="notaTipoFiltro">
                    <option value="">Todas</option>
                    <option value="credito" <?= ($filtros['tipo'] ?? '') === 'credito' ? 'selected' : '' ?>>Crédito</option>
                    <option value="debito" <?= ($filtros['tipo'] ?? '') === 'debito' ? 'selected' : '' ?>>Débito</option>
                </select>
            </label>
            <label class="notas-campo">
                <span>Estado</span>
                <select class="form-control form-control-sm" id="notaEstadoFiltro">
                    <option value="">Todos</option>
                    <option value="1" <?= ($filtros['estado'] ?? '') === '1' ? 'selected' : '' ?>>Emitidas</option>
                    <option value="2" <?= ($filtros['estado'] ?? '') === '2' ? 'selected' : '' ?>>Anuladas</option>
                </select>
            </label>
            <label class="notas-campo notas-campo-buscar">
                <span>Buscar</span>
                <input type="search" class="form-control form-control-sm" id="notaBuscar" maxlength="100" placeholder="Cliente, factura, número o detalle" value="<?= notasEsc($filtros['buscar'] ?? '') ?>">
            </label>
            <label class="notas-campo notas-campo-cantidad">
                <span>Por página</span>
                <select class="form-control form-control-sm" id="notaPorPagina">
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </label>
            <div class="notas-acciones">
                <button type="button" class="btn btn-primary btn-sm" id="btnBuscarNotas"><i class="bi bi-search"></i> Buscar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiarNotas">Limpiar</button>
            </div>
        </div>
    </div>

    <div class="notas-resultado-card" id="notasResultadoCard">
        <?php include __DIR__ . '/notasTabla.php'; ?>
    </div>
</div>

<div class="modal fade" id="notaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nueva nota</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="nota-form-grid">
                    <label class="notas-campo">
                        <span>Tipo de nota</span>
                        <select class="form-control form-control-sm" id="notaTipo">
                            <option value="credito">Nota de crédito</option>
                            <option value="debito">Nota de débito</option>
                        </select>
                    </label>
                    <label class="notas-campo">
                        <span>Factura de referencia</span>
                        <div class="input-group input-group-sm">
                            <input type="number" class="form-control" id="notaFactura" min="1" placeholder="Número de factura">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-primary" id="btnBuscarFacturaNota">Buscar</button>
                            </div>
                        </div>
                    </label>
                </div>
                <div id="notaFacturaInfo" class="nota-factura-info d-none"></div>
                <div id="notaLineasWrap" class="nota-lineas-wrap d-none">
                    <div class="nota-lineas-head">
                        <strong>Líneas de la factura</strong>
                        <small>Seleccioná lo que se acredita o debita. Para facturación electrónica es obligatorio.</small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm notas-tabla mb-0">
                            <thead><tr><th></th><th>Producto</th><th class="text-center">Disponible</th><th class="text-center">Cantidad</th><th class="text-right">Total</th></tr></thead>
                            <tbody id="notaLineasBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="nota-form-grid nota-form-grid-totales">
                    <label class="notas-campo">
                        <span>Monto total</span>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text">₡</span></div>
                            <input type="number" class="form-control" id="notaMonto" min="0.01" step="0.01" placeholder="0.00">
                        </div>
                    </label>
                    <label class="notas-campo">
                        <span>Impuesto</span>
                        <span class="nota-check"><input type="checkbox" id="notaConIva" checked> El monto incluye IVA (13%)</span>
                    </label>
                    <label class="notas-campo">
                        <span>Motivo</span>
                        <select class="form-control form-control-sm" id="notaMotivo"><option value="">Seleccione</option></select>
                    </label>
                </div>
                <div class="nota-desglose" id="notaDesglose"></div>

                <label class="notas-campo notas-campo-full">
                    <span>Descripción</span>
                    <textarea class="form-control form-control-sm" id="notaDetalle" rows="2" maxlength="255" placeholder="Detalle opcional del ajuste"></textarea>
                </label>
                <div class="nota-aviso"><i class="bi bi-info-circle"></i> La nota queda registrada como documento de ajuste y no mueve caja ni saldo automáticamente.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnGuardarNota"><i class="bi bi-check2"></i> Guardar nota</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="notaDetalleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalle de la nota</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="notaDetalleContenido">
                <div class="notas-cargando"><span class="spinner-border spinner-border-sm"></span> Cargando…</div>
            </div>
        </div>
    </div>
</div>
