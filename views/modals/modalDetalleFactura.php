<div class="modal fade" id="modalDetalleFactura" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Detalle de factura <span id="detalleFacturaNumero" class="text-primary"></span></h5>
                    <p class="modal-flow-subtitle">Información completa de la factura seleccionada.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="copiarFacturaDetalle">
                        <i class="bi bi-clipboard"></i> Copiar número
                    </button>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body" id="detalleFacturaContenido"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
