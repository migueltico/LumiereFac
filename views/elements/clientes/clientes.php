<div class="card mb-5 shadow">
    <div class="card-header">
        <h4>Clientes</h4>

        <a href="#" class="btn btn-primary btn-sm" id="clientes_newProduct" data-toggle="modal" data-target="#clientes_addCliente" data-toggle="tooltip" data-placement="bottom" title="Agregar Nuevo Cliente"><?= $icons['plus-circle'] ?> Nuevo</a>
        <a href="#" id="clientes_RefreshClientes" class="btn btn-info btn-sm" data-toggle="tooltip" data-placement="bottom" title="Refrescar Clientes">Refrescar</a>
        <div class="row align-items-end">
            <div class="input-group mb-3 col-lg-6 col-md-8 col-sm-12 mt-3">
                <input type="text" autocomplete="off" class="form-control" id="clientes_Search" placeholder="Buscar Cliente" value="<?= htmlspecialchars((string) ($busquedaClientes ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <div class="input-group-append">
                    <button class="btn btn-outline-secondary" type="button" id="clientes_Buscar">Buscar</button>
                </div>
            </div>
            <div class="col-lg-3 col-md-4 col-sm-12 mb-3">
                <label class="sec-campo-label" for="clientesPorPagina">Clientes por página</label>
                <select class="form-control" id="clientesPorPagina">
                    <?php foreach (array(20, 50, 100) as $n) : ?>
                        <option value="<?= $n ?>" <?= (int) ($porPagina ?? 20) === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    <div class="card-body loadTable" id="clientesTablaWrap">
        <?php include(self::element('clientes/clientesTable')) ?>
    </div>
    <?php include_once(self::modal('modalAddCliente')) ?>
    <?php include_once(self::modal('modalEditCliente')) ?>

</div>