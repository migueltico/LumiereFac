<?php
$stats = $pendientesStats ?? array('envios_listos' => 0, 'envios_sin_pago' => 0, 'apartados' => 0, 'monto_listo' => 0, 'monto_por_cobrar' => 0, 'fecha_mas_antigua' => null);
$fmt = function ($valor) {
    return number_format((float) $valor, 2, '.', ',');
};
$estadoPendiente = $pendientesEstado ?? 'todos';
?>
<div class="pending-hub">
    <div class="pending-head">
        <div>
            <span class="pending-eyebrow"><i class="bi bi-truck"></i> Facturación</span>
            <h3>Entregas y pendientes</h3>
            <p>Cola de envíos por entregar o cobrar, y apartados abiertos con saldo pendiente.</p>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm irApartadosPendiente"><i class="bi bi-bookmark-check"></i> Ver apartados</button>
    </div>

    <div class="pending-tabs" role="tablist" aria-label="Vista de pendientes">
        <button type="button" class="pending-tab <?= ($pendientesVista ?? 'activos') === 'activos' ? 'active' : '' ?>" data-vista="activos" role="tab" aria-selected="<?= ($pendientesVista ?? 'activos') === 'activos' ? 'true' : 'false' ?>">
            <i class="bi bi-truck"></i> Activos
            <span><?= number_format((int) ($stats['activos'] ?? 0), 0, '.', ',') ?></span>
        </button>
        <button type="button" class="pending-tab <?= ($pendientesVista ?? 'activos') === 'inconclusos' ? 'active' : '' ?>" data-vista="inconclusos" role="tab" aria-selected="<?= ($pendientesVista ?? 'activos') === 'inconclusos' ? 'true' : 'false' ?>">
            <i class="bi bi-clock-history"></i> Inconclusos
            <span><?= number_format((int) ($stats['inconclusos'] ?? 0), 0, '.', ',') ?></span>
        </button>
    </div>
    <div class="pending-inconcluso-note <?= ($pendientesVista ?? 'activos') === 'inconclusos' ? '' : 'd-none' ?>" id="pendingInconclusoNote">
        <i class="bi bi-info-circle"></i>
        <span>Estos pendientes superaron el plazo configurado sin cerrarse. Se mantienen fuera de la cola activa para no mezclarlos con la operación diaria. Podés reactivarlos si todavía corresponde gestionarlos.</span>
    </div>

    <div class="pending-stats">
        <div class="pending-stat">
            <span>Envíos listos</span>
            <strong><?= number_format((int) $stats['envios_listos'], 0, '.', ',') ?></strong>
            <small>Pagados, pendientes de entrega</small>
        </div>
        <div class="pending-stat">
            <span>Envíos por cobrar</span>
            <strong><?= number_format((int) $stats['envios_sin_pago'], 0, '.', ',') ?></strong>
            <small>Con saldo pendiente</small>
        </div>
        <div class="pending-stat">
            <span>Apartados abiertos</span>
            <strong><?= number_format((int) $stats['apartados'], 0, '.', ',') ?></strong>
            <small>Con saldo pendiente</small>
        </div>
        <div class="pending-stat pending-stat-money">
            <span>Por cobrar</span>
            <strong>₡<?= $fmt($stats['monto_por_cobrar']) ?></strong>
            <small><?= $stats['fecha_mas_antigua'] ? 'Más antiguo: ' . date('d/m/Y', strtotime((string) $stats['fecha_mas_antigua'])) : 'Sin pendientes' ?></small>
        </div>
    </div>

    <div class="pending-apartados-notice">
        <div>
            <i class="bi bi-info-circle"></i>
            <span>Los apartados con abonos se administran en su sección específica, donde podés registrar abonos y ver el historial completo.</span>
        </div>
        <button type="button" class="btn btn-link btn-sm irApartadosPendiente">Abrir apartados <i class="bi bi-arrow-right"></i></button>
    </div>

    <div class="card sec-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="sec-title"><i class="bi bi-receipt"></i> Pendientes</h4>
            <span class="sec-count" id="pendientesTotal"><?= (int) ($paginacion['total'] ?? 0) ?> pendientes</span>
        </div>
        <div class="card-body">
            <div class="sec-toolbar">
                <form id="pendientesFiltros" class="sec-filtros">
                    <input type="hidden" name="vistaPendiente" id="pendientesVistaInput" value="<?= htmlspecialchars((string) ($pendientesVista ?? 'activos'), ENT_QUOTES, 'UTF-8') ?>">
                    <label class="filtro-campo filtro-busqueda">
                        <span>Buscar</span>
                        <input type="search" class="form-control form-control-sm" name="busqueda" id="pendientesBuscar"
                               placeholder="Número de factura, cliente o cédula…" value="<?= htmlspecialchars($pendientesBusqueda ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <label class="filtro-campo">
                        <span>Situación</span>
                        <select class="form-control form-control-sm" name="estadoPendiente" id="pendientesEstado">
                            <option value="todos" <?= $estadoPendiente === 'todos' ? 'selected' : '' ?>>Todos</option>
                            <option value="envios_listos" <?= $estadoPendiente === 'envios_listos' ? 'selected' : '' ?>>Envíos listos para entregar</option>
                            <option value="envios_sin_pago" <?= $estadoPendiente === 'envios_sin_pago' ? 'selected' : '' ?>>Envíos por cobrar</option>
                            <option value="apartados" <?= $estadoPendiente === 'apartados' ? 'selected' : '' ?>>Solo apartados</option>
                        </select>
                    </label>
                    <label class="filtro-campo">
                        <span>Tipo</span>
                        <select class="form-control form-control-sm" name="tipoPendiente" id="pendientesTipo">
                            <option value="0" <?= (int) ($pendientesTipo ?? 0) === 0 ? 'selected' : '' ?>>Todos</option>
                            <option value="2" <?= (int) ($pendientesTipo ?? 0) === 2 ? 'selected' : '' ?>>Envío</option>
                            <option value="3" <?= (int) ($pendientesTipo ?? 0) === 3 ? 'selected' : '' ?>>Apartado</option>
                        </select>
                    </label>
                    <label class="filtro-campo">
                        <span>Mostrar</span>
                        <select class="form-control form-control-sm" name="porPagina" id="pendientesPorPagina">
                            <?php foreach (array(20, 50, 100) as $n) : ?>
                                <option value="<?= $n ?>" <?= (int) ($porPagina ?? 20) === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="sec-acciones">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                        <button type="button" class="btn btn-link btn-sm" id="pendientesLimpiar">Limpiar</button>
                    </div>
                </form>
                <div class="sec-resumen" id="pendientesResumen">
                    <?= (int) ($paginacion['total'] ?? 0) ?> factura(s) pendiente(s)
                </div>
            </div>
            <div id="pendientesTablaWrap">
                <?php include __DIR__ . '/facturasTable.php'; ?>
            </div>
        </div>
    </div>
</div>
<?php if (!empty($_SESSION['permisos']['Apartados_modulo']) && !empty($_SESSION['idcaja'])) : ?>
    <input type="hidden" id="InputVendedorFact" value="<?= htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-vendedor="<?= (int) ($_SESSION['id'] ?? 0) ?>">
    <input type="hidden" id="fac_cliente_input" value="" data-cliente="">
    <?php include(self::modal('modalAbonarApartado')) ?>
<?php endif; ?>
<?php include(self::modal('modalVerProductosPendientes')) ?>
<?php include_once(self::modal('modalConsultaCuenta')) ?>
