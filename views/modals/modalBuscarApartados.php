<div class="modal fade" id="buscarApartadosModal" tabindex="-1" role="dialog" aria-labelledby="buscarApartadosTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="buscarApartadosTitulo"><i class="bi bi-wallet2"></i> Abonar a un apartado</h5>
                    <p class="apartado-modal-subtitle mb-0">Seleccioná el apartado abierto del cliente y registrá el abono.</p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="apartado-cliente-resumen">
                    <span class="apartado-cliente-avatar"><i class="bi bi-person"></i></span>
                    <div>
                        <small>Cliente seleccionado</small>
                        <strong id="apartadoClienteNombre">Sin cliente</strong>
                    </div>
                    <button type="button" class="btn btn-link btn-sm ml-auto" id="btnCambiarClienteApartado">Cambiar cliente</button>
                </div>
                <div class="apartados-filtro">
                    <i class="bi bi-search"></i>
                    <input type="text" class="form-control form-control-sm" id="apartadosFiltroFactura" placeholder="Filtrar por número de factura…" autocomplete="off">
                </div>
                <div id="apartadosClienteLista" class="apartados-cliente-lista">
                    <div class="apartados-cliente-cargando"><span class="spinner-border spinner-border-sm"></span> Buscando apartados abiertos…</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
