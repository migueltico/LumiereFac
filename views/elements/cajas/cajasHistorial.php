<?php
$mostrarTotal = array_key_exists("caja_ver_total_facturado", $_SESSION['permisos']);
$columnas = $mostrarTotal ? 11 : 10;
?>
<div class="table-responsive">
    <table class="table table-sm table-hover cajas-historial table sort" id="cajasHistorialTabla" data-table-key="cajas">
        <thead>
            <tr>
                <th scope="col" class="text-center" data-type="1"># Caja</th>
                <?php if ($mostrarTotal) : ?>
                    <th scope="col" class="text-center" data-type="1">Total Facturado</th>
                <?php endif; ?>
                <th scope="col" class="text-center" data-type="1">Monto Base</th>
                <th scope="col" class="text-center" data-type="1">Efectivo</th>
                <th scope="col" class="text-center" data-type="1">Tarjetas</th>
                <th scope="col" class="text-center" data-type="1">Transferencias</th>
                <th scope="col" class="text-center" data-type="1">SINPE</th>
                <th scope="col" class="text-center" data-type="1">Diferencia</th>
                <th scope="col" class="text-center" data-type="1" data-inner="1">Apertura</th>
                <th scope="col" class="text-center" data-type="1" data-inner="1">Cierre</th>
                <th scope="col" class="text-center">Detalle</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($cajaslast)) : ?>
                <tr class="cajas-empty-row" data-empty="1">
                    <td colspan="<?= $columnas ?>" class="text-center text-muted py-4">
                        No hay cajas cerradas en el rango seleccionado.
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($cajaslast as $caja) : ?>
                    <?php
                    // La apertura se muestra por fecha; el cierre con fecha y hora.
                    $fechaApertura = !empty($caja['fecha_apertura'])
                        ? date("d-M-Y", strtotime($caja['fecha_apertura']))
                        : (!empty($caja['fecha_init']) ? date("d-M-Y", strtotime($caja['fecha_init'])) : '');
                    $fechaCierre = !empty($caja['fecha_cierre'])
                        ? date("d-M-Y h:i A", strtotime($caja['fecha_cierre']))
                        : '—';
                    $timestamp = !empty($caja['fecha_apertura'])
                        ? strtotime($caja['fecha_apertura'])
                        : (!empty($caja['fecha_init']) ? strtotime($caja['fecha_init']) : 0);
                    $diferencia = (float) ($caja['diferencia'] ?? 0);
                    $pagosActuales = (float) ($caja['pagos_facturas_actuales'] ?? 0) + (float) ($caja['pagos_recibos_actuales'] ?? 0);
                    $revisarCaja = abs($pagosActuales - (float) ($caja['total_facturado'] ?? 0)) > 0.05;
                    ?>
                    <tr>
                        <td class="text-center" data-value="<?= (int) ($caja['idcaja'] ?? 0) ?>"><?= (int) ($caja['idcaja'] ?? 0) ?></td>
                        <?php if ($mostrarTotal) : ?>
                            <td class="text-center" data-value="<?= (float) ($caja['total_facturado'] ?? 0) ?>"><strong><?= number_format((float) ($caja['total_facturado'] ?? 0), 2, ".", ",") ?></strong></td>
                        <?php endif; ?>
                        <td class="text-center text-success" data-value="<?= (float) ($caja['caja_base'] ?? 0) ?>"><strong><?= number_format((float) ($caja['caja_base'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['efectivo'] ?? 0) ?>"><strong><?= number_format((float) ($caja['efectivo'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['tarjetas'] ?? 0) ?>"><strong><?= number_format((float) ($caja['tarjetas'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['transferencias'] ?? 0) ?>"><strong><?= number_format((float) ($caja['transferencias'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['sinpes'] ?? 0) ?>"><strong><?= number_format((float) ($caja['sinpes'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center <?= $revisarCaja ? 'caja-diferencia-irregular' : ($diferencia >= 0 ? 'text-success' : 'text-danger') ?>" data-value="<?= $diferencia ?>">
                            <strong><?= number_format($diferencia, 2, ".", ",") ?></strong>
                            <?php if ($revisarCaja) : ?>
                                <span class="caja-alerta-dato" tabindex="0" role="button" aria-label="Revisar detalle de la caja"
                                      data-tip="El cierre guardado no coincide con las facturas actuales. Abrí Ver detalle para revisar el dato.">!</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center" data-value="<?= $timestamp ?>"><?= $fechaApertura ?></td>
                        <td class="text-center"><?= $fechaCierre ?></td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary verDetalleCaja" data-caja="<?= (int) ($caja['idcaja'] ?? 0) ?>">Ver detalle</button></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php $paginacion = $paginacion ?? array(); include __DIR__ . '/../shared/paginacion.php'; ?>
