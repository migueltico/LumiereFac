<div class="dashboard-general">
    <div class="report-head dashboard-general-head">
        <div>
            <h4>General</h4>
            <p>Resumen del negocio y actividad reciente.</p>
        </div>
        <div class="report-cache">
            <span id="dashboardResumenActualizado">Consultando resumen…</span>
            <button type="button" id="dashboardCacheRefresh" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
        </div>
    </div>

    <div class="report-kpis" id="dashboardResumenKpis">
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
        <div class="report-kpi report-kpi-placeholder"></div>
    </div>

    <div class="dashboard-operativo" id="dashboardOperativo">
        <span class="dashboard-op-chip">Consultando cajas y pendientes…</span>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Productos con mayor venta</h5>
                    <small>Últimos 30 días</small>
                </div>
                <div class="report-chart report-chart-lg"><canvas id="getMoreSalesPerMonth"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head">
                    <h5>Ventas de la semana</h5>
                    <small>Facturas por día</small>
                </div>
                <div class="report-chart report-chart-lg"><canvas id="getLastWeekSales"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head report-table-head">
                    <div>
                        <h5>Últimas ventas</h5>
                        <small>Movimientos recientes</small>
                    </div>
                    <a href="#/facturacion/historial/diario" class="report-link-small">Ver historial</a>
                </div>
                <div class="table-responsive">
                    <table class="table report-table mb-0">
                        <thead>
                            <tr>
                                <th>Factura</th>
                                <th>Cliente</th>
                                <th>Vendedor</th>
                                <th>Fecha</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody id="dashboardUltimasVentas">
                            <tr><td colspan="5" class="text-center text-muted py-4">Cargando ventas…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5 mb-3">
            <div class="card report-card h-100">
                <div class="report-card-head report-table-head">
                    <div>
                        <h5>Stock bajo</h5>
                        <small>Productos en o por debajo del mínimo</small>
                    </div>
                    <a href="#/inventario/listarproductos" class="report-link-small">Ver inventario</a>
                </div>
                <div class="dashboard-stock-list" id="dashboardStockBajo">
                    <div class="text-muted small py-4 text-center">Cargando inventario…</div>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-quicklinks">
        <a href="#/dashboard/productos" class="dashboard-quicklink">
            <span class="dashboard-quicklink-icon"><i class="bi bi-box-seam"></i></span>
            <span><strong>Productos</strong><small>Qué se vende mejor</small></span>
        </a>
        <a href="#/dashboard/vendedores" class="dashboard-quicklink">
            <span class="dashboard-quicklink-icon"><i class="bi bi-people"></i></span>
            <span><strong>Vendedores</strong><small>Rendimiento del equipo</small></span>
        </a>
        <a href="#/dashboard/mensuales" class="dashboard-quicklink">
            <span class="dashboard-quicklink-icon"><i class="bi bi-graph-up"></i></span>
            <span><strong>Mensuales</strong><small>Evolución del año</small></span>
        </a>
    </div>
</div>
