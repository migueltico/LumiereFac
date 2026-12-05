<?php
require_once __DIR__ . '/notasHelpers.php';
$nota = $nota ?? array();
$lineas = $nota['lineas'] ?? array();
?>
<div class="nota-detalle">
    <div class="nota-detalle-head">
        <div>
            <span class="nota-tipo <?= notasTipoClase($nota['tipo'] ?? '') ?>"><?= notasTipoTexto($nota['tipo'] ?? '') ?></span>
            <h5><?= notasEsc(notasNumero($nota['serie'] ?? '', $nota['consecutivo'] ?? 0)) ?></h5>
            <div class="nota-detalle-meta">
                <span>Factura #<?= notasEsc($nota['idfactura_ref'] ?? '') ?></span>
                <span><i class="bi bi-person"></i> <?= notasEsc($nota['cliente'] ?? '') ?></span>
                <span><i class="bi bi-calendar3"></i> <?= notasEsc($nota['fecha_format'] ?? '') ?></span>
            </div>
        </div>
        <div class="nota-detalle-total">
            <span>Total</span>
            <strong>₡<?= number_format((float) ($nota['total'] ?? 0), 2, '.', ',') ?></strong>
            <span class="nota-estado <?= (int) ($nota['estado'] ?? 1) === 2 ? 'nota-estado-anulada' : 'nota-estado-emitida' ?>"><?= notasEstadoTexto($nota['estado'] ?? 1) ?></span>
        </div>
    </div>

    <div class="nota-detalle-datos">
        <div><span>Motivo</span><strong><?= notasEsc($nota['motivo'] ?? '') ?></strong></div>
        <div><span>Usuario</span><strong><?= notasEsc($nota['usuario'] ?? '—') ?></strong></div>
        <div><span>Factura original</span><strong>#<?= notasEsc($nota['idfactura_ref'] ?? '') ?> · <?= notasEsc($nota['factura_fecha'] ?? '') ?></strong></div>
        <div><span>Descripción</span><strong><?= notasEsc($nota['detalle'] ?: '—') ?></strong></div>
        <div><span>Hacienda</span><strong><?= !empty($nota['fe_estado']) ? notasEsc(notasFeTexto($nota['fe_estado'])) : '—' ?></strong></div>
        <?php if (!empty($nota['fe_clave'])) : ?><div><span>Clave FE</span><strong class="text-break"><?= notasEsc($nota['fe_clave']) ?></strong></div><?php endif; ?>
    </div>

    <?php if (!empty($lineas)) : ?>
        <div class="table-responsive nota-detalle-tabla">
            <table class="table notas-tabla mb-0">
                <thead><tr><th>Concepto</th><th class="text-right">Cantidad</th><th class="text-right">Precio</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    <?php foreach ($lineas as $linea) : ?>
                        <tr>
                            <td><?= notasEsc($linea['concepto'] ?? 'Ajuste') ?></td>
                            <td class="text-right"><?= number_format((float) ($linea['cantidad'] ?? 0), 2, '.', ',') ?></td>
                            <td class="text-right">₡<?= number_format((float) ($linea['precio_unitario'] ?? 0), 2, '.', ',') ?></td>
                            <td class="text-right"><strong>₡<?= number_format((float) ($linea['total'] ?? 0), 2, '.', ',') ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="nota-detalle-resumen">
        <div><span>Subtotal</span><strong>₡<?= number_format((float) ($nota['subtotal'] ?? 0), 2, '.', ',') ?></strong></div>
        <div><span>IVA</span><strong>₡<?= number_format((float) ($nota['impuesto'] ?? 0), 2, '.', ',') ?></strong></div>
        <div class="nota-detalle-total-linea"><span>Total</span><strong>₡<?= number_format((float) ($nota['total'] ?? 0), 2, '.', ',') ?></strong></div>
    </div>

    <div class="nota-aviso"><i class="bi bi-info-circle"></i> Documento de ajuste. No modifica caja ni saldo automáticamente.</div>
</div>
