<div class="row">
    <div class="col-lg-12 col-md-12 col-sm-12">


        <div class="card mb-2">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-3 col-md-6 col-sm-12">
                        <div class="input-group mb-3">
                            <div class="input-group-prepend">
                                <button class="btn btn-outline-secondary" type="button" id="fac_vendedor">Cajero</button>
                            </div>
                            <input type="text" id="InputVendedorFact" disabled class="form-control text-right" data-vendedor="<?= $_SESSION['id'] ?>" value="<?= $_SESSION['nombre'] ?>">
                        </div>
                        <div class="input-group mb-3">
                            <div class="input-group-prepend">
                                <button class="btn btn-outline-secondary" type="button" id="id_caja_fac"># caja</button>
                            </div>
                            <input type="text" id="id_caja_fac_input" disabled class="form-control text-right" data-vendedor="<?= $_SESSION['idcaja'] ?>" value="<?= $_SESSION['idcaja'] ?>">
                        </div>
                        <div class="input-group mb-3">
                            <div class="input-group-prepend">
                                <button class="btn btn-outline-primary" data-toggle="modal" data-target="#SearchClientModal" type="button" id="fac_cliente">Cliente</button>
                            </div>
                            <?php
                            $idClienteGenerico = (int) ($cliente['idcliente'] ?? 0);
                            $nombreClienteGenerico = (string) ($cliente['nombre'] ?? '');
                            ?>
                            <input type="text" disabled id="fac_cliente_input" class="form-control text-right"
                                   data-idGenerico="<?= $idClienteGenerico ?>" data-cliente="<?= $idClienteGenerico ?>"
                                   placeholder="Cliente" value="<?= htmlspecialchars($nombreClienteGenerico, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="input-group mb-3">
                            <div class="input-group-prepend">
                                <label class="btn btn-outline-secondary" type="button" id="fac_fecha">Fecha</label>
                            </div>
                            <input type="text" disabled id="datePickerInput" class="form-control text-right" data-cliente="1" value="<?= date('d-m-Y'); ?>">
                        </div>

                        <div class="input-group mb-3" <?= array_key_exists("fac_descuento", $_SESSION['permisos']) ?: "style='display:none'" ?>>
                            <div class="input-group-prepend">
                                <span class="input-group-text"> <input type="checkbox" id="canDiscountFac"></span>
                            </div>
                            <select class="custom-select" id="descuentosSelect" disabled data-toggle="tooltip" data-placement="top" title="En caso de aplicar descuento seleccione el descuento al tener todos los articulos seleccionados. (Desactive y vuelva a seleccionar para aplicar a nuevos articulos agregados)">
                                <option selected disabled>Seleccione un descuento</option>
                                <?php if (array_key_exists("fac_descuento", $_SESSION['permisos'])) :  ?>
                                    <?php foreach ($descuentos as $descuento) :  ?>
                                        <?php
                                        $descripcionDescuento = trim((string) $descuento['descripcion']);
                                        $valorDescuento = (float) $descuento['descuento'];
                                        $sufijoDescuento = strpos($descripcionDescuento, '%') === false
                                            ? ' (' . $valorDescuento . '%)'
                                            : '';
                                        ?>
                                        <option value="<?= htmlspecialchars((string) $descuento['descuento'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($descripcionDescuento . $sufijoDescuento, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6 col-sm-12">

                        <div class="tipo-venta-wrap">
                            <div class="venta-tipo" id="group_type_fac" role="group" aria-label="Tipo de venta">
                                <button type="button" data-tipo="1" id="btnTypeLocal" class="tipo-opcion tipo-local active" aria-pressed="true">
                                    <span class="tipo-opcion-icon"><i class="bi bi-shop"></i></span>
                                    <span class="tipo-opcion-texto"><strong>Local</strong><small>Venta en tienda</small></span>
                                </button>
                                <button type="button" data-tipo="2" id="btnTypeEnvio" class="tipo-opcion tipo-envio" aria-pressed="false">
                                    <span class="tipo-opcion-icon"><i class="bi bi-truck"></i></span>
                                    <span class="tipo-opcion-texto"><strong>Envío</strong><small>Entrega a domicilio</small></span>
                                </button>
                                <button type="button" data-tipo="3" id="btnTypeApartado" class="tipo-opcion tipo-apartado" aria-pressed="false">
                                    <span class="tipo-opcion-icon"><i class="bi bi-bookmark-check"></i></span>
                                    <span class="tipo-opcion-texto"><strong>Apartado</strong><small>Con abonos</small></span>
                                </button>
                            </div>
                            <div class="tipo-venta-extras">
                                <div class="custom-control custom-switch" id="ckCambiosWrapper">
                                    <input type="checkbox" class="custom-control-input" id="ckCambios">
                                    <label class="custom-control-label" for="ckCambios">Cambio o devoluciones</label>
                                </div>
                                <div class="custom-control custom-switch" style="display: none;" id="ckAbonoSwWrapper">
                                    <input type="checkbox" class="custom-control-input" id="ckAbonoSw">
                                    <label class="custom-control-label" for="ckAbonoSw">Abono</label>
                                </div>
                            </div>
                        </div>

                        <div class="envio-panel" id="precioEnvioWrapper" style="display: none;">
                            <label for="precioEnvio">Costo de envío</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">₡</span>
                                </div>
                                <input type="text" class="form-control text-right" id="precioEnvio" value="0.00">
                            </div>
                        </div>

                        <div class="apartado-panel" id="apartadosWrapper" style="display: none;">
                            <label for="apartadosSelect">Apartado del cliente</label>
                            <div class="input-group">
                                <select class="custom-select" id="apartadosSelect"></select>
                                <div class="input-group-append">
                                    <button class="btn btn-outline-primary" data-factura="0" id="btnMakeAbono" type="button">
                                        Abonar <?= $icons['eye'] ?>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="groupCambiosBtn" class="cambios-panel" style="display: none;">
                            <div class="cambios-panel-head">
                                <strong>Saldo a favor / devoluciones</strong>
                                <small>Consultá una factura para usar su saldo como medio de pago.</small>
                            </div>
                            <div class="cambios-acciones">
                                <div class="input-group">
                                    <input id="inputSearchFacSaldo" type="text" class="form-control"
                                           placeholder="# factura para cambio o devolución"
                                           data-toggle="tooltip" data-placement="top" title="Presioná ENTER para consultar la factura con saldo">
                                    <div class="input-group-append">
                                        <button id="btnCambios_fac" type="button" class="btn btn-info"
                                                data-toggle="tooltip" data-placement="top" title="Buscar factura y aplicar devoluciones">
                                            Devoluciones
                                        </button>
                                    </div>
                                </div>
                                <button id="resetSaldostatus" type="button" class="btn btn-outline-secondary reset-saldo"
                                        data-toggle="tooltip" data-placement="top" title="Cancelar uso de saldo">
                                    <?= $icons['xcircle'] ?> <span>Quitar saldo</span>
                                </button>
                            </div>
                            <div class="cambios-saldos">
                                <div class="saldo-chip hiddenSaldosInput" style="display: none;">
                                    <span>Saldo actual</span>
                                    <input id="inputFacSaldoNow" type="text" class="form-control" placeholder="0.00" disabled>
                                </div>
                                <div class="saldo-chip hiddenSaldosInput" style="display: none;">
                                    <span>Nuevo saldo</span>
                                    <input id="inputFacNewSaldoNow" type="text" class="form-control" placeholder="0.00" disabled>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5 col-md-12 col-sm-12">

                        <div class="totalFactAmount" data-amount="0.00" style="max-height: 150px;" id="totalFactAmount">0.00</div>

                    </div>

                </div>
                <hr>
                <div class="row">
                    <div class="input-group mb-3 col-lg-6 col-md-6 col-sm-8">
                        <div class="input-group-prepend">
                            <label class="btn btn-outline-secondary" id="btnCodigoBarrasModal" type="button">Buscar</label>
                        </div>
                        <input type="text" autocomplete="on" class="form-control" id="ScanCode" autofocus="on" placeholder="Escanea o Digita el codigo" value="">
                        <input type="hidden" name="" id="bodyFactMain" data-number="1">
                    </div>

                    <div class="acciones-factura col-lg-6 col-md-6 col-sm-4">
                        <button type="button" class="btn btn-info" id="PrintFactBtn">FACTURAR</button>
                        <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#consultaCuentaModal" id="btnConsultaCuenta"><i class="bi bi-person-lines-fill"></i> Consulta</button>
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#reimprimirModal" id="rePrintFactBtn"><?=$icons['print'] ?> Reimprimir Fac</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mb-5">
    <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="card mb-3 ">
            <div class="card-body responsiveTableHeigth">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th scope="col">Codigo</th>
                                <th scope="col">Descripcion</th>
                                <th scope="col">Talla</th>
                                <th scope="col">IVA</th>
                                <th scope="col">Cantidad</th>
                                <th scope="col">Stock</th>
                                <th scope="col">Precio s/IVA</th>
                                <th scope="col">Descuento</th>
                                <th scope="col">Subtotal s/IVA</th>
                                <th scope="col">Total con IVA</th>
                                <th scope="col"></th>
                            </tr>
                        </thead>
                        <tbody id="appendItemRowProduct">

                        </tbody>
                    </table>
                </div>
                <div class="fact-table-empty" id="factTableEmpty" aria-hidden="true">
                    <div class="fact-empty-skeleton" aria-hidden="true">
                        <div class="fact-empty-skeleton-row"><span></span><span></span><span></span><span></span><span></span><span></span></div>
                        <div class="fact-empty-skeleton-row"><span></span><span></span><span></span><span></span><span></span><span></span></div>
                        <div class="fact-empty-skeleton-row"><span></span><span></span><span></span><span></span><span></span><span></span></div>
                        <div class="fact-empty-skeleton-row"><span></span><span></span><span></span><span></span><span></span><span></span></div>
                    </div>
                    <div class="fact-empty-message">
                        <i class="bi bi-basket3"></i>
                        <strong>La factura está vacía</strong>
                        <span>Escaneá un código o buscá un producto para comenzar.</span>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <h3 id="CantidadFooterFact">Cantidad de Lineas: 0</h3>
            </div>
        </div>
    </div>
    <?php if (array_key_exists("stock_agregar", $_SESSION['permisos'])) : ?>
        <div class="modal fade" id="facStockModal" tabindex="-1" role="dialog" aria-labelledby="facStockModalTitulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="facStockModalTitulo">Agregar stock</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Producto: <strong id="facStockProductoNombre">—</strong></p>
                        <p class="mb-3">Stock actual: <strong id="facStockActual">0</strong></p>
                        <input type="hidden" id="facStockProductoId" value="">
                        <label for="facStockCantidad">Cantidad que se agregará al inventario</label>
                        <input type="number" min="1" step="1" class="form-control" id="facStockCantidad" value="1">
                        <div class="text-danger small mt-2 d-none" id="facStockError"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="facStockGuardar"><i class="bi bi-plus-circle"></i> Agregar stock</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php include_once(self::modal('modalSearchProductFact')) ?>
    <?php include_once(self::modal('modalSearchFac')) ?>
    <?php include_once(self::modal('modalSearchClient')) ?>
    <?php include_once(self::modal('modalAddCliente')) ?>
    <?php include_once(self::modal('modalFacSend')) ?>
    <?php include_once(self::modal('modalResumenPago')) ?>
    <?php include_once(self::modal('modalAbonarApartado')) ?>
    <?php include_once(self::modal('modalReprintFac')) ?>
    <?php include_once(self::modal('modalDetalleFactura')) ?>
    <?php include_once(self::modal('modalConsultaCuenta')) ?>
</div>
<div class="" id="printContainer"></div>
