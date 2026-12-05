<div class="stock-hub">
    <div class="stock-head">
        <div>
            <span class="stock-eyebrow"><i class="bi bi-boxes"></i> Inventario</span>
            <h3>Stock y precios</h3>
            <p>Revisá existencias, mínimos y precios de venta. Los precios se manejan sin IVA; el IVA se agrega al facturar.</p>
        </div>
    </div>

    <div class="stock-toolbar">
        <div class="stock-search">
            <i class="bi bi-search"></i>
            <input autocomplete="off" type="text" class="form-control inputSearchPagination" id="productSearchStockInventario" placeholder="Buscar producto por nombre, código o marca...">
        </div>
        <div class="product-stock-filter" data-stock-context="stock" role="group" aria-label="Filtrar por stock">
            <button type="button" class="active" data-stock-filter="all">Todos</button>
            <button type="button" data-stock-filter="con">Con stock</button>
            <button type="button" data-stock-filter="sin">Sin stock</button>
        </div>
        <label class="product-switch-row stock-inactive-switch">
            <span class="product-switch">
                <input class="form-check-input" type="checkbox" id="checkestado" value="">
                <span class="product-switch-track"></span>
            </span>
            <span class="product-switch-copy"><strong>Mostrar inactivos</strong><small>Incluye productos desactivados.</small></span>
        </label>
    </div>

    <div class="stock-table-card">
        <div class="loadTable">
            <?php include(self::element('inventario/productosTableStock')) ?>
        </div>
    </div>
</div>
