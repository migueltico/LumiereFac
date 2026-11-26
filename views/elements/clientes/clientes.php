<div class="card mb-5 shadow">
    <div class="card-header d-flex align-items-center" style="gap: 12px">
        <h4 class="mb-0">Clientes</h4>

        <a href="#" class="btn btn-primary btn-sm" id="clientes_newProduct" data-toggle="modal"
            data-target="#clientes_addCliente" data-toggle="tooltip" data-placement="bottom"
            title="Agregar Nuevo Cliente"><?= $icons['plus-circle'] ?> Nuevo</a>
    </div>

    <div class="card-body">
        <div data-lumi="clientes-tabla"
            data-lumi-module="/js/app/componentes/clientes-tabla.js"></div>
    </div>

    <?php include_once(self::modal('modalAddCliente')) ?>
    <?php include_once(self::modal('modalEditCliente')) ?>

</div>

<script src="/js/lumi/boot.js"></script>

