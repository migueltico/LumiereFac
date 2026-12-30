<div class="modal fade" id="cambiosDevolucionesModal" tabindex="-1" role="dialog" aria-labelledby="cambiosDevolucionesTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cambiosDevolucionesTitulo"><i class="bi bi-arrow-left-right"></i> Cambio o devoluciones</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="cambios-pasos">
                    <div class="cambios-pasos-titulo"><i class="bi bi-lightbulb"></i> Para un cambio, seguí este orden</div>
                    <ol class="cambios-pasos-lista">
                        <li><strong>Registrá la devolución</strong> del producto con el botón de abajo. Eso genera el saldo a favor.</li>
                        <li>Buscá a la clienta acá y tocá <strong>"Usar saldo"</strong> en la factura que tiene saldo.</li>
                        <li>Facturá el producto nuevo: el total baja solo y queda marcado <strong>"Saldo a favor aplicado"</strong>.</li>
                    </ol>
                </div>
                <div class="cambios-buscador-linea">
                    <input type="text" class="form-control" id="cambiosClienteBusqueda" placeholder="Cliente, cédula o número de factura" autocomplete="off">
                    <button type="button" class="btn btn-info" id="btnCambiosBuscarCliente"><i class="bi bi-search"></i> Buscar</button>
                    <button id="resetSaldostatus" type="button" class="btn btn-outline-secondary reset-saldo" style="display:none;" title="Quitar el saldo aplicado">
                        <i class="bi bi-x-circle"></i> Quitar saldo
                    </button>
                </div>
                <div id="cambiosSaldosResultados" class="cambios-saldos-resultados"></div>
                <div class="cambios-devolucion-linea">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCambios_fac"><i class="bi bi-arrow-counterclockwise"></i> Registrar devolución</button>
                </div>
                <input type="hidden" id="inputSearchFacSaldo" value="">
                <input type="hidden" id="inputFacSaldoNow" value="0.00">
                <input type="hidden" id="inputFacNewSaldoNow" value="0.00">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Listo</button>
            </div>
        </div>
    </div>
</div>
