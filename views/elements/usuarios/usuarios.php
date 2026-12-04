<div class="col-lg-10 col-md-12 col-sm-12">
    <div class="card mb-5  shadow">
        <div class="card-header">
            <h4>Usuarios</h4>
            <?php if (array_key_exists("usuarios_editar", $_SESSION['permisos'])) :  ?>
                <a href="#" class="btn btn-primary btn-sm" id="usuario_usuario" data-toggle="modal" data-target="#usuarios_addUsuario" data-toggle="tooltip" data-placement="bottom" title="Agregar Nuevo Usuario"><?= $icons['plus-circle'] ?> Nuevo</a>
            <?php endif;  ?>
            <a href="#" id="usuario_RefreshUsuario" class="btn btn-info btn-sm" data-toggle="tooltip" data-placement="bottom" title="Refrescar Usuarios">Refrescar</a>
            <div class="row align-items-end mt-3">
                <div class="input-group col-lg-6 col-md-8 col-sm-12">
                    <input type="text" autocomplete="off" class="form-control" id="usuarios_Search" placeholder="Buscar usuario" value="<?= htmlspecialchars((string) ($busquedaUsuarios ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="input-group-append">
                        <button class="btn btn-outline-secondary" type="button" id="usuarios_Buscar">Buscar</button>
                    </div>
                </div>
                <div class="col-lg-3 col-md-4 col-sm-12">
                    <label class="sec-campo-label" for="usuariosPorPagina">Usuarios por página</label>
                    <select class="form-control" id="usuariosPorPagina">
                        <?php foreach (array(20, 50, 100) as $n) : ?>
                            <option value="<?= $n ?>" <?= (int) ($porPagina ?? 20) === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-body loadTable" id="usuariosTablaWrap">
            <?php include(self::element('usuarios/usuariosTable')) ?>
        </div>
        <?php include_once(self::modal('modalAddUsuario')) ?>
        <?php include_once(self::modal('modalEditUsuario')) ?>

    </div>
</div>