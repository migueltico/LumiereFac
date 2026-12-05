<?php
require_once __DIR__ . '/comprasHelpers.php';
$filtros = $filtros ?? array();
$proveedores = $proveedores ?? array();
?>
<div class="compras-hub">
    <div class="compras-head">
        <div>
            <h4>Compras / Entradas</h4>
            <p>Entradas de inventario por factura de proveedor. El ajuste manual sigue disponible.</p>
        </div>
        <?php if (!empty($puedeCrear)) : ?>
            <button type="button" class="btn btn-primary" id="btnNuevaCompra"><i class="bi bi-plus-circle"></i> Nueva compra</button>
        <?php endif; ?>
    </div>

    <div class="compras-stats">
        <div class="compras-stat"><span>Compras</span><strong id="compraStatCantidad"><?= number_format((int) ($total ?? 0), 0, '.', ',') ?></strong><small>en el período</small></div>
        <div class="compras-stat"><span>Unidades ingresadas</span><strong id="compraStatUnidades"><?= number_format((int) ($unidades ?? 0), 0, '.', ',') ?></strong><small>productos</small></div>
        <div class="compras-stat"><span>Total comprado</span><strong id="compraStatMonto"><?= comprasMoney($monto ?? 0) ?></strong><small>costo de entrada</small></div>
    </div>

    <div class="compras-filtros">
        <div class="compras-fechas">
            <label class="compras-campo"><span>Desde</span><input type="date" class="form-control form-control-sm" id="compraFechaInicio" value="<?= comprasEsc($filtros['inicio'] ?? date('Y-m-01')) ?>"></label>
            <span class="compras-hasta">hasta</span>
            <label class="compras-campo"><span>Hasta</span><input type="date" class="form-control form-control-sm" id="compraFechaFin" value="<?= comprasEsc($filtros['fin'] ?? date('Y-m-t')) ?>"></label>
            <div class="compras-presets">
                <button type="button" class="compras-preset" data-mes="1">Este mes</button>
                <button type="button" class="compras-preset" data-mes="-1">Mes anterior</button>
            </div>
        </div>
        <div class="compras-filtros-grid">
            <label class="compras-campo compras-campo-buscar"><span>Buscar</span><input type="search" class="form-control form-control-sm" id="compraBuscar" maxlength="100" placeholder="Proveedor, factura o número" value="<?= comprasEsc($filtros['buscar'] ?? '') ?>"></label>
            <label class="compras-campo compras-campo-cantidad"><span>Por página</span><select class="form-control form-control-sm" id="compraPorPagina"><option value="25">25</option><option value="50">50</option><option value="100">100</option></select></label>
            <div class="compras-acciones">
                <button type="button" class="btn btn-primary btn-sm" id="btnBuscarCompras"><i class="bi bi-search"></i> Buscar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiarCompras">Limpiar</button>
            </div>
        </div>
    </div>

    <div class="compras-resultado-card" id="comprasResultadoCard">
        <?php include __DIR__ . '/comprasTabla.php'; ?>
    </div>
</div>

<?php if (!empty($puedeCrear)) : ?>
<div class="modal fade" id="compraModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nueva compra</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="compra-form-grid">
                    <label class="compras-campo"><span>Proveedor</span>
                        <div class="input-group input-group-sm">
                            <select class="form-control" id="compraProveedorId">
                                <?php if (empty($proveedores)) : ?>
                                    <option value="1">Proveedor ocasional</option>
                                <?php else : ?>
                                    <?php foreach ($proveedores as $proveedor) : ?>
                                        <option value="<?= (int) $proveedor['idproveedor'] ?>" <?= (int) $proveedor['idproveedor'] === 1 ? 'selected' : '' ?>><?= comprasEsc($proveedor['nombre']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <div class="input-group-append"><button type="button" class="btn btn-outline-primary" id="btnNuevoProveedor" title="Registrar proveedor"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                    </label>
                    <label class="compras-campo"><span>N° factura proveedor</span><input type="text" class="form-control form-control-sm" id="compraNumeroFactura" maxlength="60" placeholder="Opcional"></label>
                    <label class="compras-campo"><span>Fecha</span><input type="date" class="form-control form-control-sm" id="compraFecha" value="<?= date('Y-m-d') ?>"></label>
                    <label class="compras-campo compras-campo-iva">
                        <span>Tratamiento del IVA</span>
                        <select class="form-control form-control-sm" id="compraModoIva">
                            <option value="incluido" selected>El costo ya incluye IVA (13%)</option>
                            <option value="agregado">Agregar IVA al costo (13%)</option>
                            <option value="sin_iva">Sin IVA</option>
                        </select>
                    </label>
                </div>

                <div class="compra-buscador">
                    <label class="compras-campo compra-buscador-input"><span>Agregar producto</span>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="compraBuscarProducto" placeholder="Código, descripción o marca">
                            <div class="input-group-append"><button type="button" class="btn btn-outline-primary" id="btnBuscarProductoCompra">Buscar</button></div>
                        </div>
                    </label>
                    <div class="compra-resultados d-none" id="compraResultados"></div>
                </div>

                <div class="table-responsive compra-lineas-wrap">
                    <table class="table compras-tabla mb-0">
                        <thead><tr><th>Producto</th><th class="text-right">Cantidad</th><th class="text-right">Costo unitario</th><th class="text-center">Actualizar costo</th><th class="text-right">Total</th><th></th></tr></thead>
                        <tbody id="compraLineas"><tr><td colspan="6"><div class="compras-vacio">Buscá productos para armar la compra.</div></td></tr></tbody>
                    </table>
                </div>

                <label class="compras-campo compras-campo-full"><span>Observaciones</span><textarea class="form-control form-control-sm" id="compraObservaciones" rows="2" maxlength="255" placeholder="Opcional"></textarea></label>
                <div class="compra-resumen" id="compraResumen"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnGuardarCompra"><i class="bi bi-check2"></i> Registrar compra</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="proveedorModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nuevo proveedor</h5><button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button></div>
            <div class="modal-body">
                <div class="compra-form-grid">
                    <label class="compras-campo"><span>Nombre *</span><input type="text" class="form-control form-control-sm" id="proveedorNombre" maxlength="120"></label>
                    <label class="compras-campo"><span>Cédula</span><input type="text" class="form-control form-control-sm" id="proveedorCedula" maxlength="50"></label>
                    <label class="compras-campo"><span>Teléfono</span><input type="text" class="form-control form-control-sm" id="proveedorTelefono" maxlength="50"></label>
                    <label class="compras-campo"><span>Correo</span><input type="email" class="form-control form-control-sm" id="proveedorEmail" maxlength="100"></label>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button><button type="button" class="btn btn-primary" id="btnGuardarProveedor"><i class="bi bi-check2"></i> Guardar proveedor</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="compraDetalleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Detalle de la compra</h5><button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button></div>
            <div class="modal-body" id="compraDetalleContenido"><div class="compras-cargando"><span class="spinner-border spinner-border-sm"></span> Cargando…</div></div>
        </div>
    </div>
</div>
