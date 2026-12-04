<div class="modal fade" id="SearchProductModal">
    <div class="modal-dialog modal-dialog-top modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="galleryShowTitle" class="modal-title">Buscar Producto por descripcion</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="product-stock-filter mb-3" role="group" aria-label="Filtrar por stock">
                    <button type="button" class="active" data-stock-filter="all">Todos</button>
                    <button type="button" data-stock-filter="con">Con stock</button>
                    <button type="button" data-stock-filter="sin">Sin stock</button>
                </div>
                <div class="input-group mb-3">
                    <div class="input-group-prepend">
                        <label id="SearchProductInputCtrlQBtn" class="btn btn-outline-secondary " type="button">Buscar</label>
                    </div>
                    <input type="text" id="SearchProductInputCtrlQ" autocomplete="off" class="form-control text-left" data-cliente="1" autofocus="on" placeholder="Buscar producto">
                </div>
                <div id="contentSearchFac" class="row p-2">

                </div>
            </div>
            <div class="modal-footer modal-footer-con-paginacion">
                <div class="modal-footer-pagination">
                    <div class="modal-pagination-info" id="paginationInfoProducto"></div>
                    <nav aria-label="Paginación de productos">
                        <ul id="paginationModal" data-init="0" class="pagination mb-0"></ul>
                    </nav>
                </div>
                <div class="modal-footer-acciones">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>