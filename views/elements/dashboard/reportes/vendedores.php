<div class="dashboard-report" data-report="vendedores">
    <div class="report-head">
        <div>
            <h4>Vendedores</h4>
            <p>Rendimiento del equipo por período: facturas, ventas y ticket promedio.</p>
        </div>
        <div class="report-cache">
            <span data-cache-label>Consultando datos…</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-report-refresh>
                <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
        </div>
    </div>

    <div class="card report-filter-card">
        <div id="reporteVendedoresFiltro"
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
                    <h5>Ventas por vendedor</h5>
                    <small>Monto vendido en el período</small>
                </div>
                <div class="report-chart report-chart-lg"><canvas id="reporteVendedoresBarras"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Participación</h5>
                    <small>Distribución de las ventas</small>
                </div>
                <div class="report-chart report-chart-lg"><canvas id="reporteVendedoresParticipacion"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Ventas del período</h5>
                    <small>Total diario de facturación</small>
                </div>
                <div class="report-chart report-chart-md"><canvas id="reporteVendedoresDiario"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Resumen</h5>
                    <small>Indicadores del equipo</small>
                </div>
                <div class="report-summary" data-summary></div>
            </div>
        </div>
    </div>

    <div class="card report-card">
        <div class="report-card-head report-table-head">
            <div>
                <h5>Detalle por vendedor</h5>
                <small>Ordenado por monto vendido</small>
            </div>
            <span class="report-count" data-count></span>
        </div>
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                    <tr>
                        <th>Vendedor</th>
                        <th class="text-right">Facturas</th>
                        <th class="text-right">Ventas</th>
                        <th class="text-right">Ticket promedio</th>
                        <th class="text-right">Participación</th>
                    </tr>
                </thead>
                <tbody data-table></tbody>
            </table>
        </div>
        <div class="report-empty d-none" data-empty>No hay ventas en el período seleccionado.</div>
    </div>
</div>
