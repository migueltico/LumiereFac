<?php
$hoy = new DateTime('today');
?>
<?php if (empty($facturas)) : ?>
    <div class="sec-empty">
        <i class="bi bi-inbox"></i>
        No hay apartados para los filtros seleccionados.
    </div>
<?php else : ?>
    <div class="accordion" id="apartadosAcordeon">
        <?php foreach ($facturas as $factura) : ?>
            <?php
            $consecutivo = (int) ($factura['consecutivo'] ?? 0);
            $total = (float) ($factura['total'] ?? 0);
            $abonado = (float) ($factura['fullAbono'] ?? 0);
            $saldo = max(0, $total - $abonado);
            $fechaFinal = DateTime::createFromFormat('d-m-Y', (string) ($factura['fecha_final'] ?? ''));
            $vencido = $fechaFinal && $fechaFinal < $hoy && $saldo > 0;
            $retirado = !empty($factura['fecha_retiro']);
            $retiroTexto = $retirado ? date('d-m-Y', strtotime((string) $factura['fecha_retiro'])) : '';
            $estadoBadge = $retirado ? 'sec-badge-pagado' : ($saldo <= 0 ? 'sec-badge-pagado' : ($vencido ? 'sec-badge-vencido' : 'sec-badge-abierto'));
            $estadoTexto = $retirado ? 'Retirado' : ($saldo <= 0 ? 'Pagado' : ($vencido ? 'Vencido' : 'Abierto'));
            ?>
            <div class="apartado-card factura-item">
                <div class="factura-resumen">
                    <div class="factura-resumen-numero">
                        <button type="button" class="factura-link" title="Ver detalle de la factura">#<?= $consecutivo ?></button>
                        <button type="button" class="copiar-factura" data-factura="<?= $consecutivo ?>" title="Copiar número de factura">
                            <i class="bi bi-clipboard"></i>
                        </button>
                    </div>
                    <div class="factura-resumen-datos">
                        <span><strong>Cliente:</strong> <?= htmlspecialchars((string) ($factura['cliente'] ?? $factura['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><strong>Vence:</strong> <?= htmlspecialchars((string) ($factura['fecha_final'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><strong>Abonado:</strong> ₡<?= number_format($abonado, 2, '.', ',') ?></span>
                        <span class="sec-badge <?= $estadoBadge ?>"><?= $estadoTexto ?></span>
                        <?php if ($retirado) : ?><span class="text-muted small">Retirado el <?= htmlspecialchars($retiroTexto, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </div>
                    <div class="text-right">
                        <div class="factura-resumen-total">₡<?= number_format($saldo, 2, '.', ',') ?></div>
                        <small class="text-muted">Saldo pendiente</small>
                    </div>
                    <div class="factura-resumen-acciones">
                        <button type="button" class="btn btn-sm btn-outline-primary verDetalleFactura">
                            <i class="bi bi-eye"></i> Ver detalle
                        </button>
                        <?php if ($saldo <= 0 && !$retirado) : ?>
                        <button type="button" class="btn btn-sm btn-outline-success marcarRetiroApartado" data-factura="<?= $consecutivo ?>" title="Registrar que el cliente retiró el apartado">
                            <i class="bi bi-bag-check"></i> Marcar retirado
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="factura-detalle-original" aria-hidden="true">
                    <div class="card-body pt-2">
                        <div class="alert alert-light border d-flex flex-wrap justify-content-between gap-2" role="alert">
                            <span><strong>Efectivo:</strong> ₡<?= number_format((float) ($factura['monto_efectivo'] ?? 0), 2, '.', ',') ?></span>
                            <span><strong>Tarjeta:</strong> ₡<?= number_format((float) ($factura['monto_tarjeta'] ?? 0) + (float) ($factura['multipago_total'] ?? 0), 2, '.', ',') ?></span>
                            <span><strong>Transferencia:</strong> ₡<?= number_format((float) ($factura['monto_transferencia'] ?? 0), 2, '.', ',') ?></span>
                            <span><strong>SINPE:</strong> ₡<?= number_format((float) ($factura['monto_sinpe'] ?? 0), 2, '.', ',') ?></span>
                            <span><strong>Abonos:</strong> ₡<?= number_format($abonado, 2, '.', ',') ?></span>
                        </div>
                        <?php if (!empty($factura['recibos'])) : ?>
                            <h6 class="text-muted">Recibos de abono</h6>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm sec-tabla mb-0">
                                    <thead>
                                        <tr>
                                            <th># Recibo</th>
                                            <th>Fecha</th>
                                            <th class="text-right">Efectivo</th>
                                            <th class="text-right">Tarjeta</th>
                                            <th class="text-right">Transferencia</th>
                                            <th class="text-right">SINPE</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($factura['recibos'] as $recibo) : ?>
                                            <tr>
                                                <td><?= (int) ($recibo['idrecibo'] ?? 0) ?></td>
                                                <td><?= htmlspecialchars((string) ($recibo['fechaFormat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="text-right">₡<?= number_format((float) ($recibo['monto_efectivo'] ?? 0), 2, '.', ',') ?></td>
                                                <td class="text-right">₡<?= number_format((float) ($recibo['monto_tarjeta'] ?? 0) + (float) ($recibo['multipago_total'] ?? 0), 2, '.', ',') ?></td>
                                                <td class="text-right">₡<?= number_format((float) ($recibo['monto_transferencia'] ?? 0), 2, '.', ',') ?></td>
                                                <td class="text-right">₡<?= number_format((float) ($recibo['monto_sinpe'] ?? 0), 2, '.', ',') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        <h6 class="text-muted">Productos del apartado</h6>
                        <div class="table-responsive">
                            <table class="table table-sm sec-tabla mb-0">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Descripción</th>
                                        <th>Marca / Estilo</th>
                                        <th class="text-center">Cant.</th>
                                        <th class="text-right">Precio</th>
                                        <th class="text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($factura['details'] ?? array()) as $detalle) : ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($detalle['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($detalle['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars(trim((string) ($detalle['marca'] ?? '') . ' / ' . (string) ($detalle['estilo'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="text-center"><?= (int) ($detalle['cantidad'] ?? 0) ?></td>
                                            <td class="text-right">₡<?= number_format((float) ($detalle['precio'] ?? 0), 2, '.', ',') ?></td>
                                            <td class="text-right">₡<?= number_format((float) ($detalle['total'] ?? 0), 2, '.', ',') ?></td>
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
<?php endif; ?>
<?php include __DIR__ . '/../shared/paginacion.php'; ?>
