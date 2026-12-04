<div class="modal fade" id="SearchProductModalGeneral">
    <div class="modal-dialog modal-dialog-top modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="galleryShowTitle" class="modal-title">Buscar Producto por descripcion | lote</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <div class="input-group-prepend">
                        <label id="SearchProductInputCtrlQBtnGeneral" class="btn btn-outline-secondary " type="button">Buscar</label>
                    </div>
                    <input type="text" id="SearchProductInputCtrlQGeneral" autocomplete="off" class="form-control text-left" data-cliente="1" autofocus="on" placeholder="Buscar producto">
                </div>
                <div id="contentSearchGeneral" class="row p-2">

                </div>
            </div>
            <div class="modal-footer modal-footer-con-paginacion">
                <div class="modal-footer-pagination">
                    <div class="modal-pagination-info" id="paginationInfoGeneral"></div>
                    <nav aria-label="Paginación de productos">
                        <ul id="paginationModalGeneral" data-init="0" class="pagination mb-0"></ul>
                    </nav>
                </div>
                <div class="modal-footer-acciones">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>