<div class="products-hub">
    <div class="products-hero">
        <div>
            <span class="products-eyebrow"><i class="bi bi-box-seam"></i> Inventario</span>
            <h3>Productos</h3>
            <p>Administrá el catálogo, precios, stock y datos fiscales.</p>
        </div>
        <div class="products-actions">
            <?php if (array_key_exists("inv_crear", $_SESSION['permisos'])) : ?>
                <button type="button" class="btn btn-primary" id="newProduct" data-toggle="modal" data-target="#addProduct">
                    <i class="bi bi-plus-lg"></i> Nuevo producto
                </button>
            <?php endif; ?>
            <button type="button" id="btnEntradaCompra" class="btn btn-outline-primary" title="Registrar entrada de inventario por compra">
                <i class="bi bi-box-arrow-in-down"></i> Entrada por compra
            </button>
            <button type="button" class="btn btn-outline-secondary" id="newTraslado" data-toggle="modal" data-target="#traslado_modal" title="Crear traslado">
                <i class="bi bi-shop"></i> Traslado
            </button>
            <button type="button" id="btnRefrescarProducto" class="btn btn-outline-secondary" title="Refrescar productos">
                <i class="bi bi-arrow-clockwise"></i> Refrescar
            </button>
        </div>
    </div>

    <div class="products-toolbar">
        <div class="products-search">
            <i class="bi bi-search"></i>
            <input type="text" autocomplete="off" class="form-control inputSearchPagination" id="productSearch" placeholder="Buscar por descripción, código o marca...">
        </div>
        <div class="product-stock-filter" data-stock-context="products" role="group" aria-label="Filtrar por stock">
            <button type="button" class="active" data-stock-filter="all">Todos</button>
            <button type="button" data-stock-filter="con">Con stock</button>
            <button type="button" data-stock-filter="sin">Sin stock</button>
        </div>
        <label class="product-switch-row products-inactive-switch">
            <span class="product-switch">
                <input class="form-check-input" type="checkbox" id="checkestado" value="">
                <span class="product-switch-track"></span>
            </span>
            <span class="product-switch-copy"><strong>Mostrar inactivos</strong><small>Incluye productos desactivados.</small></span>
        </label>
    </div>

    <div class="products-table-card">
        <div class="loadTable">
            <?php include(self::element('inventario/productosTable')) ?>
        </div>
    </div>

    <?php include_once(self::element('inventario/allModals')) ?>
</div>
