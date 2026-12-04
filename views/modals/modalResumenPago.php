<div class="modal fade" id="FacResumenModal" tabindex="-1" role="dialog" aria-labelledby="facResumenTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="facResumenTitle">Revisar venta antes de cobrar</h5>
                    <small class="text-muted">Verificá los productos, el total y la forma de pago.</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="facResumenContenido"></div>
                <div class="alert alert-light border mt-3 mb-0" role="alert">
                    <i class="bi bi-info-circle"></i>
                    Podés volver a editar el pago si te equivocaste. Al confirmar se genera la factura.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" id="btnEditarResumenPago">
                    <i class="bi bi-arrow-left"></i> Volver y editar
                </button>
                <button type="button" class="btn btn-primary" id="btnConfirmarResumenPago">
                    <i class="bi bi-check2-circle"></i> Confirmar y facturar
                </button>
            </div>
        </div>
    </div>
</div>
