<div class="col-lg-10 col-md-12 col-sm-12">
    <div class="card mb-5 shadow">
        <div class="card-header d-flex flex-wrap align-items-center" style="gap: 12px">
            <h4 class="mb-0">Usuarios</h4>
            <?php if (array_key_exists("usuarios_editar", $_SESSION['permisos'])) : ?>
                <a href="#" class="btn btn-primary btn-sm" id="usuario_usuario" data-toggle="modal"
                    data-target="#usuarios_addUsuario" data-toggle="tooltip" data-placement="bottom"
                    title="Agregar Nuevo Usuario"><?= $icons['plus-circle'] ?> Nuevo</a>
            <?php endif; ?>
        </div>

        <div class="card-body">
            <div data-lumi="usuarios-tabla"
                data-lumi-module="/js/app/componentes/usuarios-tabla.js"
                data-props='{"puedeEditar": <?= array_key_exists("usuarios_editar", $_SESSION["permisos"]) ? "true" : "false" ?>}'></div>
        </div>

        <?php include_once(self::modal('modalAddUsuario')) ?>
        <?php include_once(self::modal('modalEditUsuario')) ?>

    </div>
</div>

<script src="/js/lumi/boot.js"></script>

