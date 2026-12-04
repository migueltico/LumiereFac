<?php
$rows = $rowsProductos ?? array();
$totalUnidades = 0;
$totalVentas = 0.0;
foreach ($rows as $fila) {
    $totalUnidades += (int) ($fila['unidades'] ?? 0);
    $totalVentas += (float) ($fila['ventas'] ?? 0);
}
$totalFacturas = 0;
$maximo = $rows[0]['ventas'] ?? 0;
?>
<div class="report-doc">
    <div class="report-doc-head">
        <div>
            <h4>Productos vendidos</h4>
            <p>Del <?= date('d/m/Y', strtotime($dateInit)) ?> al <?= date('d/m/Y', strtotime($dateEnd)) ?></p>
        </div>
        <div class="report-doc-total">
            <span>Total vendido</span>
            <strong>₡<?= number_format($totalVentas, 2, '.', ',') ?></strong>
        </div>
    </div>

    <div class="reports-summary-cards">
        <div><span>Productos</span><strong><?= number_format(count($rows), 0, '.', ',') ?></strong></div>
        <div><span>Unidades</span><strong><?= number_format($totalUnidades, 0, '.', ',') ?></strong></div>
        <div><span>Ticket por producto</span><strong>₡<?= number_format(count($rows) ? $totalVentas / count($rows) : 0, 2, '.', ',') ?></strong></div>
    </div>

    <?php if (empty($rows)) : ?>
        <div class="reports-empty">No se encontraron productos vendidos en el período seleccionado.</div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table reports-table sort">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Código</th>
                        <th class="text-right">Unidades</th>
                        <th class="text-right">Ventas</th>
                        <th class="text-right">Facturas</th>
                        <th class="text-right">Stock actual</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $fila) : ?>
                        <?php $participacion = (float) $maximo > 0 ? ((float) ($fila['ventas'] ?? 0) / (float) $maximo) * 100 : 0; ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars((string) ($fila['descripcion_short'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($fila['marca'])) : ?><small><?= htmlspecialchars((string) $fila['marca'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                                <span class="reports-mini-bar"><span style="width:<?= min(100, $participacion) ?>%"></span></span>
                            </td>
                            <td><span class="report-code"><?= htmlspecialchars((string) ($fila['codigo'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-right"><?= number_format((int) ($fila['unidades'] ?? 0), 0, '.', ',') ?></td>
                            <td class="text-right"><strong>₡<?= number_format((float) ($fila['ventas'] ?? 0), 2, '.', ',') ?></strong></td>
                            <td class="text-right"><?= number_format((int) ($fila['facturas'] ?? 0), 0, '.', ',') ?></td>
                            <td class="text-right <?= (int) ($fila['stock'] ?? 0) <= 0 ? 'text-danger' : '' ?>"><?= number_format((int) ($fila['stock'] ?? 0), 0, '.', ',') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
