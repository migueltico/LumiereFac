<?php
$totalGeneral = (float) ($totalGeneral ?? 0);
$rows = $rowsMetodos ?? array();
$operaciones = 0;
foreach ($rows as $fila) {
    $operaciones += (int) ($fila['operaciones'] ?? 0);
}
$mejor = $rows[0] ?? null;
?>
<div class="report-doc">
    <div class="report-doc-head">
        <div>
            <h4>Resumen por método de pago</h4>
            <p>Del <?= date('d/m/Y', strtotime($dateInit)) ?> al <?= date('d/m/Y', strtotime($dateEnd)) ?></p>
        </div>
        <div class="report-doc-total">
            <span>Total cobrado</span>
            <strong>₡<?= number_format($totalGeneral, 2, '.', ',') ?></strong>
        </div>
    </div>

    <div class="reports-summary-cards">
        <div><span>Métodos con cobros</span><strong><?= count($rows) ?></strong></div>
        <div><span>Operaciones</span><strong><?= number_format($operaciones, 0, '.', ',') ?></strong></div>
        <div><span>Método principal</span><strong><?= htmlspecialchars((string) ($mejor['metodo'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></strong></div>
    </div>

    <?php if (empty($rows)) : ?>
        <div class="reports-empty">No se encontraron cobros en el período seleccionado.</div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table reports-table sort">
                <thead>
                    <tr>
                        <th>Método</th>
                        <th class="text-right">Operaciones</th>
                        <th class="text-right">Total cobrado</th>
                        <th>Participación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $fila) : ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($fila['metodo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td class="text-right"><?= number_format((int) ($fila['operaciones'] ?? 0), 0, '.', ',') ?></td>
                            <td class="text-right"><strong>₡<?= number_format((float) ($fila['total'] ?? 0), 2, '.', ',') ?></strong></td>
                            <td>
                                <span class="report-share"><span style="width:<?= min(100, (float) ($fila['participacion'] ?? 0)) ?>%"></span></span>
                                <?= number_format((float) ($fila['participacion'] ?? 0), 1, '.', ',') ?>%
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td class="text-right"><strong><?= number_format($operaciones, 0, '.', ',') ?></strong></td>
                        <td class="text-right"><strong>₡<?= number_format($totalGeneral, 2, '.', ',') ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>
