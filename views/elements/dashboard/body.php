<div class="col-lg-12 col-md-12 col-sm-12">
    <div class="dashboard-cache-bar d-flex justify-content-end align-items-center mb-2">
        <span id="dashboardCacheInfo" class="text-muted small mr-3" title="El dashboard se recalcula como máximo 3 veces al día">
            Consultando estado del caché…
        </span>
        <button type="button" id="dashboardCacheRefresh" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-clockwise"></i> Refrescar caché
        </button>
    </div>
    <div class="row">
        <div class=" col-6">
            <div class="card p-5  shadow">
                <canvas id="getMoreSalesPerMonth" style="display: block; width:100%; height: 500px;"></canvas>
            </div>
        </div>
        <div class="col-6">
            <div class="card p-5  shadow">
                <canvas id="getLastWeekSales" style="display: block; width:100%; height: 500px;"></canvas>
            </div>
        </div>
    </div>
</div>