<div class="labels-hub">
    <div class="labels-head">
        <div>
            <span class="labels-eyebrow"><i class="bi bi-tags"></i> Inventario</span>
            <h3>Impresión de etiquetas</h3>
            <p>Buscá un producto, agregalo a la cola y generá las etiquetas.</p>
        </div>
        <div class="labels-head-actions">
            <button type="button" class="btn btn-outline-secondary" id="newQueque"><i class="bi bi-trash3"></i> Limpiar cola</button>
            <button type="button" class="btn btn-primary" id="makePdfPrint"><i class="bi bi-printer"></i> Generar PDF</button>
        </div>
    </div>

    <div class="labels-grid">
        <section class="labels-card labels-search-card">
            <div class="labels-card-head">
                <div><span class="labels-card-icon"><i class="bi bi-search"></i></span><div><h6>Buscar producto</h6><small>Por descripción, código, marca o estilo.</small></div></div>
            </div>
            <div class="labels-card-body">
                <div class="labels-search-box">
                    <div class="labels-search-field">
                        <i class="bi bi-search"></i>
                        <input type="text" id="labelProductSearch" autocomplete="off" class="form-control" placeholder="Ej. blusa, código o marca">
                    </div>
                    <button type="button" class="btn btn-primary" id="labelProductSearchBtn">Buscar</button>
                </div>
                <div id="labelProductResults" class="labels-results">
                    <div class="labels-empty"><i class="bi bi-search"></i><span>Buscá un producto para agregarlo a la cola.</span></div>
                </div>
            </div>
        </section>

        <section class="labels-card labels-queue-card">
            <div class="labels-card-head">
                <div><span class="labels-card-icon"><i class="bi bi-list-check"></i></span><div><h6>Cola de impresión</h6><small id="labelQueueCount">0 productos</small></div></div>
            </div>
            <div class="labels-card-body">
                <div class="table-responsive">
                    <table class="table labels-table mb-0">
                        <thead><tr><th>Código</th><th>Producto</th><th>Estilo</th><th>Talla</th><th class="text-center">Cantidad</th><th></th></tr></thead>
                        <tbody id="tbodyPrint"></tbody>
                    </table>
                    <div id="labelQueueEmpty" class="labels-empty"><i class="bi bi-tag"></i><span>La cola está vacía.</span></div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
if (typeof getLocalStoreToPrint === "function") { getLocalStoreToPrint(); }
</script>
