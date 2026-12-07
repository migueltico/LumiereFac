<?php
/*
 * Flujo principal de Stock y precios.
 * Los campos históricos de costo, precio unitario y precio sugerido se
 * conservan fuera de esta tabla, en la herramienta avanzada. El cálculo
 * sugerido no se aplica automáticamente.
 */
$products = $products ?? array();
$paginationInfo = $paginationInfo ?? array('cantidad' => count($products));
$porPagina = $porPagina ?? 20;
$puedeVerPrecios = array_key_exists("stock_ver_precios", $_SESSION['permisos']);
$puedeCambiarPrecios = array_key_exists("stock_cambiar_precios", $_SESSION['permisos']);
$puedeModificarPrecio = array_key_exists("modificar_precio", $_SESSION['permisos']);
$puedeAgregarStock = array_key_exists("stock_agregar", $_SESSION['permisos']);

$totalPagina = count($products);
$sinStock = 0;
$bajoMinimo = 0;
$disponibles = 0;
foreach ($products as $productoResumen) {
    $stockResumen = (int) ($productoResumen['stock'] ?? 0);
    $minimoResumen = (int) ($productoResumen['min_stock'] ?? 0);
    if ($stockResumen <= 0) {
        $sinStock++;
    } elseif ($minimoResumen > 0 && $stockResumen <= $minimoResumen) {
        $bajoMinimo++;
    } else {
        $disponibles++;
    }
}
?>
<div class="table-responsive stock-table-wrap">
    <div class="urlPagination" data-url="/inventario/search/stock"></div>

    <div class="stock-table-meta">
        <div class="stock-summary" aria-label="Resumen de esta página">
            <span class="stock-summary-item"><strong><?= (int) $totalPagina ?></strong> en esta página</span>
            <span class="stock-summary-item is-ok"><strong><?= (int) $disponibles ?></strong> disponibles</span>
            <span class="stock-summary-item is-warn"><strong><?= (int) $bajoMinimo ?></strong> bajo mínimo</span>
            <span class="stock-summary-item is-danger"><strong><?= (int) $sinStock ?></strong> sin stock</span>
        </div>
        <div class="stock-table-actions">
            <span>Total de productos: <strong><?= (int) ($paginationInfo['cantidad'] ?? 0) ?></strong></span>
            <label>Mostrar
                <select class="form-control form-control-sm porPaginaInventario">
                    <?php foreach (array(20, 50, 100) as $n) : ?>
                        <option value="<?= $n ?>" <?= (int) $porPagina === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
    </div>

    <table class="table sort stock-table" id="sortable">
        <thead>
            <tr>
                <th scope="col" data-type="0">Producto</th>
                <th scope="col" data-type="1" class="stock-col-stock">Stock</th>
                <th scope="col" data-type="1" class="stock-col-price"><span class="stock-th-long">Precio venta s/IVA</span><span class="stock-th-short">Precio</span></th>
                <th scope="col" data-type="0" data-sort="false" class="stock-col-actions">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)) : ?>
                <tr data-empty="1">
                    <td colspan="4">
                        <div class="stock-empty">
                            <i class="bi bi-search"></i>
                            <strong>No hay productos con esos filtros</strong>
                            <span>Probá con otra búsqueda o cambiá el filtro de stock.</span>
                        </div>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($products as $product) : ?>
                    <?php
                    $id = (int) $product['idproducto'];
                    $urls = explode(",", (string) ($product['image_url'] ?? ''));
                    $imagen = trim((string) ($urls[0] ?? ''));
                    $stock = (int) ($product['stock'] ?? 0);
                    $minimo = (int) ($product['min_stock'] ?? 0);
                    $costo = (float) ($product['precio_costo'] ?? 0);
                    $unitario = (float) ($product['precio_unitario'] ?? 0);
                    $sugerido = (float) ($product['precio_sugerido'] ?? 0);
                    $venta = (float) ($product['precio_venta'] ?? 0);
                    $inactivo = (int) ($product['estado'] ?? 1) === 0;
                    $esNuevo = (string) ($product['isNew'] ?? '0') === '1';
                    // El servidor solo acepta cambiar el precio de un producto
                    // existente con el permiso modificar_precio. La tabla no
                    // ofrece una edición que después va a ser rechazada.
                    $precioEditable = $puedeCambiarPrecios && ($esNuevo || $puedeModificarPrecio);
                    if ($stock <= 0) {
                        $estadoStock = 'agotado';
                        $estadoTexto = 'Agotado';
                    } elseif ($minimo > 0 && $stock <= $minimo) {
                        $estadoStock = 'bajo';
                        $estadoTexto = 'Bajo mínimo';
                    } else {
                        $estadoStock = 'disponible';
                        $estadoTexto = 'Disponible';
                    }
                    ?>
                    <tr class="stock-row" data-product-id="<?= $id ?>" data-product-name="<?= htmlspecialchars((string) $product['descripcion'], ENT_QUOTES, 'UTF-8') ?>" data-product-code="<?= htmlspecialchars((string) ($product['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <td class="stock-product-cell">
                            <div class="stock-product-main">
                                <button type="button" class="stock-product-thumb SeeImgProduct" data-urls="<?= htmlspecialchars((string) ($product['image_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-name="<?= htmlspecialchars((string) $product['descripcion'], ENT_QUOTES, 'UTF-8') ?>" data-idProductEdit="<?= $id ?>" title="Ver imágenes">
                                    <?php if ($imagen !== '') : ?>
                                        <img src="<?= htmlspecialchars($imagen, ENT_QUOTES, 'UTF-8') ?>" alt="">
                                    <?php else : ?>
                                        <img src="/public/assets/img/not-found.png" alt="">
                                    <?php endif; ?>
                                </button>
                                <div class="stock-product-copy">
                                    <div class="stock-product-title">
                                        <?= htmlspecialchars((string) $product['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($product['isNew'])) : ?><span class="stock-flag is-new">Nuevo</span><?php endif; ?>
                                        <?php if ($inactivo) : ?><span class="stock-flag is-inactive">Inactivo</span><?php endif; ?>
                                    </div>
                                    <div class="stock-product-meta">
                                        <span>Código <strong><?= htmlspecialchars((string) ($product['codigo'] ?? $id), ENT_QUOTES, 'UTF-8') ?></strong></span>
                                        <span>ID <strong><?= $id ?></strong></span>
                                        <?php if (!empty($product['estilo'])) : ?><span class="stock-chip"><?= htmlspecialchars((string) $product['estilo'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                                        <?php if (!empty($product['talla'])) : ?><span class="stock-chip">Talla <?= htmlspecialchars((string) $product['talla'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="stock-stock-cell stock-stock-<?= $estadoStock ?>" data-value="<?= $stock ?>">
                            <div class="stock-inline-main">
                                <strong id="StockInner_<?= $id ?>" class="stock-current"><?= $stock ?></strong>
                                <span class="stock-status"><?= $estadoTexto ?></span>
                                <?php if ($puedeAgregarStock) : ?>
                                    <button type="button" class="stock-icon-action addStockBtn" id="btnAddStock_<?= $id ?>" data-id="<?= $id ?>" title="Agregar stock">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="stock-min-row">
                                <span>Mín. <strong id="MinStockInner_<?= $id ?>"><?= $minimo ?></strong></span>
                                <?php if ($puedeAgregarStock) : ?>
                                    <button type="button" class="stock-inline-action addMinStockBtn" id="btnAddMinStock_<?= $id ?>" data-id="<?= $id ?>" title="Cambiar stock mínimo">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td class="stock-price-cell" data-value="<?= number_format($venta, 2, '.', '') ?>">
                            <div class="stock-price-main">
                                <?php if ($precioEditable) : ?>
                                    <input type="text"
                                           class="form-control stock-sale-price"
                                           id="precioVenta_<?= $id ?>"
                                           value="<?= number_format($venta, 2, '.', '') ?>"
                                           data-original="<?= number_format($venta, 2, '.', '') ?>"
                                           inputmode="decimal"
                                           autocomplete="off"
                                           aria-label="Precio de venta sin IVA"
                                           title="Precio de venta sin IVA">
                                    <div class="stock-price-actions">
                                        <button type="button" class="stock-save-btn btnSaveProductPrice" id="btnSaveProductPrice<?= $id ?>" data-id="<?= $id ?>" title="Guardar precio">
                                            <i class="bi bi-check2"></i>
                                        </button>
                                        <button type="button" class="stock-revert-btn" data-id="<?= $id ?>" title="Descartar cambio">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                <?php else : ?>
                                    <input type="hidden" id="precioVenta_<?= $id ?>" value="<?= number_format($venta, 2, '.', '') ?>">
                                    <span class="stock-price-readonly">₡<?= number_format($venta, 2, '.', ',') ?></span>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" id="costo_<?= $id ?>" value="<?= number_format($costo, 2, '.', '') ?>">
                            <input type="hidden" id="unitario_<?= $id ?>" value="<?= number_format($unitario, 2, '.', '') ?>">
                            <input type="hidden" id="sugerido_<?= $id ?>" value="<?= number_format($sugerido, 2, '.', '') ?>">
                        </td>

                        <td class="stock-actions-cell">
                            <div class="stock-actions">
                                <?php if ($puedeVerPrecios) : ?>
                                    <button type="button" class="stock-advanced-btn stockAdvancedBtn" data-id="<?= $id ?>" title="Precios avanzados">
                                        <i class="bi bi-sliders"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <div class="paginacion-inventario">
        <?php include __DIR__ . '/../shared/paginacion.php'; ?>
    </div>
</div>
