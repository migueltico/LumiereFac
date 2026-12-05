<div class="card sec-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h4 class="sec-title"><i class="bi bi-printer"></i> Reimpresión de facturas</h4>
        <span class="sec-count" id="reprintTotal"><?= (int) ($paginacion['total'] ?? 0) ?> facturas</span>
    </div>
    <div class="card-body">
        <div class="alert alert-warning py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle"></i>
            Los recibos de abonos o apartados pueden no imprimirse correctamente.
        </div>
        <div class="sec-toolbar">
            <form id="reprintFiltros" class="sec-filtros">
                <label class="filtro-campo filtro-busqueda">
                    <span>Buscar</span>
                    <input type="search" class="form-control form-control-sm" name="busqueda" id="reprintBuscar"
                           placeholder="Número de factura o cliente…" value="<?= htmlspecialchars($reprintBusqueda ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label class="filtro-campo">
                    <span>Mostrar</span>
                    <select class="form-control form-control-sm" name="porPagina" id="reprintPorPagina">
                        <?php foreach (array(20, 50, 100) as $n) : ?>
                            <option value="<?= $n ?>" <?= (int) ($porPagina ?? 20) === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="sec-acciones">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Buscar</button>
                    <button type="button" class="btn btn-link btn-sm" id="reprintLimpiar">Limpiar</button>
                </div>
            </form>
            <div class="sec-resumen" id="reprintResumen"><?= (int) ($paginacion['total'] ?? 0) ?> factura(s) reimprimible(s)</div>
        </div>
        <div id="reprintLista">
            <?php include __DIR__ . '/lastFactRePrint.php'; ?>
        </div>
    </div>
</div>

<?php include_once(self::modal('modalDetalleFactura')) ?>
<?php include_once(self::modal('modalXmlFactura')) ?>

