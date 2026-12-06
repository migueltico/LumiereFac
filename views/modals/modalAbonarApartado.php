<div class="modal fade" id="apartados_abonar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="facturaTitleAbono">Abonar apartado</h5>
                    <p class="modal-flow-subtitle" id="abonoModalSubtitulo">Registrá el monto del nuevo abono y el método de pago utilizado.</p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="abonoSaldoData" class="abono-resumen" role="status"></div>

                <section class="modal-step">
                    <div class="modal-step-title">
                        <span class="modal-step-numero">1</span>
                        <div>
                            <h6>Productos del apartado</h6>
                            <small>Estos son los productos que forman parte de la factura.</small>
                        </div>
                    </div>
                    <div class="abono-productos">
                        <ul class="list-group list-group-flush" id="productosListAbono"></ul>
                    </div>
                </section>

                <section class="modal-step">
                    <div class="modal-step-title">
                        <span class="modal-step-numero">2</span>
                        <div>
                            <h6>Método de pago</h6>
                            <small>Podés combinar efectivo, tarjeta, transferencia y SINPE.</small>
                        </div>
                    </div>
                    <form id="apartados_form_abonar">
                        <input type="hidden" name="idfactura" id="idfactura" value="">
                        <div class="payment-grid">
                            <div class="payment-method">
                                <div class="payment-method-head">
                                    <span class="payment-dot efectivo"></span> Efectivo
                                </div>
                                <div class="payment-method-body">
                                    <label for="efectivoMontoAbono">Monto</label>
                                    <input type="text" class="form-control abonoMontosModal" name="efectivoMontoAbono"
                                           id="efectivoMontoAbono" value="0.00" inputmode="decimal">
                                </div>
                            </div>

                            <div class="payment-method">
                                <div class="payment-method-head">
                                    <span class="payment-dot tarjeta"></span> Tarjeta
                                </div>
                                <div class="payment-method-body">
                                    <label for="tarjetaAbono">Últimos 4 dígitos</label>
                                    <input type="text" class="form-control" name="tarjetaAbono" id="tarjetaAbono"
                                           maxlength="4" placeholder="0000" inputmode="numeric">
                                    <label for="tarjetaMontoAbono" class="mt-2">Monto</label>
                                    <input type="text" class="form-control abonoMontosModal" name="tarjetaMontoAbono"
                                           id="tarjetaMontoAbono" value="0.00" inputmode="decimal">
                                    <div id="addrowtarjeta2"></div>
                                </div>
                            </div>

                            <div class="payment-method">
                                <div class="payment-method-head">
                                    <span class="payment-dot transferencia"></span> Transferencia
                                </div>
                                <div class="payment-method-body">
                                    <label for="bancoAbono">Banco</label>
                                    <select class="custom-select" name="bancoAbono" id="bancoAbono">
                                        <option selected value="0">Seleccione</option>
                                        <option value="1">BCR</option>
                                        <option value="2">BNCR</option>
                                        <option value="3">BAC</option>
                                    </select>
                                    <label for="referenciaAbono" class="mt-2"># Referencia</label>
                                    <input type="text" class="form-control" name="referenciaAbono" id="referenciaAbono" placeholder="Número de comprobante">
                                    <label for="bancoMontoAbono" class="mt-2">Monto</label>
                                    <input type="text" class="form-control abonoMontosModal" name="bancoMontoAbono"
                                           id="bancoMontoAbono" value="0.00" inputmode="decimal">
                                </div>
                            </div>

                            <div class="payment-method">
                                <div class="payment-method-head">
                                    <span class="payment-dot sinpe"></span> SINPE
                                </div>
                                <div class="payment-method-body">
                                    <label for="referenciaSinpeAbono"># Referencia SINPE</label>
                                    <input type="text" class="form-control" name="referenciaSinpeAbono" id="referenciaSinpeAbono" placeholder="Comprobante o teléfono">
                                    <label for="sinpeMontoAbono" class="mt-2">Monto</label>
                                    <input type="text" class="form-control abonoMontosModal" name="sinpeMontoAbono"
                                           id="sinpeMontoAbono" value="0.00" inputmode="decimal">
                                </div>
                            </div>
                        </div>
                    </form>
                </section>
            </div>
            <div class="modal-footer">
                <span class="abono-nota mr-auto" id="abonoNotaPie">El abono se descuenta del saldo pendiente del apartado.</span>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnAbonarPrint" class="btn btn-primary">
                    <i class="bi bi-check2"></i> Registrar abono
                </button>
            </div>
        </div>
    </div>
</div>

