<div class="modal fade" id="SearchFacModal" tabindex="-1" style="z-index: 1050;">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 id="galleryShowTitle" class="modal-title">Devoluciones y cambios</h5>
                    <p class="modal-flow-subtitle">Buscá la factura, elegí los productos que vuelven y confirmá el nuevo saldo.</p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <section class="modal-step">
                    <div class="modal-step-title">
                        <span class="modal-step-numero">1</span>
                        <div>
                            <h6>Buscar la factura</h6>
                            <small>Ingresá el número de factura y presioná Enter o el botón Buscar. La factura debe existir y tener productos; revisá la fecha máxima de reclamo antes de aplicar.</small>
                        </div>
                    </div>
                    <div class="input-group modal-search-row">
                        <div class="input-group-prepend">
                            <button id="SearchFac_inputBtn" class="btn btn-outline-secondary" type="button"><i class="bi bi-search"></i> Buscar</button>
                        </div>
                        <input type="text" autocomplete="off" id="SearchFac_input" class="form-control text-left"
                               placeholder="Número de factura" value="">
                    </div>
                </section>

                <div class="dev-info-grid">
                    <div class="dev-info">
                        <span>Fecha de venta</span>
                        <strong id="fecha_venta_devolucion">—</strong>
                    </div>
                    <div class="dev-info">
                        <span>Saldo actual</span>
                        <strong id="saldoActual_devolucion" class="money-value">0.00</strong>
                    </div>
                    <div class="dev-info">
                        <span>Fecha máxima de devolución</span>
                        <strong id="fecha_max_devolucion">—</strong>
                    </div>
                </div>

                <section class="modal-step">
                    <div class="modal-step-title">
                        <span class="modal-step-numero">2</span>
                        <div>
                            <h6>Seleccionar productos</h6>
                            <small>Marcá los productos que se devuelven o cambian y ajustá la cantidad.</small>
                        </div>
                    </div>
                    <div id="contentDevolucionFac">
                        <input type="hidden" name="idfacDevolucion" id="idfacDevolucion" value="">
                        <div class="dev-table-wrap">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Descripción</th>
                                        <th>Cant.</th>
                                        <th>Precio</th>
                                        <th>Desc.</th>
                                        <th>IVA</th>
                                        <th>Total</th>
                                        <th>Cant. cambio</th>
                                        <th>Seleccionar</th>
                                        <th>Monto</th>
                                    </tr>
                                </thead>
                                <tbody id="rowsFactDetailsSearch"></tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
            <div class="modal-footer dev-footer">
                <div class="dev-total-final">
                    <span>Total nuevo saldo</span>
                    <strong id="NewCreditTotal" data-total="0.00" class="money-value">0.00</strong>
                </div>
                <div class="acciones">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                    <button id="btnAplicarDevolucion" type="button" class="btn btn-primary">
                        <i class="bi bi-check2"></i> Aplicar devolución
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
