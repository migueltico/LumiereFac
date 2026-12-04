<?php
$mostrarTotal = array_key_exists("caja_ver_total_facturado", $_SESSION['permisos']);
$columnas = $mostrarTotal ? 13 : 12;
?>
<div class="table-responsive">
    <table class="table table-sm table-hover cajas-historial table sort" id="cajasHistorialTabla" data-table-key="cajas">
        <thead>
            <tr>
                <th scope="col" class="text-center" data-type="1"># Caja</th>
                <th scope="col" data-type="0">Usuario</th>
                <?php if ($mostrarTotal) : ?>
                    <th scope="col" class="text-center" data-type="1">Total Facturado</th>
                <?php endif; ?>
                <th scope="col" class="text-center" data-type="1">Monto Base</th>
                <th scope="col" class="text-center" data-type="1">Efectivo</th>
                <th scope="col" class="text-center" data-type="1">Tarjetas</th>
                <th scope="col" class="text-center" data-type="1">Transferencias</th>
                <th scope="col" class="text-center" data-type="1">SINPE</th>
                <th scope="col" class="text-center" data-type="1">Movimientos</th>
                <th scope="col" class="text-center" data-type="1">Diferencia</th>
                <th scope="col" data-type="0">Comentario</th>
                <th scope="col" class="text-center" data-type="1" data-inner="1">Apertura</th>
                <th scope="col" class="text-center" data-type="1" data-inner="1">Cierre</th>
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
                    $comentario = trim((string) ($caja['comentario'] ?? ''));
                    $motivo = trim((string) ($caja['motivo_diferencia'] ?? ''));
                    $diferencia = (float) ($caja['diferencia'] ?? 0);
                    $movimientosNeto = (float) ($caja['movimientos_neto'] ?? 0);
                    $movimientosDetalle = trim((string) ($caja['movimientos_detalle'] ?? ''));
                    ?>
                    <tr>
                        <td class="text-center" data-value="<?= (int) ($caja['idcaja'] ?? 0) ?>"><?= (int) ($caja['idcaja'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($caja['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php if ($mostrarTotal) : ?>
                            <td class="text-center" data-value="<?= (float) ($caja['total_facturado'] ?? 0) ?>"><strong><?= number_format((float) ($caja['total_facturado'] ?? 0), 2, ".", ",") ?></strong></td>
                        <?php endif; ?>
                        <td class="text-center text-success" data-value="<?= (float) ($caja['caja_base'] ?? 0) ?>"><strong><?= number_format((float) ($caja['caja_base'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['efectivo'] ?? 0) ?>"><strong><?= number_format((float) ($caja['efectivo'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['tarjetas'] ?? 0) ?>"><strong><?= number_format((float) ($caja['tarjetas'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['transferencias'] ?? 0) ?>"><strong><?= number_format((float) ($caja['transferencias'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center" data-value="<?= (float) ($caja['sinpes'] ?? 0) ?>"><strong><?= number_format((float) ($caja['sinpes'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="cajas-comentario" data-value="<?= $movimientosNeto ?>" title="<?= htmlspecialchars($movimientosDetalle, ENT_QUOTES, 'UTF-8') ?>">
                            <?= $movimientosDetalle === '' ? '<i class="text-muted">Sin movimientos</i>' : htmlspecialchars($movimientosDetalle, ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($movimientosDetalle !== '') : ?>
                                <br><small class="text-muted">Neto: ₡<?= number_format($movimientosNeto, 2, ".", ",") ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-center <?= $diferencia >= 0 ? 'text-success' : 'text-danger' ?>" data-value="<?= $diferencia ?>">
                            <strong><?= number_format($diferencia, 2, ".", ",") ?></strong>
                        </td>
                        <td class="cajas-comentario" data-value="<?= htmlspecialchars($comentario, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($motivo !== '') : ?>
                                <span class="badge badge-light border mr-1"><?= htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <?= $comentario === '' ? '<i class="text-muted">Sin comentarios</i>' : nl2br(htmlspecialchars($comentario, ENT_QUOTES, 'UTF-8')) ?>
                        </td>
                        <td class="text-center" data-value="<?= $timestamp ?>"><?= $fechaApertura ?></td>
                        <td class="text-center"><?= $fechaCierre ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php $paginacion = $paginacion ?? array(); include __DIR__ . '/../shared/paginacion.php'; ?>
