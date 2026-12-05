<div class="modal fade product-modal" id="addProduct" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <span class="product-eyebrow">Inventario</span>
          <h5 class="modal-title">Nuevo producto</h5>
          <p class="product-modal-subtitle">Completá la información comercial, fiscal y de inventario.</p>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <form id="AddProductForm" enctype="multipart/form-data" method="post">
        <div class="modal-body">
          <?php
          $dbSession = $_SESSION["db"];
          $dbs_string = "";
          foreach ($GLOBALS['DB_NAME'] as $namedb => $db) {
              if (($dbSession != 'TestDB' || $dbSession != 'TestDB2') && ($db != "testdb" && $db != "testdb2")) {
                  $dbs_string .= $db . ";";
              } else if (($dbSession == 'TestDB' || $dbSession == 'TestDB2')) {
                  $dbs_string .= $db . ";";
              }
          }
          $dbs_string = rtrim($dbs_string, ";");
          ?>
          <input type="hidden" id="dbs_product" value="<?= htmlspecialchars($dbs_string, ENT_QUOTES, 'UTF-8') ?>">

          <section class="product-form-section">
            <div class="product-section-head">
              <div><span class="product-section-icon"><i class="bi bi-shop"></i></span><div><h6>Tiendas</h6><small>Elegí dónde se creará el producto.</small></div></div>
            </div>
            <div class="product-store-list">
              <?php foreach ($GLOBALS['DB_NAME'] as $namedb => $db) : ?>
                <?php if ((($dbSession != 'TestDB' || $dbSession != 'TestDB2') && ($db != "testdb" && $db != "testdb2")) || ($dbSession == 'TestDB' || $dbSession == 'TestDB2')) : ?>
                  <label class="product-store-chip">
                    <input class="db_selected" data-db="<?= htmlspecialchars($db, ENT_QUOTES, 'UTF-8') ?>" type="checkbox" <?= $namedb == $_SESSION['db'] ? 'checked' : '' ?> id="check_<?= htmlspecialchars($db, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="product-store-check"><i class="bi bi-check-lg"></i></span>
                    <span><?= htmlspecialchars($namedb, ENT_QUOTES, 'UTF-8') ?></span>
                  </label>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </section>

          <div class="product-form-columns">
            <div class="product-form-main">
              <section class="product-form-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-tag"></i></span><div><h6>Información del producto</h6><small>Nombre y datos que verá el cliente.</small></div></div>
                </div>
                <div class="product-fields">
                  <label class="product-field product-field-full">
                    <span>Descripción <em>*</em></span>
                    <input type="text" id="addProduct_descripcion" name="descripcion" class="form-control" placeholder="Ej. Blusa manga corta estampada">
                  </label>
                  <label class="product-field">
                    <span>Descripción corta <em>*</em></span>
                    <input type="text" id="addProduct_descripcion_short" maxlength="30" name="descripcion_short" class="form-control" placeholder="Máximo 30 caracteres">
                    <small>Se usa en listados y comprobantes.</small>
                  </label>
                  <label class="product-field">
                    <span>Código de barras <em>*</em></span>
                    <div class="input-group">
                      <input id="addProduct_txtcodigoBarra" name="codigoBarras" type="text" class="form-control" placeholder="Código o generar automático" autocomplete="off">
                      <div class="input-group-append"><button class="btn btn-outline-secondary" type="button" id="addProduct_generarCodigo"><i class="bi bi-upc-scan"></i> Generar</button></div>
                    </div>
                  </label>
                  <label class="product-field">
                    <span>Marca <em>*</em></span>
                    <input type="text" name="marca" class="form-control" id="addProduct_marca" placeholder="Ej. Lumiere">
                  </label>
                  <label class="product-field">
                    <span>Estilo <em>*</em></span>
                    <input type="text" name="estilo" class="form-control" id="addProduct_estilo" placeholder="Ej. Casual">
                  </label>
                </div>
              </section>

              <section class="product-form-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-grid-3x3-gap"></i></span><div><h6>Clasificación y precios</h6><small>Categoría, talla y lista de precio por tienda.</small></div></div>
                </div>
                <div class="product-fields product-fields-classification">
                  <?php if (!$hasMoreDb) : ?>
                    <div class="product-combo">
                      <label class="product-field">
                        <span>Categoría</span>
                        <select class="custom-select" id="addProduct_cbCategoria">
                          <option selected value="0">Seleccione una categoría</option>
                          <?php foreach ($categorias['data'] as $categoria) : ?>
                            <option value="<?= (int) $categoria['idcategoria'] ?>"><?= htmlspecialchars($categoria['descripcion'], ENT_QUOTES, 'UTF-8') ?></option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <label class="product-field">
                        <span>Lista de precio</span>
                        <select class="custom-select" id="addProduct_cbCategoriaPrecio">
                          <option selected value="0">Seleccione una lista</option>
                          <?php foreach ($cat_precios['data'] as $cat_precio) : ?>
                            <option value="<?= (int) $cat_precio['idCategoriaPrecio'] ?>"><?= htmlspecialchars($cat_precio['descripcion'], ENT_QUOTES, 'UTF-8') ?><?= $_SESSION['idrol'] == 1 ? ' (' . htmlspecialchars($cat_precio['factor'], ENT_QUOTES, 'UTF-8') . ')' : '' ?></option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <label class="product-field">
                        <span>Talla</span>
                        <select class="custom-select" id="addProduct_cbTalla">
                          <option selected value="0">Seleccione una talla</option>
                          <?php foreach ($tallas['data'] as $talla) : ?>
                            <option value="<?= (int) $talla['idtallas'] ?>"><?= htmlspecialchars($talla['descripcion'] == $talla['talla'] ? $talla['descripcion'] : $talla['descripcion'] . ' (' . $talla['talla'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                    </div>
                  <?php else : ?>
                    <?php foreach ($GLOBALS['DB_NAME'] as $dbName => $db) : ?>
                      <?php if ($db != "testdb") : ?>
                        <div class="product-combo <?= htmlspecialchars($db . "_selectCombo", ENT_QUOTES, 'UTF-8') ?> <?= $dbName != $_SESSION['db'] ? 'uncheck_db' : '' ?>" <?= $db != $GLOBALS['DB_NAME'][$_SESSION['db']] ? 'style="display:none"' : '' ?>>
                          <label class="product-field">
                            <span>Categoría · <?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?></span>
                            <select class="custom-select" id="addProduct_cbCategoria_<?= htmlspecialchars($db, ENT_QUOTES, 'UTF-8') ?>">
                              <option selected value="0">Seleccione una categoría</option>
                              <?php foreach ($categorias[$db]['data'] as $categoria) : ?>
                                <option value="<?= (int) $categoria['idcategoria'] ?>"><?= htmlspecialchars($categoria['descripcion'], ENT_QUOTES, 'UTF-8') ?></option>
                              <?php endforeach; ?>
                            </select>
                          </label>
                          <label class="product-field">
                            <span>Precio · <?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?></span>
                            <select class="custom-select" id="addProduct_cbCategoriaPrecio_<?= htmlspecialchars($db, ENT_QUOTES, 'UTF-8') ?>">
                              <option selected value="0">Seleccione una lista</option>
                              <?php foreach ($cat_precios[$db]['data'] as $cat_precio) : ?>
                                <option value="<?= (int) $cat_precio['idCategoriaPrecio'] ?>"><?= htmlspecialchars($cat_precio['descripcion'], ENT_QUOTES, 'UTF-8') ?><?= $_SESSION["idrol"] == 1 ? ' (' . htmlspecialchars($cat_precio['factor'], ENT_QUOTES, 'UTF-8') . ')' : '' ?></option>
                              <?php endforeach; ?>
                            </select>
                          </label>
                          <label class="product-field">
                            <span>Talla · <?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?></span>
                            <select class="custom-select" id="addProduct_cbTalla_<?= htmlspecialchars($db, ENT_QUOTES, 'UTF-8') ?>">
                              <option selected value="0">Seleccione una talla</option>
                              <?php foreach ($tallas[$db]['data'] as $talla) : ?>
                                <option value="<?= (int) $talla['idtallas'] ?>"><?= htmlspecialchars($talla['descripcion'] == $talla['talla'] ? $talla['descripcion'] : $talla['descripcion'] . ' (' . $talla['talla'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                              <?php endforeach; ?>
                            </select>
                          </label>
                        </div>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              </section>
            </div>

            <aside class="product-form-side">
              <section class="product-form-section product-tax-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-percent"></i></span><div><h6>Impuestos y CABYS</h6><small>El precio de venta se maneja sin IVA; el impuesto se agrega en la factura.</small></div></div>
                </div>
                <div class="product-tax-block">
                  <label class="product-switch-row">
                    <span class="product-switch">
                      <input type="checkbox" name="iva" id="addProduct_iva">
                      <span class="product-switch-track"></span>
                    </span>
                    <span class="product-switch-copy"><strong>Este producto lleva IVA</strong><small>Si está apagado, se trata como exento.</small></span>
                  </label>
                  <label class="product-field">
                    <span>Porcentaje de IVA</span>
                    <div class="input-group">
                      <input type="number" name="iva_valor" id="addProduct_iva_valor" class="form-control" min="0" max="100" step="0.01" placeholder="13">
                      <div class="input-group-append"><span class="input-group-text">%</span></div>
                    </div>
                  </label>
                  <label class="product-field">
                    <span>Código CABYS <small>(opcional)</small></span>
                    <input type="text" id="addProduct_cabys" name="cabys" maxlength="13" inputmode="numeric" class="form-control" placeholder="13 dígitos">
                    <small>Opcional. Si facturás electrónicamente, asigná el código que corresponda; si no, podés dejarlo vacío.</small>
                  </label>
                </div>
              </section>

              <section class="product-form-section">
                <div class="product-section-head">
                  <div><span class="product-section-icon"><i class="bi bi-image"></i></span><div><h6>Imágenes</h6><small>Hasta varias imágenes del producto.</small></div></div>
                </div>
                <div class="product-image-box">
                  <input type="file" multiple class="custom-file-input" id="addProduct_filesImages" accept="image/gif, image/jpeg, image/png">
                  <label class="product-file-label" for="addProduct_filesImages"><i class="bi bi-cloud-arrow-up"></i><span>Seleccionar imágenes</span><small>GIF, JPG o PNG</small></label>
                  <input type="file" name="file[]" multiple id="addProduct_filesImageHidden" hidden accept="image/gif, image/jpeg, image/png">
                  <div id="addProduct_imageContainer" class="product-image-preview"></div>
                </div>
              </section>

              <section class="product-form-section">
                <label class="product-switch-row product-status-switch">
                  <span class="product-switch">
                    <input type="checkbox" name="estado" id="addProduct_addEstadoCheck" checked>
                    <span class="product-switch-track"></span>
                  </span>
                  <span class="product-switch-copy"><strong>Producto activo</strong><small>Disponible para vender.</small></span>
                </label>
              </section>
            </aside>
          </div>
        </div>
      </form>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
        <button id="AddProductFormBtn" type="button" class="btn btn-primary"><i class="bi bi-check2"></i> Crear producto</button>
      </div>
    </div>
  </div>
</div>
