<div class="modal fade xml-factura-modal" id="xmlFacturaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="xml-eyebrow">Comprobante electrónico</span>
                    <h5 class="modal-title">XML de factura <span id="xmlFacturaNumero" class="text-primary"></span></h5>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="xml-editor-layout">
                    <div class="xml-form-panel">
                        <section class="xml-form-section">
                            <h6>Emisor</h6>
                            <div class="xml-form-grid">
                                <label><span>Nombre</span><input type="text" class="form-control xml-input" data-group="emisor" data-field="nombre"></label>
                                <label><span>Tipo identificación</span><select class="form-control xml-input" data-group="emisor" data-field="tipo_id">
                                        <option value="">Sin configurar</option>
                                        <option value="01">01 · Cédula física</option>
                                        <option value="02">02 · Cédula jurídica</option>
                                        <option value="03">03 · DIMEX</option>
                                        <option value="04">04 · NITE</option>
                                        <option value="05">05 · Pasaporte</option>
                                        <option value="06">06 · Extranjero / no contribuyente</option>
                                    </select></label>
                                <label><span>Número identificación</span><input type="text" class="form-control xml-input" data-group="emisor" data-field="numero_id"></label>
                                <label><span>Nombre comercial</span><input type="text" class="form-control xml-input" data-group="emisor" data-field="nombre_comercial"></label>
                                <label><span>Correo</span><input type="email" class="form-control xml-input" data-group="emisor" data-field="correo"></label>
                                <label><span>Teléfono</span><input type="text" class="form-control xml-input" data-group="emisor" data-field="telefono"></label>
                                <label><span>Provincia</span><select class="form-control xml-input" data-group="emisor" data-field="provincia"><option value="">Sin configurar</option></select></label>
                                <label><span>Cantón</span><select class="form-control xml-input" data-group="emisor" data-field="canton"><option value="">Sin configurar</option></select></label>
                                <label><span>Distrito</span><select class="form-control xml-input" data-group="emisor" data-field="distrito"><option value="">Sin configurar</option></select></label>
                                <label><span>Barrio</span><input type="text" class="form-control xml-input" data-group="emisor" data-field="barrio"></label>
                                <label class="xml-field-full"><span>Otras señas</span><input type="text" class="form-control xml-input" data-group="emisor" data-field="otras_senas"></label>
                            </div>
                        </section>

                        <section class="xml-form-section">
                            <h6>Receptor</h6>
                            <div class="xml-form-grid">
                                <label><span>Nombre</span><input type="text" class="form-control xml-input" data-group="receptor" data-field="nombre"></label>
                                <label><span>Tipo identificación</span><select class="form-control xml-input" data-group="receptor" data-field="tipo_id">
                                        <option value="">Sin configurar</option>
                                        <option value="01">01 · Cédula física</option>
                                        <option value="02">02 · Cédula jurídica</option>
                                        <option value="03">03 · DIMEX</option>
                                        <option value="04">04 · NITE</option>
                                        <option value="05">05 · Pasaporte</option>
                                        <option value="06">06 · Extranjero / no contribuyente</option>
                                    </select></label>
                                <label><span>Número identificación</span><input type="text" class="form-control xml-input" data-group="receptor" data-field="numero_id"></label>
                                <label><span>Correo</span><input type="email" class="form-control xml-input" data-group="receptor" data-field="correo"></label>
                                <label><span>Teléfono</span><input type="text" class="form-control xml-input" data-group="receptor" data-field="telefono"></label>
                                <label><span>Provincia</span><select class="form-control xml-input" data-group="receptor" data-field="provincia"><option value="">Sin configurar</option></select></label>
                                <label><span>Cantón</span><select class="form-control xml-input" data-group="receptor" data-field="canton"><option value="">Sin configurar</option></select></label>
                                <label><span>Distrito</span><select class="form-control xml-input" data-group="receptor" data-field="distrito"><option value="">Sin configurar</option></select></label>
                                <label><span>Barrio</span><input type="text" class="form-control xml-input" data-group="receptor" data-field="barrio"></label>
                                <label class="xml-field-full"><span>Otras señas</span><input type="text" class="form-control xml-input" data-group="receptor" data-field="otras_senas"></label>
                            </div>
                        </section>

                        <section class="xml-form-section">
                            <h6>Factura</h6>
                            <div class="xml-form-grid">
                                <label class="xml-field-full"><span>Clave</span><input type="text" class="form-control xml-input" data-group="factura" data-field="clave"></label>
                                <label><span>Consecutivo</span><input type="text" class="form-control xml-input" data-group="factura" data-field="consecutivo"></label>
                                <label><span>Fecha emisión</span><input type="text" class="form-control xml-input" data-group="factura" data-field="fecha_emision"></label>
                                <label><span>Condición venta</span><input type="text" class="form-control xml-input" data-group="factura" data-field="condicion_venta"></label>
                                <label><span>Moneda</span><input type="text" class="form-control xml-input" data-group="factura" data-field="moneda"></label>
                                <label><span>Tipo cambio</span><input type="text" class="form-control xml-input" data-group="factura" data-field="tipo_cambio"></label>
                                <label><span>Total</span><input type="text" class="form-control xml-input" data-group="factura" data-field="total"></label>
                                <label><span>Proveedor sistemas</span><input type="text" class="form-control xml-input" data-group="factura" data-field="proveedor_sistemas"></label>
                                <label><span>Código actividad</span><input type="text" class="form-control xml-input" data-group="factura" data-field="codigo_actividad"></label>
                            </div>
                        </section>

                        <section class="xml-form-section">
                            <h6>Líneas</h6>
                            <div id="xmlFacturaLineas" class="xml-lines-list"></div>
                        </section>
                    </div>

                    <div class="xml-preview-panel">
                        <div class="xml-preview-head">
                            <span>XML generado</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="xmlFacturaCopiar"><i class="bi bi-clipboard"></i> Copiar XML</button>
                        </div>
                        <pre id="xmlFacturaPreview" class="xml-preview" aria-live="polite"></pre>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <span id="xmlFacturaStatus" class="xml-status"></span>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="xmlFacturaDescargar"><i class="bi bi-download"></i> Descargar XML</button>
            </div>
        </div>
    </div>
</div>
