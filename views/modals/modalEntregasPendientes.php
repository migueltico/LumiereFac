<div class="modal fade" id="entregasPendientesModal" tabindex="-1" role="dialog" aria-labelledby="entregasPendientesTitulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="entregasPendientesTitulo"><i class="bi bi-truck"></i> Entregas pendientes</h5>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="entregasPendientesBuscar" class="entrega-panel-buscar" autocomplete="off">
                    <input type="search" class="form-control form-control-sm" id="entregasPendientesBusqueda" placeholder="Buscar por factura, cliente o cédula…">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Buscar</button>
                </form>
                <div id="entregasPendientesResultado">
                    <div class="entrega-panel-vacio"><span class="spinner-border spinner-border-sm"></span><span>Cargando entregas…</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
