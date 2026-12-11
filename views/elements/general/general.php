<div class="row">
    <div class="col-12">
        <div class="card mb-5">
            <div class="card-header">
                <h4>Informacion General</h4>
                <a href="#" id="btnSaveGeneralInfo" class="btn btn-info btn-sm" data-toggle="tooltip" data-placement="bottom" title="Guardar informacion General">Guardar</a>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <form id="generalData">
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Nombre Sucursal</span>
                                </div>
                                <input type="text" class="form-control" name=":sucursal" value="<?= (!isset($nombre_local) ? "" : $nombre_local) ?>">
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Razon social</span>
                                </div>
                                <input type="text" class="form-control" name=":razon" value="<?= (!isset($razon_social) ? "" : $razon_social) ?>">
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Cedula Juridica</span>
                                </div>
                                <input type="text" class="form-control" name=":juridica" value="<?= (!isset($cedula_juridica) ? "" : $cedula_juridica) ?>">
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Telefono</span>
                                </div>
                                <input type="text" class="form-control" name=":telefono" value="<?= (!isset($telefono) ? "" : $telefono) ?>">
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Dirección</span>
                                </div>
                                <input type="text" class="form-control" name=":direccion" value="<?= (!isset($direccion) ? "" : $direccion) ?>">
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Correo informativo</span>
                                </div>
                                <input type="text" class="form-control" name=":mail_info" value="<?= (!isset($correo_info) ? "" : $correo_info) ?>">
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Correo Ventas</span>
                                </div>
                                <input type="text" class="form-control" name=":mail_ventas" value="<?= (!isset($correo_venta) ? "" : $correo_venta) ?>">
                            </div>                           
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Mensaje pie de pagina ( Tickets )</span>
                                </div>
                                <textarea class="form-control" name=":msj_footer" rows="2" placeholder="Ej: Cambios validos en los proximos [[dias_devolucion]] dias"><?= (!isset($mensaje_footer_fac) ? "" : htmlspecialchars((string) $mensaje_footer_fac, ENT_QUOTES, 'UTF-8')) ?></textarea>
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Mensaje informativo ( Tickets )</span>
                                </div>
                                <textarea class="form-control" name=":msj_info" rows="2" placeholder="Ej: Cambios validos en los proximos [[dias_devolucion]] dias"><?= (!isset($mensaje_restricciones) ? "" : htmlspecialchars((string) $mensaje_restricciones, ENT_QUOTES, 'UTF-8')) ?></textarea>
                            </div>
                            <div class="alert alert-light border mb-3 tagHelpTicket">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="bi bi-code-square"></i>
                                    <strong>Tags disponibles en los mensajes de tickets</strong>
                                </div>
                                <p class="mb-2 small">Escribí el tag entre corchetes dobles y el sistema lo reemplaza al imprimir la factura o el recibo.</p>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach (\config\helper::tagsTicket() as $tag => $descripcion) : ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary insertTagTicket" data-tag="[[<?= htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') ?>]]" title="<?= $descripcion ?>">
                                        <code><?= htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') ?></code>
                                    </button>
                                    <?php endforeach; ?>
                                </div>
                                <p class="mb-0 mt-2 small text-muted">Ejemplo: <em>Cambios válidos en los próximos [[dias_devolucion]] días después de la compra</em></p>
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Logo</span>
                                </div>
                                <input type="text" class="form-control" name=":logo" placeholder="Url de la imagen" value="<?= (!isset($url_logo) ? "" : $url_logo) ?>">
                            </div>
                            <div class="input-group mb-3">
                                <div class="input-group-prepend tagNameGastos">
                                    <span class="input-group-text " id="">Id Cliente Generico para facturasstron <strong style="color:red">*</strong> </span>
                                </div>
                                <input type="text" class="form-control" name=":idclienteGenerico" value="<?= (!isset($idclienteGenerico) ? 0 : $idclienteGenerico) ?>">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>