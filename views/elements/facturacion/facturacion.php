<div class="row" id="facturarRoot" data-guia-facturacion="<?= !empty($guiaFacturacionVista) ? '1' : '0' ?>">
    <input type="hidden" id="redondeoPagosActivo" value="<?= !empty($redondeoPagosActivo) ? '1' : '0' ?>">
    <input type="hidden" id="redondeoPagosMultiplo" value="<?= (int) ($redondeoPagosMultiplo ?? 100) ?>">
    <div class="col-lg-12 col-md-12 col-sm-12">


        <div class="card mb-2 factura-card">
            <div class="card-body">
                <div class="factura-topline">
                    <div class="factura-topline-left">
                        <button type="button" class="factura-new-btn" id="btnNuevaFactura" title="Empezar una factura nueva">
                            <span class="factura-new-icon"><i class="bi bi-plus-lg"></i></span>
                            <span class="factura-new-texto"><strong>Nueva factura</strong></span>
                        </button>
                        <span class="factura-topline-meta"><i class="bi bi-person-badge"></i> <?= htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="factura-topline-meta"><i class="bi bi-safe2"></i> Caja #<?= (int) ($_SESSION['idcaja'] ?? 0) ?></span>
                        <input type="hidden" id="InputVendedorFact" value="<?= htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-vendedor="<?= (int) ($_SESSION['id'] ?? 0) ?>">
                        <input type="hidden" id="id_caja_fac_input" value="<?= (int) ($_SESSION['idcaja'] ?? 0) ?>" data-vendedor="<?= (int) ($_SESSION['idcaja'] ?? 0) ?>">
                    </div>
                    <div class="factura-topline-right">
                        <button type="button" class="btn btn-sm factura-top-action" data-toggle="modal" data-target="#entregasPendientesModal" id="btnEntregasPendientes"><i class="bi bi-truck"></i> Entregas</button>
                        <?php if (!empty($ultimaFactura)) : ?>
                            <span class="factura-topline-last"><i class="bi bi-clock-history"></i> Última <button type="button" class="btn btn-link btn-sm" id="rePrintUltimaBtn" data-fac="<?= (int) $ultimaFactura['consecutivo'] ?>" title="Reimprimir la última factura">#<?= (int) $ultimaFactura['consecutivo'] ?> · Reimprimir</button></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="factura-layout">
                    <section class="factura-sale">
                        <div class="factura-section-head">
                            <span>Tipo de venta</span>
                            <small>Elegí cómo se entrega esta factura</small>
                        </div>
                        <div class="venta-tipo" id="group_type_fac" role="group" aria-label="Tipo de venta">
                            <button type="button" data-tipo="1" id="btnTypeLocal" class="tipo-opcion tipo-local active" title="Venta en tienda" aria-pressed="true">
                                <span class="tipo-opcion-icon"><i class="bi bi-shop"></i></span>
                                <span class="tipo-opcion-texto"><strong>Local</strong><small>Venta en tienda</small></span>
                            </button>
                            <button type="button" data-tipo="2" id="btnTypeEnvio" class="tipo-opcion tipo-envio" title="Entrega a domicilio" aria-pressed="false">
                                <span class="tipo-opcion-icon"><i class="bi bi-truck"></i></span>
                                <span class="tipo-opcion-texto"><strong>Envío</strong><small>Entrega a domicilio</small></span>
                            </button>
                            <button type="button" data-tipo="3" id="btnTypeApartado" class="tipo-opcion tipo-apartado" title="Apartado con abonos" aria-pressed="false">
                                <span class="tipo-opcion-icon"><i class="bi bi-bookmark-check"></i></span>
                                <span class="tipo-opcion-texto"><strong>Apartado</strong><small>Con abonos</small></span>
                            </button>
                        </div>

                        <div class="factura-client-row">
                            <div class="factura-field factura-field-cliente">
                                <span class="factura-field-label">Cliente</span>
                                <div class="factura-client-control">
                                    <button class="btn btn-outline-primary btn-sm" data-toggle="modal" data-target="#SearchClientModal" type="button" id="fac_cliente"><i class="bi bi-person-plus"></i> Cliente</button>
                                    <?php
                                    $idClienteGenerico = (int) ($cliente['idcliente'] ?? 0);
                                    $nombreClienteGenerico = (string) ($cliente['nombre'] ?? '');
                                    ?>
                                    <input type="text" disabled id="fac_cliente_input" class="form-control form-control-sm"
                                           data-idGenerico="<?= $idClienteGenerico ?>" data-cliente="<?= $idClienteGenerico ?>"
                                           placeholder="Seleccionar cliente" value="<?= htmlspecialchars($nombreClienteGenerico, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>
                            <div class="factura-field factura-field-fecha">
                                <span class="factura-field-label">Fecha</span>
                                <input type="text" disabled id="datePickerInput" class="form-control form-control-sm" data-cliente="1" value="<?= date('d-m-Y'); ?>">
                            </div>
                            <div class="factura-field factura-field-descuento" <?= array_key_exists("fac_descuento", $_SESSION['permisos']) ? '' : 'style="visibility:hidden"' ?>>
                                <span class="factura-field-label">Descuento</span>
                                <div class="factura-descuento-inline">
                                    <label class="factura-descuento-check"><input type="checkbox" id="canDiscountFac" checked> Aplicar descuento</label>
                                    <select class="custom-select custom-select-sm" id="descuentosSelect">
                                        <option selected disabled>Seleccione un descuento</option>
                                        <?php foreach (($descuentos ?? array()) as $descuento) : ?>
                                            <?php
                                            $descripcionDescuento = trim((string) $descuento['descripcion']);
                                            $valorDescuento = (float) $descuento['descuento'];
                                            $sufijoDescuento = strpos($descripcionDescuento, '%') === false ? ' (' . $valorDescuento . '%)' : '';
                                            ?>
                                            <option value="<?= htmlspecialchars((string) $descuento['descuento'], ENT_QUOTES, 'UTF-8') ?>" data-descuento="<?= $valorDescuento ?>">
                                                <?= htmlspecialchars($descripcionDescuento . $sufijoDescuento, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="factura-options-row">
                            <button type="button" class="factura-option-btn" id="btnAbrirCambios">
                                <span class="factura-option-icon"><i class="bi bi-arrow-left-right"></i></span>
                                <span><strong>Cambio o devoluciones</strong><small class="factura-option-estado">Incluye saldo a favor</small></span>
                            </button>
                            <div class="custom-control custom-switch" style="display: none;" id="ckAbonoSwWrapper">
                                <input type="checkbox" class="custom-control-input" id="ckAbonoSw">
                                <label class="custom-control-label" for="ckAbonoSw">Abono</label>
                            </div>
                            <button type="button" class="factura-action-chip factura-quitar-saldo" id="quitarSaldoInline" style="display:none;"><i class="bi bi-x-circle"></i> Quitar saldo</button>
                        </div>

                        <div class="envio-panel" id="precioEnvioWrapper" style="display: none;">
                            <div class="envio-resumen-card">
                                <div class="envio-resumen-head">
                                    <span><i class="bi bi-truck"></i> Datos de envío</span>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnEditarEnvio"><i class="bi bi-pencil"></i> Editar</button>
                                </div>
                                <div id="envioResumen" class="envio-resumen-body">
                                    <span class="envio-sin-datos">Todavía no cargaste los datos de entrega.</span>
                                </div>
                                <input type="text" class="form-control text-right d-none" id="precioEnvio" value="0.00">
                            </div>
                        </div>

                    </section>

                    <aside class="factura-summary">
                        <div class="factura-summary-label">Total a pagar</div>
                        <div class="factura-summary-amount">
                            <span class="factura-summary-currency">₡</span>
                            <div class="totalFactAmount" data-amount="0.00" id="totalFactAmount">0.00</div>
                        </div>
                        <div class="factura-summary-saldo" id="facturaSummarySaldo" hidden>
                            <div class="factura-saldo-tag"><i class="bi bi-arrow-counterclockwise"></i> Saldo a favor aplicado</div>
                            <div class="factura-saldo-linea">
                                <span>Total de la venta</span>
                                <strong id="facturaSummaryTotalVenta">₡0.00</strong>
                            </div>
                            <div class="factura-saldo-linea factura-saldo-descuento">
                                <span>Saldo a favor<small id="facturaSummarySaldoRef"></small></span>
                                <strong id="facturaSummarySaldoMonto">−₡0.00</strong>
                            </div>
                            <div class="factura-saldo-linea factura-saldo-restante" id="facturaSummaryRestanteFila" hidden>
                                <span>Saldo a favor restante</span>
                                <strong id="facturaSummarySaldoRestante">₡0.00</strong>
                            </div>
                        </div>
                        <div class="factura-summary-foot" id="facturaSummaryFoot"><i class="bi bi-info-circle"></i> Se actualiza al agregar productos</div>
                    </aside>
                </div>

                <div class="factura-toolbar">
                    <div class="input-group factura-search">
                        <div class="input-group-prepend">
                            <label class="btn btn-outline-secondary" id="btnCodigoBarrasModal" type="button">Buscar</label>
                        </div>
                        <input type="text" autocomplete="on" class="form-control" id="ScanCode" autofocus="on" placeholder="Escanea o Digita el codigo" value="">
                        <input type="hidden" name="" id="bodyFactMain" data-number="1">
                    </div>
                    <div class="acciones-factura">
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
    <?php include_once(self::modal('modalEntregasPendientes')) ?>
    <?php include_once(self::modal('modalBuscarApartados')) ?>
    <?php include_once(self::modal('modalCambiosDevoluciones')) ?>
    <?php include_once(self::modal('modalDatosEnvio')) ?>
</div>
<div class="" id="printContainer"></div>
