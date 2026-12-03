<?php
$mostrarTotal = array_key_exists("caja_ver_total_facturado", $_SESSION['permisos']);
$columnas = $mostrarTotal ? 10 : 9;
?>
<div class="table-responsive">
    <table class="table table-sm table-hover cajas-historial" id="cajasHistorialTabla">
        <thead>
            <tr>
                <th scope="col" class="text-center"># Caja</th>
                <th scope="col">Usuario</th>
                <?php if ($mostrarTotal) : ?>
                    <th scope="col" class="text-center">Total Facturado</th>
                <?php endif; ?>
                <th scope="col" class="text-center">Monto Base</th>
                <th scope="col" class="text-center">Efectivo</th>
                <th scope="col" class="text-center">Tarjetas</th>
                <th scope="col" class="text-center">Transferencias</th>
                <th scope="col" class="text-center">Diferencia</th>
                <th scope="col">Comentario</th>
                <th scope="col" class="text-center">Fecha</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($cajaslast)) : ?>
                <tr>
                    <td colspan="<?= $columnas ?>" class="text-center text-muted py-4">
                        No hay cajas cerradas en el rango seleccionado.
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($cajaslast as $caja) : ?>
                    <?php
                    $fecha = !empty($caja['fecha_init']) ? date("d-M-Y", strtotime($caja['fecha_init'])) : '';
                    $comentario = trim((string) ($caja['comentario'] ?? ''));
                    $diferencia = (float) ($caja['diferencia'] ?? 0);
                    ?>
                    <tr>
                        <td class="text-center"><?= (int) ($caja['idcaja'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($caja['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php if ($mostrarTotal) : ?>
                            <td class="text-center"><strong><?= number_format((float) ($caja['total_facturado'] ?? 0), 2, ".", ",") ?></strong></td>
                        <?php endif; ?>
                        <td class="text-center text-success"><strong><?= number_format((float) ($caja['caja_base'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center"><strong><?= number_format((float) ($caja['efectivo'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center"><strong><?= number_format((float) ($caja['tarjetas'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center"><strong><?= number_format((float) ($caja['transferencias'] ?? 0), 2, ".", ",") ?></strong></td>
                        <td class="text-center <?= $diferencia >= 0 ? 'text-success' : 'text-danger' ?>">
                            <strong><?= number_format($diferencia, 2, ".", ",") ?></strong>
                        </td>
                        <td class="cajas-comentario">
                            <?= $comentario === '' ? '<i class="text-muted">Sin comentarios</i>' : nl2br(htmlspecialchars($comentario, ENT_QUOTES, 'UTF-8')) ?>
                        </td>
                        <td class="text-center"><?= $fecha ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
