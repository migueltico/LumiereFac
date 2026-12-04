<?php
require_once __DIR__ . '/comprasHelpers.php';
$compra = $compra ?? array();
$lineas = $compra['detalle'] ?? array();
?>
<div class="compra-detalle">
    <div class="compra-detalle-head">
        <div>
            <span class="compra-etiqueta">Compra #<?= (int) ($compra['idcompra'] ?? 0) ?></span>
            <h5><?= comprasEsc($compra['proveedor_nombre'] ?? '') ?></h5>
            <div class="compra-detalle-meta">
                <span><?= comprasEsc($compra['fecha_format'] ?? '') ?></span>
                <span>Factura proveedor: <?= comprasEsc($compra['numero_factura'] ?: '—') ?></span>
                <span>Usuario: <?= comprasEsc($compra['usuario'] ?? '—') ?></span>
            </div>
        </div>
        <div class="compra-detalle-total"><span>Total</span><strong><?= comprasMoney($compra['total'] ?? 0) ?></strong></div>
    </div>
    <?php if (!empty($compra['observaciones'])) : ?><div class="compra-observacion"><?= comprasEsc($compra['observaciones']) ?></div><?php endif; ?>
    <div class="table-responsive compra-detalle-tabla">
        <table class="table compras-tabla mb-0">
            <thead><tr><th>Producto</th><th>Código</th><th class="text-right">Cantidad</th><th class="text-right">Costo</th><th class="text-right">Total</th></tr></thead>
            <tbody>
                <?php foreach ($lineas as $linea) : ?>
                    <tr>
                        <td><?= comprasEsc($linea['descripcion_short'] ?: 'Producto') ?><small><?= comprasEsc($linea['marca'] ?? '') ?></small></td>
                        <td><?= comprasEsc($linea['codigo'] ?? '—') ?></td>
                        <td class="text-right"><?= number_format((int) ($linea['cantidad'] ?? 0), 0, '.', ',') ?></td>
                        <td class="text-right"><?= comprasMoney($linea['costo_unitario'] ?? 0) ?></td>
                        <td class="text-right"><strong><?= comprasMoney($linea['total'] ?? 0) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="compra-detalle-resumen">
        <div><span>Subtotal</span><strong><?= comprasMoney($compra['subtotal'] ?? 0) ?></strong></div>
        <div><span>IVA</span><strong><?= comprasMoney($compra['impuesto'] ?? 0) ?></strong></div>
        <div class="compra-detalle-total-linea"><span>Total</span><strong><?= comprasMoney($compra['total'] ?? 0) ?></strong></div>
    </div>
</div>
