<div class="dashboard-report" data-report="mensuales">
    <div class="report-head">
        <div>
            <h4>Mensuales</h4>
            <p>Ventas mes a mes y comparación con el año anterior.</p>
        </div>
        <div class="report-cache">
            <span data-cache-label>Consultando datos…</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-report-refresh>
                <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
        </div>
    </div>

    <div class="card report-filter-card">
        <div class="report-year-filter">
            <label for="reporteMensualesAnio">Año</label>
            <select id="reporteMensualesAnio" class="custom-select custom-select-sm">
                <?php for ($anioOpcion = (int) $anio; $anioOpcion >= (int) $anio - 5; $anioOpcion--) : ?>
                    <option value="<?= $anioOpcion ?>" <?= $anioOpcion === (int) $anio ? 'selected' : '' ?>><?= $anioOpcion ?></option>
                <?php endfor; ?>
            </select>
            <button type="button" class="btn btn-primary btn-sm" id="reporteMensualesAplicar">
                <i class="bi bi-funnel"></i> Aplicar
            </button>
            <span class="report-year-note">Comparado con <?= (int) $anio - 1 ?></span>
        </div>
    </div>

    <div class="report-kpis" data-kpis>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
    </div>

    <div class="card report-card mb-3">
        <div class="report-card-head">
            <h5>Ventas por mes</h5>
            <small>Barras: año seleccionado · línea: año anterior</small>
        </div>
        <div class="report-chart report-chart-lg"><canvas id="reporteMensualesChart"></canvas></div>
    </div>

    <div class="card report-card">
        <div class="report-card-head report-table-head">
            <div>
                <h5>Detalle mensual</h5>
                <small>Facturación, unidades y ticket promedio</small>
            </div>
            <span class="report-count" data-count></span>
        </div>
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                    <tr>
                        <th>Mes</th>
                        <th class="text-right">Facturas</th>
                        <th class="text-right">Unidades</th>
                        <th class="text-right">Ventas</th>
                        <th class="text-right">Ticket promedio</th>
                        <th class="text-right">vs año anterior</th>
                    </tr>
                </thead>
                <tbody data-table></tbody>
            </table>
        </div>
    </div>
</div>
