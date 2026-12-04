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
                        <div class="col-lg-6 col-md-6 col-sm-12">
                            <div class="caja-cierre-label">Sistema</div>
                            <div id="montosCajaCerrar"></div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-12">
                            <div class="caja-cierre-label">Contado</div>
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
                                <span><strong>Total contado:</strong></span><span><strong id="caja_total">0.00</strong></span>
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
                        <div class="col-12 mb-3">
                            <div class="mov-caja-panel" id="cajaMovimientosPanel">
                                <div class="mov-caja-cabecera">
                                    <div>
                                        <span class="mov-caja-titulo"><i class="bi bi-cash-stack"></i> Movimientos de caja</span>
                                        <span class="mov-caja-opcional">Opcional</span>
                                    </div>
                                    <span class="caja-ayuda-mov" tabindex="0" role="button" aria-label="Cómo se calculan los movimientos y la diferencia"
                                          data-tip="Un egreso baja el total esperado; un ingreso lo sube. Total esperado = base + ventas + movimientos. Diferencia = contado − esperado: positiva es sobrante, negativa es faltante. Ejemplo: base 10.000 + ventas 62.700 − egreso 2.000 = 70.700; si contás 72.700, la diferencia es +2.000.">?</span>
                                </div>
                                <div id="listaMovimientosCaja" class="mov-caja-lista">
                                    <div class="mov-caja-vacio"><i class="bi bi-receipt"></i><span>Todavía no hay movimientos.</span></div>
                                </div>
                                <div class="mov-caja-form">
                                    <div class="mov-caja-campo">
                                        <label>Tipo</label>
                                        <select class="custom-select custom-select-sm" id="movCajaTipo">
                                            <option value="egreso">Egreso</option>
                                            <option value="ingreso">Ingreso</option>
                                        </select>
                                    </div>
                                    <div class="mov-caja-campo">
                                        <label>Categoría</label>
                                        <select class="custom-select custom-select-sm" id="movCajaCategoria">
                                            <option value="Correos">Correos</option>
                                            <option value="Gasolina">Gasolina</option>
                                            <option value="Compras">Compras</option>
                                            <option value="Devolución">Devolución</option>
                                            <option value="Otro">Otro</option>
                                        </select>
                                    </div>
                                    <div class="mov-caja-campo">
                                        <label>Monto</label>
                                        <input type="text" class="form-control form-control-sm" id="movCajaMonto" placeholder="0.00" inputmode="decimal">
                                    </div>
                                    <div class="mov-caja-campo mov-caja-campo-referencia">
                                        <label>Referencia <small>opcional</small></label>
                                        <input type="text" class="form-control form-control-sm" id="movCajaReferencia" placeholder="Comprobante o detalle">
                                    </div>
                                    <div class="mov-caja-campo mov-caja-campo-boton">
                                        <button type="button" class="btn btn-sm btn-primary" id="btnAgregarMovimientoCaja"><i class="bi bi-plus-lg"></i> Agregar</button>
                                    </div>
                                </div>
                                <div class="mov-caja-net">
                                    <span>Neto de movimientos</span>
                                    <strong id="movCajaNeto">₡0,00</strong>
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