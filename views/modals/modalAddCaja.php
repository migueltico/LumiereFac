<div class="modal" id="cajas_addcaja">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Crear Caja</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="cajas_form_addcaja">
                    <div class="col-12">
                        <div class="alert alert-info py-2">
                            Al guardar, la caja queda <strong>pendiente</strong>. No se abre automáticamente:
                            después tenés que usar <strong>Abrir caja</strong> para habilitarla.
                        </div>
                    </div>

                    <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12">
                        <div class="col-12">
                            <div class="input-group input-group mb-3">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" id="inputGroup-sizing-sm">Monto inicial</span>
                                </div>
                                <input type="number" id="cajas_monto" name="monto" class="form-control  p-3">
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12">
                        <div class="col-12">
                            <div class="input-group input-group mb-3">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" id="inputGroup-sizing-sm">Fecha inicial</span>
                                </div>
                                <input type="date" id="cajas_fecha" name="fecha" class="form-control  p-3" value="<?=date('Y-m-d')?>">
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12">
                        <div class="form-group col-lg-12 col-md-12 col-sm-12">
                            <?php
                            $usuariosModal = $users;
                            usort($usuariosModal, function ($a, $b) {
                                $actual = (int) $_SESSION['id'];
                                if ((int) $a['idusuario'] === $actual) return -1;
                                if ((int) $b['idusuario'] === $actual) return 1;
                                return strcasecmp((string) $a['nombre'], (string) $b['nombre']);
                            });
                            ?>
                            <select class="custom-select" id="cbSelectuser" name="userId">
                                <option disabled value="0">Seleccione un usuario</option>
                                <?php foreach ($usuariosModal as $user) : ?>
                                    <option value="<?= (int) $user['idusuario'] ?>" <?= (int) $user['idusuario'] === (int) $_SESSION['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $user['nombre'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $user['roles'], ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnAbrirCaja" class="btn btn-primary">Crear pendiente</button>
            </div>
        </div>
    </div>
</div>