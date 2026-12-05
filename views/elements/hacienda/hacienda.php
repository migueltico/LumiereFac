<?php
$config = $config ?? array();
$certificados = $certificados ?? array();
$documentos = $documentos ?? array();
$productos_sin_cabys = $productos_sin_cabys ?? array();
$catalogo_cabys = $catalogo_cabys ?? array();
$secuencias = $secuencias ?? array();
$categorias_cabys = $categorias_cabys ?? array();
$activo = null;
foreach ($certificados as $cert) {
    if ((int) $cert['activo'] === 1) { $activo = $cert; break; }
}
?>
<div class="container-fluid hda-wrap">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3">
        <div>
            <h3 class="mb-1"><i class="bi bi-receipt-cutoff"></i> Facturación electrónica</h3>
            <p class="text-muted mb-0">Hacienda CR v4.4 · ambiente de <?= (($config['ambiente'] ?? 'staging') === 'production') ? 'producción' : 'pruebas' ?> · <?= empty($config['habilitado']) ? 'módulo deshabilitado' : (!empty($config['envio_automatico']) ? 'envío manual + automático' : 'envío manual') ?>.</p>
        </div>
        <div class="d-flex align-items-center">
            <a class="btn btn-sm btn-outline-secondary mr-2" href="/hacienda/guia"><i class="bi bi-question-circle"></i> Guía</a>
        <span class="badge <?= !empty($config['habilitado']) ? 'badge-success' : 'badge-secondary' ?>">
                <?= !empty($config['habilitado']) ? 'Habilitado' : 'Deshabilitado' ?>
            </span>
        </div>
    </div>

    <div class="alert alert-warning small">
        <strong>Importante:</strong> el XML se firma localmente. En modo pruebas no tiene validez fiscal. No se envía nada a producción desde esta pantalla.
    </div>

    <ul class="nav nav-tabs hda-tabs" id="hdaTabs" role="tablist">
        <li class="nav-item"><a class="nav-link active" href="#hda-config" data-hda-tab="config"><i class="bi bi-sliders"></i> Configuración</a></li>
        <li class="nav-item"><a class="nav-link" href="#hda-consecutivos" data-hda-tab="consecutivos"><i class="bi bi-123"></i> Consecutivos</a></li>
        <li class="nav-item"><a class="nav-link" href="#hda-emitir" data-hda-tab="emitir"><i class="bi bi-file-earmark-code"></i> Generar comprobante</a></li>
        <li class="nav-item"><a class="nav-link" href="#hda-documentos" data-hda-tab="documentos"><i class="bi bi-files"></i> Documentos</a></li>
        <li class="nav-item"><a class="nav-link" href="#hda-cabys" data-hda-tab="cabys"><i class="bi bi-tags"></i> CABYS</a></li>
        <li class="nav-item"><a class="nav-link" href="#hda-correo" data-hda-tab="correo"><i class="bi bi-envelope"></i> Correo</a></li>
        <li class="nav-item"><a class="nav-link" href="/hacienda/guia"><i class="bi bi-question-circle"></i> Guía</a></li>
    </ul>
    <div class="hda-panes">
    <div class="hda-pane active" data-pane="config">
    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>Configuración del emisor</strong></div>
                <div class="card-body">
                    <form id="hdaConfigForm">
                        <div class="form-row">
                            <div class="form-group col-md-5">
                                <label>Razón social *</label>
                                <input class="form-control form-control-sm" name="razon_social" value="<?= htmlspecialchars($config['razon_social'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="150">
                            </div>
                            <div class="form-group col-md-3">
                                <label>Cédula / identificación *</label>
                                <input class="form-control form-control-sm" name="cedula_juridica" value="<?= htmlspecialchars($config['cedula_juridica'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="50" placeholder="Ej. 3-102-809405">
                            </div>
                            <div class="form-group col-md-2">
                                <label>Tipo ID</label>
                                <select class="form-control form-control-sm" name="tipo_identificacion">
                                    <?php foreach (array('01' => 'Física', '02' => 'Jurídica', '03' => 'DIMEX', '04' => 'NITE') as $cod => $nombre) : ?>
                                        <option value="<?= $cod ?>" <?= (($config['tipo_identificacion'] ?? '') === $cod) ? 'selected' : '' ?>><?= $cod ?> - <?= $nombre ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group col-md-2">
                                <label>Nombre comercial</label>
                                <input class="form-control form-control-sm" name="nombre_comercial" value="<?= htmlspecialchars($config['nombre_comercial'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="150">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Teléfono</label>
                                <input class="form-control form-control-sm" name="telefono" value="<?= htmlspecialchars($config['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="30">
                            </div>
                            <div class="form-group col-md-8">
                                <label>Correo</label>
                                <input type="email" class="form-control form-control-sm" name="correo" value="<?= htmlspecialchars($config['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="150">
                            </div>
                        </div>
                        <div class="alert alert-light border py-2 small">Estos datos son los del emisor del comprobante. No dependen de que el sistema se llame Lumiere; cualquier contribuyente puede configurarse aquí.</div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Ambiente</label>
                                <select class="form-control form-control-sm" name="ambiente" id="hdaAmbiente">
                                    <option value="staging" <?= (($config['ambiente'] ?? 'staging') === 'staging') ? 'selected' : '' ?>>Pruebas / staging</option>
                                    <option value="production" <?= (($config['ambiente'] ?? '') === 'production') ? 'selected' : '' ?>>Producción</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Modo de facturación</label>
                                <?php
                                $modoActual = empty($config['habilitado']) ? 'disabled' : (!empty($config['envio_automatico']) ? 'auto' : 'manual');
                                ?>
                                <select class="form-control form-control-sm" id="hdaModo" name="modo">
                                    <option value="disabled" <?= $modoActual === 'disabled' ? 'selected' : '' ?>>No usar factura electrónica</option>
                                    <option value="manual" <?= $modoActual === 'manual' ? 'selected' : '' ?>>Solo envío manual</option>
                                    <option value="auto" <?= $modoActual === 'auto' ? 'selected' : '' ?>>Manual + automático</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="d-block">&nbsp;</label>
                                <small class="text-muted">Si está deshabilitado, las facturas siguen siendo internas y no consumen consecutivo fiscal.</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Proveedor de sistemas</label>
                                <input class="form-control form-control-sm" name="proveedor_sistemas" value="<?= htmlspecialchars($config['proveedor_sistemas'] ?? 'Lumiere', ENT_QUOTES, 'UTF-8') ?>" maxlength="40">
                            </div>
                            <div class="form-group col-md-4">
                                <label>Código actividad</label>
                                <input class="form-control form-control-sm" name="codigo_actividad" value="<?= htmlspecialchars($config['codigo_actividad'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="10" placeholder="Ej. 7020.0">
                            </div>
                            <div class="form-group col-md-2">
                                <label>Sucursal</label>
                                <input class="form-control form-control-sm" name="sucursal" value="<?= htmlspecialchars($config['sucursal'] ?? '001', ENT_QUOTES, 'UTF-8') ?>" maxlength="3">
                            </div>
                            <div class="form-group col-md-2">
                                <label>Terminal</label>
                                <input class="form-control form-control-sm" name="terminal" value="<?= htmlspecialchars($config['terminal'] ?? '00001', ENT_QUOTES, 'UTF-8') ?>" maxlength="5">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-3">
                                <label>CABYS de envío</label>
                                <input class="form-control form-control-sm" name="cabys_envio" value="<?= htmlspecialchars($config['cabys_envio'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="13" placeholder="13 dígitos">
                            </div>
                            <div class="form-group col-md-5">
                                <label>Concepto de envío</label>
                                <input class="form-control form-control-sm" name="concepto_envio" value="<?= htmlspecialchars($config['concepto_envio'] ?? 'Servicio de entrega', ENT_QUOTES, 'UTF-8') ?>" maxlength="160">
                            </div>
                            <div class="form-group col-md-2">
                                <label>IVA envío %</label>
                                <input type="number" min="0" max="100" step="0.01" class="form-control form-control-sm" name="tarifa_iva_envio" value="<?= htmlspecialchars((string) ($config['tarifa_iva_envio'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group col-md-2">
                                <label class="d-block">&nbsp;</label>
                                <small class="text-muted">Solo se usa al emitir FE con envío.</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-2">
                                <label>Provincia</label>
                                <select class="form-control form-control-sm" id="hdaProvincia" name="provincia" data-selected="<?= htmlspecialchars($config['provincia'] ?? '1', ENT_QUOTES, 'UTF-8') ?>"><option value="<?= htmlspecialchars($config['provincia'] ?? '1', ENT_QUOTES, 'UTF-8') ?>">Cargando...</option></select>
                            </div>
                            <div class="form-group col-md-2">
                                <label>Cantón</label>
                                <select class="form-control form-control-sm" id="hdaCanton" name="canton" data-selected="<?= htmlspecialchars($config['canton'] ?? '01', ENT_QUOTES, 'UTF-8') ?>"><option value="<?= htmlspecialchars($config['canton'] ?? '01', ENT_QUOTES, 'UTF-8') ?>">Cargando...</option></select>
                            </div>
                            <div class="form-group col-md-2">
                                <label>Distrito</label>
                                <select class="form-control form-control-sm" id="hdaDistrito" name="distrito" data-selected="<?= htmlspecialchars($config['distrito'] ?? '01', ENT_QUOTES, 'UTF-8') ?>"><option value="<?= htmlspecialchars($config['distrito'] ?? '01', ENT_QUOTES, 'UTF-8') ?>">Cargando...</option></select>
                            </div>
                            <div class="form-group col-md-2">
                                <label>Barrio</label>
                                <input class="form-control form-control-sm" name="barrio" value="<?= htmlspecialchars($config['barrio'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group col-md-4">
                                <label>Otras señas</label>
                                <input class="form-control form-control-sm" name="otras_senas" value="<?= htmlspecialchars($config['otras_senas'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-5">
                                <label>Usuario del entorno de facturación</label>
                                <input class="form-control form-control-sm" name="usuario_hacienda" value="<?= htmlspecialchars($config['usuario_hacienda'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                            </div>
                            <div class="form-group col-md-5">
                                <label>Contraseña del entorno de facturación</label>
                                <input type="password" class="form-control form-control-sm" name="password_hacienda" placeholder="<?= !empty($config['password_encrypted']) ? 'Dejar vacío para conservar' : 'Contraseña de Hacienda' ?>" autocomplete="new-password">
                            </div>
                            <div class="form-group col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary btn-sm btn-block" id="hdaGuardarConfig"><i class="bi bi-save"></i> Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>Certificado de firma</strong></div>
                <div class="card-body">
                    <?php if ($activo) : ?>
                        <div class="alert alert-success py-2 mb-3">
                            <strong>Activo:</strong> <?= htmlspecialchars($activo['alias'] ?: 'Certificado', ENT_QUOTES, 'UTF-8') ?><br>
                            <small>Serial: <?= htmlspecialchars($activo['serial_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></small><br>
                            <small>Vence: <?= htmlspecialchars($activo['valido_hasta'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                        </div>
                    <?php else : ?>
                        <div class="alert alert-warning py-2">No hay certificado activo. Sin certificado no se puede firmar.</div>
                    <?php endif; ?>
                    <form id="hdaCertForm" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Archivo .p12</label>
                            <input type="file" class="form-control-file form-control-sm" name="certificado" accept=".p12,.pfx,application/x-pkcs12" required>
                        </div>
                        <div class="form-group">
                            <label>PIN</label>
                            <input type="password" class="form-control form-control-sm" name="pin" autocomplete="new-password" required>
                        </div>
                        <div class="form-group">
                            <label>Alias</label>
                            <input class="form-control form-control-sm" name="alias" maxlength="100" placeholder="Ej. Certificado producción 2026">
                        </div>
                        <button class="btn btn-outline-primary btn-sm" type="submit" id="hdaSubirCert"><i class="bi bi-upload"></i> Subir certificado</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="hda-pane" data-pane="correo">
    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div><strong>Correo al cliente</strong> <small class="text-muted">SMTP con remitente propio. Configurá, probá y después activá el envío.</small></div>
            <span class="badge <?= !empty($config['email_validado']) ? 'badge-success' : 'badge-secondary' ?>"><?= !empty($config['email_validado']) ? 'Correo validado' : 'Sin validar' ?></span>
        </div>
        <div class="card-body">
            <div class="hda-email-state <?= !empty($config['email_habilitado']) ? 'is-on' : '' ?>">
                <div class="hda-email-state-text">
                    <strong>Envío de correos: <?= !empty($config['email_habilitado']) ? 'Activo' : 'Inactivo' ?></strong>
                    <small>
                        <?php if (empty($config['email_validado'])) : ?>
                            Guardá la configuración y enviá el test. El switch se habilita cuando el test sea exitoso.
                        <?php elseif (empty($config['email_habilitado'])) : ?>
                            El correo está listo. Activá el switch para que los comprobantes se puedan enviar.
                        <?php else : ?>
                            Los comprobantes aceptados se enviarán al cliente según la opción automática de abajo.
                        <?php endif; ?>
                    </small>
                </div>
                <div class="custom-control custom-switch hda-email-toggle">
                    <input type="checkbox" class="custom-control-input" id="hdaEmailToggle" <?= !empty($config['email_habilitado']) ? 'checked' : '' ?> <?= empty($config['email_validado']) ? 'disabled' : '' ?>>
                    <label class="custom-control-label" for="hdaEmailToggle"><?= !empty($config['email_habilitado']) ? 'Activo' : 'Inactivo' ?></label>
                </div>
            </div>
            <form id="hdaEmailForm">
                <div class="form-row">
                    <div class="form-group col-md-3"><label>Servidor SMTP</label><input class="form-control form-control-sm" name="email_host" value="<?= htmlspecialchars($config['email_host'] ?? 'mail.smtp2go.com', ENT_QUOTES, 'UTF-8') ?>" placeholder="mail.smtp2go.com"></div>
                    <div class="form-group col-md-1"><label>Puerto</label><input class="form-control form-control-sm" name="email_port" value="<?= htmlspecialchars((string) ($config['email_port'] ?? 587), ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="form-group col-md-2"><label>Seguridad</label><select class="form-control form-control-sm" name="email_security"><option value="tls" <?= (($config['email_security'] ?? 'tls') === 'tls') ? 'selected' : '' ?>>TLS / STARTTLS</option><option value="ssl" <?= (($config['email_security'] ?? '') === 'ssl') ? 'selected' : '' ?>>SSL</option><option value="none" <?= (($config['email_security'] ?? '') === 'none') ? 'selected' : '' ?>>Sin cifrado</option></select></div>
                    <div class="form-group col-md-3"><label>Usuario SMTP</label><input class="form-control form-control-sm" name="email_usuario" value="<?= htmlspecialchars($config['email_usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="off"></div>
                    <div class="form-group col-md-3"><label>Contraseña SMTP</label><input type="password" class="form-control form-control-sm" name="email_password" placeholder="<?= !empty($config['email_password_encrypted']) ? 'Dejar vacío para conservar' : 'Contraseña SMTP' ?>" autocomplete="new-password"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-3"><label>Remitente (correo)</label><input class="form-control form-control-sm" name="email_from" value="<?= htmlspecialchars($config['email_from'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="facturas@tudominio.com"></div>
                    <div class="form-group col-md-3"><label>Nombre visible</label><input class="form-control form-control-sm" name="email_from_name" value="<?= htmlspecialchars($config['email_from_name'] ?? 'Lumiere', ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="form-group col-md-3"><label>Reply-To</label><input class="form-control form-control-sm" name="email_reply_to" value="<?= htmlspecialchars($config['email_reply_to'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="form-group col-md-3"><label>Correo de prueba</label><input class="form-control form-control-sm" name="email_test_to" value="<?= htmlspecialchars($config['email_test_to'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="tu-correo@gmail.com"></div>
                </div>
                <div class="form-row align-items-center">
                    <div class="form-group col-md-3"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="hdaEmailXml" name="email_adjuntar_xml" <?= !empty($config['email_adjuntar_xml']) ? 'checked' : '' ?>><label class="custom-control-label" for="hdaEmailXml">Adjuntar XML</label></div></div>
                    <div class="form-group col-md-3"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="hdaEmailPdf" name="email_adjuntar_pdf" <?= !empty($config['email_adjuntar_pdf']) ? 'checked' : '' ?>><label class="custom-control-label" for="hdaEmailPdf">Adjuntar PDF</label></div></div>
                    <div class="form-group col-md-3"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="hdaEmailAuto" name="email_automatico" <?= !empty($config['email_automatico']) ? 'checked' : '' ?>><label class="custom-control-label" for="hdaEmailAuto">Enviar automáticamente al aceptar</label></div></div>
                </div>
                <div class="hda-email-actions">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="hdaEmailGuardar"><i class="bi bi-save"></i> Guardar correo</button>
                    <button type="button" class="btn btn-sm btn-primary" id="hdaEmailProbar"><i class="bi bi-envelope-check"></i> Testear correo</button>
                </div>
            </form>
            <small class="text-muted">Para SMTP2GO: servidor <code>mail.smtp2go.com</code>, puerto 587 con TLS. El remitente debe ser de un dominio verificado en el proveedor. El nombre visible puede ser “Lumiere”.</small>
        </div>
    </div>
    </div>

    <div class="hda-pane" data-pane="emitir">
    <div class="card mb-3">
        <div class="card-header"><strong>Generar comprobante desde una factura</strong></div>
        <div class="card-body">
            <p class="text-muted small mb-3">Esta herramienta genera y firma el XML fiscal de una factura o nota que <strong>ya existe en el sistema</strong>. No crea una venta nueva ni reemplaza la facturación normal.</p>
            <div class="form-row align-items-end">
                <div class="form-group col-md-2">
                    <label>Tipo</label>
                    <select class="form-control form-control-sm" id="hdaTipo">
                        <option value="FE">Factura electrónica</option>
                        <option value="TE">Tiquete electrónico</option>
                        <option value="NC">Nota de crédito</option>
                        <option value="ND">Nota de débito</option>
                    </select>
                </div>
                <div class="form-group col-md-3 hda-factura">
                    <label>Número de factura interna</label>
                    <input class="form-control form-control-sm" id="hdaFactura" placeholder="Ej. 1000017865">
                </div>
                <div class="form-group col-md-3 hda-nota d-none">
                    <label>ID de nota interna</label>
                    <input class="form-control form-control-sm" id="hdaNota" placeholder="Ej. 1">
                </div>
                <div class="form-group col-md-3">
                    <button class="btn btn-primary btn-sm" id="hdaGenerar"><i class="bi bi-file-earmark-code"></i> Generar XML y firmar</button>
                </div>
                <div class="form-group col-md-4">
                    <small class="text-muted">La nota de crédito/débito necesita una factura con comprobante aceptado.</small>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="hda-pane" data-pane="cabys">
    <?php if (!empty($productos_sin_cabys)) : ?>
    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div><strong>CABYS pendientes</strong> <small class="text-muted">Hacienda exige 13 dígitos por producto. Cada producto lleva un código; el catálogo sugiere el más probable.</small></div>
            <div class="mt-1">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="hdaPreviewCabys"><i class="bi bi-search"></i> Vista previa</button>
                <button type="button" class="btn btn-sm btn-outline-primary" id="hdaAsignarCabys"><i class="bi bi-magic"></i> Asignar sugeridos</button>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>ID</th><th>Código</th><th>Producto</th><th>CABYS</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($productos_sin_cabys as $producto) : ?>
                        <tr>
                            <td><?= (int) $producto['idproducto'] ?></td>
                            <td><small><?= htmlspecialchars($producto['codigo'] ?? '', ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><?= htmlspecialchars($producto['descripcion_short'] ?: $producto['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><input class="form-control form-control-sm hdaCabys" data-id="<?= (int) $producto['idproducto'] ?>" maxlength="13" placeholder="13 dígitos"></td>
                            <td><button class="btn btn-sm btn-outline-primary hdaGuardarCabys" data-id="<?= (int) $producto['idproducto'] ?>"><i class="bi bi-check2"></i></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div><strong>CABYS por categoría</strong> <small class="text-muted">Facilita asignar cientos de productos que comparten categoría.</small></div>
            <div><button type="button" class="btn btn-sm btn-outline-secondary" id="hdaPreviewCategoria">Vista previa</button> <button type="button" class="btn btn-sm btn-outline-primary" id="hdaAsignarCategoria">Asignar por categoría</button></div>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Categoría</th><th>Pendientes</th><th>CABYS sugerido</th><th>Descripción</th></tr></thead>
                    <tbody>
                    <?php if (empty($categorias_cabys)) : ?><tr><td colspan="4" class="text-center text-muted py-3">No hay categorías con productos pendientes y sugerencia automática.</td></tr><?php endif; ?>
                    <?php foreach (array_slice($categorias_cabys, 0, 20) as $cat) : ?>
                        <tr><td><?= htmlspecialchars($cat['categoria'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $cat['pendientes'] ?></td><td><small><?= htmlspecialchars($cat['cabys'], ENT_QUOTES, 'UTF-8') ?></small></td><td><small><?= htmlspecialchars($cat['descripcion_cabys'], ENT_QUOTES, 'UTF-8') ?></small></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><strong>Agregar o validar un código</strong> <small class="text-muted">Buscá en Hacienda o validá un código de 13 dígitos antes de usarlo.</small></div>
        <div class="card-body">
            <div class="form-row align-items-end">
                <div class="form-group col-md-5">
                    <label>Buscar en Hacienda</label>
                    <input class="form-control form-control-sm" id="hdaCabysQuery" placeholder="Ej. blusa, zapato, faja...">
                </div>
                <div class="form-group col-md-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="hdaCabysBuscar"><i class="bi bi-search"></i> Buscar</button>
                </div>
                <div class="form-group col-md-3">
                    <label>Código manual</label>
                    <input class="form-control form-control-sm" id="hdaCabysManual" maxlength="13" placeholder="13 dígitos">
                </div>
                <div class="form-group col-md-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="hdaCabysValidar" title="Validar"><i class="bi bi-check2-circle"></i></button>
                </div>
            </div>
            <div id="hdaCabysResultados" class="mb-2"></div>
            <div id="hdaCabysValidado" class="small mb-2"></div>
            <div class="form-row align-items-end">
                <div class="form-group col-md-4"><label>Categoría</label><input class="form-control form-control-sm" id="hdaCabysCategoria" placeholder="Ej. blusa, calzado, accesorio"></div>
                <div class="form-group col-md-5"><label>Palabras clave</label><input class="form-control form-control-sm" id="hdaCabysPalabras" placeholder="blusa,blusas,top"></div>
                <div class="form-group col-md-3"><button type="button" class="btn btn-sm btn-primary" id="hdaCabysAgregarManual"><i class="bi bi-plus-lg"></i> Agregar al catálogo</button></div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div><strong>Catálogo CABYS</strong> <small class="text-muted">Códigos disponibles para sugerir y asignar a productos.</small></div>
            <div class="mt-1"><input class="form-control form-control-sm" id="hdaCatalogoFiltro" placeholder="Filtrar catálogo..." style="min-width: 220px"></div>
        </div>
        <div class="card-body p-3">
            <?php if (!empty($catalogo_cabys)) : ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" id="hdaCatalogoTabla">
                        <thead><tr><th>Código</th><th>Descripción</th><th>Categoría</th><th>Origen</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($catalogo_cabys as $item) : ?>
                            <tr>
                                <td><code><?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td><?= htmlspecialchars($item['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                <td><span class="badge <?= ($item['origen'] ?? 'sistema') === 'manual' ? 'badge-info' : 'badge-light' ?>"><?= ($item['origen'] ?? 'sistema') === 'manual' ? 'Manual' : 'Sistema' ?></span></td>
                                <td><?php if (($item['origen'] ?? 'sistema') === 'manual') : ?><button type="button" class="btn btn-sm btn-outline-danger hdaCabysEliminar" data-id="<?= (int) $item['idcabys'] ?>" title="Quitar del catálogo"><i class="bi bi-trash"></i></button><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <div class="text-muted">El catálogo está vacío.</div>
            <?php endif; ?>
        </div>
    </div>
    </div>

    <div class="hda-pane" data-pane="consecutivos">
    <div class="card mb-3">
        <div class="card-header"><strong>Consecutivos</strong> <small class="text-muted">Hacienda no permite repetir un consecutivo. Configurá el punto de partida si ya facturaste por fuera.</small></div>
        <div class="card-body">
            <div class="table-responsive mb-3">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Tipo</th><th>Último usado</th><th>Próximo (automático)</th></tr></thead>
                    <tbody>
                    <?php foreach (array('FE' => 'Factura', 'TE' => 'Tiquete', 'NC' => 'Nota crédito', 'ND' => 'Nota débito') as $cod => $nombre) : $sec = $secuencias[$cod] ?? array('ultimo' => 0, 'siguiente' => 1); ?>
                        <tr><td><?= $nombre ?></td><td><?= (int) $sec['ultimo'] ?></td><td><strong><?= (int) $sec['siguiente'] ?></strong></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="form-row align-items-end">
                <div class="form-group col-md-3"><label>Tipo</label>
                    <select class="form-control form-control-sm" id="hdaSecTipo">
                        <option value="FE">Factura</option><option value="TE">Tiquete</option><option value="NC">Nota crédito</option><option value="ND">Nota débito</option>
                    </select>
                </div>
                <div class="form-group col-md-3"><label>Último consecutivo usado</label><input type="number" min="0" class="form-control form-control-sm" id="hdaSecValor" value="0"></div>
                <div class="form-group col-md-3"><label class="d-block">&nbsp;</label><button type="button" class="btn btn-sm btn-primary btn-block" id="hdaSecGuardar"><i class="bi bi-save"></i> Guardar último usado</button></div>
                <div class="form-group col-md-3"><small id="hdaSecPreview" class="text-muted">La próxima será la 1.</small></div>
            </div>
            <div class="alert alert-light border py-2 small mb-0">Ingresá el <strong>último número que ya usaste</strong>. Si ponés 11, la próxima será la 12. El sistema calcula el siguiente automáticamente y no permite retroceder ni repetir un consecutivo.</div>
        </div>
    </div>
    </div>

    <div class="hda-pane" data-pane="documentos">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Documentos fiscales</strong>
            <button class="btn btn-sm btn-outline-secondary" id="hdaRefrescar"><i class="bi bi-arrow-clockwise"></i> Refrescar</button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 hda-tabla">
                    <thead>
                        <tr><th>#</th><th>Tipo</th><th>Clave</th><th>Documento</th><th>Estado</th><th>HTTP</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($documentos)) : ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Todavía no hay comprobantes generados.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($documentos as $doc) : ?>
                        <tr>
                            <td><?= (int) $doc['idfe'] ?></td>
                            <td><span class="badge badge-primary"><?= htmlspecialchars($doc['tipo'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><small><?= htmlspecialchars($doc['clave'], ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td>
                                <?php if (!empty($doc['factura_consecutivo'])) : ?>
                                    <small>Factura #<?= (int) $doc['factura_consecutivo'] ?></small>
                                <?php elseif (!empty($doc['nota_serie'])) : ?>
                                    <small>Nota <?= htmlspecialchars($doc['nota_serie'] . '-' . $doc['nota_consecutivo'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $estado = $doc['estado']; ?>
                                <span class="badge badge-<?= in_array($estado, array('aceptado'), true) ? 'success' : (in_array($estado, array('rechazado', 'error'), true) ? 'danger' : 'warning') ?>"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><?= htmlspecialchars((string) ($doc['http_status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap">
                                <?php if (!empty($doc['xml_firmado'])) : ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="/hacienda/descargar?idfe=<?= (int) $doc['idfe'] ?>&archivo=firmado" title="XML firmado"><i class="bi bi-download"></i> XML</a>
                                <?php endif; ?>
                                <?php if (!empty($doc['xml_sin_firma'])) : ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="/hacienda/descargar?idfe=<?= (int) $doc['idfe'] ?>&archivo=sinfirma" title="XML sin firma"><i class="bi bi-file-earmark"></i></a>
                                <?php endif; ?>
                                <?php if (!empty($doc['respuesta_xml'])) : ?>
                                    <a class="btn btn-sm btn-outline-info" href="/hacienda/descargar?idfe=<?= (int) $doc['idfe'] ?>&archivo=respuesta" title="Respuesta de Hacienda"><i class="bi bi-reply"></i></a>
                                <?php endif; ?>
                                <?php if (in_array($doc['tipo'], array('FE', 'TE'), true) && !empty($doc['xml_firmado'])) : ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="/hacienda/pdfDocumento?idfe=<?= (int) $doc['idfe'] ?>" title="Descargar PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    <button class="btn btn-sm btn-outline-success hdaEnviarEmail" data-id="<?= (int) $doc['idfe'] ?>" data-correo="<?= htmlspecialchars((string) ($doc['cliente_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" title="Enviar por correo"><i class="bi bi-envelope"></i></button>
                                <?php endif; ?>
                                <?php if (in_array($doc['estado'], array('firmado', 'error', 'enviado'), true)) : ?>
                                    <button class="btn btn-sm btn-outline-primary hdaEnviar" data-id="<?= (int) $doc['idfe'] ?>"><i class="bi bi-send"></i> Enviar</button>
                                <?php endif; ?>
                                <?php if (in_array($doc['estado'], array('enviado', 'aceptado', 'rechazado'), true)) : ?>
                                    <button class="btn btn-sm btn-outline-info hdaConsultar" data-id="<?= (int) $doc['idfe'] ?>"><i class="bi bi-search"></i> Estado</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
    </div>
</div>
