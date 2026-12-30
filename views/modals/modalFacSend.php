<div class="modal fade modo-local" id="FacSendModal">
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
                <div class="fac-pago-saldo-aviso" id="facPagoSaldoAviso" hidden>
                    <span class="fac-pago-saldo-tag"><i class="bi bi-arrow-counterclockwise"></i> Saldo a favor aplicado</span>
                    <span class="fac-pago-saldo-monto">−<strong id="facPagoSaldoMonto">₡0.00</strong></span>
                    <span class="fac-pago-saldo-resto">A pagar <strong id="facPagoSaldoAPagar">₡0.00</strong></span>
                </div>
                <div class="fac-pago-layout">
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
                            <strong>Condición del envío</strong>
                            <small>Cuándo se cobra</small>
                        </div>
                    </div>
                    <div class="fac-forma-pago-opciones" role="radiogroup" aria-label="Condición del envío">
                        <button type="button" class="fac-forma-pago-opcion is-active" data-forma-pago="contado" role="radio" aria-checked="true">
                            <span class="fac-forma-pago-icon"><i class="bi bi-cash"></i></span>
                            <span class="fac-forma-pago-texto"><strong>Contado</strong><small>Paga ahora</small></span>
                            <span class="fac-opcion-indicador" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="fac-forma-pago-opcion" data-forma-pago="contra_entrega" role="radio" aria-checked="false">
                            <span class="fac-forma-pago-icon"><i class="bi bi-truck"></i></span>
                            <span class="fac-forma-pago-texto"><strong>Contra entrega</strong><small>Paga al recibir</small></span>
                            <span class="fac-opcion-indicador" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="fac-forma-pago-opcion" data-forma-pago="abono" role="radio" aria-checked="false">
                            <span class="fac-forma-pago-icon"><i class="bi bi-credit-card"></i></span>
                            <span class="fac-forma-pago-texto"><strong>Abono inicial</strong><small>Deja saldo pendiente</small></span>
                            <span class="fac-opcion-indicador" aria-hidden="true"></span>
                        </button>
                    </div>
                    <select id="formaPagoEnvio" class="d-none" aria-hidden="true" tabindex="-1">
                        <option value="contado" selected>Contado · paga ahora</option>
                        <option value="contra_entrega">Contra entrega · paga al recibir</option>
                        <option value="abono">Abono inicial · deja saldo pendiente</option>
                    </select>
                    <input type="checkbox" class="d-none" id="pagoContraEntrega">
                </section>
                        <input type="checkbox" class="d-none" id="MultiTipoPagoFact">

                    </div>
                </div>
                <div class="fac-pagos-panel">
                    <div class="fac-pagos-panel-head">
                        <div class="fac-pagos-panel-title">
                            <span>Métodos de pago</span>
                            <small>Efectivo por defecto</small>
                        </div>
                    </div>
                <div class="fac-pagos-grid">
                <div class="card pago-metodo-activo" data-metodo-pago="efectivo">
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
                        <div class="fac-field-grid fac-field-grid-cash">
                            <div class="fac-field">
                                <label class="fac-field-label" for="efectivoMonto">Monto</label>
                                <input type="text" id="efectivoMonto" class="form-control fac-field-input lbMontoToPay efectivoInputs_monto" value="0.00">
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
                <div class="card" data-metodo-pago="tarjeta">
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
                        <div class="fac-field-grid fac-field-grid-card">
                            <div class="fac-field">
                                <label class="fac-field-label" for="tarjetaUltimos">Tarjeta</label>
                                <input type="text" id="tarjetaUltimos" class="form-control fac-field-input tarjertaInputs_tarjeta" maxlength="4" placeholder="Últimos 4 dígitos">
                            </div>
                            <div class="fac-field">
                                <label class="fac-field-label" for="montoTarjetaId">Monto</label>
                                <input type="text" id="montoTarjetaId" class="form-control fac-field-input lbMontoToPay tarjertaInputs_monto" value="0.00">
                            </div>
                        </div>
                        <div id="addrowtarjeta"></div>
                        <div class="fac-tarjeta-add-row">
                            <button type="button" class="fac-add-card-btn" id="addNewTarjeta">
                                <i class="bi bi-plus-lg"></i> Agregar otra tarjeta
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card" data-metodo-pago="transferencia">
                    <div class="cardHeaderSwitch">
                        <span class="fac-pago-metodo-icon"><i class="bi bi-building"></i></span>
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
                        <div class="fac-field-grid fac-field-grid-transfer">
                            <div class="fac-field">
                                <label class="fac-field-label" for="inputGroupSelect01">Banco</label>
                                <select class="form-control custom-select fac-field-input transferenciaInputs_banco" id="inputGroupSelect01">
                                    <option selected value="">Seleccione banco</option>
                                    <option value="BCR">BCR</option>
                                    <option value="BNCR">BNCR</option>
                                    <option value="BAC">BAC</option>
                                </select>
                            </div>
                            <div class="fac-field">
                                <label class="fac-field-label" for="transferenciaReferencia">Referencia</label>
                                <input type="text" id="transferenciaReferencia" class="form-control fac-field-input transferenciaInputs_referencia" placeholder="N.º de comprobante">
                            </div>
                            <div class="fac-field">
                                <label class="fac-field-label" for="transferenciaMonto">Monto</label>
                                <input type="text" id="transferenciaMonto" class="form-control fac-field-input lbMontoToPay transferenciaInputs_monto" value="0.00">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card" data-metodo-pago="sinpe">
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
                        <div class="fac-field-grid fac-field-grid-sinpe">
                            <div class="fac-field">
                                <label class="fac-field-label" for="sinpeReferencia">Referencia</label>
                                <input type="text" id="sinpeReferencia" class="form-control fac-field-input sinpeInputs_referencia" placeholder="N.º de comprobante">
                            </div>
                            <div class="fac-field">
                                <label class="fac-field-label" for="sinpeMonto">Monto</label>
                                <input type="text" id="sinpeMonto" class="form-control fac-field-input lbMontoToPay sinpeInputs_monto" value="0.00">
                            </div>
                        </div>
                        <div class="custom-control custom-checkbox mt-2">
                            <input type="checkbox" class="custom-control-input" id="sinpeReferenciaPendiente">
                            <label class="custom-control-label" for="sinpeReferenciaPendiente">
                                Referencia pendiente: queda pagada y se agrega después.
                            </label>
                        </div>
                    </div>
                </div>
                </div><!-- /fac-pagos-grid -->
                    <button type="button" class="fac-agregar-metodo" id="facAgregarMetodoPago">
                        <i class="bi bi-plus-circle-fill"></i> Agregar otro método de pago
                    </button>
                    <div class="fac-metodo-picker" id="facMetodoPicker" hidden>
                        <div class="fac-metodo-picker-head">Elegí un método</div>
                        <button type="button" data-metodo-opcion="efectivo"><i class="bi bi-cash"></i><span>Efectivo</span></button>
                        <button type="button" data-metodo-opcion="tarjeta"><i class="bi bi-credit-card"></i><span>Tarjeta</span></button>
                        <button type="button" data-metodo-opcion="transferencia"><i class="bi bi-building"></i><span>Transferencia</span></button>
                        <button type="button" data-metodo-opcion="sinpe"><i class="bi bi-phone"></i><span>SINPE</span></button>
                    </div>
                </div><!-- /fac-pagos-panel -->
                </div><!-- /fac-pago-layout -->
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