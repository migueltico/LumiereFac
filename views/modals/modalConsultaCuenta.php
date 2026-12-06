<div class="modal fade" id="consultaCuentaModal" tabindex="-1" role="dialog" aria-labelledby="consultaCuentaTitulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="consultaCuentaTitulo"><i class="bi bi-person-lines-fill"></i> Consulta de cuenta</h5>
                    <p class="consulta-cuenta-subtitle mb-0">Buscá por cliente o por número de factura para ver sus abonos y saldos.</p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="consultaCuentaForm" class="consulta-cuenta-form" autocomplete="off">
                    <label class="consulta-cuenta-campo">
                        <span>Buscar por</span>
                        <select class="form-control form-control-sm" id="consultaCuentaTipo" name="tipo">
                            <option value="cliente">Cliente</option>
                            <option value="factura">Número de factura</option>
                        </select>
                    </label>
                    <label class="consulta-cuenta-campo consulta-cuenta-buscar">
                        <span>Dato a buscar</span>
                        <input type="search" class="form-control form-control-sm" id="consultaCuentaBusqueda" name="busqueda"
                               placeholder="Nombre, cédula, teléfono o # de factura…">
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm" id="consultaCuentaBuscarBtn"><i class="bi bi-search"></i> Consultar</button>
                </form>
                <div id="consultaCuentaResultado" class="consulta-cuenta-resultado">
                    <div class="consulta-cuenta-inicial">
                        <i class="bi bi-person-vcard"></i>
                        <strong>Consultá una cuenta</strong>
                        <span>Podés buscar por cliente o directamente por el número de factura.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
