<?php
$rows = $rowsClientes ?? array();
$totalVentas = 0.0;
$totalFacturas = 0;
foreach ($rows as $fila) {
    $totalVentas += (float) ($fila['total'] ?? 0);
    $totalFacturas += (int) ($fila['facturas'] ?? 0);
}
?>
<div class="report-doc">
    <div class="report-doc-head">
        <div>
            <h4>Clientes frecuentes</h4>
            <p>Del <?= date('d/m/Y', strtotime($dateInit)) ?> al <?= date('d/m/Y', strtotime($dateEnd)) ?></p>
        </div>
        <div class="report-doc-total">
            <span>Total vendido</span>
            <strong>₡<?= number_format($totalVentas, 2, '.', ',') ?></strong>
        </div>
    </div>

    <div class="reports-summary-cards">
        <div><span>Clientes</span><strong><?= number_format(count($rows), 0, '.', ',') ?></strong></div>
        <div><span>Facturas</span><strong><?= number_format($totalFacturas, 0, '.', ',') ?></strong></div>
        <div><span>Ticket promedio</span><strong>₡<?= number_format($totalFacturas > 0 ? $totalVentas / $totalFacturas : 0, 2, '.', ',') ?></strong></div>
    </div>

    <?php if (empty($rows)) : ?>
        <div class="reports-empty">No se encontraron compras de clientes en el período seleccionado.</div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table reports-table sort">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Teléfono</th>
                        <th class="text-right">Facturas</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Ticket promedio</th>
                        <th class="text-right">Última compra</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $fila) : ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($fila['nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars((string) ($fila['telefono'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-right"><?= number_format((int) ($fila['facturas'] ?? 0), 0, '.', ',') ?></td>
                            <td class="text-right"><strong>₡<?= number_format((float) ($fila['total'] ?? 0), 2, '.', ',') ?></strong></td>
                            <td class="text-right">₡<?= number_format((float) ($fila['ticket'] ?? 0), 2, '.', ',') ?></td>
                            <td class="text-right"><?= !empty($fila['ultima_compra']) ? date('d/m/Y', strtotime($fila['ultima_compra'])) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
