<?php
$defaults = $xml_defaults ?? array();
$grupo = function ($nombre) use ($defaults) {
    return is_array($defaults[$nombre] ?? null) ? $defaults[$nombre] : array();
};
$valor = function ($nombre, $campo, $fallback = '') use ($grupo) {
    $datos = $grupo($nombre);
    return htmlspecialchars((string) ($datos[$campo] ?? $fallback), ENT_QUOTES, 'UTF-8');
};
$emisor = $grupo('emisor');
$receptor = $grupo('receptor');
$factura = $grupo('factura');
?>
<div class="hda-defaults-page">
    <div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
        <div>
            <h4 class="mb-1">Datos para el XML</h4>
            <p class="text-muted mb-0">Estos valores se usan para completar los campos libres del XML al abrirlo desde el historial.</p>
        </div>
        <span class="badge badge-light border">Valores por defecto</span>
    </div>

    <ul class="nav nav-tabs hda-tabs mb-3" role="tablist">
        <li class="nav-item"><a class="nav-link active" href="#xmd-datos" data-toggle="tab"><i class="bi bi-file-earmark-code"></i> Datos para XML</a></li>
    </ul>

    <form id="xmlDefaultsForm">
        <div class="row">
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header"><strong>Emisor</strong></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-12"><label>Nombre o razón social</label><input class="form-control form-control-sm" name="emisor[nombre]" value="<?= $valor('emisor', 'nombre') ?>" maxlength="100"></div>
                            <div class="form-group col-md-4"><label>Tipo identificación</label><select class="form-control form-control-sm" name="emisor[tipo_id]"><option value="">Sin configurar</option><?php foreach (array('01' => '01 · Cédula física', '02' => '02 · Cédula jurídica', '03' => '03 · DIMEX', '04' => '04 · NITE', '05' => '05 · Pasaporte', '06' => '06 · Extranjero / no contribuyente') as $cod => $texto) : ?><option value="<?= $cod ?>" <?= ($emisor['tipo_id'] ?? '') === $cod ? 'selected' : '' ?>><?= $texto ?></option><?php endforeach; ?></select></div>
                            <div class="form-group col-md-8"><label>Número identificación</label><input class="form-control form-control-sm" name="emisor[numero_id]" value="<?= $valor('emisor', 'numero_id') ?>" maxlength="20"></div>
                            <div class="form-group col-md-12"><label>Nombre comercial</label><input class="form-control form-control-sm" name="emisor[nombre_comercial]" value="<?= $valor('emisor', 'nombre_comercial') ?>" maxlength="80"></div>
                            <div class="form-group col-md-7"><label>Correo</label><input type="email" class="form-control form-control-sm" name="emisor[correo]" value="<?= $valor('emisor', 'correo') ?>" maxlength="160"></div>
                            <div class="form-group col-md-5"><label>Teléfono</label><input class="form-control form-control-sm" name="emisor[telefono]" value="<?= $valor('emisor', 'telefono') ?>" maxlength="20"></div>
                            <div class="form-group col-md-4"><label>Provincia</label><select class="form-control form-control-sm xmd-geo-provincia" id="xmdEmisorProvincia" name="emisor[provincia]" data-selected="<?= $valor('emisor', 'provincia') ?>"><option value="">Sin configurar</option></select></div>
                            <div class="form-group col-md-4"><label>Cantón</label><select class="form-control form-control-sm xmd-geo-canton" id="xmdEmisorCanton" name="emisor[canton]" data-selected="<?= $valor('emisor', 'canton') ?>"><option value="">Sin configurar</option></select></div>
                            <div class="form-group col-md-4"><label>Distrito</label><select class="form-control form-control-sm xmd-geo-distrito" id="xmdEmisorDistrito" name="emisor[distrito]" data-selected="<?= $valor('emisor', 'distrito') ?>"><option value="">Sin configurar</option></select></div>
                            <div class="form-group col-md-4"><label>Barrio</label><input class="form-control form-control-sm" name="emisor[barrio]" value="<?= $valor('emisor', 'barrio') ?>" maxlength="80"></div>
                            <div class="form-group col-md-8"><label>Otras señas</label><input class="form-control form-control-sm" name="emisor[otras_senas]" value="<?= $valor('emisor', 'otras_senas') ?>" maxlength="250"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header"><strong>Receptor</strong></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-12"><label>Nombre</label><input class="form-control form-control-sm" name="receptor[nombre]" value="<?= $valor('receptor', 'nombre') ?>" maxlength="100"></div>
                            <div class="form-group col-md-4"><label>Tipo identificación</label><select class="form-control form-control-sm" name="receptor[tipo_id]"><option value="">Sin configurar</option><?php foreach (array('01' => '01 · Cédula física', '02' => '02 · Cédula jurídica', '03' => '03 · DIMEX', '04' => '04 · NITE', '05' => '05 · Pasaporte', '06' => '06 · Extranjero / no contribuyente') as $cod => $texto) : ?><option value="<?= $cod ?>" <?= ($receptor['tipo_id'] ?? '') === $cod ? 'selected' : '' ?>><?= $texto ?></option><?php endforeach; ?></select></div>
                            <div class="form-group col-md-8"><label>Número identificación</label><input class="form-control form-control-sm" name="receptor[numero_id]" value="<?= $valor('receptor', 'numero_id') ?>" maxlength="20"></div>
                            <div class="form-group col-md-7"><label>Correo</label><input type="email" class="form-control form-control-sm" name="receptor[correo]" value="<?= $valor('receptor', 'correo') ?>" maxlength="160"></div>
                            <div class="form-group col-md-5"><label>Teléfono</label><input class="form-control form-control-sm" name="receptor[telefono]" value="<?= $valor('receptor', 'telefono') ?>" maxlength="20"></div>
                            <div class="form-group col-md-4"><label>Provincia</label><select class="form-control form-control-sm xmd-geo-provincia" id="xmdReceptorProvincia" name="receptor[provincia]" data-selected="<?= $valor('receptor', 'provincia') ?>"><option value="">Sin configurar</option></select></div>
                            <div class="form-group col-md-4"><label>Cantón</label><select class="form-control form-control-sm xmd-geo-canton" id="xmdReceptorCanton" name="receptor[canton]" data-selected="<?= $valor('receptor', 'canton') ?>"><option value="">Sin configurar</option></select></div>
                            <div class="form-group col-md-4"><label>Distrito</label><select class="form-control form-control-sm xmd-geo-distrito" id="xmdReceptorDistrito" name="receptor[distrito]" data-selected="<?= $valor('receptor', 'distrito') ?>"><option value="">Sin configurar</option></select></div>
                            <div class="form-group col-md-4"><label>Barrio</label><input class="form-control form-control-sm" name="receptor[barrio]" value="<?= $valor('receptor', 'barrio') ?>" maxlength="80"></div>
                            <div class="form-group col-md-8"><label>Otras señas</label><input class="form-control form-control-sm" name="receptor[otras_senas]" value="<?= $valor('receptor', 'otras_senas') ?>" maxlength="250"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-12 mb-3">
                <div class="card">
                    <div class="card-header"><strong>Factura</strong></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-3"><label>Proveedor sistemas</label><input class="form-control form-control-sm" name="factura[proveedor_sistemas]" value="<?= $valor('factura', 'proveedor_sistemas', 'Lumiere') ?>" maxlength="40"></div>
                            <div class="form-group col-md-3"><label>Código actividad</label><input class="form-control form-control-sm" name="factura[codigo_actividad]" value="<?= $valor('factura', 'codigo_actividad') ?>" maxlength="10"></div>
                            <div class="form-group col-md-2"><label>Condición venta</label><input class="form-control form-control-sm" name="factura[condicion_venta]" value="<?= $valor('factura', 'condicion_venta', '01') ?>" maxlength="2"></div>
                            <div class="form-group col-md-2"><label>Moneda</label><input class="form-control form-control-sm" name="factura[moneda]" value="<?= $valor('factura', 'moneda', 'CRC') ?>" maxlength="3"></div>
                            <div class="form-group col-md-2"><label>Tipo cambio</label><input class="form-control form-control-sm" name="factura[tipo_cambio]" value="<?= $valor('factura', 'tipo_cambio', '1') ?>" maxlength="12"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" id="xmlDefaultsGuardar"><i class="bi bi-save"></i> Guardar datos</button>
                        <span id="xmlDefaultsEstado" class="small text-muted ml-2"></span>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
