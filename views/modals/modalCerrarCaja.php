<div class="modal" id="cajas_cerrarCaja">
    <div class="modal-dialog  modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cierre de Caja</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formCerrarCaja">
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-sm-12" id="montosCajaCerrar">

                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-12">
                            <div class="input-group mb-3">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Efectivo</span>
                                </div>
                                <input type="text" class="form-control caja_blur" name="efectivo" id="caja_efectivo" placeholder="Monto" value="0.00">
                            </div>
                            <div class=" input-group mb-3">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Tarjeta</span>
                                </div>
                                <input type="text" class="form-control caja_blur" name="tarjeta" id="caja_tarjeta" placeholder="Monto" value="0.00">
                            </div>
                            <div class=" input-group mb-3">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Transferencia</span>
                                </div>
                                <input type="text" name="transferencia" class="form-control caja_blur" id="caja_transferencia" placeholder="Monto" value="0.00">
                            </div>
                            <div class=" input-group mb-3">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">SINPE</span>
                                </div>
                                <input type="text" name="sinpe" class="form-control caja_blur" id="caja_sinpe" placeholder="Monto" value="0.00">
                            </div>
                            <div class=" alert alert-info d-flex justify-content-between" role="alert">
                                <input type="hidden" name="total_facturado" id="caja_total_facturado" value="0.00">
                                <span><strong>Total:</strong></span><span><strong id="caja_total">0.00</strong></span>
                            </div>
                            <div class=" alert alert-warning d-flex justify-content-between" role="alert" style="font-size: 1.3rem;">
                                <span><strong>Diferencia:</strong></span><span><strong id="caja_diferencia">0.00</strong></span>
                                <input type="hidden" name="diferencia" id="inputDiff">
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-12">
                            <div class="form-group">
                                <label for="caja_motivo">Motivo de diferencia <small class="text-muted">(opcional)</small></label>
                                <select class="custom-select" id="caja_motivo" name="motivo">
                                    <option value="">Sin clasificar</option>
                                    <option value="Correos">Correos / envíos</option>
                                    <option value="Factura duplicada">Factura duplicada</option>
                                    <option value="Devolución">Devolución</option>
                                    <option value="Método de pago">Método de pago equivocado</option>
                                    <option value="Gasto operativo">Gasto operativo</option>
                                    <option value="Vuelto">Vuelto / menudo</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="collapse" data-target="#cajaMovimientosPanel" aria-expanded="false">
                                <i class="bi bi-cash-stack"></i> Movimientos de caja (opcional)
                            </button>
                            <span class="caja-ayuda-mov" tabindex="0" role="button" aria-label="Cómo se calculan los movimientos y la diferencia"
                                  data-tip="Un egreso (negativo) baja el total esperado; un ingreso lo sube. Total esperado = base + ventas + movimientos. Diferencia = contado − esperado: positiva es sobrante, negativa es faltante. Ejemplo: base 10.000 + ventas 62.700 − egreso 2.000 = 70.700; si contás 72.700, la diferencia es +2.000.">?</span>
                            <div class="collapse mt-2" id="cajaMovimientosPanel">
                                <div class="alert alert-light border small mb-2">
                                    Registrá gastos o ingresos de la caja.
                                </div>
                                <div id="listaMovimientosCaja" class="mb-2"></div>
                                <div class="row">
                                    <div class="col-lg-2 col-md-3 col-6 mb-1">
                                        <select class="custom-select custom-select-sm" id="movCajaTipo">
                                            <option value="egreso">Egreso</option>
                                            <option value="ingreso">Ingreso</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-3 col-6 mb-1">
                                        <select class="custom-select custom-select-sm" id="movCajaCategoria">
                                            <option value="Correos">Correos</option>
                                            <option value="Gasolina">Gasolina</option>
                                            <option value="Compras">Compras</option>
                                            <option value="Devolución">Devolución</option>
                                            <option value="Otro">Otro</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-3 col-6 mb-1">
                                        <input type="text" class="form-control form-control-sm" id="movCajaMonto" placeholder="Monto">
                                    </div>
                                    <div class="col-lg-3 col-md-3 col-6 mb-1">
                                        <input type="text" class="form-control form-control-sm" id="movCajaReferencia" placeholder="Referencia (opcional)">
                                    </div>
                                    <div class="col-lg-3 col-md-3 col-6 mb-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnAgregarMovimientoCaja">Agregar movimiento</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="exampleFormControlTextarea1">Comentario</label>
                                <textarea class="form-control" id="caja_comentario" name='comentario' rows="4"></textarea>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btncerrarCajaFinal" data-id="" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>