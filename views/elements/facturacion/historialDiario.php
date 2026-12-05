<div class="card sec-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h4 class="sec-title"><i class="bi bi-clock-history"></i> Historial de facturas</h4>
        <span class="sec-count" id="historialTotal"><?= (int) ($paginacion['total'] ?? 0) ?> facturas</span>
    </div>
    <div class="card-body">
        <div class="sec-toolbar">
            <form id="historialFiltros">
                <div id="historialFiltroFecha"
                     data-start="<?= htmlspecialchars($historialRango['start'] ?? date('Y-m-d', strtotime('-30 days')), ENT_QUOTES, 'UTF-8') ?>"
                     data-end="<?= htmlspecialchars($historialRango['end'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"></div>
                <div class="sec-filtros mt-2">
                    <label class="filtro-campo filtro-busqueda">
                        <span>Buscar</span>
                        <input type="search" class="form-control form-control-sm" name="busqueda" id="historialBuscar"
                               placeholder="Número de factura o cliente…" value="<?= htmlspecialchars($historialBusqueda ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <label class="filtro-campo">
                        <span>Tipo</span>
                        <select class="form-control form-control-sm" name="tipo" id="historialTipo">
                            <option value="0" <?= (int) ($historialTipo ?? 0) === 0 ? 'selected' : '' ?>>Todos</option>
                            <option value="1" <?= (int) ($historialTipo ?? 0) === 1 ? 'selected' : '' ?>>Local</option>
                            <option value="2" <?= (int) ($historialTipo ?? 0) === 2 ? 'selected' : '' ?>>Envío</option>
                            <option value="3" <?= (int) ($historialTipo ?? 0) === 3 ? 'selected' : '' ?>>Apartado</option>
                        </select>
                    </label>
                    <label class="filtro-campo">
                        <span>Mostrar</span>
                        <select class="form-control form-control-sm" name="porPagina" id="historialPorPagina">
                            <?php foreach (array(20, 50, 100) as $n) : ?>
                                <option value="<?= $n ?>" <?= (int) ($porPagina ?? 20) === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="sec-acciones">
                        <button type="submit" class="btn btn-primary btn-sm" id="buscarFacturasHistorial"><i class="bi bi-search"></i> Buscar</button>
                        <button type="button" class="btn btn-link btn-sm" id="historialLimpiar">Limpiar</button>
                    </div>
                </div>
            </form>
            <div class="sec-resumen" id="historialResumen">
                <?= (int) ($paginacion['total'] ?? 0) ?> factura(s) en el período
            </div>
        </div>
        <div id="historialDiarioContent">
            <?php include __DIR__ . '/historialDiarioRows.php'; ?>
        </div>
    </div>
</div>

<?php include_once(self::modal('modalDetalleFactura')) ?>
<?php include_once(self::modal('modalXmlFactura')) ?>

