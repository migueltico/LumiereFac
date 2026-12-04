<?php
$rows = $rowsCajas ?? array();
$totalBase = 0.0;
$totalFacturado = 0.0;
$totalContado = 0.0;
$totalDiferencia = 0.0;
$abiertas = 0;
$cerradas = 0;
foreach ($rows as $fila) {
    $totalBase += (float) ($fila['base'] ?? 0);
    $totalFacturado += (float) ($fila['facturado'] ?? 0);
    $totalContado += (float) ($fila['contado'] ?? 0);
    $totalDiferencia += (float) ($fila['diferencia'] ?? 0);
    if ((int) ($fila['estado'] ?? 0) === 1) $abiertas++;
    if ((int) ($fila['estado'] ?? 0) === 3) $cerradas++;
}
function estadoCajaReporte($estado)
{
    if ((int) $estado === 1) return array('Abierta', 'reports-state-open');
    if ((int) $estado === 3) return array('Cerrada', 'reports-state-closed');
    if ((int) $estado === 0) return array('Pendiente', 'reports-state-pending');
    return array('—', '');
}
?>
<div class="report-doc">
    <div class="report-doc-head">
        <div>
            <h4>Cierres de caja</h4>
            <p>Del <?= date('d/m/Y', strtotime($dateInit)) ?> al <?= date('d/m/Y', strtotime($dateEnd)) ?></p>
        </div>
        <div class="report-doc-total">
            <span>Diferencia neta</span>
            <strong class="<?= $totalDiferencia < 0 ? 'text-danger' : ($totalDiferencia > 0 ? 'text-warning' : '') ?>">₡<?= number_format($totalDiferencia, 2, '.', ',') ?></strong>
        </div>
    </div>

    <div class="reports-summary-cards">
        <div><span>Cajas</span><strong><?= number_format(count($rows), 0, '.', ',') ?></strong></div>
        <div><span>Cerradas / abiertas</span><strong><?= number_format($cerradas, 0, '.', ',') ?> / <?= number_format($abiertas, 0, '.', ',') ?></strong></div>
        <div><span>Total contado</span><strong>₡<?= number_format($totalContado, 2, '.', ',') ?></strong></div>
    </div>

    <?php if (empty($rows)) : ?>
        <div class="reports-empty">No se encontraron cajas en el período seleccionado.</div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table reports-table sort">
                <thead>
                    <tr>
                        <th>Caja</th>
                        <th>Apertura</th>
                        <th>Cierre</th>
                        <th>Usuario</th>
                        <th class="text-right">Base</th>
                        <th class="text-right">Facturado</th>
                        <th class="text-right">Contado</th>
                        <th class="text-right">Diferencia</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $fila) : ?>
                        <?php [$estadoTexto, $estadoClase] = estadoCajaReporte($fila['estado'] ?? null); ?>
                        <tr>
                            <td><strong>#<?= htmlspecialchars((string) ($fila['idcaja'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars((string) ($fila['apertura'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($fila['cierre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($fila['usuario'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-right">₡<?= number_format((float) ($fila['base'] ?? 0), 2, '.', ',') ?></td>
                            <td class="text-right">₡<?= number_format((float) ($fila['facturado'] ?? 0), 2, '.', ',') ?></td>
                            <td class="text-right">₡<?= number_format((float) ($fila['contado'] ?? 0), 2, '.', ',') ?></td>
                            <td class="text-right <?= (float) ($fila['diferencia'] ?? 0) < 0 ? 'text-danger' : '' ?>"><strong>₡<?= number_format((float) ($fila['diferencia'] ?? 0), 2, '.', ',') ?></strong></td>
                            <td><span class="reports-state <?= $estadoClase ?>"><?= $estadoTexto ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>Totales</strong></td>
                        <td colspan="3"></td>
                        <td class="text-right"><strong>₡<?= number_format($totalBase, 2, '.', ',') ?></strong></td>
                        <td class="text-right"><strong>₡<?= number_format($totalFacturado, 2, '.', ',') ?></strong></td>
                        <td class="text-right"><strong>₡<?= number_format($totalContado, 2, '.', ',') ?></strong></td>
                        <td class="text-right"><strong>₡<?= number_format($totalDiferencia, 2, '.', ',') ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>
