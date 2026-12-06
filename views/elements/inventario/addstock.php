<?php
$puedeVerPrecios = array_key_exists("stock_ver_precios", $_SESSION['permisos']);
$puedeCambiarPrecios = array_key_exists("stock_cambiar_precios", $_SESSION['permisos']);
$puedeAgregarStock = array_key_exists("stock_agregar", $_SESSION['permisos']);
?>
<div class="stock-hub">
    <div class="stock-head">
        <div>
            <span class="stock-eyebrow"><i class="bi bi-boxes"></i> Inventario</span>
            <h3>Stock y precios</h3>
            <p>Revisá existencias, mínimos y precio de venta.</p>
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
            <button type="button" data-stock-filter="bajo">Bajo mínimo</button>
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

<?php if ($puedeVerPrecios) : ?>
    <div class="modal fade stock-advanced-modal" id="stockAdvancedPriceModal" tabindex="-1" role="dialog" aria-labelledby="stockAdvancedPriceTitle" aria-hidden="true" data-puede-editar="<?= $puedeCambiarPrecios ? '1' : '0' ?>">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="stockAdvancedPriceTitle"><i class="bi bi-sliders"></i> Precios avanzados</h5>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="stock-advanced-product">
                        <span class="stock-advanced-product-label">Producto</span>
                        <strong id="stockAdvancedProductName">—</strong>
                    </div>
                    <input type="hidden" id="stockAdvancedId" value="">
                    <div class="stock-advanced-grid">
                        <label class="stock-advanced-field">
                            <span>Costo sin IVA</span>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">₡</span></div>
                                <input type="text" class="form-control stock-adv-input" id="stockAdvancedCosto" inputmode="decimal" autocomplete="off">
                            </div>
                        </label>
                        <label class="stock-advanced-field">
                            <span>Precio unitario</span>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">₡</span></div>
                                <input type="text" class="form-control stock-adv-input" id="stockAdvancedUnitario" inputmode="decimal" autocomplete="off">
                            </div>
                        </label>
                        <label class="stock-advanced-field stock-advanced-field-suggested">
                            <span>Precio sugerido</span>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">₡</span></div>
                                <input type="text" class="form-control stock-adv-input" id="stockAdvancedSugerido" inputmode="decimal" autocomplete="off">
                            </div>
                        </label>
                    </div>
</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="btnStockRecalcSugerido">
                        <i class="bi bi-calculator"></i> Recalcular sugerido
                    </button>
                    <button type="button" class="btn btn-primary" id="btnStockSaveAdvanced">
                        <i class="bi bi-check2"></i> Guardar avanzados
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
