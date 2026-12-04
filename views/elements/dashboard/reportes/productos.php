<div class="dashboard-report" data-report="productos">
    <div class="report-head">
        <div>
            <h4>Productos</h4>
            <p>Qué se vendió, cuánto representó y cómo se comportó el período.</p>
        </div>
        <div class="report-cache">
            <span data-cache-label>Consultando datos…</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-report-refresh>
                <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
        </div>
    </div>

    <div class="card report-filter-card">
        <div id="reporteProductosFiltro"
             data-start="<?= htmlspecialchars($rangoInicio, ENT_QUOTES, 'UTF-8') ?>"
             data-end="<?= htmlspecialchars($rangoFin, ENT_QUOTES, 'UTF-8') ?>"></div>
    </div>

    <div class="report-kpis" data-kpis>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
    </div>

    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Productos con más ventas</h5>
                    <small>Por monto vendido en el período</small>
                </div>
                <div class="report-chart report-chart-lg"><canvas id="reporteProductosBarras"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Ventas por categoría</h5>
                    <small>Participación del período</small>
                </div>
                <div class="report-chart report-chart-lg"><canvas id="reporteProductosCategorias"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Ventas por día</h5>
                    <small>Evolución del período seleccionado</small>
                </div>
                <div class="report-chart report-chart-md"><canvas id="reporteProductosDiario"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Datos del período</h5>
                    <small>Promedios y participación</small>
                </div>
                <div class="report-summary" data-summary></div>
            </div>
        </div>
    </div>

    <div class="card report-card">
        <div class="report-card-head report-table-head">
            <div>
                <h5>Detalle de productos</h5>
                <small>Hasta 100 productos ordenados por ventas</small>
            </div>
            <span class="report-count" data-count></span>
        </div>
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Código</th>
                        <th class="text-right">Unidades</th>
                        <th class="text-right">Ventas</th>
                        <th class="text-right">Facturas</th>
                        <th class="text-right">Stock</th>
                    </tr>
                </thead>
                <tbody data-table></tbody>
            </table>
        </div>
        <div class="report-empty d-none" data-empty>No hay ventas de productos en el período seleccionado.</div>
    </div>
</div>
