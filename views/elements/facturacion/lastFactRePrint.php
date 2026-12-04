<div class="col-lg-12 col-md-12 col-sm-12">
    <div class="accordion" id="accordionExample">
        <?php
        $gravado = array("noGravado", "gravado");
        $estado = array("inhabilitado", "habilitado");
        ?>
        <?php foreach ($facturas as $factura) : ?>
            <div class="card mb-2 factura-item">
                <div class="factura-resumen">
                    <div class="factura-resumen-numero">
                        <button type="button" class="factura-link" title="Ver detalle de la factura">#<?= (int) $factura['consecutivo'] ?></button>
                        <button type="button" class="copiar-factura" data-factura="<?= (int) $factura['consecutivo'] ?>" title="Copiar número de factura">
                            <i class="bi bi-clipboard"></i>
                        </button>
                    </div>
                    <div class="factura-resumen-datos">
                        <span><strong>Cliente:</strong> <?= htmlspecialchars((string) ($factura['cliente'] ?? 'Cliente genérico'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><strong>Fecha:</strong> <?= htmlspecialchars(!empty($factura['fecha']) ? date('d-m-Y h:i A', strtotime($factura['fecha'])) : '', ENT_QUOTES, 'UTF-8') ?></span>
                        <span><strong>Tipo:</strong> <?= $factura['tipo'] == 1 ? 'Local' : ($factura['tipo'] == 2 ? 'Envío' : 'Apartado') ?></span>
                        <span><strong>Productos:</strong> <?= @count($factura['details']) ?></span>
                    </div>
                    <span class="factura-resumen-total">₡<?= number_format((float) $factura['total'], 2, '.', ',') ?></span>
                    <div class="factura-resumen-acciones">
                        <a class="btn btn-sm btn-outline-secondary" href="/facturacion/xmlFactura?fac=<?= (int) $factura['consecutivo'] ?>" target="_blank" rel="noopener" title="Descargar estructura XML preliminar v4.4 (borrador, sin firma ni envío a Hacienda)">
                            <i class="bi bi-file-earmark-code"></i> XML
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-primary verDetalleFactura">
                            <i class="bi bi-eye"></i> Ver detalle
                        </button>
                    </div>
                </div>
                <div class="factura-detalle-original" aria-hidden="true">
                    <div class="card-body">
                        <?php if ($factura['tipo'] == 3) : ?>
                            <div class="alert alert-warning  d-flex justify-content-between" role="alert">
                                <span>Este tipo de factura no esta soportada para una impresion correcta</span>
                            </div>
                        <?php endif;  ?>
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
                        <div class="btn btn-success w-100 execute_reprint" data-fac="<?= $factura['consecutivo'] ?>">IMPRIMIR COPIA FAC#<?= $factura['consecutivo'] ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include __DIR__ . '/../shared/paginacion.php'; ?>
