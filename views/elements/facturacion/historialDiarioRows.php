<div class="accordion" id="accordionExample">
    <?php if (empty($facturas)) : ?>
        <div class="sec-empty">
            <i class="bi bi-inbox"></i>
            No hay facturas para los filtros seleccionados.
        </div>
    <?php endif; ?><?php
    $gravado = array("noGravado", "gravado");
    $estado = array("inhabilitado", "habilitado");
    ?>
    <?php foreach ($facturas as $factura) : ?>
        <?php
        $tipoPago = [];
        $extra_tarjetas = "";
        $tipoPago = implode(",", $tipoPago);

        if ($factura["multipago_string"] != "" || $factura["multipago_string"] != null) {
            $tarjetas_varias = explode(";", $factura["multipago_string"]);
            foreach ($tarjetas_varias as $tarjeta) {
                $tarjeta = explode(",", $tarjeta);
                $extra_tarjetas .= ", " . $tarjeta[0];
            }
        }
        $referenciaSinpe = trim((string) ($factura['referencia_sinpe'] ?? ''));
        // Solo las facturas nuevas marcadas explícitamente como pendientes.
        $sinpePendiente = (int) ($factura['sinpe'] ?? 0) === 1
            && strtoupper($referenciaSinpe) === 'PENDIENTE';
        $procesada = (int) ($factura['procesada'] ?? 0) === 1;
        $procesadaFecha = !empty($factura['procesada_el'])
            ? date('d-m-Y h:i A', strtotime((string) $factura['procesada_el']))
            : '';
        ?>
        <div class="card factura-item">
            <div class="factura-resumen">
                <div class="factura-resumen-numero">
                    <button type="button" class="factura-link" title="Ver detalle de la factura">#<?= (int) $factura['consecutivo'] ?></button>
                    <button type="button" class="copiar-factura" data-factura="<?= (int) $factura['consecutivo'] ?>" title="Copiar número de factura">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
                <div class="factura-resumen-datos">
                    <span><strong>Cliente:</strong> <?= htmlspecialchars((string) $factura['cliente'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span><strong>Fecha:</strong> <?= htmlspecialchars(!empty($factura['fecha']) ? date('d-m-Y h:i A', strtotime($factura['fecha'])) : (string) $factura['fechaFormat'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span><strong>Tipo:</strong> <?= $factura['tipo'] == 1 ? 'Local' : ($factura['tipo'] == 2 ? 'Envío' : 'Apartado') ?></span>
                    <span><strong>Caja:</strong> <?= (int) $factura['idcaja'] ?></span>
                    <span><strong>Productos:</strong> <?= count($factura['details']) ?></span>
                </div>
                <span class="factura-resumen-total">₡<?= number_format((float) $factura['total'], 2, '.', ',') ?></span>
                <div class="factura-resumen-acciones">
                    <?php if ($sinpePendiente) : ?>
                        <button type="button" class="btn btn-sm btn-outline-warning completarSinpeBtn" data-id="<?= (int) $factura['consecutivo'] ?>" title="Agregar la referencia SINPE pendiente">
                            <i class="bi bi-upc-scan"></i> Completar SINPE
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm <?= $procesada ? 'btn-success' : 'btn-outline-success' ?> marcarProcesadaBtn" data-fac="<?= (int) $factura['consecutivo'] ?>" data-procesada="<?= $procesada ? '1' : '0' ?>" title="<?= $procesada ? 'Quitar marca de procesada' : 'Marcar esta factura como procesada' ?>">
                            <i class="bi bi-check2-circle"></i> <?= $procesada ? 'Procesada' : 'Marcar procesada' ?>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary xmlFacturaBtn" data-fac="<?= (int) $factura['consecutivo'] ?>" title="Ver y editar XML de la factura">
                            <i class="bi bi-file-earmark-code"></i> XML
                        </button>
                    <button type="button" class="btn btn-sm btn-outline-primary verDetalleFactura">
                        <i class="bi bi-eye"></i> Ver detalle
                    </button>
                </div>
            </div>

            <div class="factura-detalle-original" aria-hidden="true">
                <div class="card-body">
                    <div class="factura-procesada-info" data-fac="<?= (int) $factura['consecutivo'] ?>" style="<?= $procesada ? '' : 'display:none;' ?>">
                        <i class="bi bi-check2-circle"></i>
                        <span><strong>Procesada:</strong> <span class="factura-procesada-fecha"><?= htmlspecialchars($procesadaFecha, ENT_QUOTES, 'UTF-8') ?></span></span>
                    </div>
                    <?php
                    $tarjetas = "n/a";
                    $transferencia = "n/a";
                    $sinpe = "n/a";
                    if ($factura['numero_tarjeta'] != "" || $factura['numero_tarjeta'] != null) {
                        $tarjetas = $factura['numero_tarjeta']  . $extra_tarjetas;
                    }
                    if ($factura['banco_transferencia'] != "" || $factura['banco_transferencia'] != null) {
                        $transferencia =  $factura['banco_transferencia']   . " | " .  $factura['referencia_transferencia'];
                    }
                    if ((int) ($factura['sinpe'] ?? 0) === 1) {
                        $sinpe = "SINPE | " . (string) ($factura['referencia_sinpe'] ?? 'PENDIENTE');
                    }
                    ?>
                    <div class="row">
                        <div class="col-3">
                            <p><strong>Cliente:</strong> <?= $factura['cliente']  ?></p>
                            <p><strong>Tarjetas:</strong> <?= $tarjetas  ?></p>
                            <p><strong>Transferencia:</strong> <?= htmlspecialchars($transferencia, ENT_QUOTES, 'UTF-8')  ?></p>
                            <p><strong>SINPE:</strong> <span class="sinpe-referencia"><?= htmlspecialchars($sinpe, ENT_QUOTES, 'UTF-8')  ?></span></p>
                        </div>
                        <div class="col-3">
                            <p><strong>Descuento:</strong> <?= number_format($factura['descuento'], 2, '.', ',') ?></p>
                            <p><strong>Impuesto:</strong> <?= number_format($factura['impuesto'], 2, '.', ',') ?></p>
                            <p><strong>Saldo:</strong> <?= number_format($factura['saldo'], 2, '.', ',') ?> </p>
                        </div>
                    </div>
                    <div class="alert alert-primary  d-flex justify-content-between" role="alert">
                        <span><strong>Monto Efectivo:</strong> <?= number_format($factura['monto_efectivo'], 2, '.', ',') ?></span>
                        <span><strong>Monto Tarjeta:</strong> <?= number_format(($factura['monto_tarjeta'] + $factura['multipago_total']), 2, '.', ',') ?></span>
                        <span><strong>Monto transferencia:</strong> <?= number_format($factura['monto_transferencia'], 2, '.', ',') ?></span>
                        <span><strong>Monto SINPE:</strong> <?= number_format((float) ($factura['monto_sinpe'] ?? 0), 2, '.', ',') ?></span>
                        <?php if ($factura['tipo'] == 3) : ?>
                            <span><strong>Abonado:</strong> <?= number_format($factura['fullAbono'], 2, '.', ',') ?></span>
                            <?php
                            $pendiente =  ((float) $factura['total'] - (float) $factura['fullAbono']);
                            ?>
                            <span><strong>Pendiente:</strong> <?= number_format($pendiente, 2, '.', ',') ?></span>
                        <?php endif;  ?>
                    </div>
                    <?php if ($factura['tipo'] == 3) : ?>
                        <h4>Recibos por Apartado</h4>
                        <div class="table-responsive border border-primary mb-2">
                            <table class="table sort" id="sortable">
                                <thead>
                                    <tr>
                                        <th data-type="1" data-inner="0" scope="col" style="text-align: left;">#ID recibo</th>
                                        <th data-type="1" data-inner="0" scope="col" style="text-align: left;">#Factura</th>
                                        <th data-type="1" data-inner="0" scope="col" style="text-align: left;">Efectivo</th>
                                        <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Tarjeta</th>
                                        <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Transferencia</th>
                                        <th data-type="0" data-inner="0" scope="col" style="text-align: left;">SINPE</th>
                                        <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Fecha</th>
                                        <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Total</th>

                                    </tr>
                                </thead>
                                <tbody data-sorts="DESC">
                                    <?php
                                    $gravado = array("noGravado", "gravado");
                                    $estado = array("inhabilitado", "habilitado");
                                    ?>
                                    <?php foreach ($factura['recibos'] as $recibos) : ?>
                                        <?php
                                        $total = $recibos["monto_efectivo"] + $recibos["monto_tarjeta"] + $recibos["monto_transferencia"] + ($recibos["monto_sinpe"] ?? 0);
                                        ?>
                                        <tr class="TrRow">
                                            <td scope="row" style="text-align: left;"><?= $recibos["idrecibo"] ?></td>
                                            <td scope="row" style="text-align: left;"><?= $recibos["idfactura"] ?></td>
                                            <td scope="row" style="text-align: left;"><?= number_format($recibos["monto_efectivo"], 2, '.', ',') ?></td>
                                            <td scope="row" style="text-align: left;"><?= number_format(($recibos['monto_tarjeta'] + $recibos['multipago_total']), 2, '.', ',') ?></td>
                                            <td scope="row" style="text-align: left;"><?= number_format($recibos["monto_transferencia"], 2, '.', ',') ?></td>
                                            <td scope="row" style="text-align: left;"><?= number_format((float) ($recibos["monto_sinpe"] ?? 0), 2, '.', ',') ?></td>
                                            <td scope="row" style="text-align: left;"><?= !empty($recibos['fecha']) ? date('d-m-Y h:i A', strtotime($recibos['fecha'])) : $recibos["fechaFormat"]  ?></td>
                                            <td scope="row" style="text-align: left;"><?= number_format($total, 2, '.', ',') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif;  ?>
                    <h4>Productos</h4>
                    <div class="table-responsive border border-warning">
                        <table class="table sort" id="sortable">
                            <thead>
                                <tr>
                                    <th data-type="1" data-inner="0" scope="col" style="text-align: left;">#Codigo</th>
                                    <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Descripcion</th>
                                    <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Talla</th>
                                    <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Marca</th>
                                    <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Estilo</th>
                                    <th data-type="1" data-inner="0" scope="col" style="text-align: left;">Precio</th>
                                    <th data-type="1" data-inner="0" scope="col" style="text-align: center;">Cantidad</th>
                                    <th data-type="1" data-inner="1" scope="col" style="text-align: center;">Descuento</th>
                                    <th data-type="1" data-inner="1" scope="col" style="text-align: center;">IVA</th>
                                    <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Total</th>

                                </tr>
                            </thead>
                            <tbody data-sorts="DESC">
                                <?php
                                $gravado = array("noGravado", "gravado");
                                $estado = array("inhabilitado", "habilitado");
                                ?>
                                <?php foreach ($factura['details'] as $detail) : ?>
                                    <tr class="TrRow">
                                        <td scope="row" style="text-align: left;"><?= $detail["codigo"] ?></td>
                                        <td scope="row" style="text-align: left;"><?= $detail["descripcion"] ?></td>
                                        <td scope="row" style="text-align: left;"><?= $detail["talla"] ?></td>
                                        <td scope="row" style="text-align: left;"><?= $detail["marca"] ?></td>
                                        <td scope="row" style="text-align: left;"><?= $detail["estilo"] ?></td>
                                        <td scope="row" style="text-align: left;"><?= number_format($detail['precio'], 2, '.', ',') ?></td>
                                        <td scope="row" style="text-align: center;"><?= $detail["cantidad"] ?></td>
                                        <td scope="row" style="text-align: center;"><?= $detail["descuento"] > 1 ? $detail['descuento'] : 'N/A' ?></td>
                                        <td scope="row" style="text-align: center;"><?= $detail["iva"] > 1 ? $detail['iva'] : 'N/A' ?></td>
                                        <td scope="row" style="text-align: left;"><?= number_format($detail['total'], 2, '.', ',') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../shared/paginacion.php'; ?>
