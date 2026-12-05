<div class="modal fade product-modal" id="EditProduct" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <span class="product-eyebrow">Inventario</span>
          <h5 class="modal-title" id="editIdProducto">Editar producto</h5>
          <p class="product-modal-subtitle">Actualizá la información del producto y sus datos fiscales.</p>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <?php $dbEdit = $GLOBALS["DB_NAME"][$_SESSION['db']]; ?>
      <form id="EditProductForm" enctype="multipart/form-data" method="post">
        <input type="hidden" name="idproducto" id="EditProduct_idproducto">
        <div class="modal-body">
          <div class="product-form-columns">
            <div class="product-form-main">
              <section class="product-form-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-tag"></i></span><div><h6>Información del producto</h6><small>Nombre y datos comerciales.</small></div></div>
                </div>
                <div class="product-fields">
                  <label class="product-field product-field-full"><span>Descripción</span><input type="text" id="EditProduct_descripcion" name="descripcion" class="form-control"></label>
                  <label class="product-field"><span>Descripción corta</span><input type="text" id="EditProduct_descripcion_short" maxlength="30" name="descripcion_short" class="form-control" placeholder="Máximo 30 caracteres"></label>
                  <label class="product-field"><span>Marca</span><input type="text" name="marca" class="form-control" id="EditProduct_marca"></label>
                  <label class="product-field"><span>Estilo</span><input type="text" name="estilo" class="form-control" id="EditProduct_estilo"></label>
                  <label class="product-field product-field-full">
                    <span>Código de barras</span>
                    <div class="input-group">
                      <input id="EditProduct_txtcodigoBarra" name="codigoBarras" type="text" class="form-control" autocomplete="off">
                      <div class="input-group-append"><button class="btn btn-outline-secondary" type="button" id="EditProduct_generarCodigo"><i class="bi bi-upc-scan"></i> Generar</button></div>
                    </div>
                  </label>
                </div>
              </section>

              <section class="product-form-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-grid-3x3-gap"></i></span><div><h6>Clasificación y precios</h6><small>Categoría, talla, precio, descuento y oferta.</small></div></div>
                </div>
                <div class="product-fields">
                  <label class="product-field"><span>Categoría</span><select name="categoria" class="custom-select" id="EditProduct_cbCategoria"><option value="0">Seleccione una categoría</option><?php foreach ($categorias[$dbEdit]['data'] as $categoria) : ?><option value="<?= (int) $categoria['idcategoria'] ?>"><?= htmlspecialchars($categoria['descripcion'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                  <label class="product-field"><span>Lista de precio</span><select name="categoriaPrecio" class="custom-select" id="EditProduct_cbCategoriaPrecio"><option value="0">Seleccione una lista</option><?php foreach ($cat_precios[$dbEdit]['data'] as $cat_precio) : ?><option value="<?= (int) $cat_precio['idCategoriaPrecio'] ?>"><?= htmlspecialchars($cat_precio['descripcion'], ENT_QUOTES, 'UTF-8') ?><?= $_SESSION["idrol"] == 1 ? ' (' . htmlspecialchars($cat_precio['factor'], ENT_QUOTES, 'UTF-8') . ')' : '' ?></option><?php endforeach; ?></select></label>
                  <label class="product-field"><span>Talla</span><select name="talla" class="custom-select" id="EditProduct_cbTalla"><option value="0">Seleccione una talla</option><?php foreach ($tallas[$dbEdit]['data'] as $talla) : ?><option value="<?= (int) $talla['idtallas'] ?>"><?= htmlspecialchars($talla['descripcion'] == $talla['talla'] ? $talla['descripcion'] : $talla['descripcion'] . ' (' . $talla['talla'] . ')', ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                  <label class="product-field"><span>Descuento</span><select name="descuento" class="custom-select" id="EditProduct_cbDescuento"><option value="0">Sin descuento</option><?php foreach ($descuentos as $descuento) : ?><?php if ($descuento['iddescuento'] !== 0) : ?><option value="<?= (int) $descuento['iddescuento'] ?>"><?= htmlspecialchars($descuento['descripcion'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($descuento['descuento'], ENT_QUOTES, 'UTF-8') ?>%)</option><?php endif; ?><?php endforeach; ?></select></label>
                  <label class="product-field"><span>Oferta</span><select name="idOferta" class="custom-select" id="EditProduct_cbOferta"><option value="0">Sin oferta</option><?php foreach ($ofertas as $oferta) : ?><?php if ($oferta['iddescuento'] !== 0) : ?><option value="<?= (int) $oferta['idOferta'] ?>"><?= htmlspecialchars($oferta['nombreOferta'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($oferta['descuento'], ENT_QUOTES, 'UTF-8') ?>%)</option><?php endif; ?><?php endforeach; ?></select></label>
                </div>
              </section>
            </div>

            <aside class="product-form-side">
              <section class="product-form-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-percent"></i></span><div><h6>Impuestos y CABYS</h6><small>El precio de venta se maneja sin IVA; el impuesto se agrega en la factura.</small></div></div>
                </div>
                <div class="product-tax-block">
                  <label class="product-switch-row">
                    <span class="product-switch"><input type="checkbox" name="iva" id="EditProduct_iva"><span class="product-switch-track"></span></span>
                    <span class="product-switch-copy"><strong>Este producto lleva IVA</strong><small>Si está apagado, se trata como exento.</small></span>
                  </label>
                  <label class="product-field"><span>Porcentaje de IVA</span><div class="input-group"><input type="number" name="iva_valor" id="EditProduct_iva_valor" class="form-control" min="0" max="100" step="0.01" placeholder="13"><div class="input-group-append"><span class="input-group-text">%</span></div></div></label>
                  <label class="product-field"><span>Código CABYS <small>(opcional)</small></span><input type="text" id="EditProduct_cabys" name="cabys" maxlength="13" inputmode="numeric" class="form-control" placeholder="13 dígitos"><small>Opcional. Si facturás electrónicamente, asigná el código que corresponda.</small></label>
                </div>
              </section>

              <section class="product-form-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-image"></i></span><div><h6>Imágenes</h6><small>Administrá las fotos del producto.</small></div></div>
                </div>
                <div class="product-image-box">
                  <input type="file" multiple class="custom-file-input" id="EditProduct_filesImages" accept="image/gif, image/jpeg, image/png">
                  <label class="product-file-label" for="EditProduct_filesImages"><i class="bi bi-cloud-arrow-up"></i><span>Seleccionar imágenes</span><small>GIF, JPG o PNG</small></label>
                  <input type="file" name="file[]" multiple id="EditProduct_filesImageHidden" hidden accept="image/gif, image/jpeg, image/png">
                  <div id="EditProduct_imageContainer" class="product-image-preview"></div>
                </div>
              </section>

              <section class="product-form-section">
                <label class="product-switch-row product-status-switch">
                  <span class="product-switch"><input type="checkbox" name="estado" id="EditProduct_editEstadoCheck"><span class="product-switch-track"></span></span>
                  <span class="product-switch-copy"><strong>Producto activo</strong><small>Disponible para vender.</small></span>
                </label>
              </section>
            </aside>
          </div>
        </div>
      </form>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cerrar</button>
        <?php if (array_key_exists("inv_editar", $_SESSION['permisos'])) : ?>
          <button id="EditProductFormBtn" type="button" class="btn btn-primary"><i class="bi bi-check2"></i> Guardar cambios</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
