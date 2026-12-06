<div class="modal fade" id="datosEnvioModal" tabindex="-1" role="dialog" aria-labelledby="datosEnvioTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="datosEnvioTitulo"><i class="bi bi-truck"></i> Datos de envío</h5>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="envio-modal-grid">
                    <label class="envio-modal-field">
                        <span>Persona que recibe</span>
                        <input type="text" class="form-control form-control-sm" id="envioPersona" maxlength="120" placeholder="Nombre completo">
                    </label>
                    <label class="envio-modal-field">
                        <span>Teléfono</span>
                        <input type="text" class="form-control form-control-sm" id="envioTelefono" maxlength="50" placeholder="Teléfono de contacto">
                    </label>
                    <label class="envio-modal-field envio-modal-wide">
                        <span>Dirección / señas <em class="envio-obligatorio">*</em></span>
                        <textarea class="form-control form-control-sm" id="envioDireccion" rows="4" maxlength="255" placeholder="Dirección exacta, barrio, referencias…"></textarea>
                    </label>
                    <label class="envio-modal-field">
                        <span>Costo de envío</span>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text">₡</span></div>
                            <input type="text" class="form-control text-right" id="envioCosto" value="0.00" inputmode="decimal">
                        </div>
                    </label>
                    <label class="envio-modal-field">
                        <span>Referencia / detalle</span>
                        <input type="text" class="form-control form-control-sm" id="envioReferencia" maxlength="255" placeholder="Ej. portón negro, entregar después de las 3 pm">
                    </label>
                    <label class="envio-modal-field envio-modal-wide">
                        <span>Observaciones</span>
                        <input type="text" class="form-control form-control-sm" id="envioNotas" maxlength="255" placeholder="Detalle adicional para el paquete">
                    </label>
                </div>
            </div>
            <div class="modal-footer envio-modal-footer">
                <button type="button" class="btn btn-link text-danger mr-auto" id="quitarEnvioBtn">Quitar envío</button>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="guardarDatosEnvio"><i class="bi bi-check2"></i> Guardar datos</button>
            </div>
        </div>
    </div>
</div>
