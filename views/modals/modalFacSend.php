<div class="modal fade" id="FacSendModal">
    <div class="modal-dialog 1modal-dialog-centered modal-lg fac-pago-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="galleryShowTitle" class="modal-title">Método de pago | Monto a pagar: </h5>
                <h5 id="amountModalTitle" style="color:var(--primaryColor);font-weight:bold;margin-left:1rem" class="modal-title">0.00</h5>

                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="fac-pago-config">
                    <div class="fac-pago-config-head">
                        <div class="fac-pago-config-title">
                            <span class="fac-pago-config-icon"><i class="bi bi-sliders"></i></span>
                            <div>
                                <span class="fac-pago-config-kicker">Configuración del cobro</span>
                                <strong>Opciones de cobro</strong>
                            </div>
                        </div>
                    </div>
                    <div class="fac-pago-config-body">
                        <section class="fac-envio-pago-card" id="pagoContraEntregaContainer" style="display: none;">
                            <div class="fac-envio-pago-label">
                                <span class="fac-envio-pago-label-icon"><i class="bi bi-truck"></i></span>
                                <div>
                                    <strong>Forma de pago del envío</strong>
                                    <small>Elegí cuándo paga el cliente</small>
                                </div>
                            </div>
                            <div class="fac-forma-pago-opciones" role="radiogroup" aria-label="Forma de pago del envío">
                                <button type="button" class="fac-forma-pago-opcion is-active" data-forma-pago="contado" role="radio" aria-checked="true">
                                    <span class="fac-forma-pago-icon"><i class="bi bi-cash"></i></span>
                                    <span class="fac-forma-pago-texto"><strong>Contado</strong><small>Paga ahora</small></span>
                                <span class="fac-opcion-indicador" aria-hidden="true"></span></button>
                                <button type="button" class="fac-forma-pago-opcion" data-forma-pago="contra_entrega" role="radio" aria-checked="false">
                                    <span class="fac-forma-pago-icon"><i class="bi bi-truck"></i></span>
                                    <span class="fac-forma-pago-texto"><strong>Contra entrega</strong><small>Paga al recibir</small></span>
                                <span class="fac-opcion-indicador" aria-hidden="true"></span></button>
                                <button type="button" class="fac-forma-pago-opcion" data-forma-pago="abono" role="radio" aria-checked="false">
                                    <span class="fac-forma-pago-icon"><i class="bi bi-credit-card"></i></span>
                                    <span class="fac-forma-pago-texto"><strong>Abono inicial</strong><small>Deja saldo pendiente</small></span>
                                <span class="fac-opcion-indicador" aria-hidden="true"></span></button>
                            </div>
                            <small id="formaPagoEnvioHelp">Se cobra el total al generar la factura.</small>
                            <select id="formaPagoEnvio" class="d-none" aria-hidden="true" tabindex="-1">
                                <option value="contado" selected>Contado · paga ahora</option>
                                <option value="contra_entrega">Contra entrega · paga al recibir</option>
                                <option value="abono">Abono inicial · deja saldo pendiente</option>
                            </select>
                            <input type="checkbox" class="d-none" id="pagoContraEntrega">
                        </section>
                        <section class="fac-metodos-pago-card">
                            <div class="fac-metodos-pago-label">
                                <span class="fac-metodos-pago-icon"><i class="bi bi-wallet2"></i></span>
                                <div>
                                    <strong>Métodos de pago</strong>
                                    <small>Elegí cómo se reparte el cobro</small>
                                </div>
                            </div>
                            <div class="fac-metodos-opciones" role="radiogroup" aria-label="Cantidad de métodos de pago">
                                <button type="button" class="fac-metodo-opcion is-active" data-multipago="0" role="radio" aria-checked="true">
                                    <span class="fac-metodo-icon"><i class="bi bi-cash-stack"></i></span>
                                    <span class="fac-metodo-texto"><strong>Un solo método</strong><small>Efectivo, tarjeta, transferencia o SINPE</small></span>
                                <span class="fac-opcion-indicador" aria-hidden="true"></span></button>
                                <button type="button" class="fac-metodo-opcion" data-multipago="1" role="radio" aria-checked="false">
                                    <span class="fac-metodo-icon"><i class="bi bi-grid-1x2"></i></span>
                                    <span class="fac-metodo-texto"><strong>Varios métodos</strong><small>Combiná efectivo + tarjeta, por ejemplo</small></span>
                                <span class="fac-opcion-indicador" aria-hidden="true"></span></button>
                            </div>
                            <small id="facMetodosHelp">El cobro se registra con un único método.</small>
                            <input type="checkbox" class="d-none" id="MultiTipoPagoFact">
                        </section>
                    </div>
                </div>
                <div class="card">
                    <div class="cardHeaderSwitch selectedMethodPay">
                        <span class="fac-pago-metodo-icon"><i class="bi bi-cash"></i></span>
                        <h5 class="">Efectivo</h5>
                        <div class="inputGroupFact">
                            <input class="fact_rbRadiosBtns" type="radio" data-inputval="efectivoInputs" checked name="tipoVenta" id="fact_rbRadioEfectivo">
                            <div class="custom-control custom-switch fact_switchBtns">
                                <input type="checkbox" class="custom-control-input switchGroupAmount" data-inputval="efectivoInputs" id="customSwitch2">
                                <label class="custom-control-label" for="customSwitch2"></label>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="input-group mb-3 mt-3 col-lg-6 col-md-6 col-sm-12">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Monto</span>
                                </div>
                                <input type="text" class="form-control lbMontoToPay efectivoInputs_monto" value="0.00">
                            </div>
                        </div>
                        <div class="fac-paga-con-row">
                            <div class="fac-paga-con-field">
                                <label for="pagaConEfectivo">Paga con</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">₡</span>
                                    </div>
                                    <input type="text" class="form-control" id="pagaConEfectivo" inputmode="decimal" value="0.00" autocomplete="off">
                                </div>
                            </div>
                            <div class="fac-vuelto-box is-exact" id="facVueltoBox" aria-live="polite">
                                <span>Vuelto</span>
                                <strong id="facVuelto">₡0.00</strong>
                            </div>
                        </div>
                        <small class="fac-paga-con-hint" id="facPagaConHint"></small>
                    </div>
                </div>
                <div class="card">
                    <div class="cardHeaderSwitch">
                        <span class="fac-pago-metodo-icon"><i class="bi bi-credit-card"></i></span>
                        <h5 class="">Tarjeta </h5>
                        <div class="inputGroupFact">
                            <input class="fact_rbRadiosBtns" type="radio" name="tipoVenta" data-inputval="tarjertaInputs" id="fact_rbRadioTarjeta">
                            <div class="custom-control custom-switch fact_switchBtns">
                                <input type="checkbox" class="custom-control-input switchGroupAmount" data-inputval="tarjertaInputs" id="customSwitch3">
                                <label class="custom-control-label" for="customSwitch3"></label>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <label for="addNewTarjeta">Añadir más tarjetas</label>
                        <button class="btn btn-warning btn-sm ml-2" id="addNewTarjeta"><?= $icons['plus'] ?></button>
                        <div class="row">
                            <div class="input-group mb-3 mt-3  col-lg-5 col-md-5 col-sm-11">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"># Tarjeta</span>
                                </div>
                                <input type="text" class="form-control tarjertaInputs_tarjeta" maxlength="4" placeholder="Últimos 4 dígitos">
                            </div>
                            <div class="input-group mb-3 mt-3 col-lg-6 col-md-6 col-sm-12">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Monto</span>
                                </div>
                                <input type="text" id="montoTarjetaId" class="form-control lbMontoToPay tarjertaInputs_monto" value="0.00">
                            </div>
                        </div>
                        <div id="addrowtarjeta">

                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="cardHeaderSwitch">
                        <span class="fac-pago-metodo-icon"><i class="bi bi-bank"></i></span>
                        <h5 class="">Transferencia bancaria</h5>
                        <div class="inputGroupFact">
                            <input class="fact_rbRadiosBtns" type="radio" name="tipoVenta" data-inputval="transferenciaInputs" id="fact_rbRadioTransferencia">
                            <div class="custom-control custom-switch fact_switchBtns">
                                <input type="checkbox" class="custom-control-input switchGroupAmount" data-inputval="transferenciaInputs" id="customSwitch4">
                                <label class="custom-control-label" for="customSwitch4"></label>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="input-group mb-3 mt-3 col-lg-3 col-md-6 col-sm-12">
                                <div class="input-group-prepend">
                                    <label class="input-group-text" for="inputGroupSelect01">Banco</label>
                                </div>
                                <select class="custom-select transferenciaInputs_banco" id="inputGroupSelect01">
                                    <option selected value="">Seleccione</option>
                                    <option value="BCR">BCR</option>
                                    <option value="BNCR">BNCR</option>
                                    <option value="BAC">BAC</option>
                                </select>
                            </div>
                            <div class="input-group mb-3 mt-3 col-lg-5 col-md-6 col-sm-12">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"># Referencia</span>
                                </div>
                                <input type="text" class="form-control transferenciaInputs_referencia" placeholder="Comprobante de transferencia">
                            </div>
                            <div class="input-group mb-3 mt-3 col-lg-3 col-md-6 col-sm-12">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Monto</span>
                                </div>
                                <input type="text" class="form-control lbMontoToPay transferenciaInputs_monto" value="0.00">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="cardHeaderSwitch">
                        <span class="fac-pago-metodo-icon"><i class="bi bi-phone"></i></span>
                        <h5 class="">SINPE</h5>
                        <div class="inputGroupFact">
                            <input class="fact_rbRadiosBtns" type="radio" name="tipoVenta" data-inputval="sinpeInputs" id="fact_rbRadioSinpe">
                            <div class="custom-control custom-switch fact_switchBtns">
                                <input type="checkbox" class="custom-control-input switchGroupAmount" data-inputval="sinpeInputs" id="customSwitch5">
                                <label class="custom-control-label" for="customSwitch5"></label>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="input-group mb-3 mt-3 col-lg-7 col-md-8 col-sm-12">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"># Referencia SINPE</span>
                                </div>
                                <input type="text" class="form-control sinpeInputs_referencia" placeholder="Comprobante, teléfono o referencia">
                            </div>
                            <div class="input-group mb-3 mt-3 col-lg-4 col-md-4 col-sm-12">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Monto</span>
                                </div>
                                <input type="text" class="form-control lbMontoToPay sinpeInputs_monto" value="0.00">
                            </div>
                        </div>
                        <div class="custom-control custom-checkbox mt-1">
                            <input type="checkbox" class="custom-control-input" id="sinpeReferenciaPendiente">
                            <label class="custom-control-label" for="sinpeReferenciaPendiente">
                                Referencia pendiente: la factura se registra como pagada y la referencia se agrega después.
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" checked="true" id="SendFactBoolean">
                    <label class="custom-control-label" for="SendFactBoolean">Imprimir</label>
                </div>
                <button type="button" id="btnMakeFact" class="btn btn-lg btn-info">Revisar venta</button>
                <button type="button" class="btn btn-lg btn-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>